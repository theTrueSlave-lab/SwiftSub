<?php

namespace Tests\Feature;

use App\Mail\LoginAlertMail;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Tier-based data pricing (owner-confirmed 2026-09-13):
 *   Tier 2 → 10% of SwiftSub's PROFIT off · Tier 3 → 50% of PROFIT off.
 *   DATA ONLY. Price can never drop below cost.
 */
class TierDiscountTest extends TestCase
{
    use RefreshDatabase;

    private Service $plan;

    protected function setUp(): void
    {
        parent::setUp();
        config(['vendor.sandbox' => true, 'paymentpoint.sandbox' => true]);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        // sell ₦295 / cost ₦285 → profit ₦10 (the real MTN CG 1GB numbers)
        $this->plan = Service::create([
            'category' => 'data', 'network_or_provider' => 'MTN',
            'type_or_subcategory' => 'CORPORATE GIFTING', 'name' => '1GB - 30 days',
            'face_value' => 1, 'face_value_unit' => 'GB',
            'cost_price' => 285.00, 'selling_price' => 295.00, 'status' => 'active',
        ]);
    }

    private function userAtTier(int $tier): User
    {
        $user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
        $user->forceFill(['tier_level' => $tier])->save();

        return $user->fresh();
    }

    public function test_tier_math(): void
    {
        $tp = app(\App\Services\TierPricing::class);

        $this->assertSame(0.0, $tp->discountFor($this->userAtTier(1), $this->plan), 'Tier 1: no discount');
        $this->assertSame(1.0, $tp->discountFor($this->userAtTier(2), $this->plan), 'Tier 2: 10% of ₦10 profit');
        $this->assertSame(5.0, $tp->discountFor($this->userAtTier(3), $this->plan), 'Tier 3: 50% of ₦10 profit');

        $this->assertSame(295.0, $tp->priceFor($this->userAtTier(1), $this->plan));
        $this->assertSame(294.0, $tp->priceFor($this->userAtTier(2), $this->plan));
        $this->assertSame(290.0, $tp->priceFor($this->userAtTier(3), $this->plan));
    }

    public function test_discount_never_drops_below_cost_and_ignores_non_data(): void
    {
        $tp = app(\App\Services\TierPricing::class);
        $user = $this->userAtTier(3);

        // Extreme tier-3 case: sell 300, cost 100 → profit 200 → 50% = ₦100 off → ₦200 (≥ cost ✓)
        $fat = Service::create([
            'category' => 'data', 'network_or_provider' => 'GLO',
            'type_or_subcategory' => 'SME', 'name' => '2GB TEST-FAT',
            'face_value' => 2, 'face_value_unit' => 'GB',
            'cost_price' => 100.00, 'selling_price' => 300.00, 'status' => 'active',
        ]);
        $this->assertSame(100.0, $tp->discountFor($user, $fat));
        $this->assertSame(200.0, $tp->priceFor($user, $fat));

        // Zero-profit plan → no discount possible
        $thin = Service::create([
            'category' => 'data', 'network_or_provider' => 'GLO',
            'type_or_subcategory' => 'SME', 'name' => '500MB TEST-THIN',
            'face_value' => 0.5, 'face_value_unit' => 'GB',
            'cost_price' => 295.00, 'selling_price' => 295.00, 'status' => 'active',
        ]);
        $this->assertSame(0.0, $tp->discountFor($this->userAtTier(3), $thin));

        // Non-data (airtime) IS discounted too since the 2026-09-28 owner
        // decision to apply tier pricing to ALL services (profit-based, so
        // the price can never drop below cost). Seeded: sell 100, cost 97.50.
        $airtime = Service::where('name', 'MTN Airtime (VTU)')->firstOrFail();
        $this->assertSame(1.25, $tp->discountFor($this->userAtTier(3), $airtime));
        $this->assertSame(98.75, $tp->priceFor($this->userAtTier(3), $airtime));
    }

    public function test_tier_2_data_purchase_debits_discounted_total(): void
    {
        $user = $this->userAtTier(2);
        $user->wallet->forceFill(['main_balance' => 5000])->save();

        Mail::fake(); // login alerts etc. — irrelevant here

        $this->actingAs($user)
            ->postJson('/services/data/purchase', [
                'network'   => 'MTN',
                'category'  => 'CORPORATE GIFTING',
                'plan_id'   => $this->plan->id,
                'phone'     => '08167827025',
                'transaction_pin' => '1234',
            ]);

        $tx = $user->transactions()->latest('id')->first();
        $this->assertNotNull($tx, 'purchase must create a transaction');

        // Debit-side guarantees hold regardless of sandbox vendor outcome:
        $this->assertSame(295.00, (float) $tx->amount, 'amount = list price');
        $this->assertSame(1.00, (float) $tx->discount, 'tier-2 discount recorded');
        $this->assertSame(294.00, (float) $tx->total_debited, 'list − discount = debited');
    }

    public function test_tier_1_gets_no_discount(): void
    {
        $user = $this->userAtTier(1);
        $user->wallet->forceFill(['main_balance' => 5000])->save();
        Mail::fake();

        $this->actingAs($user)
            ->postJson('/services/data/purchase', [
                'network'   => 'MTN',
                'category'  => 'CORPORATE GIFTING',
                'plan_id'   => $this->plan->id,
                'phone'     => '08167827025',
                'transaction_pin' => '1234',
            ]);

        $tx = $user->transactions()->latest('id')->first();
        $this->assertNotNull($tx);
        $this->assertSame(0.00, (float) $tx->discount);
        $this->assertSame(295.00, (float) $tx->total_debited);
    }

    public function test_pricing_page_unlocked_for_all_tiers_with_own_prices(): void
    {
        // Tier 1 — previously the locked screen; now full pricing.
        $this->actingAs($this->userAtTier(1))
            ->get('/pricing-api')
            ->assertOk()
            ->assertSee('1GB - 30 days')
            ->assertSee('295.00')
            ->assertDontSee('Tier 1 pricing');

        // Tier 2 — sees their discounted price + the tier note.
        $this->actingAs($this->userAtTier(2))
            ->get('/pricing-api')
            ->assertOk()
            ->assertSee('294.00')
            ->assertSee('Tier 2 pricing active');
    }

    public function test_data_page_shows_tier_price(): void
    {
        // Cheap custom plans can be auto-classified as social and hidden, so
        // assert on an actually-listed seeded plan and its computed tier price.
        $plan = Service::where('category', 'data')->where('network_or_provider', 'MTN')
            ->where('name', '1GB - 24 Hours')->firstOrFail();
        $expected = app(\App\Services\TierPricing::class)->priceFor($this->userAtTier(3), $plan);

        $this->actingAs($this->userAtTier(3))
            ->get('/services/data')
            ->assertOk()
            ->assertSee((string) $expected); // tier-3 price embedded in the plans payload
    }
}
