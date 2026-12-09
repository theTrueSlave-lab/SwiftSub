<?php

namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * swiftsub:pricelist — customer-facing PDF generation.
 * Cost prices must NEVER appear in the output (customer document).
 */
class SwiftsubPricelistTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        @unlink(storage_path('app/swiftsub-price-list.pdf'));
        parent::tearDown();
    }

    private function seedCatalog(): void
    {
        Service::create([
            'category' => 'data', 'network_or_provider' => 'MTN',
            'type_or_subcategory' => 'CORPORATE GIFTING', 'name' => 'MTN 1GB (CG)',
            'face_value' => 1, 'face_value_unit' => 'GB',
            'cost_price' => 285.00, 'selling_price' => 350.00, 'status' => 'active',
        ]);
        Service::create([
            'category' => 'data', 'network_or_provider' => 'MTN',
            'type_or_subcategory' => 'SME', 'name' => 'MTN 2GB (SME)',
            'face_value' => 2, 'face_value_unit' => 'GB',
            'cost_price' => 480.00, 'selling_price' => 600.00, 'status' => 'active',
        ]);
        Service::create([
            'category' => 'data', 'network_or_provider' => 'GLO',
            'type_or_subcategory' => 'GIFTING', 'name' => 'GLO 500MB',
            'face_value' => 0.5, 'face_value_unit' => 'GB',
            'cost_price' => 150.00, 'selling_price' => 200.00, 'status' => 'active',
        ]);
        Service::create([ // inactive → must NOT be listed
            'category' => 'data', 'network_or_provider' => 'GLO',
            'type_or_subcategory' => 'GIFTING', 'name' => 'GLO 1GB HIDDEN',
            'face_value' => 1, 'face_value_unit' => 'GB',
            'cost_price' => 300.00, 'selling_price' => 350.00, 'status' => 'inactive',
        ]);
        Service::create([
            'category' => 'airtime', 'network_or_provider' => 'AIRTEL',
            'type_or_subcategory' => 'VTU', 'name' => 'AIRTEL Airtime (VTU)',
            'face_value' => null, 'face_value_unit' => 'NGN',
            'cost_price' => 98.00, 'selling_price' => 100.00, 'status' => 'active',
        ]);
    }

    public function test_generates_pdf_and_lists_active_plans_only(): void
    {
        $this->seedCatalog();
        @unlink(storage_path('app/swiftsub-price-list.pdf'));

        $this->artisan('swiftsub:pricelist --dump')
            ->expectsOutputToContain('MTN 1GB (CG)')
            ->expectsOutputToContain('MTN 2GB (SME)')
            ->expectsOutputToContain('GLO 500MB')
            ->expectsOutputToContain('AIRTEL Airtime (VTU)')
            ->doesntExpectOutputToContain('GLO 1GB HIDDEN')
            ->assertSuccessful();

        $pdf = storage_path('app/swiftsub-price-list.pdf');
        $this->assertFileExists($pdf);
        $this->assertGreaterThan(3000, filesize($pdf), 'PDF should have real content');
    }

    public function test_costs_never_appear_in_the_customer_list(): void
    {
        $this->seedCatalog();

        $this->artisan('swiftsub:pricelist')->assertSuccessful();

        // The PDF is rendered from this exact view, so asserting on the HTML
        // is asserting on what the customer sees. Costs must never appear.
        $html = view('pricelist', [
            'generatedAt' => now(),
            'catalog' => Service::query()->where('status', 'active')
                ->orderByRaw("CASE category WHEN 'data' THEN 1 WHEN 'airtime' THEN 2 WHEN 'cable' THEN 3 WHEN 'electricity' THEN 4 WHEN 'education' THEN 5 ELSE 6 END")
                ->get()->groupBy('category'),
        ])->render();

        foreach (['285.00', '480.00', '150.00', '98.00'] as $cost) {
            $this->assertStringNotContainsString($cost, $html, "cost {$cost} leaked into the customer price list");
        }
        $this->assertStringContainsString('350.00', $html, 'selling price should be printed');
        $this->assertStringContainsString('₦', $html);
    }
}
