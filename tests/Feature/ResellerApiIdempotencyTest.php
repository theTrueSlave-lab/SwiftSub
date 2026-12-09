<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * H2: the client Idempotency-Key is immutable (transactions.idempotency_key,
 * unique per user). A replay after fulfilment must return the original
 * transaction without a second debit; reusing the key with different
 * parameters must be a 409.
 */
class ResellerApiIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private string $apiKey;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        // Deterministic sandbox vendors (no random 1-in-12 failures).
        config(['vendor.sandbox_failures' => false]);

        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
        $this->user->forceFill(['tier_level' => 3, 'email_verified_at' => now()])->save();
        $this->user->wallet->forceFill(['main_balance' => '1000000.00'])->save();

        [, $plaintext] = ApiKey::issue($this->user, 'idempotency-test');
        $this->apiKey = $plaintext;

        $this->service = Service::active()
            ->where('category', 'data')
            ->whereHas('providerCodes')
            ->firstOrFail();
    }

    private function purchase(array $payload, string $key): TestResponse
    {
        return $this->postJson('/api/v1/purchase', $payload, [
            'Authorization' => 'Bearer '.$this->apiKey,
            'Idempotency-Key' => $key,
        ]);
    }

    public function test_replay_after_success_returns_the_original_without_double_debit(): void
    {
        $payload = ['service_id' => $this->service->id, 'phone' => '08031234567'];

        $first = $this->purchase($payload, 'idem-key-1')->assertOk();
        $reference = $first->json('transaction.reference');

        $this->assertNotNull($reference);
        $this->assertSame(
            Transaction::STATUS_SUCCESSFUL,
            Transaction::where('reference', $reference)->value('status'),
            'the sandbox vendor must succeed so the replay-after-success path is exercised',
        );
        $this->assertSame('idem-key-1', Transaction::where('reference', $reference)->value('idempotency_key'));

        $balanceAfterFirst = (float) $this->user->wallet->fresh()->main_balance;
        $this->assertSame(1, Transaction::where('user_id', $this->user->id)->count());

        $replay = $this->purchase($payload, 'idem-key-1')
            ->assertOk()
            ->assertHeader('X-Idempotent-Replayed', 'true');

        $this->assertSame($reference, $replay->json('transaction.reference'));
        $this->assertSame($balanceAfterFirst, (float) $this->user->wallet->fresh()->main_balance, 'replay must not debit again');
        $this->assertSame(1, Transaction::where('user_id', $this->user->id)->count());
    }

    public function test_reusing_the_key_with_different_parameters_is_a_409(): void
    {
        $this->purchase(['service_id' => $this->service->id, 'phone' => '08031234567'], 'idem-key-2')
            ->assertOk();

        $balance = (float) $this->user->wallet->fresh()->main_balance;

        $this->purchase(['service_id' => $this->service->id, 'phone' => '08099999999'], 'idem-key-2')
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'IDEMPOTENCY_KEY_REUSED');

        $this->assertSame($balance, (float) $this->user->wallet->fresh()->main_balance);
        $this->assertSame(1, Transaction::where('user_id', $this->user->id)->count());
    }
}
