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
 * Bilaldasub driver + data price-comparison routing.
 *
 * Wire contract (its OWN — field names differ from Alrahuz/Maskawa):
 *   POST /api/data  {network, phone, data_plan, bypass:false, request-id}
 *   POST /api/cable {cable(GOTV=1 DSTV=2 STARTIMES=3), iuc, plan_id, phone?, request-id}
 *   POST /api/exam  {exam_id, quantity, phone?, request-id} → pins:[{pin,serial}]
 * Success = "status":"success" ONLY (no heuristic). Airtime + electricity throw.
 */
class BilaldasubTest extends TestCase
{
    use RefreshDatabase;

    private ApiProvider $bil;

    protected function setUp(): void
    {
        parent::setUp();

        config(['paymentpoint.sandbox' => true, 'vendor.sandbox' => true]);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->bil = ApiProvider::create([
            'name' => 'Bilaldasub', 'slug' => 'bilaldasub-test', 'driver' => ApiProvider::DRIVER_BILALDASUB,
            'base_url' => 'https://bilalsadasub.com/api', 'api_key' => 'bil_token',
            'secret_key' => '', 'priority' => 90, 'is_active' => true, 'is_sandbox' => false,
            'meta' => ['network_ids' => ['MTN' => '1', 'AIRTEL' => '2', 'GLO' => '3', '9MOBILE' => '4']],
        ]);

        foreach (Service::active()->get() as $service) {
            if (in_array($service->category, ['data', 'cable', 'education'], true)) {
                ProviderServiceCode::updateOrCreate(
                    ['service_id' => $service->id, 'api_provider_id' => $this->bil->id],
                    ['provider_plan_code' => '77', 'is_active' => true],
                );
            }
        }
    }

    private function tx(string $category, Service $service, array $recipient): Transaction
    {
        return Transaction::create([
            'user_id' => User::where('email', 'demo@swiftsub.ng')->value('id'),
            'reference' => strtoupper($category).'-BIL-'.\Illuminate\Support\Str::random(6),
            'service_type' => $category, 'amount' => 500, 'total_debited' => 500, 'status' => 'pending',
            'recipient_details' => $recipient,
        ]);
    }

    /* ── data request shape + strict success ────────────────────── */

    public function test_data_purchase_sends_exact_bilaldasub_body(): void
    {
        Http::fake(['bilalsadasub.com/*' => Http::response(['status' => 'success', 'oldbal' => 9000, 'newbal' => 8500, 'message' => 'Done'], 200)]);

        $service = Service::active()->where('category', 'data')->where('network_or_provider', 'GLO')->firstOrFail();
        $t = $this->tx('data', $service, ['network' => 'GLO', 'phone' => '08031234567']);

        $result = app(VendorRouterService::class)->execute($t, $service, [
            'service' => 'data', 'provider' => 'GLO', 'recipient' => ['network' => 'GLO', 'phone' => '08031234567'],
        ]);

        $this->assertTrue($result['successful']);

        Http::assertSent(function ($request) use ($t) {
            $d = $request->data();

            return $request->hasHeader('Authorization', 'Token bil_token')
                && str_ends_with($request->url(), '/api/data')
                && $d['network'] === 3                     // GLO=3 in BILALDASUB's table (NOT Alrahuz's 2)
                && $d['phone'] === '08031234567'
                && $d['data_plan'] === 77
                && $d['bypass'] === false
                && $d['request-id'] === $t->reference;     // our reference = idempotency key
        });
    }

    public function test_http_200_with_non_success_status_is_a_failure(): void
    {
        Http::fake(['bilalsadasub.com/*' => Http::response(['status' => 'failed', 'message' => 'insufficient vendor balance'], 200)]);

        $service = Service::active()->where('category', 'data')->where('network_or_provider', 'MTN')->firstOrFail();
        $t = $this->tx('data', $service, ['network' => 'MTN', 'phone' => '08031234567']);

        $result = app(VendorRouterService::class)->execute($t, $service, [
            'service' => 'data', 'provider' => 'MTN', 'recipient' => ['network' => 'MTN', 'phone' => '08031234567'],
        ]);

        $this->assertFalse($result['successful']); // STRICT: status must equal "success"
    }

    public function test_network_id_translation_uses_bilaldasubs_table(): void
    {
        Http::fake(['bilalsadasub.com/*' => Http::response(['status' => 'success'], 200)]);

        foreach ([['AIRTEL', 2], ['9MOBILE', 4], ['MTN', 1], ['GLO', 3]] as [$net, $id]) {
            $service = Service::active()->where('category', 'data')->where('network_or_provider', $net)->first();
            if (! $service) {
                continue; // no 9mobile data plans seeded — network table still covered
            }
            $t = $this->tx('data', $service, ['network' => $net, 'phone' => '08031234567']);
            app(VendorRouterService::class)->execute($t, $service,
                ['service' => 'data', 'provider' => $net, 'recipient' => ['network' => $net, 'phone' => '08031234567']]);
        }

        $seen = Http::recorded()
            ->map(fn ($pair) => $pair[0]->data()['network'] ?? null)
            ->filter()->values()->all();
        $this->assertContains(1, $seen); // MTN
        $this->assertContains(2, $seen); // AIRTEL (Alrahuz's AIRTEL is 4 — must NOT leak)
        $this->assertContains(3, $seen); // GLO    (Alrahuz's GLO is 2 — must NOT leak)
    }

    /* ── cable + exam ───────────────────────────────────────────── */

    public function test_cable_purchase_sends_correct_ids_and_body(): void
    {
        Http::fake(['bilalsadasub.com/*' => Http::response(['status' => 'success'], 200)]);

        $service = Service::active()->where('category', 'cable')->where('network_or_provider', 'DSTV')->firstOrFail();
        $t = $this->tx('cable', $service, ['provider' => 'DSTV', 'iuc' => '7023456789', 'phone' => '08031234567']);

        $result = app(VendorRouterService::class)->execute($t, $service, [
            'service' => 'cable', 'provider' => 'DSTV', 'recipient' => ['provider' => 'DSTV', 'iuc' => '7023456789', 'phone' => '08031234567'],
        ]);
        $this->assertTrue($result['successful']);

        Http::assertSent(function ($request) use ($t) {
            $d = $request->data();

            return str_ends_with($request->url(), '/api/cable')
                && $d['cable'] === 2          // DSTV=2
                && $d['iuc'] === '7023456789'
                && $d['plan_id'] === 77
                && $d['phone'] === '08031234567' // optional but passed when present
                && $d['request-id'] === $t->reference;
        });
    }

    public function test_exam_purchase_maps_pins_into_vendor_payload(): void
    {
        Http::fake(['bilalsadasub.com/*' => Http::response([
            'status' => 'success',
            'pins'  => [['pin' => '1234567890', 'serial' => 'SN123456'], ['pin' => '9876543210', 'serial' => 'SN654321']],
        ], 200)]);

        $service = Service::active()->where('category', 'education')->where('network_or_provider', 'WAEC')->firstOrFail();
        $t = $this->tx('education', $service, ['exam' => 'WAEC', 'quantity' => 2]);

        $result = app(VendorRouterService::class)->execute($t, $service, [
            'service' => 'education', 'quantity' => 2, 'recipient' => ['exam' => 'WAEC', 'quantity' => 2],
        ]);
        $this->assertTrue($result['successful']);
        $this->assertSame('1234567890', $result['payload']['pins'][0]['pin']);
        $this->assertCount(2, $result['payload']['pins']);

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/api/exam')
            && $request->data()['exam_id'] === 77
            && $request->data()['quantity'] === 2
            && $request->data()['request-id'] === $t->reference);
    }

    /* ── undocumented categories throw ──────────────────────────── */

    public function test_airtime_and_electricity_throw_for_bilaldasub(): void
    {
        Http::fake();

        foreach (['airtime', 'electricity'] as $cat) {
            $service = Service::active()->where('category', $cat)->firstOrFail();
            ProviderServiceCode::updateOrCreate(
                ['service_id' => $service->id, 'api_provider_id' => $this->bil->id],
                ['provider_plan_code' => '1', 'is_active' => true],
            );
            $t = $this->tx($cat, $service, ['network' => 'MTN']);

            // Pool model: unsupported category → clean pool failure, auto-refund.
            $r = app(VendorRouterService::class)->execute($t, $service,
                ['service' => $cat, 'provider' => 'MTN', 'recipient' => ['network' => 'MTN']]);
            $this->assertFalse($r['successful'], $cat);
            if ($cat === 'airtime') {
                $this->assertStringContainsString('no airtime endpoint', (string) $r['payload']['attempts'][0]['error']);
            } else {
                $this->assertStringContainsString('electricity', (string) $r['payload']['attempts'][0]['error']);
            }
        }

        Http::assertNothingSent(); // throws happen BEFORE any HTTP
    }

    /* ── price-comparison routing (data only) ───────────────────── */

    public function test_cheaper_provider_becomes_the_active_mapping(): void
    {
        $alrahuz = ApiProvider::create([
            'name' => 'Alrahuz T', 'slug' => 'alrahuz-cmp', 'driver' => ApiProvider::DRIVER_ALRAHUZ,
            'base_url' => 'https://alrahuzdata.com.ng/api', 'api_key' => 'x', 'secret_key' => '',
            'priority' => 50, 'is_active' => true, 'is_sandbox' => false,
        ]);

        $service = Service::active()->where('category', 'data')->where('network_or_provider', 'MTN')->firstOrFail();
        $service->update(['selling_price' => 1000]); // deterministic: above both vendor costs

        // Alrahuz expensive & currently active; Bilaldasub cheaper but inactive.
        ProviderServiceCode::updateOrCreate(
            ['service_id' => $service->id, 'api_provider_id' => $alrahuz->id],
            ['provider_plan_code' => 'A1', 'vendor_cost' => 900, 'is_active' => true],
        );
        ProviderServiceCode::updateOrCreate(
            ['service_id' => $service->id, 'api_provider_id' => $this->bil->id],
            ['provider_plan_code' => 'B1', 'vendor_cost' => 250, 'is_active' => false],
        );

        $switched = app(\App\Console\Commands\ImportBilaldasubPriceList::class)->applyCheapestProviderRouting('data');
        $this->assertGreaterThanOrEqual(1, $switched);

        // POOL: the cheaper provider (₦250) LEADS the pool and the pricier
        // one (₦900) stays in it as automatic failover — both active.
        $this->assertDatabaseHas('provider_service_codes', [
            'service_id' => $service->id, 'api_provider_id' => $this->bil->id, 'is_active' => true,
        ]);
        $this->assertDatabaseHas('provider_service_codes', [
            'service_id' => $service->id, 'api_provider_id' => $alrahuz->id, 'is_active' => true,
        ]);
        // Catalogue cost aligned with the cheapest pool member.
        $this->assertEquals(250, (float) $service->fresh()->cost_price);
    }
}
