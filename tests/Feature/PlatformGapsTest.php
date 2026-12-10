<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\Service;
use App\Models\SupportTicket;
use App\Models\Transaction;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Feature coverage for the 8-item gap fill:
 * password reset · resend SDK · KYC-gated tiers · reseller API ·
 * PDF receipts · referral removal · refunded status · support tickets.
 */
class PlatformGapsTest extends TestCase
{
    use RefreshDatabase;

    private function seedAndDemo(): User
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        return User::where('email', 'demo@swiftsub.ng')->firstOrFail();
    }

    /* ── 1 · Password reset ─────────────────────────────────────── */

    public function test_full_password_reset_flow(): void
    {
        config(['mail.default' => 'log']);
        $user = $this->seedAndDemo();

        // Request the link.
        $this->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect()->assertSessionHas('status');

        // A reset row exists (stored hashed) — mint the matching plaintext token.
        $this->assertNotEmpty(DB::table('password_reset_tokens')->where('email', $user->email)->value('token'));
        $token = Password::createToken($user);

        // Set a new password via the reset endpoint.
        $this->post('/reset-password', [
            'token'    => $token,
            'email'    => $user->email,
            'password' => 'NewPassword99',
            'password_confirmation' => 'NewPassword99',
        ])->assertRedirect(route('login'))->assertSessionHas('status');

        // Old password no longer works; the new one does.
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'NewPassword99'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_reset_email_notification_is_sent(): void
    {
        Notification::fake();
        $user = $this->seedAndDemo();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_forgot_password_is_throttled(): void
    {
        $user = $this->seedAndDemo();
        config(['mail.default' => 'array']);

        for ($i = 0; $i < 7; $i++) {
            $response = $this->post('/forgot-password', ['email' => $user->email]);
        }

        $response->assertStatus(429);
    }

    /* ── 3 · KYC-gated tier upgrades ────────────────────────────── */

    public function test_tier_upgrade_requires_valid_bvn_and_stores_no_raw_number(): void
    {
        config(['kyc.provider' => 'sandbox']);
        $user = $this->seedAndDemo();
        $user->forceFill(['tier_level' => 1])->save();

        // Invalid (10 digits) → rejected, tier unchanged.
        $this->actingAs($user)->post('/verify-tier', [
            'tier' => 2, 'identity_type' => 'BVN', 'identity_number' => '2222222222', 'kyc_consent' => '1',
        ])->assertSessionHasErrors('identity_number');
        $this->assertSame(1, $user->fresh()->tier_level);

        // Valid BVN → request QUEUED for admin review; tier NOT granted yet
        // (2026-09-04 security change: no self-service upgrades).
        $this->actingAs($user)->post('/verify-tier', [
            'tier' => 2, 'identity_type' => 'BVN', 'identity_number' => '22212345678', 'kyc_consent' => '1',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame(1, $user->fresh()->tier_level, 'tier must stay 1 until an admin approves');
        $this->assertDatabaseHas('kyc_requests', [
            'user_id' => $user->id, 'requested_tier' => 2, 'status' => 'pending',
        ]);

        // Admin approves → tier granted + audit row; raw number never stored.
        $admin = User::where('email', 'admin@swiftsub.ng')->firstOrFail();
        $request = \App\Models\KycRequest::where('user_id', $user->id)->where('status', 'pending')->first();
        $this->actingAs($admin)->post(route('admin.kyc.approve', $request))->assertRedirect();

        $this->assertSame(2, $user->fresh()->tier_level);
        // The submission itself ran KycService → sandbox verify created one
        // audit row already; admin approval adds the grant row.
        $this->assertGreaterThanOrEqual(1, DB::table('kyc_verifications')->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('kyc_verifications', [
            'provider' => 'sandbox', 'identity_type' => 'BVN', 'requested_tier' => 2,
        ]);
        $this->assertSame(0, DB::table('kyc_verifications')
            ->where('provider_reference', 'like', '%22212345678%')->count());
    }

    /* ── 4 · Reseller API ───────────────────────────────────────── */

    public function test_api_key_auth_tier_gate_and_surface(): void
    {
        config(['vendor.sandbox' => true]);
        $user = $this->seedAndDemo();

        [$key, $plaintext] = ApiKey::issue($user, 'Test key');

        // Unauthenticated / bad key → 401.
        $this->getJson('/api/v1/services')->assertStatus(401);
        $this->getJson('/api/v1/services', ['Authorization' => 'Bearer ss_live_wrong'])
            ->assertStatus(401);

        // Tier 1 owner → 403.
        $user->forceFill(['tier_level' => 1])->save();
        $this->getJson('/api/v1/services', ['Authorization' => "Bearer {$plaintext}"])
            ->assertStatus(403)->assertJson(['status' => 'error']);

        // Tier 3 → full surface.
        $user->forceFill(['tier_level' => 3])->save();
        $this->getJson('/api/v1/services', ['Authorization' => "Bearer {$plaintext}"])
            ->assertOk()->assertJson(['status' => 'success']);

        $this->getJson('/api/v1/wallet', ['Authorization' => "Bearer {$plaintext}"])
            ->assertOk()
            ->assertJson(['status' => 'success']);

        // Revoked key → 401.
        $key->forceFill(['revoked_at' => now()])->save();
        $this->getJson('/api/v1/services', ['Authorization' => "Bearer {$plaintext}"])
            ->assertStatus(401);
    }

    public function test_api_purchase_uses_the_same_wallet_pipeline(): void
    {
        config(['vendor.sandbox' => true]);
        $user = $this->seedAndDemo();
        $user->forceFill(['tier_level' => 3])->save();
        $user->wallet->forceFill(['main_balance' => 5000])->save();

        [, $plaintext] = ApiKey::issue($user, 'Purchase key');

        $service = Service::active()->where('category', 'data')
            ->where('network_or_provider', 'MTN')->firstOrFail();

        // Insufficient funds → clean 422, nothing debited.
        $user->wallet->forceFill(['main_balance' => 100])->save();
        $this->postJson('/api/v1/purchase', [
            'service_id' => $service->id, 'phone' => '08031234567',
        ], ['Authorization' => "Bearer {$plaintext}"])->assertStatus(422);

        $this->assertEquals(100, (float) $user->wallet->fresh()->main_balance);
        $user->wallet->forceFill(['main_balance' => 5000])->save();

        // Real purchase → two-phase pipeline outcome.
        $response = $this->postJson('/api/v1/purchase', [
            'service_id' => $service->id, 'phone' => '08031234567',
            'external_ref' => 'reseller-order-77',
        ], ['Authorization' => "Bearer {$plaintext}"]);

        // Sandbox vendors fail 1-in-12 — both pipeline outcomes are valid.
        $reference = $response->json('transaction.reference');
        $this->assertNotEmpty($reference);
        $finalStatus = $response->json('transaction.status');
        $this->assertContains($finalStatus, ['successful', 'refunded'], 'pipeline must settle either way');

        // Status endpoint returns the same transaction.
        $status = $this->getJson("/api/v1/transactions/{$reference}",
            ['Authorization' => "Bearer {$plaintext}"])->assertOk()->json('data');

        // Tier-3 data pricing: discount comes off SwiftSub's profit.
        $tierPricing = app(\App\Services\TierPricing::class);
        $price = $tierPricing->priceFor($user->fresh(), $service);

        $this->assertSame($finalStatus, $status['status']);
        $this->assertSame('MTN', $status['recipient']['network']);
        $this->assertEquals((float) $service->selling_price, (float) $status['amount_ngn']);

        // Wallet math by the shared WalletService: debited OR fully restored.
        $expected = $finalStatus === 'successful'
            ? 5000 - $price
            : 5000.0;
        $this->assertEquals($expected, (float) $user->wallet->fresh()->main_balance);
    }

    /* ── 5 · PDF receipts ───────────────────────────────────────── */

    public function test_successful_transaction_downloads_a_pdf_receipt(): void
    {
        $user = $this->seedAndDemo();

        $tx = Transaction::create([
            'user_id' => $user->id, 'reference' => 'RCPT-PDF-1', 'service_type' => 'electricity',
            'amount' => 2000, 'total_debited' => 2000, 'status' => 'successful',
            'recipient_details' => ['disco' => 'IKEJA_ELECTRIC', 'meter_number' => '45321098765'],
        ]);

        $response = $this->actingAs($user)->get("/transactions/{$tx->id}/receipt");
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('attachment', (string) $response->headers->get('Content-Disposition'));
    }

    /* ── 7 · Refunded status ────────────────────────────────────── */

    public function test_reversed_purchase_surfaces_refunded_status(): void
    {
        $user = $this->seedAndDemo();
        $user->wallet->forceFill(['main_balance' => 3000])->save();

        $wallets = app(WalletService::class);
        $tx = $wallets->debitForPurchase($user, 'airtime', 200, recipientDetails: ['phone' => '08031234567']);
        $wallets->reverseFailure($tx, ['error' => 'vendor down']);

        $this->assertSame('refunded', $tx->fresh()->status);
        $this->assertEquals(3000, (float) $user->wallet->fresh()->main_balance);

        // And the user's transaction list shows the distinct badge.
        $this->actingAs($user)->get('/transactions?status=refunded')
            ->assertOk()
            ->assertSee('refunded ✓ money back');
    }

    /* ── 8 · Support tickets ────────────────────────────────────── */

    public function test_dispute_lifecycle_user_raises_admin_replies(): void
    {
        $user  = $this->seedAndDemo();
        $admin = User::where('email', 'admin@swiftsub.ng')->firstOrFail();

        $tx = Transaction::create([
            'user_id' => $user->id, 'reference' => 'DSPT-1', 'service_type' => 'data',
            'amount' => 530, 'total_debited' => 530, 'status' => 'successful',
        ]);

        // User raises a dispute from the transaction page.
        $this->actingAs($user)->post('/tickets', [
            'transaction_id' => $tx->id,
            'subject'        => 'Data not delivered',
            'message'        => 'Bought 1GB two hours ago, nothing received.',
        ])->assertRedirect();

        $ticket = SupportTicket::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('open', $ticket->status);

        // Admin replies + closes.
        $this->actingAs($admin)->post("/admin/tickets/{$ticket->id}/reply", [
            'admin_reply' => 'Vendor confirmed delivery at 14:02 — resent the bundle. Please confirm.',
            'close'       => '1',
        ])->assertRedirect();

        $ticket = $ticket->fresh();
        $this->assertSame('closed', $ticket->status);
        $this->assertNotNull($ticket->replied_at);

        // User sees the answer on their tickets page.
        $this->actingAs($user)->get('/tickets')
            ->assertOk()
            ->assertSee('Vendor confirmed delivery');

        // Users cannot dispute someone else's transaction.
        $other = User::create([
            'name' => 'Other', 'email' => 'other@test.ng', 'phone' => '08099990000',
            'password' => 'x12345678', 'transaction_pin' => '1111',
            'is_active' => true, 'email_verified_at' => now(),
        ]);
        $this->actingAs($other)->post('/tickets', [
            'transaction_id' => $tx->id, 'subject' => 'x', 'message' => 'not mine',
        ])->assertForbidden();
    }

    /* ── 6 · Referral removal ───────────────────────────────────── */

    public function test_referral_ui_is_gone(): void
    {
        $user = $this->seedAndDemo();
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertDontSee('Invite friends');
        $this->assertFalse(method_exists(User::class, 'referralCode'));
    }
}
