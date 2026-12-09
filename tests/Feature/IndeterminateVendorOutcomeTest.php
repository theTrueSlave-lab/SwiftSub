<?php

namespace Tests\Feature;

use App\Models\ApiProvider;
use App\Models\LedgerEntry;
use App\Models\ProviderServiceCode;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * H1: an ambiguous vendor answer (5xx / timeout / malformed 2xx) is
 * INDETERMINATE. It must never trigger a second vendor attempt nor an
 * automatic refund: the debit stays, the transaction becomes `processing`,
 * and the request id is persisted for reconciliation.
 */
class IndeterminateVendorOutcomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_5xx_from_primary_vendor_keeps_debit_marks_processing_and_never_fails_over(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->wallet->forceFill(['main_balance' => '10000.00'])->save();

        $service = Service::create([
            'category' => 'data', 'network_or_provider' => 'MTN',
            'type_or_subcategory' => 'SME', 'name' => '1GB - 30 days (indeterminate)',
            'plan_code' => 'IND-1', 'face_value' => 1, 'face_value_unit' => 'GB',
            'cost_price' => 300, 'selling_price' => 500, 'status' => 'active',
        ]);

        $providerA = $this->provider('vendor-a', 'https://vendor-a.test', 10);
        $providerB = $this->provider('vendor-b', 'https://vendor-b.test', 5);

        ProviderServiceCode::create([
            'service_id' => $service->id, 'api_provider_id' => $providerA->id,
            'provider_plan_code' => 'A-1', 'vendor_cost' => 100, 'is_active' => true,
        ]);
        ProviderServiceCode::create([
            'service_id' => $service->id, 'api_provider_id' => $providerB->id,
            'provider_plan_code' => 'B-1', 'vendor_cost' => 200, 'is_active' => true,
        ]);

        Http::fake(function (ClientRequest $request) {
            if (str_contains($request->url(), 'vendor-a.test')) {
                return Http::response(['message' => 'upstream exploded'], 500);
            }

            return Http::response(['status' => 'success', 'message' => 'delivered'], 200);
        });

        $this->actingAs($user)->post('/services/data/purchase', [
            'network' => 'MTN',
            'category' => 'SME',
            'plan_id' => $service->id,
            'phone' => '08031234567',
            'transaction_pin' => '1234',
        ])->assertRedirect();

        $tx = Transaction::where('user_id', $user->id)->latest('id')->firstOrFail();

        $this->assertSame(Transaction::STATUS_PROCESSING, $tx->status);
        $this->assertSame('9500.00', $user->wallet->fresh()->main_balance, 'debit is kept: no auto-refund on unknown');

        $this->assertSame(
            0,
            LedgerEntry::where('transaction_id', $tx->id)->where('type', LedgerEntry::TYPE_CREDIT)->count(),
            'no refund ledger entry may be written for an indeterminate outcome',
        );

        $this->assertSame('vendor-a', $tx->vendor_response_payload['reconciliation']['provider'] ?? null);
        $this->assertNotEmpty($tx->vendor_response_payload['reconciliation']['request_id'] ?? null);

        Http::assertSentCount(1);
        Http::assertNotSent(fn (ClientRequest $request) => str_contains($request->url(), 'vendor-b.test'));
    }

    private function provider(string $slug, string $baseUrl, int $priority): ApiProvider
    {
        return ApiProvider::create([
            'name' => strtoupper($slug),
            'slug' => $slug,
            'driver' => 'generic',
            'base_url' => $baseUrl,
            'api_key' => 'key-'.$slug,
            'secret_key' => 'secret-'.$slug,
            'priority' => $priority,
            'is_active' => true,
            'is_sandbox' => false,
        ]);
    }
}
