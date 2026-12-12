<?php

namespace Tests\Feature;

use App\Models\PendingDeposit;
use App\Models\User;
use App\Models\VirtualAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PaymentPoint deposit webhook hardening: explicit NGN currency, finite
 * positive amounts, PendingDeposit expected-amount matching, card settlement
 * by reference, and HMAC signature verification against the API secret_key
 * or the dedicated webhook secret (SHA256 and SHA512).
 */
class WebhookValidationTest extends TestCase
{
    use RefreshDatabase;

    private const PP_WEBHOOK_SECRET = 'whsec_pp_validation_123';

    private const PP_SECRET_KEY = 'sk_pp_validation_456';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        config([
            'paymentpoint.webhook_secret' => self::PP_WEBHOOK_SECRET,
            'paymentpoint.secret_key'     => self::PP_SECRET_KEY,
        ]);

        $this->user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
    }

    private function paymentPointHeaders(array $payload, string $secret = self::PP_WEBHOOK_SECRET, string $algo = 'sha512'): array
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        return [
            'PaymentPoint-Signature' => 't='.now()->timestamp.',v1='.hash_hmac($algo, $body, $secret),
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

    public function test_paymentpoint_accepts_sha256_and_sha512_signed_with_secret_key_or_webhook_secret(): void
    {
        $cases = [
            'sha256 with secret_key'    => ['sha256', self::PP_SECRET_KEY],
            'sha512 with secret_key'    => ['sha512', self::PP_SECRET_KEY],
            'sha256 with webhook_secret' => ['sha256', self::PP_WEBHOOK_SECRET],
            'sha512 with webhook_secret' => ['sha512', self::PP_WEBHOOK_SECRET],
        ];

        $baseline = (float) $this->user->wallet->fresh()->main_balance;
        $credited = 0.0;
        $index = 0;

        foreach ($cases as $label => [$algo, $secret]) {
            $deposit = $this->pendingDeposit('PP-VALID-'.$index, '100.00');
            $index++;

            $payload = ['event' => 'transfer.received', 'data' => [
                'reference' => $deposit->reference,
                'amount' => 100,
                'currency' => 'NGN',
            ]];

            $this->postJson('/webhook/paymentpoint', $payload, $this->paymentPointHeaders($payload, $secret, $algo))
                ->assertOk();

            $credited += 100;

            $this->assertEquals(
                $baseline + $credited,
                (float) $this->user->wallet->fresh()->main_balance,
                "A valid {$label} signature must credit the wallet.",
            );
            $this->assertSame('completed', $deposit->fresh()->status);
        }
    }

    public function test_paymentpoint_rejects_missing_forged_and_placeholder_secret_signatures(): void
    {
        $deposit = $this->pendingDeposit('PP-BAD-1', '250.00');

        $payload = ['event' => 'transfer.received', 'data' => [
            'reference' => $deposit->reference,
            'amount' => 250,
            'currency' => 'NGN',
        ]];

        // Missing signature header.
        $this->postJson('/webhook/paymentpoint', $payload)->assertStatus(401);

        // Forged signature (unknown secret).
        $this->postJson('/webhook/paymentpoint', $payload, $this->paymentPointHeaders($payload, 'not-the-configured-secret'))
            ->assertStatus(401);

        // Placeholder secrets must never verify even when configured.
        config([
            'paymentpoint.secret_key'     => 'generate-32-plus-random-bytes',
            'paymentpoint.webhook_secret' => 'generate-32-plus-random-bytes',
        ]);
        $this->postJson('/webhook/paymentpoint', $payload, $this->paymentPointHeaders($payload, 'generate-32-plus-random-bytes'))
            ->assertStatus(401);

        $this->assertSame('pending', $deposit->fresh()->status);
        $this->assertEquals(0, (float) $this->user->wallet->fresh()->main_balance);
    }
}
