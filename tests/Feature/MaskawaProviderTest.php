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
 * Maskawa Sub integration (maskawasubapi.com) — shares the Token-VTU wire
 * contract with Alrahuz via the single dispatchTokenVtu() code path:
 *
 *   • Data    → POST /api/data/   {network:int, mobile_number, plan:int, Ported_number:true
 *                                  [, payment_medium ONLY if configured on the provider]}
 *   • Airtime → POST /api/topup/  {network:int, amount, mobile_number, Ported_number:true, airtime_type:"VTU"}
 *   • Auth    →   Authorization: Token {api_key}
 *
 * ⚠️ payment_medium is UNCONFIRMED (truncated note in Maskawa's docs): it must
 * appear in the payload ONLY when the admin configures it — never null, never
 * a guessed default.
 */
class MaskawaProviderTest extends TestCase
{
    use RefreshDatabase;

    private ApiProvider $maskawa;

    protected function setUp(): void
    {
        parent::setUp();

        config(['paymentpoint.sandbox' => true, 'vendor.sandbox' => true]);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->maskawa = ApiProvider::create([
            'name'       => 'Maskawa Sub',
            'slug'       => 'maskawa-sub',
            'driver'     => ApiProvider::DRIVER_MASKAWA,
            'base_url'   => 'https://maskawasubapi.com/api',
            'api_key'    => 'mask_token_xyz',
            'secret_key' => '', // single-token auth
            'priority'   => 100, // wins routing over seeded sandbox rows
            'is_active'  => true,
            'is_sandbox' => false, // live driver → real dispatch path (faked below)
            'meta'       => ['network_ids' => ['MTN' => '1', 'GLO' => '2', 'AIRTEL' => '3', '9MOBILE' => '4']],
        ]);

        app(VendorRouterService::class)->autoMapCategories($this->maskawa, ['data', 'airtime']);
    }

    /** Give one MTN data plan Maskawa's numeric plan id 27. */
    private function mapMtnPlan(): Service
    {
        $service = Service::where('category', 'data')
            ->where('network_or_provider', 'MTN')
            ->where('type_or_subcategory', 'SME')
            ->where('name', '1GB - 30 days')
            ->firstOrFail();

        ProviderServiceCode::where('service_id', $service->id)
            ->where('api_provider_id', $this->maskawa->id)
            ->update(['provider_plan_code' => '27']);

        return $service;
    }

    private function demoUser(): User
    {
        return User::where('email', 'demo@swiftsub.ng')->firstOrFail();
    }

    public function test_data_purchase_omits_payment_medium_when_not_configured(): void
    {
        Http::fake(['maskawasubapi.com/*' => Http::response(['status' => 'success'], 200)]);

        $service = $this->mapMtnPlan();
        $user = $this->demoUser();
        $user->wallet->forceFill(['main_balance' => 5000])->save();

        $this->actingAs($user)->postJson('/services/data/purchase', [
            'network'         => 'MTN',
            'category'        => 'SME',
            'plan_id'         => $service->id,
            'phone'           => '08031234567',
            'transaction_pin' => '1234',
        ]);

        $this->assertSame('successful', $user->transactions()->latest('id')->first()->status);

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->hasHeader('Authorization', 'Token mask_token_xyz')
                && ! $request->hasHeader('X-Secret-Key')
                && str_ends_with($request->url(), '/api/data/')
                && $data === [
                    'network'       => 1,
                    'mobile_number' => '08031234567',
                    'plan'          => 27,
                    'Ported_number' => true,
                ]                                  // exactly 4 keys — payment_medium ABSENT
                && ! array_key_exists('payment_medium', $data);
        });
    }

    public function test_data_purchase_includes_payment_medium_only_when_configured(): void
    {
        // Admin configures a confirmed value in provider meta.
        $this->maskawa->forceFill([
            'meta' => array_merge($this->maskawa->meta, ['payment_medium' => 'WALLET']),
        ])->save();

        Http::fake(['maskawasubapi.com/*' => Http::response(['status' => 'success'], 200)]);

        $service = $this->mapMtnPlan();
        $user = $this->demoUser();
        $user->wallet->forceFill(['main_balance' => 5000])->save();

        $this->actingAs($user)->postJson('/services/data/purchase', [
            'network'         => 'MTN',
            'category'        => 'SME',
            'plan_id'         => $service->id,
            'phone'           => '08031234567',
            'transaction_pin' => '1234',
        ]);

        Http::assertSent(function ($request) {
            $data = $request->data();

            return str_ends_with($request->url(), '/api/data/')
                && $data === [
                    'network'        => 1,
                    'mobile_number'  => '08031234567',
                    'plan'           => 27,
                    'Ported_number'  => true,
                    'payment_medium' => 'WALLET',   // present ONLY because configured
                ];
        });

        // …and the Alrahuz driver must NEVER inherit the field.
        $alrahuz = ApiProvider::create([
            'name' => 'Alrahuz', 'slug' => 'alrahuz-check', 'driver' => ApiProvider::DRIVER_ALRAHUZ,
            'base_url' => 'https://alrahuzdata.com.ng/api', 'api_key' => 'a', 'secret_key' => '',
            'priority' => 101, 'is_active' => true, 'is_sandbox' => false,
            'meta' => ['network_ids' => ['MTN' => '1'], 'payment_medium' => 'LEAKED'],
        ]);
        $this->assertNull($alrahuz->paymentMedium()); // model guard: alrahuz never sends it
    }

    public function test_airtime_purchase_sends_exact_maskawa_body(): void
    {
        Http::fake(['maskawasubapi.com/*' => Http::response(['status' => 'success'], 200)]);

        $user = $this->demoUser();
        $user->wallet->forceFill(['main_balance' => 5000])->save();

        $this->actingAs($user)->postJson('/services/airtime/purchase', [
            'network'         => 'GLO',
            'type'            => 'VTU',
            'amount'          => 200,
            'phone'           => '08051234567',
            'transaction_pin' => '1234',
        ]);

        $this->assertSame('successful', $user->transactions()->latest('id')->first()->status);

        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization', 'Token mask_token_xyz')
                && str_ends_with($request->url(), '/api/topup/')
                && $request->data() === [
                    'network'       => 2,
                    'amount'        => 200.0,
                    'mobile_number' => '08051234567',
                    'Ported_number' => true,
                    'airtime_type'  => 'VTU',
                ];
        });
    }

    public function test_cable_and_electricity_throw_for_maskawa(): void
    {
        Http::fake();

        $user = $this->demoUser();

        foreach (['cable', 'electricity'] as $unsupported) {
            $service = Service::where('category', $unsupported)->firstOrFail();

            ProviderServiceCode::updateOrCreate(
                ['service_id' => $service->id, 'api_provider_id' => $this->maskawa->id],
                ['provider_plan_code' => '1', 'is_active' => true],
            );

            $tx = Transaction::create([
                'user_id' => $user->id, 'reference' => strtoupper($unsupported).'-MSK-TEST',
                'service_type' => $unsupported, 'amount' => 1000,
                'total_debited' => 1000, 'status' => 'pending',
            ]);

            // Pool model: unsupported category → clean pool failure (no HTTP,
            // no wrong payload), auto-refunded by the controller.
            $r = app(VendorRouterService::class)->execute($tx, $service, [
                'service' => $unsupported, 'provider' => $service->network_or_provider,
                'recipient' => ['network' => $service->network_or_provider],
            ]);
            $this->assertFalse($r['successful'], $unsupported);
            $this->assertStringContainsString('does not support', (string) $r['payload']['attempts'][0]['error'], $unsupported);
        }

        Http::assertNothingSent();
    }

    public function test_provider_test_validates_maskawa_token_via_user_endpoint(): void
    {
        Http::fake([
            'maskawasubapi.com/api/user/*' => Http::response(['status' => true, 'data' => ['balance' => '₦12,450.00']], 200),
        ]);

        $result = app(VendorRouterService::class)->testProvider($this->maskawa);

        $this->assertTrue($result['ok']);
        $this->assertStringContainsString('token is valid', $result['message']);

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Token mask_token_xyz')
            && str_ends_with($request->url(), '/api/user/')
            && $request->method() === 'GET');
    }
}
