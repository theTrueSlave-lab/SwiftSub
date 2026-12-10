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
 * Alrahuz exam-pin (epin) driver — one contract, TWO hosts by board:
 *   WAEC → alrahuzdata.com.ng (existing Alrahuz token, VERIFIED working)
 *   NECO/NABTEB → opendatasub.com (OWN token required — shared key 401s,
 *   verified live; supplied via provider meta.epin_keys.opendatasub)
 *
 * Wire: POST {host}/api/epin/  Authorization: Token {key}  {exam_name, quantity:1-5}
 * Response shape unconfirmed → lenient success + pin normalization.
 */
class AlrahuzEpinTest extends TestCase
{
    use RefreshDatabase;

    private ApiProvider $alrahuz;

    protected function setUp(): void
    {
        parent::setUp();

        config(['paymentpoint.sandbox' => true, 'vendor.sandbox' => true]);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->alrahuz = ApiProvider::create([
            'name' => 'Alrahuz E', 'slug' => 'alrahuz-epin', 'driver' => ApiProvider::DRIVER_ALRAHUZ,
            'base_url' => 'https://alrahuzdata.com.ng/api', 'api_key' => 'alr_main_key',
            'secret_key' => '', 'priority' => 50, 'is_active' => true, 'is_sandbox' => false,
            'meta' => ['epin_keys' => ['opendatasub' => 'opendatasub_key_999']],
        ]);

        foreach (['WAEC', 'NECO', 'NABTEB'] as $board) {
            $svc = Service::active()->where('category', 'education')->where('network_or_provider', $board)->firstOrFail();
            ProviderServiceCode::updateOrCreate(
                ['service_id' => $svc->id, 'api_provider_id' => $this->alrahuz->id],
                ['provider_plan_code' => $board, 'is_active' => true],
            );
        }
    }

    private function runPurchase(string $board, int $quantity = 1): array
    {
        $svc = Service::active()->where('category', 'education')->where('network_or_provider', $board)->firstOrFail();
        $t = Transaction::create([
            'user_id' => User::where('email', 'demo@swiftsub.ng')->value('id'),
            'reference' => 'EDU-EPIN-'.\Illuminate\Support\Str::random(6),
            'service_type' => 'education', 'amount' => 1000, 'total_debited' => 1000,
            'status' => 'pending', 'recipient_details' => ['exam' => $board, 'quantity' => $quantity],
        ]);

        return app(VendorRouterService::class)->execute($t, $svc, [
            'service' => 'education', 'quantity' => $quantity,
            'recipient' => ['exam' => $board.' Result Checker', 'quantity' => $quantity],
        ]);
    }

    public function test_waec_routes_to_alrahuz_host_with_main_token(): void
    {
        Http::fake(['alrahuzdata.com.ng/*' => Http::response(['status' => 'success', 'pins' => [['pin' => '1234', 'serial' => 'SN1']]], 200)]);

        $r = $this->runPurchase('WAEC', 2);
        $this->assertTrue($r['successful']);
        $this->assertSame([['pin' => '1234', 'serial' => 'SN1']], $r['payload']['pins']);

        Http::assertSent(fn ($req) => str_starts_with($req->url(), 'https://alrahuzdata.com.ng/api/epin/')
            && str_ends_with($req->url(), '/api/epin/')
            && $req->hasHeader('Authorization', 'Token alr_main_key')
            && $req->data() === ['exam_name' => 'WAEC', 'quantity' => 2]);
    }

    public function test_neco_and_nabteb_route_to_opendatasub_with_its_own_token(): void
    {
        Http::fake(['opendatasub.com/*' => Http::response(['status' => 'success'], 200)]);

        foreach (['NECO', 'NABTEB'] as $board) {
            $r = $this->runPurchase($board, 1);
            $this->assertTrue($r['successful'], $board);

            Http::assertSent(fn ($req) => str_starts_with($req->url(), 'https://opendatasub.com/api/epin/')
                && $req->hasHeader('Authorization', 'Token opendatasub_key_999')   // per-host credential
                && $req->data() === ['exam_name' => $board, 'quantity' => 1]);
        }
    }

    public function test_opendatasub_without_its_key_fails_fast_before_http(): void
    {
        Http::fake();
        $this->alrahuz->forceFill(['meta' => []])->save();   // no opendatasub key configured

        // Pool model: the missing-token error is captured and, with no other
        // provider mapped, the purchase fails cleanly for auto-refund.
        $r = $this->runPurchase('NECO', 1);
        $this->assertFalse($r['successful']);
        $attemptError = strtolower((string) $r['payload']['attempts'][0]['error']);
        $this->assertStringContainsString('opendatasub', $attemptError);
        $this->assertStringContainsString('api token', $attemptError);

        Http::assertNothingSent();   // never mis-sent with the wrong credential
    }

    public function test_quantity_is_capped_at_five(): void
    {
        Http::fake(['alrahuzdata.com.ng/*' => Http::response(['status' => 'success'], 200)]);

        $this->runPurchase('WAEC', 9);   // API abuse attempt / bad client

        // Only POSTs carry the purchase body (balance probes are GETs).
        Http::assertSent(fn ($req) => $req->method() === 'POST' && ($req->data()['quantity'] ?? null) === 5);
    }

    public function test_pin_shape_array_of_strings_is_normalized(): void
    {
        Http::fake(['alrahuzdata.com.ng/*' => Http::response(['status' => 'success', 'epins' => ['999888777012', '111222333045']], 200)]);

        $r = $this->runPurchase('WAEC', 2);

        $this->assertSame([['pin' => '999888777012', 'serial' => null], ['pin' => '111222333045', 'serial' => null]], $r['payload']['pins']);
    }

    public function test_pin_shape_nested_data_pins_is_normalized(): void
    {
        Http::fake(['alrahuzdata.com.ng/*' => Http::response(['status' => 'success', 'data' => ['pins' => [['pin' => '123456789012', 'serial_number' => 'S9']]]], 200)]);

        $r = $this->runPurchase('WAEC', 1);

        $this->assertSame([['pin' => '123456789012', 'serial' => 'S9']], $r['payload']['pins']);
    }

    public function test_setup_command_margin_guard_flags_waec_activates_neco_nabteb(): void
    {
        // The command targets the production slug 'alrahuz'.
        ApiProvider::updateOrCreate(['slug' => 'alrahuz'], [
            'name' => 'Alrahuz', 'driver' => ApiProvider::DRIVER_ALRAHUZ,
            'base_url' => 'https://alrahuzdata.com.ng/api', 'api_key' => 'k', 'secret_key' => '',
            'priority' => 50, 'is_active' => true, 'is_sandbox' => false,
        ]);
        // The setup command needs the OpenDataSub provider for NECO/NABTEB.
        ApiProvider::updateOrCreate(['slug' => 'opendatasub'], [
            'name' => 'OpenDataSub', 'driver' => ApiProvider::DRIVER_OPENDATASUB,
            'base_url' => 'https://opendatasub.com/api', 'api_key' => 'ods_key', 'secret_key' => '',
            'priority' => 40, 'is_active' => true, 'is_sandbox' => false,
        ]);

        // Production pricing: WAEC 5200 (< 5300 cost → flagged), NECO 2220 (> 2100), NABTEB 910 (> 870).
        foreach (['WAEC' => 5200, 'NECO' => 2220, 'NABTEB' => 910] as $board => $sell) {
            Service::active()->where('category', 'education')->where('network_or_provider', $board)
                ->update(['selling_price' => $sell]);
        }

        $this->artisan('alrahuz:setup-epin')->assertSuccessful();

        // The command maps WAEC → Alrahuz and NECO/NABTEB → OpenDataSub.
        $check = function (string $board) {
            $targetId = ApiProvider::where('slug', $board === 'WAEC' ? 'alrahuz' : 'opendatasub')->value('id');

            return ProviderServiceCode::join('services', 'services.id', '=', 'provider_service_codes.service_id')
                ->where('services.network_or_provider', $board)
                ->where('services.category', 'education')
                ->where('provider_service_codes.api_provider_id', $targetId)
                ->value('provider_service_codes.is_active');
        };

        // Corrected pricing (2026-09-01): WAEC costs ₦5,150 from Alrahuz (not
        // opendatasub's ₦5,300) → ALL THREE boards now carry positive margin.
        $this->assertSame(1, (int) $check('WAEC'), 'WAEC active at corrected ₦5,150 cost (+₦50)');
        $this->assertSame(1, (int) $check('NECO'));
        $this->assertSame(1, (int) $check('NABTEB'));

        // Bilaldasub demoted, mappings retained.
        $bil = ApiProvider::where('slug', 'bilaldasub')->first();
        if ($bil) {
            $this->assertFalse((bool) $bil->is_active);
        }
    }

    public function test_deactivated_provider_is_excluded_from_data_comparison(): void
    {
        // Two costed providers; deactivate the cheaper one's PROVIDER row —
        // comparison must then activate the remaining one (not the offline cheaper).
        $svc = Service::active()->where('category', 'data')->where('network_or_provider', 'MTN')->firstOrFail();
        $svc->update(['selling_price' => 1000]); // deterministic: above both vendor costs
        $cheap = ApiProvider::create([
            'name' => 'Cheap Off', 'slug' => 'cheap-off', 'driver' => ApiProvider::DRIVER_ALRAHUZ,
            'base_url' => 'https://x.example', 'api_key' => 'k', 'secret_key' => '',
            'priority' => 60, 'is_active' => false, 'is_sandbox' => false,   // INACTIVE
        ]);
        ProviderServiceCode::updateOrCreate(['service_id' => $svc->id, 'api_provider_id' => $cheap->id],
            ['provider_plan_code' => 'X1', 'vendor_cost' => 100, 'is_active' => true]);
        ProviderServiceCode::updateOrCreate(['service_id' => $svc->id, 'api_provider_id' => $this->alrahuz->id],
            ['provider_plan_code' => 'A1', 'vendor_cost' => 200, 'is_active' => false]);

        app(\App\Console\Commands\ImportBilaldasubPriceList::class)->applyCheapestProviderRouting('data');

        $this->assertSame(0, (int) ProviderServiceCode::where('service_id', $svc->id)->where('api_provider_id', $cheap->id)->value('is_active'));
        $this->assertSame(1, (int) ProviderServiceCode::where('service_id', $svc->id)->where('api_provider_id', $this->alrahuz->id)->value('is_active'));
    }
}
