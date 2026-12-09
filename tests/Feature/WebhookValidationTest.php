<?php

namespace Tests\Feature;

use App\Models\PaymentGateway;
use App\Models\PendingDeposit;
use App\Models\User;
use App\Models\VirtualAccount;
use App\Services\MonnifyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Deposit webhook hardening: explicit NGN currency, finite positive amounts,
 * PendingDeposit expected-amount matching, and card-checkout settlement by
 * reference even when no destination account number is present.
 */
class WebhookValidationTest extends TestCase
{
    use RefreshDatabase;

    private const MONNIFY_SECRET = 'mon_test_secret_validation';

    private const PP_SECRET = 'whsec_pp_validation_123';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        PaymentGateway::where('slug', 'monnify')->firstOrFail()
            ->forceFill(['is_active' => true, 'is_sandbox' => true, 'secret_key' => self::MONNIFY_SECRET])
            ->save();

        config(['paymentpoint.webhook_secret' => self::PP_SECRET]);

        $this->user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
    }

    private function monnifyHeaders(array $payload): array
    {
        return [
            'Content-Type' => 'application/json',
            'monnify-signature' => hash_hmac('sha512', json_encode($payload, JSON_THROW_ON_ERROR), self::MONNIFY_SECRET),
        ];
    }

    private function paymentPointHeaders(array $payload): array
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        return [
            'PaymentPoint-Signature' => 't='.now()->timestamp.',v1='.hash_hmac('sha512', $body, self::PP_SECRET),
        ];
    }

    /** @param array<string, mixed> $eventData */
    private function monnifyPayload(array $eventData): array
    {
        return ['eventType' => 'SUCCESSFUL_TRANSACTION', 'eventData' => $eventData];
    }

    private function pendingDeposit(string $gateway, string $reference, string $expected): PendingDeposit
    {
        return PendingDeposit::create([
            'user_id' => $this->user->id,
            'reference' => $reference,
            'gateway_slug' => $gateway,
            'expected_amount' => $expected,
            'status' => PendingDeposit::STATUS_PENDING,
            'expires_at' => now()->addMinutes(30),
        ]);
    }

    /* ── Monnify ─────────────────────────────────────────────────── */

    public function test_monnify_rejects_non_ngn_currency(): void
    {
        $va = app(MonnifyService::class)->ensureVirtualAccount($this->user);

        $payload = $this->monnifyPayload([
            'paymentReference' => 'MON-USD-1',
            'amountPaid' => 1000,
            'currency' => 'USD',
            'destinationAccountInformation' => ['accountNumber' => $va->account_number],
        ]);

        $this->postJson('/webhook/monnify', $payload, $this->monnifyHeaders($payload))
            ->assertStatus(422);

        $this->assertEquals(0, (float) $this->user->wallet->fresh()->main_balance);
    }

    public function test_monnify_rejects_pending_deposit_amount_mismatch(): void
    {
        $deposit = $this->pendingDeposit('monnify', 'MON-CARD-MISMATCH-1', '1000.00');

        $payload = $this->monnifyPayload([
            'paymentReference' => $deposit->reference,
            'amountPaid' => 400,
            'currency' => 'NGN',
        ]);

        $this->postJson('/webhook/monnify', $payload, $this->monnifyHeaders($payload))
            ->assertStatus(422);

        $this->assertSame('pending', $deposit->fresh()->status);
        $this->assertEquals(0, (float) $this->user->wallet->fresh()->main_balance);
    }

    /* ── PaymentPoint ───────────────────────────────────────────── */

    public function test_paymentpoint_rejects_non_ngn_currency(): void
    {
        $account = VirtualAccount::where('user_id', $this->user->id)
            ->where('provider', 'paymentpoint')
            ->firstOrFail();

        $payload = ['event' => 'transfer.received', 'data' => [
            'reference' => 'PP-USD-1',
            'amount' => 1000,
            'currency' => 'USD',
            'destinationAccountNumber' => $account->account_number,
        ]];

        $this->postJson('/webhook/paymentpoint', $payload, $this->paymentPointHeaders($payload))
            ->assertStatus(422);

        $this->assertEquals(0, (float) $this->user->wallet->fresh()->main_balance);
    }

    public function test_paymentpoint_settles_a_card_deposit_by_reference_without_destination_account(): void
    {
        $deposit = $this->pendingDeposit('paymentpoint', 'PP-CARD-OK-1', '1500.00');

        $payload = ['event' => 'transfer.received', 'data' => [
            'reference' => $deposit->reference,
            'amount' => 1500,
            'currency' => 'NGN',
            // deliberately NO destinationAccountNumber (card checkout webhook)
        ]];

        $this->postJson('/webhook/paymentpoint', $payload, $this->paymentPointHeaders($payload))
            ->assertOk();

        $this->assertEquals(1500, (float) $this->user->wallet->fresh()->main_balance);
        $this->assertSame('completed', $deposit->fresh()->status);
    }

    public function test_paymentpoint_rejects_pending_deposit_amount_mismatch(): void
    {
        $deposit = $this->pendingDeposit('paymentpoint', 'PP-CARD-MISMATCH-1', '1500.00');

        $payload = ['event' => 'transfer.received', 'data' => [
            'reference' => $deposit->reference,
            'amount' => 1000,
            'currency' => 'NGN',
        ]];

        $this->postJson('/webhook/paymentpoint', $payload, $this->paymentPointHeaders($payload))
            ->assertStatus(422);

        $this->assertSame('pending', $deposit->fresh()->status);
        $this->assertEquals(0, (float) $this->user->wallet->fresh()->main_balance);
    }
}
