<?php

namespace Tests\Feature;

use App\Models\PendingDeposit;
use App\Models\User;
use App\Models\VirtualAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PaymentPoint deposit webhook hardening: explicit NGN currency, finite
 * positive amounts, PendingDeposit expected-amount matching, and card
 * settlement by reference even when no destination account is present.
 */
class WebhookValidationTest extends TestCase
{
    use RefreshDatabase;

    private const PP_SECRET = 'whsec_pp_validation_123';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        config(['paymentpoint.webhook_secret' => self::PP_SECRET]);

        $this->user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
    }

    private function paymentPointHeaders(array $payload): array
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        return [
            'PaymentPoint-Signature' => 't='.now()->timestamp.',v1='.hash_hmac('sha512', $body, self::PP_SECRET),
        ];
    }

    private function pendingDeposit(string $reference, string $expected): PendingDeposit
    {
        return PendingDeposit::create([
            'user_id' => $this->user->id,
            'reference' => $reference,
            'gateway_slug' => 'paymentpoint',
            'expected_amount' => $expected,
            'status' => PendingDeposit::STATUS_PENDING,
            'expires_at' => now()->addMinutes(30),
        ]);
    }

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
        $deposit = $this->pendingDeposit('PP-CARD-OK-1', '1500.00');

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
        $deposit = $this->pendingDeposit('PP-CARD-MISMATCH-1', '1500.00');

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
