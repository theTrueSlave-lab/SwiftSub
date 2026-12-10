<?php

namespace Tests\Feature;

use App\Models\Beneficiary;
use App\Models\Service;
use App\Models\User;
use App\Support\NetworkPrefixes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Network↔phone-prefix agreement gate (wrong-number purchase prevention)
 * + the "Save this number" beneficiary persistence path.
 *
 * The validation gate runs BEFORE any wallet debit: a mismatched purchase
 * must be rejected with a clear message and zero charge.
 */
class NetworkValidatorAndBeneficiaryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config(['vendor.sandbox' => true]);

        $this->user = User::create([
            'name'             => 'Validator Tester',
            'email'            => 'validator@test.ng',
            'phone'            => '08030000001',
            'password'         => 'password123',
            'transaction_pin'  => '1234',
            'is_active'        => true,
            'email_verified_at' => now(),
        ]);
        // Privileged attributes are not mass-assignable.
        $this->user->forceFill(['tier_level' => 3])->save();

        // Purchases that pass validation need balance; the PIN middleware
        // requires transaction_pin on every purchase POST.
        $this->user->wallet->forceFill(['main_balance' => 5000])->save();

        // A live data service so plan_id validation passes.
        Service::create([
            'category'             => 'data',
            'network_or_provider'  => 'MTN',
            'type_or_subcategory'  => 'SME',
            'name'                 => '1GB SME 30 days',
            'plan_code'            => 'M1',
            'face_value'           => 1,
            'face_value_unit'      => 'GB',
            'cost_price'           => 400,
            'selling_price'        => 500,
            'status'               => 'active',
        ]);
    }

    /* ── Prefix table ─────────────────────────────────────────────── */

    public function test_prefix_table_detects_every_current_gsm_prefix(): void
    {
        $expected = [
            'MTN'     => ['0703', '0704', '0706', '0803', '0806', '0810', '0813', '0814', '0816', '0903', '0906', '0913', '0916'],
            'GLO'     => ['0705', '0805', '0807', '0811', '0815', '0905', '0915'],
            'AIRTEL'  => ['0701', '0708', '0802', '0808', '0812', '0901', '0902', '0904', '0907', '0911', '0912'],
            '9MOBILE' => ['0809', '0817', '0818', '0908', '0909'],
        ];

        foreach ($expected as $network => $prefixes) {
            foreach ($prefixes as $prefix) {
                $this->assertSame($network, NetworkPrefixes::detect($prefix.'1234567'),
                    "{$prefix} should detect as {$network}");
            }
        }

        // 5-digit ex-Visafone prefixes win over the unassigned 0702 4-digit space.
        $this->assertSame('MTN', NetworkPrefixes::detect('07025123456'));
        $this->assertSame('MTN', NetworkPrefixes::detect('07026123456'));
    }

    public function test_prefix_table_rejects_invalid_and_non_gsm_numbers(): void
    {
        foreach (['07001234567', '08001234567', '08041234567', '08191234567', '07071234567'] as $bad) {
            $this->assertNull(NetworkPrefixes::detect($bad), "{$bad} is not a GSM prefix");
        }

        $this->assertNull(NetworkPrefixes::detect('0803123456'));    // 10 digits
        $this->assertNull(NetworkPrefixes::detect('2348031234567')); // international format
        $this->assertNull(NetworkPrefixes::detect('080312345678'));  // 12 digits
        $this->assertNull(NetworkPrefixes::detect(''));
    }

    /* ── Purchase gate (runs BEFORE any debit) ────────────────────── */

    public function test_data_purchase_rejects_wrong_network_before_charging(): void
    {
        $plan = Service::first();

        $response = $this->actingAs($this->user)->postJson(route('services.data.purchase'), [
            'network'  => 'MTN',
            'category' => 'SME',
            'plan_id'  => $plan->id,
            'phone'           => '08051234567', // GLO number
            'transaction_pin' => '1234',
        ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('GLO line', (string) $response->json('errors.network.0'));
        $this->assertSame(5000.0, (float) $this->user->wallet->fresh()->main_balance, 'no debit may happen on validation failure');
    }

    public function test_airtime_purchase_rejects_unknown_prefix(): void
    {
        $response = $this->actingAs($this->user)->postJson(route('services.airtime.purchase'), [
            'network' => 'MTN',
            'type'    => 'VTU',
            'amount'  => 500,
            'phone'          => '07001234567', // not a GSM prefix
            'transaction_pin' => '1234',
        ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('does not match any MTN', (string) $response->json('errors.phone.0'));
    }

    public function test_ported_ack_bypasses_mismatch_but_validation_uses_it(): void
    {
        $plan = Service::first();

        $response = $this->actingAs($this->user)->postJson(route('services.data.purchase'), [
            'network'    => 'MTN',
            'category'   => 'SME',
            'plan_id'    => $plan->id,
            'phone'      => '08051234567', // GLO number…
            'ported_ack'      => '1',           // …explicitly acknowledged as ported
            'transaction_pin' => '1234',
        ]);

        // Validation passed → money path ran (sandbox provider not mapped →
        // vendor failure + auto-refund). Business errors are 422 {status:error}
        // but carry NO validation 'errors' bag — that's the distinction.
        $response->assertStatus(422)->assertJsonPath('status', 'error');
        $this->assertArrayNotHasKey('errors', $response->json(), 'must NOT be a validation failure');
        $this->assertSame(5000.0, (float) $this->user->wallet->fresh()->main_balance, 'auto-refunded after vendor failure');
    }

    public function test_matching_network_passes_validation(): void
    {
        $plan = Service::first();

        $response = $this->actingAs($this->user)->postJson(route('services.data.purchase'), [
            'network'  => 'MTN',
            'category' => 'SME',
            'plan_id'  => $plan->id,
            'phone'           => '08031234567', // MTN ✓
            'transaction_pin' => '1234',
        ]);

        // Sandbox vendor not mapped → business failure (422, no errors bag),
        // which proves the network/phone validation itself passed.
        $response->assertStatus(422)->assertJsonPath('status', 'error');
        $this->assertArrayNotHasKey('errors', $response->json());
    }

    /* ── "Save this number" (was dead: checkbox never reached the form) ── */

    public function test_save_beneficiary_persists_on_purchase(): void
    {
        $plan = Service::first();

        $this->actingAs($this->user)->postJson(route('services.data.purchase'), [
            'network'           => 'MTN',
            'category'          => 'SME',
            'plan_id'           => $plan->id,
            'phone'             => '08031234567',
            'save_beneficiary'  => '1',
            'beneficiary_label' => 'Mum',
            'transaction_pin'   => '1234',
        ]);

        $this->assertSame(1, Beneficiary::where('user_id', $this->user->id)
            ->where('category', 'data')->where('value', '08031234567')->count(),
            'the number must be saved when the box is ticked');

        $saved = Beneficiary::first();
        $this->assertSame('Mum', $saved->label);
        $this->assertSame('MTN', $saved->network_or_provider);
    }

    public function test_unticked_box_saves_nothing(): void
    {
        $plan = Service::first();

        $this->actingAs($this->user)->postJson(route('services.data.purchase'), [
            'network'  => 'MTN',
            'category' => 'SME',
            'plan_id'  => $plan->id,
            'phone'           => '08031234567',
            'transaction_pin' => '1234',
        ]);

        $this->assertSame(0, Beneficiary::count());
    }
}
