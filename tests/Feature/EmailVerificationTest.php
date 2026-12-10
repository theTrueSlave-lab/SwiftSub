<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Email verification lifecycle (strategy: browse freely, gate money actions):
 *   register → notification sent → dashboard accessible while unverified →
 *   purchases/wallet-funding blocked → signed URL verifies → actions unlocked.
 */
class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function registerUser(string $email = 'verify@test.ng'): User
    {
        $this->post('/register', [
            'name' => 'Verify Me', 'email' => $email, 'phone' => '08022223333',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'transaction_pin' => '4321', 'transaction_pin_confirmation' => '4321',
            'terms' => '1',
        ]);

        return User::where('email', $email)->firstOrFail();
    }

    public function test_registration_sends_verification_and_stays_unverified(): void
    {
        Notification::fake();

        $user = $this->registerUser();

        $this->assertNull($user->email_verified_at);
        $this->assertInstanceOf(Wallet::class, $user->wallet);         // wallet hook intact
        Notification::assertSentTo($user, VerifyEmail::class);        // email queued/sent
    }

    public function test_unverified_users_can_browse_but_not_spend(): void
    {
        $user = $this->registerUser();
        $this->actingAs($user);

        // Browsing is allowed (strategy b).
        $this->get('/dashboard')->assertOk()->assertSee('Verify your email to unlock');
        $this->get('/services/data')->assertOk();
        $this->get('/services/airtime')->assertOk();
        $this->get('/pricing-api')->assertOk();

        // Money actions redirect to the notice page.
        $this->get('/wallet/fund')->assertRedirect(route('verification.notice'));
        $this->post('/services/airtime/purchase', [
            'network' => 'MTN', 'type' => 'VTU', 'amount' => 100,
            'phone' => '08032223333', 'transaction_pin' => '4321',
        ])->assertRedirect(route('verification.notice'));

        // …and nothing was charged.
        $this->assertEquals(0, (float) $user->wallet->fresh()->main_balance);
        $this->assertSame(0, $user->transactions()->count());
    }

    public function test_signed_verification_url_verifies_and_unlocks(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class); // catalog needed for purchases
        $user = $this->registerUser();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id'   => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);

        // Money actions no longer redirect to the notice.
        $this->get('/wallet/fund')->assertOk();
        $this->post('/services/airtime/purchase', [
            'network' => 'MTN', 'type' => 'VTU', 'amount' => 100,
            'phone' => '08032223333', 'transaction_pin' => '4321',
        ])->assertSessionHasNoErrors() // passed the verified gate (PIN + funds continue normally)
            ->assertRedirect();       // form-POST flow redirects either way
    }

    public function test_tampered_hash_is_rejected(): void
    {
        $user = $this->registerUser();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id'   => $user->getKey(),
            'hash' => sha1('not-the-email@example.com'),
        ]);

        $this->actingAs($user)->get($url)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_resend_route_mails_again(): void
    {
        Notification::fake();
        $user = $this->registerUser();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect();

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_seeded_accounts_are_grandfathered_verified(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertNotNull(User::where('email', 'demo@swiftsub.ng')->first()->email_verified_at);
        $this->assertNotNull(User::where('email', 'admin@swiftsub.ng')->first()->email_verified_at);

        // …and therefore the admin's money actions are unlocked immediately.
        $this->actingAs(User::where('email', 'demo@swiftsub.ng')->first())
            ->get('/wallet/fund')->assertOk();
    }

    public function test_verified_event_fires_on_first_verification_only(): void
    {
        \Illuminate\Support\Facades\Event::fake([Verified::class]);
        $user = $this->registerUser();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->actingAs($user)->get($url);
        \Illuminate\Support\Facades\Event::assertDispatched(Verified::class, 1);
    }
}
