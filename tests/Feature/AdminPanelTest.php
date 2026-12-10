<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Admin panel access control, Tier-3 pricing gate, WhatsApp settings and
 * the DB-driven PaymentPoint gateway switch.
 */
class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        config(['paymentpoint.sandbox' => true, 'vendor.sandbox' => true]);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->admin  = User::where('email', 'admin@swiftsub.ng')->firstOrFail();
        $this->member = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
    }

    /* ── Access control ─────────────────────────────────────────── */

    public function test_admin_panel_is_closed_to_regular_users(): void
    {
        // Guests are bounced to login by auth middleware first.
        $this->get('/admin')->assertRedirect('/login');

        // Regular users get a 404 — the console stays invisible.
        $this->actingAs($this->member)->get('/admin')->assertNotFound();
        $this->actingAs($this->member)->get('/admin/users')->assertNotFound();

        // Authorized personnel pass.
        $this->actingAs($this->admin)->get('/admin')->assertOk();
        $this->actingAs($this->admin)->get('/admin/users')->assertOk();
        $this->actingAs($this->admin)->get('/admin/services')->assertOk();
        $this->actingAs($this->admin)->get('/admin/transactions')->assertOk();
        $this->actingAs($this->admin)->get('/admin/providers')->assertOk();
        $this->actingAs($this->admin)->get('/admin/gateways')->assertOk();
        $this->actingAs($this->admin)->get('/admin/settings')->assertOk();
    }

    public function test_admin_flag_alone_is_not_enough_without_allowlist_entry(): void
    {
        // Sneaky user flips their own is_admin flag but is not on the allowlist.
        $this->member->forceFill(['is_admin' => true])->save();
        $this->actingAs($this->member)->get('/admin')->assertNotFound();

        // An admin admits them via the allowlist → access granted.
        $settings = app(\App\Services\SettingsService::class);
        $settings->set('admin_emails', array_merge(
            (array) $settings->get('admin_emails', []),
            [$this->member->email],
        ));

        $this->actingAs($this->member)->get('/admin')->assertOk();
    }

    /* ── Tier 3 pricing gate ────────────────────────────────────── */

    public function test_pricing_page_is_unlocked_for_every_authenticated_user(): void
    {
        // 2026-09-13 owner decision: pricing lives in the dashboard for ALL
        // users (was tier-3 locked). Tier 2/3 see their discounted data prices.
        $this->member->forceFill(['tier_level' => 1])->save();

        $this->actingAs($this->member)
            ->get('/pricing-api')
            ->assertOk()
            ->assertSee('Pricing &amp; API', escape: false)
            ->assertSee('Reseller API v2');

        // Upgraded tiers still fine.
        $this->member->forceFill(['tier_level' => 3])->save();
        $this->actingAs($this->member)
            ->get('/pricing-api')
            ->assertOk()
            ->assertSee('Pricing &amp; API', escape: false)
            ->assertSee('Tier 3 pricing active');
    }

    /* ── Admin wallet adjustment ────────────────────────────────── */

    public function test_admin_can_credit_and_debit_wallet_with_audit_trail(): void
    {
        $this->actingAs($this->admin)
            ->post("/admin/users/{$this->member->id}/wallet", [
                'direction' => 'credit',
                'amount'    => 2500,
                'reason'    => 'Goodwill bonus',
            ])->assertRedirect();

        $wallet = $this->member->wallet->fresh();
        $this->assertEquals(2500.00, (float) $wallet->main_balance);
        $this->assertDatabaseHas('ledger_entries', [
            'wallet_id'  => $wallet->id,
            'type'       => 'credit',
            'amount'     => '2500.00',
        ]);
        $this->assertDatabaseHas('transactions', [
            'user_id'      => $this->member->id,
            'service_type' => 'adjustment',
            'status'       => 'successful',
        ]);

        // Debit back down.
        $this->actingAs($this->admin)
            ->post("/admin/users/{$this->member->id}/wallet", [
                'direction' => 'debit',
                'amount'    => 1000,
                'reason'    => 'Correction',
            ])->assertRedirect();

        $this->assertEquals(1500.00, (float) $this->member->wallet->fresh()->main_balance);
    }

    public function test_admin_cannot_debit_below_zero(): void
    {
        $this->actingAs($this->admin)
            ->post("/admin/users/{$this->member->id}/wallet", [
                'direction' => 'debit',
                'amount'    => 5000,
                'reason'    => 'Too much',
            ])->assertRedirect(); // rejected, flashed back as an error

        $this->assertEquals(0.00, (float) $this->member->wallet->fresh()->main_balance);
    }

    /* ── Service price updates apply instantly ──────────────────── */

    public function test_admin_price_update_changes_purchase_price(): void
    {
        config(['vendor.sandbox_failures' => false]); // deterministic fulfilment
        $service = \App\Models\Service::where('category', 'education')
            ->where('network_or_provider', 'NABTEB')->first();

        $this->actingAs($this->admin)
            ->post("/admin/services/{$service->id}/update", [
                'selling_price' => 1000,
                'cost_price'    => 900,
                'status'        => 'active',
            ])->assertRedirect();

        $this->member->wallet->forceFill(['main_balance' => 5000])->save();

        $this->actingAs($this->member)
            ->postJson('/services/education/purchase', [
                'exam_id'         => $service->id,
                'quantity'        => 1,
                'transaction_pin' => '1234',
            ])->assertOk()->assertJsonPath('transaction.amount', '1000.00');
    }

    /* ── API provider management ────────────────────────────────── */

    public function test_admin_can_add_provider_and_it_maps_services(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/providers', [
                'name'       => 'Live Vendor Co',
                'slug'       => 'live-vendor',
                'base_url'   => 'https://api.livevendor.example/v1',
                'api_key'    => 'pk_live_x',
                'secret_key' => 'sk_live_x',
                'priority'   => 50,
                'categories' => ['data'],
            ])->assertRedirect();

        $this->assertDatabaseHas('api_providers', ['slug' => 'live-vendor', 'is_sandbox' => false]);

        // Every active data service now has a mapping to the new provider.
        $dataServices  = \App\Models\Service::active()->where('category', 'data')->pluck('id');
        $mappedToNew   = \App\Models\ProviderServiceCode::where('api_provider_id',
            \App\Models\ApiProvider::where('slug', 'live-vendor')->value('id'))
            ->whereIn('service_id', $dataServices)->count();

        $this->assertEquals($dataServices->count(), $mappedToNew);
    }

    /* ── PaymentPoint gateway switch ────────────────────────────── */

    public function test_gateway_with_live_keys_switches_off_sandbox(): void
    {
        $gateway = \App\Models\PaymentGateway::where('slug', 'paymentpoint')->first();
        $this->assertTrue((new \App\Services\PaymentPointService())->isSandbox());

        // Simulate the admin adding live credentials.
        $this->actingAs($this->admin)
            ->post("/admin/gateways/{$gateway->id}/update", [
                'name'           => 'PaymentPoint',
                'base_url'       => 'https://api.paymentpoint.co',
                'api_key'        => 'pp_live_key',
                'secret_key'     => 'pp_live_secret',
                'webhook_secret' => 'whsec_new',
                'business_id'    => 'BIZ-1',
                'bank_codes'     => '20946,20897',
                'priority'       => 10,
                'is_sandbox'     => false,
            ])->assertRedirect();

        $this->assertFalse((new \App\Services\PaymentPointService())->isSandbox());
    }

    /* ── WhatsApp settings ──────────────────────────────────────── */

    public function test_whatsapp_numbers_are_admin_editable_and_rendered(): void
    {
        $settings = app(SettingsService::class);
        $this->assertEquals(['07048773865'], $settings->whatsappNumbers());

        $this->actingAs($this->admin)
            ->post('/admin/settings', [
                'whatsapp_numbers' => "07048773865\r\n08123456789",
                'whatsapp_agent'   => 'Sadiq',
                'whatsapp_banner'  => true,
                'whatsapp_floating' => true,   // floating widget renders the numbers
            ])->assertRedirect();

        $this->assertEquals(['07048773865', '08123456789'], $settings->whatsappNumbers());
        $this->assertEquals(
            'https://wa.me/2347048773865',
            strtok($settings->waLink('07048773865'), '?'),
        );

        // Floating widget renders the numbers on the user dashboard.
        $this->actingAs($this->member)->get('/dashboard')
            ->assertOk()
            ->assertSee('wa.me/2347048773865')
            ->assertSee('wa.me/2348123456789')
            ->assertDontSee('Say hi to start a conversation'); // old chat widget gone
    }
}
