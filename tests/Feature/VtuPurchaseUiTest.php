<?php

namespace Tests\Feature;

use App\Models\PaymentGateway;
use App\Models\User;
use App\Models\VirtualAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Batch 1 UI contract:
 *  - a shared purchase shell with ZERO per-page <style> blocks or inline styles
 *  - live wallet balance on ALL five purchase screens
 *  - affordability gate wired to the pay button
 *  - accessible PIN dialog without the 8-second re-enable timer
 *  - PaymentPoint-only funding page without hard-coded personal bank details
 */
class VtuPurchaseUiTest extends TestCase
{
    use RefreshDatabase;

    private const BALANCE = 12345.67;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config(['vendor.sandbox' => true, 'paymentpoint.sandbox' => true]);

        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
        $this->user->wallet->forceFill(['main_balance' => (string) self::BALANCE])->save();
    }

    public function test_all_five_purchase_screens_render_the_wallet_balance(): void
    {
        foreach (['/services/data', '/services/airtime', '/services/education', '/services/cable', '/services/electricity'] as $url) {
            $this->actingAs($this->user)->get($url)
                ->assertOk()
                ->assertSee('12,345.67', escape: false)
                ->assertSee('Wallet');
        }
    }

    public function test_purchase_screens_have_no_per_page_style_blocks_or_inline_styles(): void
    {
        foreach (['data', 'airtime', 'cable', 'electricity', 'education'] as $view) {
            $source = file_get_contents(resource_path("views/services/{$view}.blade.php"));

            $this->assertStringNotContainsString('<style', $source, "{$view} still has a <style> block");
            $this->assertStringNotContainsString(' style=', $source, "{$view} still has inline style attributes");
        }
    }

    public function test_pay_button_is_gated_by_the_affordability_state(): void
    {
        $html = $this->actingAs($this->user)->get('/services/data')->assertOk()->getContent();

        $this->assertStringContainsString('walletBalance: 12345.67', $html);
        $this->assertStringContainsString('x-bind:disabled="!canPay"', $html);
        $this->assertStringContainsString('Insufficient balance', $html);
        $this->assertStringContainsString(route('wallet.fund'), $html);
    }

    public function test_pin_dialog_exposes_accessible_attributes_and_has_no_reenable_timer(): void
    {
        $html = $this->actingAs($this->user)->get('/services/data')->assertOk()->getContent();

        $this->assertStringContainsString('role="dialog"', $html);
        $this->assertStringContainsString('aria-modal="true"', $html);
        $this->assertStringContainsString('aria-labelledby="pin-dialog-title"', $html);
        $this->assertStringContainsString('trapTab', $html);
        $this->assertStringContainsString('Processing purchase', $html);

        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertStringNotContainsString(
            'setTimeout(() => { this.submitting = false; this.reset(); }, 8000)',
            $js,
            'the 8-second PIN re-enable timer must be gone',
        );
    }

    public function test_fund_page_is_paymentpoint_only_without_personal_bank_details(): void
    {
        $va = VirtualAccount::where('user_id', $this->user->id)
            ->where('provider', 'paymentpoint')
            ->firstOrFail();

        $response = $this->actingAs($this->user)->get('/wallet/fund');

        $response->assertOk()
            ->assertSee('Bank Transfer')
            ->assertSee($va->account_number)
            ->assertSee($va->bank_name)
            ->assertSee($va->account_name)
            ->assertSee('Transfers reflect automatically within 1–3 minutes', escape: false)
            ->assertDontSee('9026391374')
            ->assertDontSee('Smartcash')
            ->assertDontSee('Monnify')
            ->assertDontSee('wallet.fund.card');

        // The manual funding section is hidden until an admin configures it.
        $this->assertStringNotContainsString('Manual Funding', $response->getContent());
    }

    public function test_manual_funding_section_appears_only_when_configured(): void
    {
        $settings = app(\App\Services\SettingsService::class);
        $settings->set('manual_funding_bank', 'Test Bank');
        $settings->set('manual_funding_account_number', '0123456789');
        $settings->set('manual_funding_account_name', 'SwiftSub Test');

        $this->actingAs($this->user)->get('/wallet/fund')
            ->assertOk()
            ->assertSee('Manual Funding')
            ->assertSee('Test Bank')
            ->assertSee('0123456789')
            ->assertSee('SwiftSub Test');
    }

    public function test_fund_page_recent_deposits_use_status_pills(): void
    {
        \App\Models\PendingDeposit::create([
            'user_id' => $this->user->id,
            'reference' => 'PP-DEP-UI-1',
            'gateway_slug' => 'paymentpoint',
            'expected_amount' => '1500.00',
            'status' => \App\Models\PendingDeposit::STATUS_PENDING,
            'expires_at' => now()->addMinutes(30),
        ]);

        $html = $this->actingAs($this->user)->get('/wallet/fund')->assertOk()->getContent();

        $this->assertStringContainsString('PP-DEP-UI-1', $html);
        $this->assertStringContainsString('Pending', $html);
        $this->assertStringContainsString('ss-badge', $html);
    }

    public function test_payment_gateway_is_the_only_driver_backed_gateway(): void
    {
        $this->assertSame(['paymentpoint'], PaymentGateway::DRIVER_SLUGS);
        $this->assertSame(0, PaymentGateway::where('slug', 'monnify')->count());
    }
}
