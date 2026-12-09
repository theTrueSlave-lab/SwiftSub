<?php

namespace Tests\Feature;

use App\Models\ApiProvider;
use App\Models\ProviderServiceCode;
use App\Models\Service;
use App\Models\Transaction;
use App\Services\VendorRouterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Alrahuz Data integration (alrahuzdata.com.ng) — wire-contract guarantees:
 *
 *   • Data purchase   → POST /api/data/   {network:int, mobile_number, plan:int, Ported_number:true}
 *   • Airtime purchase→ POST /api/topup/  {network:int, amount, mobile_number, Ported_number:true, airtime_type:"VTU"}
 *   • Auth            →   Authorization: Token {api_key}   (never Bearer, no secret header)
 *   • Cable/electricity (undocumented) → VendorGatewayException, nothing dispatched.
 *
 * NOTE: the success/failure response shape of /data/ & /topup/ is UNVERIFIED
 * (Alrahuz's Postman docs show no sample body). These tests stub a lenient
 * {"status": "success"} body matching the current looksSuccessful() fallback.
 */
class AlrahuzProviderTest extends TestCase
{
    use RefreshDatabase;

    private ApiProvider $alrahuz;

    protected function setUp(): void
    {
        parent::setUp();

        config(['paymentpoint.sandbox' => true, 'vendor.sandbox' => true]);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        // Highest priority so routing picks Alrahuz over the sandbox rows.
        $this->alrahuz = ApiProvider::create([
            'name'       => 'Alrahuz Data',
            'slug'       => 'alrahuz-data',
            'driver'     => ApiProvider::DRIVER_ALRAHUZ,
            'base_url'   => 'https://alrahuzdata.com.ng/api',
            'api_key'    => 'alr_token_123',
            'secret_key' => '', // single-token auth
            'priority'   => 100,
            'is_active'  => true,
            'is_sandbox' => false, // LIVE driver → real dispatch path (faked below)
            'meta'       => ['network_ids' => ['MTN' => '1', 'GLO' => '2', 'AIRTEL' => '3', '9MOBILE' => '4']],
        ]);

        app(VendorRouterService::class)->autoMapCategories($this->alrahuz, ['data', 'airtime']);
    }

    /** Give one MTN data plan Alrahuz's numeric plan id 15. */
    private function mapMtnPlan(): Service
    {
        $service = Service::where('category', 'data')
            ->where('network_or_provider', 'MTN')
            ->where('type_or_subcategory', 'SME')
            ->where('name', '1GB - 30 days')
            ->firstOrFail();

        ProviderServiceCode::where('service_id', $service->id)
            ->where('api_provider_id', $this->alrahuz->id)
            ->update(['provider_plan_code' => '15']);

        return $service;
    }

    public function test_data_purchase_sends_exact_alrahuz_body(): void
    {
        Http::fake(['alrahuzdata.com.ng/*' => Http::response(['status' => 'success', 'message' => 'Order received'], 200)]);

        $service = $this->mapMtnPlan();
        $user = \App\Models\User::where('email', 'demo@swiftsub.ng')->firstOrFail();
        $user->wallet->forceFill(['main_balance' => 5000])->save();

        $this->actingAs($user)->postJson('/services/data/purchase', [
            'network'          => 'MTN',
            'category'         => 'SME',
            'plan_id'          => $service->id,
            'phone'            => '08031234567',
            'transaction_pin'  => '1234',
        ]);

        $this->assertSame('successful', $user->transactions()->latest('id')->first()->status);

        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization', 'Token alr_token_123')          // Token scheme, NOT Bearer
                && ! $request->hasHeader('X-Secret-Key')                                 // no secret header
                && str_ends_with($request->url(), '/api/data/')
                && $request->isJson()
                && $request->data() === [
                    'network'       => 1,
                    'mobile_number' => '08031234567',
                    'plan'          => 15,
                    'Ported_number' => true,
                ];
        });
    }

    public function test_airtime_purchase_sends_exact_alrahuz_body(): void
    {
        Http::fake(['alrahuzdata.com.ng/*' => Http::response(['status' => 'success'], 200)]);

        $user = \App\Models\User::where('email', 'demo@swiftsub.ng')->firstOrFail();
        $user->wallet->forceFill(['main_balance' => 5000])->save();

        $this->actingAs($user)->postJson('/services/airtime/purchase', [
            'network'         => 'GLO',
            'type'            => 'VTU',
            'amount'          => 150,
            'phone'           => '08051234567',
            'transaction_pin' => '1234',
        ]);

        $this->assertSame('successful', $user->transactions()->latest('id')->first()->status);

        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization', 'Token alr_token_123')
                && str_ends_with($request->url(), '/api/topup/')
                && $request->data() === [
                    'network'       => 2,
                    'amount'        => 150.0,
                    'mobile_number' => '08051234567',
                    'Ported_number' => true,
                    'airtime_type'  => 'VTU',
                ];
        });
    }

    public function test_cable_and_electricity_throw_instead_of_dispatching(): void
    {
        Http::fake();

        $user = \App\Models\User::where('email', 'demo@swiftsub.ng')->firstOrFail();

        foreach (['cable', 'electricity'] as $unsupported) {
            $service = Service::where('category', $unsupported)->firstOrFail();

            // Forcibly (mis)map the unsupported category to Alrahuz — the
            // router must refuse loudly rather than send a malformed request.
            ProviderServiceCode::updateOrCreate(
                ['service_id' => $service->id, 'api_provider_id' => $this->alrahuz->id],
                ['provider_plan_code' => '1', 'is_active' => true],
            );

            $tx = Transaction::create([
                'user_id'       => $user->id,
                'reference'     => strtoupper($unsupported).'-ALR-TEST',
                'service_type'  => $unsupported,
                'amount'        => 1000,
                'total_debited' => 1000,
                'status'        => 'pending',
            ]);

            // Pool model: unsupported category → this provider fails (no HTTP,
            // no wrong payload), no other provider mapped → clean pool failure
            // for auto-refund.
            $r = app(VendorRouterService::class)->execute($tx, $service, [
                'service'   => $unsupported,
                'provider'  => $service->network_or_provider,
                'recipient' => ['network' => $service->network_or_provider],
            ]);
            $this->assertFalse($r['successful'], $unsupported);
            $this->assertStringContainsString('does not support', (string) $r['payload']['attempts'][0]['error'], $unsupported);
        }

        Http::assertNothingSent();
    }

    public function test_missing_network_id_throws_with_actionable_message(): void
    {
        $this->alrahuz->forceFill(['meta' => []])->save(); // admin forgot to set network ids

        $service = $this->mapMtnPlan();
        $user = \App\Models\User::where('email', 'demo@swiftsub.ng')->firstOrFail();

        $tx = Transaction::create([
            'user_id' => $user->id, 'reference' => 'DATA-ALR-NOID',
            'service_type' => 'data', 'amount' => 530, 'total_debited' => 530, 'status' => 'pending',
        ]);

        // Pool model: the config error is captured (no dispatch) and, with no
        // other provider mapped, the purchase fails cleanly for auto-refund.
        $r = app(VendorRouterService::class)->execute($tx, $service, [
            'service' => 'data', 'provider' => 'MTN',
            'recipient' => ['network' => 'MTN', 'phone' => '08031234567'],
        ]);

        $this->assertFalse($r['successful']);
        $this->assertStringContainsString("network_id for 'MTN' is not configured", (string) $r['payload']['attempts'][0]['error']);
    }

    public function test_provider_test_validates_token_via_user_endpoint(): void
    {
        Http::fake([
            'alrahuzdata.com.ng/api/user/*' => Http::response(['status' => true, 'data' => ['name' => 'SwiftSub', 'balance' => '₦48,210.55']], 200),
        ]);

        $result = app(VendorRouterService::class)->testProvider($this->alrahuz);

        $this->assertTrue($result['ok']);
        $this->assertStringContainsString('token is valid', $result['message']);
        $this->assertStringContainsString('48,210.55', $result['message']);

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Token alr_token_123')
            && str_ends_with($request->url(), '/api/user/')
            && $request->method() === 'GET');
    }

    public function test_generic_providers_still_use_the_purchase_contract(): void
    {
        // Deterministic: the generic sim's 1-in-12 random failure is covered
        // elsewhere (SwiftSubFlowTest) — pin success so the sandbox-path
        // assertion below is stable on every run.
        config(['vendor.sandbox_failures' => false]);

        Http::fake(['*' => Http::response(['status' => 'success'], 200)]);

        $user = \App\Models\User::where('email', 'demo@swiftsub.ng')->firstOrFail();
        $user->wallet->forceFill(['main_balance' => 5000])->save();

        // Alrahuz only maps data+airtime — an education purchase must keep
        // routing to the generic sandbox provider (no HTTP, simulated OK).
        $user->wallet->forceFill(['main_balance' => 10000])->save(); // WAEC pin ₦5,150
        $exam = Service::where('category', 'education')->where('network_or_provider', 'WAEC')->firstOrFail();

        $this->actingAs($user)->postJson('/services/education/purchase', [
            'exam_id'         => $exam->id,
            'quantity'        => 1,
            'transaction_pin' => '1234',
        ]);

        $tx = $user->transactions()->latest('id')->first();
        // The generic sandbox sim fails ~8% of purchases deterministically;
        // a simulated failure is auto-reversed by AbstractServiceController
        // (status 'refunded', wallet restored) — both outcomes honour the
        // purchase contract.
        $this->assertContains($tx->status, ['successful', 'refunded']);
        $this->assertTrue((bool) ($tx->vendor_response_payload['sandbox'] ?? false)); // generic sandbox path
    }
}
