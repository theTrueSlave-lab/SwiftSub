<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The customer-facing CSV statement must never expose margin/profit fields.
 */
class TransactionCsvExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_csv_export_excludes_profit(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $user = User::where('email', 'demo@swiftsub.ng')->firstOrFail();

        $tx = Transaction::create([
            'user_id' => $user->id,
            'reference' => 'CSV-EXPORT-001',
            'service_type' => 'data',
            'amount' => '999.00',
            'fee' => '0.00',
            'discount' => '0.00',
            'total_debited' => '999.00',
            'status' => Transaction::STATUS_SUCCESSFUL,
            'vendor_cost' => '800.00',
            'selling_price' => '999.00',
            'profit' => '199.01',
        ]);

        $response = $this->actingAs($user)->get('/transactions?export=csv');

        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString('Reference,Date,Service,Provider,Amount,"Total Debited",Status', $csv);
        $this->assertStringContainsString($tx->reference, $csv);
        $this->assertStringNotContainsString('Profit', $csv);
        $this->assertStringNotContainsString('199.01', $csv);
    }
}
