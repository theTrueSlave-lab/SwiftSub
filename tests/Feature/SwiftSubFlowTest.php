<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VirtualAccount;
use App\Models\Wallet;
use App\Services\PaymentPointService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * End-to-end guarantees for the SwiftSub money pipeline:
 *  - PaymentPoint webhook: HMAC enforcement + idempotent credits
 *  - Two-phase purchases: debit → vendor → settle | auto-reverse
 *  - Transaction PIN middleware: verification + 3-attempt lockout
 */
class SwiftSubFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'vendor.sandbox'        => true,
            'paymentpoint.sandbox'  => true,
            // Pin the webhook secret so signature tests don't depend on the
            // local .env (which may have an empty PAYMENTPOINT_WEBHOOK_SECRET).
            'paymentpoint.webhook_secret' => 'whsec_test_5f3a91',
        ]);

        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        // Seeded demo account (wallet + PaymentPoint VA already provisioned).
        $this->user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
    }

    private function signedWebhook(array $payload, ?string $secret = null): array
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $sig  = hash_hmac('sha512', $body, $secret ?? config('paymentpoint.webhook_secret'));

        return [$body, "t=".now()->timestamp.",v1={$sig}"];
    }

    private function depositPayload(float $amount, string $reference, string $accountNumber): array
    {
        return [
            'event' => 'transfer.received',
            'data'  => [
                'reference'                => $reference,
                'amount'                   => $amount,
                'currency'                 => 'NGN',
                'destinationAccountNumber' => $accountNumber,
            ],
        ];
    }

    /* ── Webhook ─────────────────────────────────────────────── */

    public function test_webhook_rejects_invalid_signature(): void
    {
        [$body] = $this->signedWebhook($this->depositPayload(1000, 'PP-X-1', '0000000000'));

        $this->postJson('/webhook/paymentpoint', json_decode($body, true), [
            'PaymentPoint-Signature' => 'v1=deadbeef',
        ])->assertStatus(401);

        $this->postJson('/webhook/paymentpoint', json_decode($body, true))
            ->assertStatus(401);

        $this->assertEquals(0, (float) $this->user->wallet->fresh()->main_balance);
    }

    public function test_valid_webhook_credits_wallet_and_is_idempotent(): void
    {
        $account = VirtualAccount::where('user_id', $this->user->id)->first();
        [$body, $signature] = $this->signedWebhook($this->depositPayload(5000, 'PP-TRF-42', $account->account_number));

        // First delivery → credited.
        $this->postJson('/webhook/paymentpoint', json_decode($body, true), [
            'PaymentPoint-Signature' => $signature,
        ])->assertOk()->assertJson(['status' => 'success', 'message' => 'Webhook processed']);

        $this->assertEquals(5000.00, (float) $this->user->wallet->fresh()->main_balance);

        // Replay → acknowledged, never double-funded.
        $this->postJson('/webhook/paymentpoint', json_decode($body, true), [
            'PaymentPoint-Signature' => $signature,
        ])->assertOk();

        $this->assertEquals(5000.00, (float) $this->user->wallet->fresh()->main_balance);
        $this->assertDatabaseCount('ledger_entries', 1);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseHas('ledger_entries', [
            'description' => 'PaymentPoint Transfer - Ref: PP-TRF-42',
        ]);
    }

    /* ── Two-phase purchase ──────────────────────────────────── */

    public function test_purchase_debits_wallet_and_settles(): void
    {
        $this->user->wallet->forceFill(['main_balance' => 5000])->save();

        $this->actingAs($this->user)
            ->postJson('/services/airtime/purchase', [
                'network'          => 'MTN',
                'type'             => 'VTU',
                'amount'           => 200,
                'phone'            => '08031234567',
                'transaction_pin'  => '1234',
            ]);

        $tx = $this->user->transactions()->latest('id')->first();
        $this->assertNotNull($tx, 'purchase must always create a transaction');

        // Sandbox vendors fail 1-in-12 — both outcomes are valid:
        if ($tx->status === 'successful') {
            $this->assertEquals(4800.00, (float) $this->user->wallet->fresh()->main_balance);
        } else {
            $this->assertSame('refunded', $tx->status);           // distinct status now
            $this->assertTrue((bool) $tx->vendor_response_payload['auto_reversed']);
        }

        if ($tx->status !== 'successful') {
            // Auto-reversal restores funds in full — visible as REFUNDED.
            $this->assertSame('refunded', $tx->status);
            $this->assertEquals(5000.00, (float) $this->user->wallet->fresh()->main_balance);
        }

        // Debit + (credit reversal | nothing) + deposit-free ledger — always ≥1 entry.
        $this->assertGreaterThanOrEqual(1, $this->user->wallet->ledgerEntries()->count());
    }

    public function test_insufficient_funds_never_touches_wallet(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/services/airtime/purchase', [
                'network'          => 'GLO',
                'type'             => 'VTU',
                'amount'           => 1000,
                'phone'            => '08031234567',
                'transaction_pin'  => '1234',
            ])
            ->assertStatus(422);

        $this->assertEquals(0, (float) $this->user->wallet->fresh()->main_balance);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('ledger_entries', 0);
    }

    /* ── Transaction PIN protection ──────────────────────────── */

    public function test_wrong_pin_rejected_and_locks_after_three_attempts(): void
    {
        $this->user->wallet->forceFill(['main_balance' => 5000])->save();

        for ($i = 2; $i >= 1; $i--) {
            $this->actingAs($this->user)
                ->postJson('/services/airtime/purchase', [
                    'network' => 'MTN', 'type' => 'VTU', 'amount' => 100,
                    'phone' => '08031234567', 'transaction_pin' => '9999',
                ])->assertStatus(403)->assertJsonMissing(['message' => 'locked']);
        }

        // Third strike → locked for 15 minutes…
        $this->actingAs($this->user)
            ->postJson('/services/airtime/purchase', [
                'network' => 'MTN', 'type' => 'VTU', 'amount' => 100,
                'phone' => '08031234567', 'transaction_pin' => '9999',
            ])->assertStatus(423);

        // …even the CORRECT pin is blocked while locked.
        $this->actingAs($this->user)
            ->postJson('/services/airtime/purchase', [
                'network' => 'MTN', 'type' => 'VTU', 'amount' => 100,
                'phone' => '08031234567', 'transaction_pin' => '1234',
            ])->assertStatus(423);

        $this->assertEquals(5000.00, (float) $this->user->wallet->fresh()->main_balance);
    }
}
