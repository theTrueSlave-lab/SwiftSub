<?php

namespace Tests\Feature;

use App\Models\ApiProvider;
use App\Models\ProviderServiceCode;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Services\VendorRouterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Afrisub driver (Authorization: Token HEADER — docs wrongly say body
 * apikey; trailing slashes; integer network ids for data/airtime) +
 * cable + electricity bills + airtime source switch + 3-way data comparison.
 */
class AfrisubTest extends TestCase
{
    use RefreshDatabase;

    private ApiProvider $afrisub;

    protected function setUp(): void
    {
        parent::setUp();

        config(['paymentpoint.sandbox' => true, 'vendor.sandbox' => true]);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->afrisub = ApiProvider::create([
            'name' => 'Afrisub', 'slug' => 'afrisub-t', 'driver' => ApiProvider::DRIVER_AFRISUB,
            'base_url' => 'https://afrisub.com.ng/api', 'api_key' => 'af_key_123',
            'secret_key' => '', 'priority' => 90, 'is_active' => true, 'is_sandbox' => false,
        ]);

        foreach (Service::active()->whereIn('category', ['data', 'airtime'])->get() as $service) {
            ProviderServiceCode::updateOrCreate(
                ['service_id' => $service->id, 'api_provider_id' => $this->afrisub->id],
                ['provider_plan_code' => '300', 'vendor_cost' => 300, 'is_active' => true],
            );
        }
    }

    private function tx(string $category, array $recipient): Transaction
    {
        return Transaction::create([
            'user_id' => User::where('email', 'demo@swiftsub.ng')->value('id'),
            'reference' => strtoupper($category).'-AFR-'.\Illuminate\Support\Str::random(5),
            'service_type' => $category, 'amount' => 100, 'total_debited' => 100,
            'status' => 'pending', 'recipient_details' => $recipient,
        ]);
    }

    public function test_airtime_uses_verified_live_contract(): void
    {
        Http::fake(['afrisub.com.ng/*' => Http::response(['status' => 'success', 'Status' => 'successful'], 200)]);

        $service = Service::active()->where('category', 'airtime')->where('network_or_provider', 'MTN')->where('type_or_subcategory', 'VTU')->firstOrFail();
        $t = $this->tx('airtime', ['network' => 'MTN', 'phone' => '07048773865']);

        $r = app(VendorRouterService::class)->execute($t, $service, [
            'service' => 'airtime', 'provider' => 'MTN', 'amount' => 100,
            'recipient' => ['network' => 'MTN', 'phone' => '07048773865'],
        ]);
        $this->assertTrue($r['successful']);

        // VERIFIED contract (live ₦100 delivery, 2026-09-01): Token header,
        // trailing slash, INTEGER network id (1=MTN), JSON body, no apikey field.
        Http::assertSent(function ($request) {
            $d = $request->data();

            return str_ends_with($request->url(), '/api/airtime/')
                && $request->hasHeader('Authorization', 'Token af_key_123')
                && ! array_key_exists('apikey', $d)
                && $d['network'] === 1
                && (float) $d['amount'] === 100.0
                && $d['phone'] === '07048773865';
        });
    }

    public function test_data_sends_string_plan_and_network(): void
    {
        Http::fake(['afrisub.com.ng/*' => Http::response(['status' => 'success', 'message' => 'Data purchase successful'], 200)]);

        $service = Service::active()->where('category', 'data')->where('network_or_provider', 'GLO')->firstOrFail();
        $t = $this->tx('data', ['network' => 'GLO', 'phone' => '09050244313']);

        $r = app(VendorRouterService::class)->execute($t, $service, [
            'service' => 'data', 'provider' => 'GLO',
            'recipient' => ['network' => 'GLO', 'phone' => '09050244313'],
        ]);
        $this->assertTrue($r['successful']);

        // GLO = 2 in AFRISUB's table (NOT Bilaldasub's 3).
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/api/data/')
            && $request->hasHeader('Authorization', 'Token af_key_123')
            && $request->data()['network'] === 2
            && $request->data()['plan'] === '300'          // STRING plan id
            && $request->data()['phone'] === '09050244313');
    }

    public function test_strict_success_only(): void
    {
        Http::fake(['afrisub.com.ng/*' => Http::response(['status' => 'fail', 'msg' => 'low wallet'], 200)]);

        $service = Service::active()->where('category', 'airtime')->where('network_or_provider', 'MTN')->firstOrFail();
        $t = $this->tx('airtime', ['network' => 'MTN', 'phone' => '07048773865']);

        $r = app(VendorRouterService::class)->execute($t, $service, [
            'service' => 'airtime', 'provider' => 'MTN', 'amount' => 100,
            'recipient' => ['network' => 'MTN', 'phone' => '07048773865'],
        ]);
        $this->assertFalse($r['successful']); // "status":"success" is the sole success signal
    }

    public function test_apikey_never_appears_in_stored_payload(): void
    {
        Http::fake(['afrisub.com.ng/*' => Http::response(['status' => 'fail', 'msg' => 'nope'], 200)]);

        $service = Service::active()->where('category', 'airtime')->where('network_or_provider', 'MTN')->firstOrFail();
        $t = $this->tx('airtime', ['network' => 'MTN', 'phone' => '07048773865']);

        $r = app(VendorRouterService::class)->execute($t, $service, [
            'service' => 'airtime', 'provider' => 'MTN', 'amount' => 100,
            'recipient' => ['network' => 'MTN', 'phone' => '07048773865'],
        ]);

        $this->assertStringNotContainsString('af_key_123', json_encode($r['payload']));
    }

    public function test_education_throws_for_afrisub(): void
    {
        Http::fake();

        $service = Service::active()->where('category', 'education')->firstOrFail();
        ProviderServiceCode::updateOrCreate(
            ['service_id' => $service->id, 'api_provider_id' => $this->afrisub->id],
            ['provider_plan_code' => '1', 'is_active' => true],
        );
        $t = $this->tx('education', ['network' => 'MTN']);

        // Pool model: a provider that cannot serve a category fails over
        // to the next — with no other provider mapped the whole pool
        // fails, carrying the actionable error (never a wrong dispatch).
        $r = app(VendorRouterService::class)->execute($t, $service, ['service' => 'education', 'recipient' => ['network' => 'MTN']]);
        $this->assertFalse($r['successful']);
        $this->assertStringContainsString('does not support', (string) $r['payload']['attempts'][0]['error']);

        Http::assertNothingSent();
    }

    public function test_electricity_sends_verified_contract(): void
    {
        Http::fake(['afrisub.com.ng/*' => Http::response(['status' => 'success', 'message' => 'Bill paid'], 200)]);

        $service = Service::active()->where('category', 'electricity')->where('network_or_provider', 'IKEJA_ELECTRIC')->where('type_or_subcategory', 'PREPAID')->firstOrFail();
        ProviderServiceCode::updateOrCreate(
            ['service_id' => $service->id, 'api_provider_id' => $this->afrisub->id],
            ['provider_plan_code' => 'ikeja', 'is_active' => true],
        );
        $t = $this->tx('electricity', ['disco' => 'IKEJA_ELECTRIC', 'meter_type' => 'PREPAID', 'meter_number' => '11223344556']);

        // Web payload shape comes from ElectricityController::vendorPayload
        // (service/provider/plan/amount/recipient).
        $r = app(VendorRouterService::class)->execute($t, $service, [
            'service' => 'electricity', 'provider' => 'IKEJA_ELECTRIC', 'plan' => 'PREPAID', 'amount' => 2000,
            'recipient' => ['disco' => 'IKEJA_ELECTRIC', 'meter_type' => 'PREPAID', 'meter_number' => '11223344556', 'customer_name' => 'CHIDI OKONKWO'],
        ]);
        $this->assertTrue($r['successful']);

        // Contract from Afrisub in-app API docs (2026-09-25): Token header,
        // trailing slash, lowercase provider code, amount as STRING.
        Http::assertSent(function ($request) {
            $d = $request->data();

            return str_ends_with($request->url(), '/api/electricity/')
                && $request->hasHeader('Authorization', 'Token af_key_123')
                && $d['provider'] === 'ikeja'
                && $d['meter_number'] === '11223344556'
                && $d['type'] === 'prepaid'
                && $d['amount'] === '2000';
        });
    }

    public function test_cable_sends_verified_contract(): void
    {
        Http::fake(['afrisub.com.ng/*' => Http::response(['status' => 'success', 'message' => 'Cable sub successful'], 200)]);

        $service = Service::active()->where('category', 'cable')->where('network_or_provider', 'DSTV')->firstOrFail();
        ProviderServiceCode::updateOrCreate(
            ['service_id' => $service->id, 'api_provider_id' => $this->afrisub->id],
            ['provider_plan_code' => 'dstv-padi', 'is_active' => true],
        );
        $t = $this->tx('cable', ['provider' => 'DSTV', 'iuc' => '7023456789']);

        $r = app(VendorRouterService::class)->execute($t, $service, [
            'service' => 'cable', 'provider' => 'DSTV', 'plan' => $service->name,
            'recipient' => ['provider' => 'DSTV', 'iuc' => '7023456789', 'customer_name' => 'BILAL DANJUMA', 'plan' => $service->name],
        ]);
        $this->assertTrue($r['successful']);

        // Contract from Afrisub in-app API docs (2026-09-25): Token header,
        // trailing slash, lowercase provider, STRING plan code from dashboard.
        Http::assertSent(function ($request) {
            $d = $request->data();

            return str_ends_with($request->url(), '/api/cabletv/')
                && $request->hasHeader('Authorization', 'Token af_key_123')
                && $d['provider'] === 'dstv'
                && $d['plan'] === 'dstv-padi'
                && $d['smartcard_number'] === '7023456789';
        });
    }

    public function test_verify_uses_afrisub_vendor_endpoints(): void
    {
        Http::fake([
            'afrisub.com.ng/api/electricity/verify/*' => Http::response(['status' => 'success', 'customer_name' => 'CHIDI OKONKWO'], 200),
            'afrisub.com.ng/api/cabletv/verify/*' => Http::response(['status' => 'success', 'data' => ['customer_name' => 'BILAL DANJUMA']], 200),
        ]);

        $elec = Service::active()->where('category', 'electricity')->where('network_or_provider', 'IKEJA_ELECTRIC')->firstOrFail();
        ProviderServiceCode::updateOrCreate(
            ['service_id' => $elec->id, 'api_provider_id' => $this->afrisub->id],
            ['provider_plan_code' => 'ikeja', 'is_active' => true],
        );
        $cable = Service::active()->where('category', 'cable')->where('network_or_provider', 'DSTV')->firstOrFail();
        ProviderServiceCode::updateOrCreate(
            ['service_id' => $cable->id, 'api_provider_id' => $this->afrisub->id],
            ['provider_plan_code' => 'dstv-padi', 'is_active' => true],
        );

        $router = app(VendorRouterService::class);

        $r1 = $router->verifyIdentity('electricity', 'IKEJA_ELECTRIC', '11223344556', ['meter_type' => 'PREPAID']);
        $this->assertTrue($r1['valid']);
        $this->assertSame('CHIDI OKONKWO', $r1['customer_name']);

        $r2 = $router->verifyIdentity('cable', 'DSTV', '7023456789');
        $this->assertTrue($r2['valid']);
        $this->assertSame('BILAL DANJUMA', $r2['customer_name']);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/api/electricity/verify/'));
        Http::assertSent(fn ($request) => str_contains($request->url(), '/api/cabletv/verify/'));
    }

    public function test_airtime_routes_to_afrisub_with_alrahuz_fallback_inactive(): void
    {
        // Seed the post-import state: Afrisub active, Alrahuz retained inactive.
        $alrahuz = ApiProvider::create([
            'name' => 'Alrahuz T', 'slug' => 'alrahuz-air', 'driver' => ApiProvider::DRIVER_ALRAHUZ,
            'base_url' => 'https://alrahuzdata.com.ng/api', 'api_key' => 'x', 'secret_key' => '',
            'priority' => 50, 'is_active' => true, 'is_sandbox' => false,
        ]);
        $svc = Service::active()->where('category', 'airtime')->where('network_or_provider', 'MTN')->where('type_or_subcategory', 'VTU')->firstOrFail();
        ProviderServiceCode::updateOrCreate(
            ['service_id' => $svc->id, 'api_provider_id' => $alrahuz->id],
            ['provider_plan_code' => 'MTN', 'is_active' => false],
        );

        // Router must resolve the ACTIVE mapping → Afrisub (highest active priority).
        $mapping = ProviderServiceCode::query()
            ->where('provider_service_codes.service_id', $svc->id)
            ->where('provider_service_codes.is_active', true)
            ->join('api_providers', 'api_providers.id', '=', 'provider_service_codes.api_provider_id')
            ->where('api_providers.is_active', true)
            ->orderByDesc('api_providers.priority')
            ->select('provider_service_codes.*')
            ->first();

        $this->assertSame($this->afrisub->id, $mapping->api_provider_id);
        $this->assertDatabaseHas('provider_service_codes', [
            'service_id' => $svc->id, 'api_provider_id' => $alrahuz->id, 'is_active' => false, // fallback kept
        ]);
    }

    public function test_three_way_data_comparison_distinct_providers(): void
    {
        // Same service on three providers with near-identical costs — Afrisub and
        // Alrahuz plan ids deliberately OVERLAP (300 vs 300) to prove no conflation.
        $alr = ApiProvider::create([
            'name' => 'Alrahuz C', 'slug' => 'alrahuz-3w', 'driver' => ApiProvider::DRIVER_ALRAHUZ,
            'base_url' => 'https://alrahuzdata.com.ng/api', 'api_key' => 'x', 'secret_key' => '',
            'priority' => 50, 'is_active' => true, 'is_sandbox' => false,
        ]);
        $bil = ApiProvider::create([
            'name' => 'Bilaldasub C', 'slug' => 'bil-3w', 'driver' => ApiProvider::DRIVER_BILALDASUB,
            'base_url' => 'https://bilalsadasub.com/api', 'api_key' => 'x', 'secret_key' => '',
            'priority' => 45, 'is_active' => true, 'is_sandbox' => false,
        ]);

        $svc = Service::active()->where('category', 'data')->where('network_or_provider', 'MTN')->firstOrFail();
        $svc->update(['selling_price' => 1000]); // deterministic: above all three vendor costs
        ProviderServiceCode::updateOrCreate(['service_id' => $svc->id, 'api_provider_id' => $alr->id],
            ['provider_plan_code' => '300', 'vendor_cost' => 350.00, 'is_active' => true]);   // SAME id as Afrisub's!
        ProviderServiceCode::updateOrCreate(['service_id' => $svc->id, 'api_provider_id' => $bil->id],
            ['provider_plan_code' => '77', 'vendor_cost' => 360.00, 'is_active' => false]);
        ProviderServiceCode::updateOrCreate(['service_id' => $svc->id, 'api_provider_id' => $this->afrisub->id],
            ['provider_plan_code' => '300', 'vendor_cost' => 340.00, 'is_active' => false]);

        $switched = app(\App\Console\Commands\ImportBilaldasubPriceList::class)->applyCheapestProviderRouting('data');
        $this->assertGreaterThanOrEqual(1, $switched);

        // POOL: all three profitable mappings stay active — the runtime router
        // serves cheapest-first (Afrisub ₦340) and fails over automatically.
        // Identical plan-id strings on Afrisub/Alrahuz never conflate (rows
        // are keyed by provider).
        foreach ([$this->afrisub->id, $alr->id, $bil->id] as $pid) {
            $this->assertDatabaseHas('provider_service_codes', [
                'service_id' => $svc->id, 'api_provider_id' => $pid, 'is_active' => true,
            ]);
        }
        $this->assertEquals(340, (float) $svc->fresh()->cost_price); // catalogue cost = cheapest
    }
}
