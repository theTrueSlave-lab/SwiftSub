<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * P0-1: the 5-state transaction system must be explicit in the UI.
 * `processing` is an indeterminate outcome: amber pill, trust copy, and no
 * PDF receipt until the transaction is successful.
 */
class TransactionStatusUiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();
    }

    private function transaction(string $status, string $reference, string $serviceType = 'data'): Transaction
    {
        return Transaction::create([
            'user_id' => $this->user->id,
            'reference' => $reference,
            'service_type' => $serviceType,
            'amount' => '500.00',
            'fee' => '0.00',
            'discount' => '0.00',
            'total_debited' => '500.00',
            'status' => $status,
            'recipient_details' => ['network' => 'MTN', 'phone' => '08031234567'],
        ]);
    }

    public function test_processing_transaction_renders_amber_pill_and_trust_copy_without_receipt(): void
    {
        $tx = $this->transaction(Transaction::STATUS_PROCESSING, 'PROC-UI-1');

        $response = $this->actingAs($this->user)->get("/transactions/{$tx->id}");

        $response->assertOk()
            ->assertSee('PROC-UI-1')
            ->assertSee('Processing')
            ->assertSee('ss-pill-warning', escape: false)       // warning pill
            ->assertSee('Confirming with network/provider')
            ->assertSee('funds are safely held, not lost')
            ->assertSee('Do not re-purchase')
            ->assertDontSee('Download receipt');
    }

    public function test_successful_transaction_shows_receipt_download(): void
    {
        $tx = $this->transaction(Transaction::STATUS_SUCCESSFUL, 'OK-UI-1');

        $this->actingAs($this->user)->get("/transactions/{$tx->id}")
            ->assertOk()
            ->assertSee('Download receipt');
    }

    public function test_index_lists_every_state_and_filters_processing(): void
    {
        foreach (['pending', 'processing', 'successful', 'failed', 'refunded'] as $i => $status) {
            $this->transaction($status, 'STATE-'.$i.'-'.strtoupper($status));
        }

        $all = $this->actingAs($this->user)->get('/transactions');
        $all->assertOk();
        foreach (['Pending', 'Processing', 'Successful', 'Failed', 'Refunded'] as $label) {
            $all->assertSee($label);
        }

        $this->actingAs($this->user)->get('/transactions?status=processing')
            ->assertOk()
            ->assertSee('STATE-1-PROCESSING')
            ->assertDontSee('STATE-2-SUCCESSFUL');
    }

    public function test_index_empty_filter_uses_empty_state(): void
    {
        $this->actingAs($this->user)->get('/transactions?status=failed')
            ->assertOk()
            ->assertSee('No transactions yet');
    }

    public function test_customer_detail_does_not_leak_vendor_internals(): void
    {
        $tx = $this->transaction(Transaction::STATUS_REFUNDED, 'LEAK-UI-1');
        $tx->forceFill([
            'provider_slug' => 'internal-vendor-slug',
            'vendor_response_payload' => ['error' => '{"trace":"SQLSTATE[HY000] secret vendor stack"}'],
        ])->save();

        $this->actingAs($this->user)->get("/transactions/{$tx->id}")
            ->assertOk()
            ->assertDontSee('internal-vendor-slug')
            ->assertDontSee('SQLSTATE')
            ->assertSee('returned to your wallet');
    }
}
