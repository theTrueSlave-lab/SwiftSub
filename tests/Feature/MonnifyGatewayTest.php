<?php

namespace Tests\Feature;

use App\Models\PaymentGateway;
use App\Models\User;
use App\Models\VirtualAccount;
use App\Services\MonnifyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Monnify gateway driver — mirrors the PaymentPoint webhook guarantees:
 * signature gate (valid accepted / tampered rejected), idempotent credit,
 * sandbox end-to-end, Test-button slug dispatch, funding-page options.
 */
class MonnifyGatewayTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'mon_test_secret';

    private PaymentGateway $monnify;

    protected function setUp(): void
    {
        parent::setUp();

        config(['paymentpoint.sandbox' => true, 'vendor.sandbox' => true]);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->monnify = PaymentGateway::where('slug', 'monnify')->firstOrFail();
        $this->monnify->forceFill([
            'is_active'  => true,
            'is_sandbox' => true,
            'secret_key' => self::SECRET,   // sandbox + secret → signature checks work
        ])->save();
    }

    private function demo(): User
    {
        return User::where('email', 'demo@swiftsub.ng')->firstOrFail();
    }

    private function signedHeaders(array $payload, string $secret = self::SECRET): array
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        return ['Content-Type' => 'application/json', 'monnify-signature' => hash_hmac('sha512', $body, $secret)];
    }

    /* ── signature gate ──────────────────────────────────────────── */

    public function test_valid_signature_credits_wallet_and_replay_is_idempotent(): void
    {
        $user = $this->demo();
        $va = app(MonnifyService::class)->ensureVirtualAccount($user);   // sandbox DVA

        $payload = [
            'eventType' => 'SUCCESSFUL_TRANSACTION',
            'eventData' => [
                'product' => ['reference' => 'MON-TRF-001'],
                'amountPaid' => 2500,
                'destinationAccountInformation' => ['accountNumber' => $va->account_number],
            ],
        ];

        $this->postJson('/webhook/monnify', $payload, $this->signedHeaders($payload))
            ->assertOk()->assertJson(['status' => 'success']);

        $this->assertEquals(2500.0, (float) $user->wallet->fresh()->main_balance);

        // Replay → 200, no double credit.
        $this->postJson('/webhook/monnify', $payload, $this->signedHeaders($payload))->assertOk();
        $this->assertEquals(2500.0, (float) $user->wallet->fresh()->main_balance);
    }

    /**
     * Monnify reserved accounts send a STABLE product.reference (the merchant
     * account reference) on every transfer. The ledger idempotency key must be
     * the per-transfer paymentReference, otherwise every deposit after the
     * first is silently swallowed as a duplicate.
     */
    public function test_same_product_reference_credits_each_distinct_payment_reference(): void
    {
        $user = $this->demo();
        $va = app(MonnifyService::class)->ensureVirtualAccount($user);

        $payloadFor = fn (string $paymentReference, float $amount): array => [
            'eventType' => 'SUCCESSFUL_TRANSACTION',
            'eventData' => [
                'product' => ['reference' => 'swiftsub-user-'.$user->id], // stable per account
                'paymentReference' => $paymentReference,
                'amountPaid' => $amount,
                'destinationAccountInformation' => ['accountNumber' => $va->account_number],
            ],
        ];

        $first = $payloadFor('MON-PAY-AAA', 1500);
        $this->postJson('/webhook/monnify', $first, $this->signedHeaders($first))->assertOk();
        $this->assertEquals(1500.0, (float) $user->wallet->fresh()->main_balance);

        // Replay of the SAME paymentReference remains idempotent.
        $this->postJson('/webhook/monnify', $first, $this->signedHeaders($first))->assertOk();
        $this->assertEquals(1500.0, (float) $user->wallet->fresh()->main_balance);

        // A second transfer (new paymentReference, same product.reference) must credit.
        $second = $payloadFor('MON-PAY-BBB', 2500);
        $this->postJson('/webhook/monnify', $second, $this->signedHeaders($second))->assertOk();
        $this->assertEquals(4000.0, (float) $user->wallet->fresh()->main_balance);
    }

    public function test_tampered_signature_is_rejected_before_ledger(): void
    {
        $user = $this->demo();

        $payload = [
            'eventType' => 'SUCCESSFUL_TRANSACTION',
            'eventData' => ['product' => ['reference' => 'MON-EVIL'], 'amountPaid' => 999999,
                'destinationAccountInformation' => ['accountNumber' => '12345']],
        ];

        $this->postJson('/webhook/monnify', $payload, array_merge($this->signedHeaders($payload, 'wrong-secret')))
            ->assertStatus(401);

        $this->postJson('/webhook/monnify', $payload, ['Content-Type' => 'application/json'])
            ->assertStatus(401); // no signature header at all

        $this->assertEquals(0, (float) $user->wallet->fresh()->main_balance);
    }

    public function test_non_deposit_events_are_acknowledged_without_touching_ledger(): void
    {
        $user = $this->demo();

        foreach (['SUCCESSFUL_DISBURSEMENT', 'SETTLEMENT'] as $type) {
            $payload = ['eventType' => $type, 'eventData' => ['amount' => 5000]];
            $this->postJson('/webhook/monnify', $payload, $this->signedHeaders($payload))
                ->assertOk()->assertJson(['status' => 'success', 'message' => 'Event ignored']);
        }

        $this->assertEquals(0, (float) $user->wallet->fresh()->main_balance);
    }

    public function test_card_deposit_reference_settles_via_webhook(): void
    {
        $user = $this->demo();

        // Sandbox card init (login → verified user path).
        $this->actingAs($user);
        $user->forceFill(['email_verified_at' => now()])->save();
        $response = $this->post('/wallet/fund/card/monnify', ['amount' => 1000]);
        $response->assertRedirect();

        $deposit = \App\Models\PendingDeposit::where('gateway_slug', 'monnify')->latest()->first();
        $this->assertNotNull($deposit);

        $payload = [
            'eventType' => 'SUCCESSFUL_TRANSACTION',
            'eventData' => ['product' => ['reference' => $deposit->reference], 'amountPaid' => 1000],
        ];
        $this->postJson('/webhook/monnify', $payload, $this->signedHeaders($payload))->assertOk();

        $this->assertEquals(1000.0, (float) $user->wallet->fresh()->main_balance);
        $this->assertSame('completed', $deposit->fresh()->status);
    }

    /* ── sandbox simulation ─────────────────────────────────────── */

    public function test_sandbox_reserved_account_is_deterministic(): void
    {
        $user = $this->demo();
        $svc = app(MonnifyService::class);

        $a = $svc->ensureVirtualAccount($user);
        $b = $svc->ensureVirtualAccount($user);

        $this->assertSame($a->account_number, $b->account_number);
        $this->assertSame('monnify', $a->provider);
        $this->assertEquals(10, strlen($a->account_number));
        $this->assertTrue((bool) $a->raw_response['mode'] === true || $a->raw_response['mode'] === 'sandbox');
    }

    public function test_sandbox_access_token_is_never_called(): void
    {
        Http::fake();   // ANY unexpected HTTP fails loudly below
        app(MonnifyService::class)->ensureVirtualAccount($this->demo());
        $this->assertSame(0, count(Http::recorded()));
    }

    /* ── Test-button fix (regression) ───────────────────────────── */

    public function test_test_button_on_monnify_exercises_monnify_not_paymentpoint(): void
    {
        $admin = User::where('email', 'admin@swiftsub.ng')->firstOrFail();

        $response = $this->actingAs($admin)
            ->post("/admin/gateways/{$this->monnify->id}/test")
            ->assertRedirect();

        $messages = collect(session('admin.success') ? [session('admin.success')] : [])
            ->merge(session('admin.error') ? [session('admin.error')] : []);

        $this->assertTrue($messages->contains(fn ($m) => str_contains($m, 'Monnify test:')
            || str_contains($m, 'Monnify')), 'Test result must be Monnify-branded, got: '.$messages->implode(' | '));
        $this->assertFalse($messages->contains(fn ($m) => str_contains($m, 'PaymentPoint')),
            'Monnify test must not run PaymentPoint diagnostics.');
    }

    /* ── funding page options ───────────────────────────────────── */

    public function test_funding_page_shows_both_gateways_when_both_active(): void
    {
        $user = $this->demo();
        PaymentGateway::where('slug', 'paymentpoint')->update(['is_active' => true]);

        $this->actingAs($user)->get('/wallet/fund')
            ->assertOk()
            ->assertSee('Fund via PaymentPoint')
            ->assertSee('Fund via Monnify');
    }

    public function test_funding_page_shows_single_flow_without_picker_when_one_gateway(): void
    {
        $user = $this->demo();
        PaymentGateway::where('slug', 'paymentpoint')->update(['is_active' => false]); // only Monnify

        $this->actingAs($user)->get('/wallet/fund')
            ->assertOk()
            ->assertDontSee('Fund via PaymentPoint')   // no picker for the absent one
            ->assertSee('Bank Transfer')               // straight into Monnify's flow
            ->assertDontSee('Fund via Monnify');       // no self-labelled picker header
    }

    /* ── badge guard ────────────────────────────────────────────── */

    public function test_live_badge_renders_only_for_driven_gateways(): void
    {
        $admin = User::where('email', 'admin@swiftsub.ng')->firstOrFail();

        // Driver-less row with live keys must NOT show the badge text.
        $ghost = PaymentGateway::create([
            'name' => 'Ghost', 'slug' => 'ghost-gw', 'base_url' => 'https://ghost.example',
            'api_key' => 'k', 'secret_key' => 's', 'priority' => 1,
            'is_active' => true, 'is_sandbox' => false,
        ]);

        $html = $this->actingAs($admin)->get('/admin/gateways')->assertOk()->getContent();

        $ghostBlock = substr($html, strpos($html, 'ghost-gw'), 900);
        $this->assertStringNotContainsString('Real DVAs', $ghostBlock, 'undriven gateway must not show the LIVE badge');
    }
}
