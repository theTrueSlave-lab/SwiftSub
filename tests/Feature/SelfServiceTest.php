<?php

namespace Tests\Feature;

use App\Models\Beneficiary;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Item 1 (profile self-edit) · item 2 (beneficiaries) ·
 * item 3 (KYC consent + legal pages).
 */
class SelfServiceTest extends TestCase
{
    use RefreshDatabase;

    private function demo(): User
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        return User::where('email', 'demo@swiftsub.ng')->firstOrFail();
    }

    /* ── 1 · Profile ────────────────────────────────────────────── */

    public function test_name_and_phone_update(): void
    {
        $user = $this->demo();

        $this->actingAs($user)->post('/profile', [
            'name' => 'Simplicit Renamed', 'phone' => '08099991111',
        ])->assertRedirect();

        $fresh = $user->fresh();
        $this->assertSame('Simplicit Renamed', $fresh->name);
        $this->assertSame('08099991111', $fresh->phone);
    }

    public function test_phone_cannot_collide_with_another_user(): void
    {
        $user = $this->demo();

        $this->actingAs($user)->post('/profile', [
            'name' => 'X', 'phone' => '07048773865', // admin's phone
        ])->assertSessionHasErrors('phone');
    }

    public function test_email_change_reverifies_and_gates_money(): void
    {
        Notification::fake();
        $user = $this->demo();

        $this->actingAs($user)->post('/profile/email', [
            'email' => 'newaddress@test.ng', 'password' => 'password',
        ])->assertRedirect();

        $fresh = $user->fresh();
        $this->assertSame('newaddress@test.ng', $fresh->email);   // login identity switched
        $this->assertNull($fresh->email_verified_at);             // verification reset
        Notification::assertSentTo($fresh, VerifyEmail::class);   // email re-sent

        // Money actions locked until re-verified.
        $this->actingAs($fresh)->get('/wallet/fund')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_email_change_requires_current_password(): void
    {
        $user = $this->demo();

        $this->actingAs($user)->post('/profile/email', [
            'email' => 'stolen@test.ng', 'password' => 'wrong-password',
        ])->assertSessionHasErrors('password');

        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_password_change_requires_current_and_clears_pin_lock(): void
    {
        $user = $this->demo();
        \Illuminate\Support\Facades\Cache::put("pin.locked.{$user->id}", now()->addMinutes(15)->timestamp, now()->addMinutes(15));

        $this->actingAs($user)->post('/profile/password', [
            'current_password' => 'wrong', 'password' => 'NewPass1234', 'password_confirmation' => 'NewPass1234',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->post('/profile/password', [
            'current_password' => 'password', 'password' => 'NewPass1234', 'password_confirmation' => 'NewPass1234',
        ])->assertRedirect();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NewPass1234', $user->fresh()->password));
        $this->assertFalse(\Illuminate\Support\Facades\Cache::has("pin.locked.{$user->id}")); // lock cleared
    }

    /* ── 2 · Beneficiaries ──────────────────────────────────────── */

    public function test_purchase_saves_beneficiary_when_ticked(): void
    {
        config(['vendor.sandbox' => true]);
        $user = $this->demo();
        $user->wallet->forceFill(['main_balance' => 5000])->save();

        $service = \App\Models\Service::active()->where('category', 'airtime')
            ->where('network_or_provider', 'MTN')->where('type_or_subcategory', 'VTU')->firstOrFail();

        $this->actingAs($user)->post('/services/airtime/purchase', [
            'network' => 'MTN', 'type' => 'VTU', 'amount' => 100,
            'phone' => '08031234567', 'transaction_pin' => '1234',
            'save_beneficiary' => '1', 'beneficiary_label' => 'Mum',
        ]);

        $this->assertDatabaseHas('beneficiaries', [
            'user_id' => $user->id, 'category' => 'airtime',
            'value' => '08031234567', 'label' => 'Mum', 'network_or_provider' => 'MTN',
        ]);

        // Quick-select list receives it.
        $this->actingAs($user)->get('/services/airtime')->assertOk()->assertSee('08031234567');
    }

    public function test_beneficiary_cap_of_20_per_category(): void
    {
        $user = $this->demo();

        for ($i = 1; $i <= 20; $i++) {
            Beneficiary::create([
                'user_id' => $user->id, 'category' => 'data',
                'label' => "Line $i", 'value' => '080312345'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ]);
        }
        $this->assertTrue(Beneficiary::categoryFull($user, 'data'));

        // saveFromPurchase silently skips at cap (never throws).
        $skipped = \App\Http\Controllers\BeneficiaryController::saveFromPurchase($user, 'data', '08099990000', 'Over');
        $this->assertNull($skipped);
        $this->assertSame(20, Beneficiary::where('user_id', $user->id)->where('category', 'data')->count());

        // Other categories unaffected.
        $airtime = \App\Http\Controllers\BeneficiaryController::saveFromPurchase($user, 'airtime', '08031234567', 'OK');
        $this->assertNotNull($airtime);
    }

    public function test_beneficiary_manage_page_and_delete(): void
    {
        $user = $this->demo();
        $b = Beneficiary::create([
            'user_id' => $user->id, 'category' => 'electricity',
            'label' => 'Home meter', 'value' => '45321098765', 'network_or_provider' => 'IKEJA_ELECTRIC',
        ]);

        $this->actingAs($user)->get('/beneficiaries')->assertOk()->assertSee('Home meter');

        $this->actingAs($user)->post("/beneficiaries/{$b->id}/delete")->assertRedirect();
        $this->assertDatabaseMissing('beneficiaries', ['id' => $b->id]);

        // Cannot delete someone else's.
        $other = Beneficiary::create([
            'user_id' => User::where('email', 'admin@swiftsub.ng')->value('id'),
            'category' => 'data', 'label' => 'Admin line', 'value' => '08011112222',
        ]);
        $this->actingAs($user)->post("/beneficiaries/{$other->id}/delete")->assertNotFound();
    }

    /* ── 3 · Consent + legal ────────────────────────────────────── */

    public function test_tier_upgrade_blocked_without_consent(): void
    {
        config(['kyc.provider' => 'sandbox']);
        $user = $this->demo();
        $user->forceFill(['tier_level' => 1])->save();

        // Valid BVN but consent unticked → rejected, no KYC call, no tier change.
        $this->actingAs($user)->post('/verify-tier', [
            'tier' => 2, 'identity_type' => 'BVN', 'identity_number' => '22212345678',
        ])->assertSessionHasErrors('kyc_consent');

        $this->assertSame(1, $user->fresh()->tier_level);
        $this->assertSame(0, \App\Models\KycVerification::where('user_id', $user->id)->count());
    }

    public function test_legal_pages_render_publicly(): void
    {
        $this->get('/terms')->assertOk()->assertSee('Terms of Service')->assertSee('legal counsel');
        $this->get('/privacy')->assertOk()->assertSee('Privacy Policy')->assertSee('NDPR');
    }
}
