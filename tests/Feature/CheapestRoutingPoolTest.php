<?php

namespace Tests\Feature;

use App\Models\ApiProvider;
use App\Models\ProviderServiceCode;
use App\Models\Service;
use App\Models\User;
use App\Services\VendorRouterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Cheapest-first provider POOL with automatic failover:
 *   • cheapest active provider serves the plan
 *   • a failing provider (timeout/decline/throw) falls through to the next
 *     cheapest automatically — wallet refunded only when the WHOLE pool fails
 *   • paused mappings (is_active=false) and offline providers never serve
 *   • sandbox providers never beat live ones
 *   • margin guard: unprofitable mappings stay out of the pool
 *   • the Maskawa + OpenDataSub price-list imports create costed mappings
 *   • the per-provider admin editor edits plan code / cost / sell / pause
 */
class CheapestRoutingPoolTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ApiProvider $alrahuz;

    private ApiProvider $maskawa;

    protected function setUp(): void
    {
        parent::setUp();

        config(['vendor.sandbox' => true]);

        // Balance capture must not fire extra probe requests in routing tests.
        $this->mock(\App\Services\ProviderLiveBalanceService::class, function ($mock): void {
            $mock->shouldIgnoreMissing();
            $mock->shouldReceive('extractBalance')->andReturn(100000.0);
            $mock->shouldReceive('storeBalance')->andReturn(100000.0);
            $mock->shouldReceive('extractActualCost')->andReturn(null);
        });

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@pool.ng', 'phone' => '08030000002',
            'password' => 'password123', 'transaction_pin' => '1234',
            'is_active' => true, 'email_verified_at' => now(),
        ]);
        // Privileged attributes are not mass-assignable.
        $this->admin->forceFill(['tier_level' => 3, 'is_admin' => true])->save();

        $this->alrahuz = ApiProvider::create([
            'name' => 'Alrahuz', 'slug' => 'alrahuz', 'driver' => 'alrahuz',
            'base_url' => 'https://alrahuzdata.com.ng/api', 'api_key' => 'tok-alr', 'secret_key' => '',
            'priority' => 50, 'is_active' => true, 'is_sandbox' => false,
            'meta' => ['network_ids' => ['MTN' => '1']],
        ]);

        $this->maskawa = ApiProvider::create([
            'name' => 'Maskawa', 'slug' => 'maskawa', 'driver' => 'maskawa',
            'base_url' => 'https://maskawasubapi.com/api', 'api_key' => 'tok-msk', 'secret_key' => '',
            'priority' => 45, 'is_active' => true, 'is_sandbox' => false,
            'meta' => ['network_ids' => ['MTN' => '1']],
        ]);
    }

    private function planWithPool(float $sell, array $pool): Service
    {
        $service = Service::create([
            'category' => 'data', 'network_or_provider' => 'MTN',
            'type_or_subcategory' => 'SME', 'name' => '1GB - 30 days',
            'plan_code' => 'x', 'face_value' => 1, 'face_value_unit' => 'GB',
            'cost_price' => 999, 'selling_price' => $sell, 'status' => 'active',
        ]);

        foreach ($pool as $provider => $cost) {
            ProviderServiceCode::create([
                'service_id' => $service->id,
                'api_provider_id' => $this->{$provider}->id,
                'provider_plan_code' => '7', 'vendor_cost' => $cost, 'is_active' => true,
            ]);
        }

        return $service;
    }

    private function execute(Service $service): array
    {
        $tx = \App\Models\Transaction::create([
            'user_id' => $this->admin->id, 'reference' => 'POOL-'.uniqid(),
            'service_type' => 'data', 'amount' => (float) $service->selling_price,
            'total_debited' => (float) $service->selling_price, 'status' => 'pending',
        ]);

        return app(VendorRouterService::class)->execute($tx, $service, [
            'service' => 'data', 'provider' => 'MTN',
            'recipient' => ['network' => 'MTN', 'phone' => '08031234567'],
        ]);
    }

    /* ── Pool ordering + failover ─────────────────────────────────── */

    public function test_cheapest_provider_serves_the_plan(): void
    {
        Http::fake(function ($request) {
            $url = (string) $request->url();

            return str_contains($url, 'maskawasubapi.com')
                ? Http::response(['status' => 'success'], 200)   // cheaper — must win
                : Http::response(['status' => 'success'], 200);
        });

        $service = $this->planWithPool(600, ['alrahuz' => 550.0, 'maskawa' => 480.0]);

        $result = $this->execute($service);

        $this->assertTrue($result['successful']);
        $this->assertSame('maskawa', $result['payload']['routing']['provider']);
        $this->assertSame(480.0, $result['payload']['routing']['vendor_cost']);
        Http::assertSentCount(1); // no wasted calls
    }

    public function test_failover_to_next_cheapest_when_provider_is_down(): void
    {
        // Cheapest provider declines; pricier one succeeds.
        Http::fake(function ($request) {
            return str_contains((string) $request->url(), 'maskawasubapi.com')
                ? Http::response(['status' => 'failed', 'message' => 'insufficient wallet'], 200)
                : Http::response(['status' => 'success'], 200);
        });

        $service = $this->planWithPool(600, ['alrahuz' => 550.0, 'maskawa' => 480.0]);

        $result = $this->execute($service);

        $this->assertTrue($result['successful']);
        $this->assertSame('alrahuz', $result['payload']['routing']['provider']);
        $this->assertSame('maskawa', $result['payload']['routing']['failed_over_from'][0]['provider']);
        Http::assertSentCount(2); // tried maskawa first, then alrahuz
    }

    public function test_timeout_on_cheapest_is_indeterminate_and_never_fails_over(): void
    {
        // A timeout MAY have reached the vendor: retrying elsewhere could
        // double-fulfil, so routing must stop and reconcile instead.
        Http::fake(function ($request) {
            return str_contains((string) $request->url(), 'maskawasubapi.com')
                ? throw new \Exception('cURL error 28: connection timed out')
                : Http::response(['status' => 'success'], 200);
        });

        $service = $this->planWithPool(600, ['alrahuz' => 550.0, 'maskawa' => 480.0]);

        $result = $this->execute($service);

        $this->assertFalse($result['successful']);
        $this->assertSame(VendorRouterService::OUTCOME_UNKNOWN, $result['outcome']);
        $this->assertSame('maskawa', $result['payload']['routing']['provider']);
        $this->assertStringStartsWith('POOL-', (string) $result['payload']['request_id']);
        // The throwing request is not recorded by Http::fake, so assert that
        // the second vendor was never called instead of counting requests.
        Http::assertNotSent(fn ($request) => str_contains((string) $request->url(), 'alrahuzdata.com.ng'));
    }

    public function test_whole_pool_failing_returns_unsuccessful_with_attempts(): void
    {
        // A DEFINITE decline (HTTP 200 + explicit failed status) still fails
        // over across the whole pool.
        Http::fake(fn () => Http::response(['status' => 'failed', 'message' => 'declined'], 200));

        $service = $this->planWithPool(600, ['alrahuz' => 550.0, 'maskawa' => 480.0]);

        $result = $this->execute($service);

        $this->assertFalse($result['successful']);
        $this->assertSame(VendorRouterService::OUTCOME_FAILED, $result['outcome']);
        $this->assertCount(2, $result['payload']['attempts']);
    }

    public function test_paused_mapping_never_serves(): void
    {
        Http::fake(fn () => Http::response(['status' => 'success'], 200));

        $service = $this->planWithPool(600, ['alrahuz' => 550.0, 'maskawa' => 480.0]);
        ProviderServiceCode::where('api_provider_id', $this->maskawa->id)
            ->where('service_id', $service->id)->update(['is_active' => false]);

        $result = $this->execute($service);

        $this->assertTrue($result['successful']);
        $this->assertSame('alrahuz', $result['payload']['routing']['provider']);
        Http::assertSentCount(1);
    }

    public function test_sandbox_provider_never_beats_a_live_one(): void
    {
        $this->maskawa->update(['is_sandbox' => true, 'api_key' => '']);

        Http::fake(fn () => Http::response(['status' => 'success'], 200));

        $service = $this->planWithPool(600, ['alrahuz' => 550.0, 'maskawa' => 480.0]);

        $result = $this->execute($service);

        $this->assertTrue($result['successful']);
        $this->assertSame('alrahuz', $result['payload']['routing']['provider']);
        Http::assertSentCount(1); // sandbox simulated nothing — live took it
    }

    public function test_no_active_mapping_throws_for_auto_refund(): void
    {
        $this->expectException(\App\Exceptions\VendorGatewayException::class);

        $service = $this->planWithPool(600, ['alrahuz' => 550.0]);
        ProviderServiceCode::where('service_id', $service->id)->update(['is_active' => false]);

        $this->execute($service);
    }

    /* ── Margin guard (pool activation) ───────────────────────────── */

    public function test_margin_guard_parks_unprofitable_mappings(): void
    {
        $service = $this->planWithPool(500, ['alrahuz' => 550.0, 'maskawa' => 480.0]);

        $switched = app(\App\Console\Commands\ImportBilaldasubPriceList::class)
            ->applyCheapestProviderRouting('data');

        $this->assertGreaterThan(0, $switched);

        $alrahuzMap = ProviderServiceCode::where('service_id', $service->id)
            ->where('api_provider_id', $this->alrahuz->id)->first();
        $maskawaMap = ProviderServiceCode::where('service_id', $service->id)
            ->where('api_provider_id', $this->maskawa->id)->first();

        $this->assertFalse((bool) $alrahuzMap->is_active, 'cost 550 > sell 500 → parked');
        $this->assertTrue((bool) $maskawaMap->is_active, 'cost 480 < sell 500 → in pool');
        $this->assertSame(480.0, (float) $service->fresh()->cost_price, 'catalogue cost = cheapest active');
    }

    /* ── Price-list imports ───────────────────────────────────────── */

    public function test_maskawa_import_creates_costed_pool_mappings(): void
    {
        config(['vendor.airtime.min' => 50, 'vendor.airtime.max' => 5000]);
        $this->maskawa->update(['api_key' => '']); // no token yet → sandbox until one is pasted

        $this->artisan('maskawa:import-pricelist')->assertSuccessful();

        $provider = ApiProvider::where('slug', 'maskawa')->firstOrFail();
        $this->assertSame('maskawa', $provider->driver);
        $this->assertTrue($provider->is_sandbox, 'no token yet → sandbox until one is pasted');

        $count = ProviderServiceCode::where('api_provider_id', $provider->id)
            ->whereNotNull('vendor_cost')->count();
        $this->assertSame(156, $count, 'every parsed Maskawa plan carries a vendor cost');

        // A real plan from the PDF: MTN SME 1GB 7 days costs ₦775 via Maskawa.
        $svc = Service::where('category', 'data')->where('network_or_provider', 'MTN')
            ->where('type_or_subcategory', 'SME')->where('name', '1GB - 7 days')->first();
        $this->assertNotNull($svc, 'MTN SME 1GB/7d imported');
        $this->assertSame(775.0, (float) $svc->providerCodes()->where('api_provider_id', $provider->id)->first()->vendor_cost);
    }

    public function test_opendatasub_import_keeps_its_own_token_and_pools(): void
    {
        // Credentials belong ONLY on the OpenDataSub provider row (never
        // copied from Alrahuz metadata).
        ApiProvider::create([
            'name' => 'OpenDataSub', 'slug' => 'opendatasub', 'driver' => ApiProvider::DRIVER_OPENDATASUB,
            'base_url' => 'https://opendatasub.com/api', 'api_key' => 'tok-epin-123', 'secret_key' => '',
            'priority' => 40, 'is_active' => true, 'is_sandbox' => true,
        ]);

        $this->artisan('opendatasub:import-pricelist')->assertSuccessful();

        $provider = ApiProvider::where('slug', 'opendatasub')->firstOrFail();
        $this->assertSame('opendatasub', $provider->driver);
        $this->assertFalse($provider->is_sandbox, 'token present → LIVE');
        $this->assertSame('tok-epin-123', $provider->api_key);

        $this->assertSame(166, ProviderServiceCode::where('api_provider_id', $provider->id)
            ->whereNotNull('vendor_cost')->count());
    }

    public function test_imports_pool_the_same_plan_across_providers(): void
    {
        // MTN CORPORATE GIFTING 1GB/30d is in BOTH lists (Maskawa ₦285,
        // OpenDataSub ₦700) → ONE service, TWO mappings, cheapest wins.
        $this->artisan('maskawa:import-pricelist')->assertSuccessful();
        $this->artisan('opendatasub:import-pricelist')->assertSuccessful();

        $svc = Service::where('category', 'data')->where('network_or_provider', 'MTN')
            ->where('type_or_subcategory', 'CORPORATE GIFTING')->where('name', '1GB - 30 days')->firstOrFail();

        $mappings = $svc->providerCodes()->whereNotNull('vendor_cost')->get();
        $this->assertSame(2, $mappings->count(), 'plan mapped by both providers');
        $this->assertSame(285.0, (float) $mappings->min('vendor_cost'), 'Maskawa is the cheaper source');
        $this->assertSame(
            (float) $mappings->min('vendor_cost'),
            (float) $svc->cost_price,
            'catalogue cost = cheapest of the pool'
        );
    }

    /* ── Per-provider admin editor ────────────────────────────────── */

    public function test_admin_edits_cost_sell_and_pauses_a_plan(): void
    {
        $service = $this->planWithPool(600, ['alrahuz' => 550.0]);
        $mapping = ProviderServiceCode::where('service_id', $service->id)->first();

        $this->actingAs($this->admin)->post(route('admin.providers.mappings.update', $this->alrahuz), [
            'codes'   => [$mapping->id => '7'],
            'costs'   => [$mapping->id => '520.50'],
            'sells'   => [$mapping->id => '650'],
            'paused'  => [$mapping->id => '1'],
        ])->assertRedirect();

        $mapping->refresh();
        $this->assertSame(520.5, (float) $mapping->vendor_cost);
        $this->assertFalse((bool) $mapping->is_active, 'paused for this provider');
        $this->assertSame(650.0, (float) $service->fresh()->selling_price, 'sell price edited');
    }

    public function test_admin_margin_warning_on_sell_below_cost(): void
    {
        $service = $this->planWithPool(600, ['alrahuz' => 550.0]);
        $mapping = ProviderServiceCode::where('service_id', $service->id)->first();

        $response = $this->actingAs($this->admin)->post(route('admin.providers.mappings.update', $this->alrahuz), [
            'codes'  => [$mapping->id => '7'],
            'sells'  => [$mapping->id => '100'],
        ])->assertRedirect();

        $response->assertSessionHas('admin.success', fn ($msg) => str_contains($msg, 'MARGIN'));
    }
}
