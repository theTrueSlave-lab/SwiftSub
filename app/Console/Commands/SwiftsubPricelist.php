<?php

namespace App\Console\Commands;

use App\Models\Service;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;

/**
 * Generate the CUSTOMER-FACING price list PDF from the live catalog.
 *
 *   php artisan swiftsub:pricelist           → storage/app/swiftsub-price-list.pdf
 *   php artisan swiftsub:pricelist --dump    → also print the table as text
 *                                              (paste this back for comparisons)
 *
 * Only ACTIVE services are listed, and ONLY selling prices — costs never
 * appear on a customer document.
 */
class SwiftsubPricelist extends Command
{
    protected $signature = 'swiftsub:pricelist
                            {--dump : Also print the price table as terminal text}';

    protected $description = 'Generate the SwiftSub customer price-list PDF (selling prices only)';

    private const NETWORK_ORDER = ['MTN', 'GLO', 'AIRTEL', '9MOBILE'];

    public function handle(): int
    {
        $rows = Service::query()
            ->where('status', 'active')
            ->orderByRaw("CASE category WHEN 'data' THEN 1 WHEN 'airtime' THEN 2 WHEN 'cable' THEN 3 WHEN 'electricity' THEN 4 WHEN 'education' THEN 5 ELSE 6 END")
            ->get()
            ->groupBy('category')
            ->map(fn ($group) => $this->orderCategory($group));

        if ($rows->isEmpty()) {
            $this->components->warn('No active services found — nothing to list.');

            return self::FAILURE;
        }

        if ($this->option('dump')) {
            foreach ($rows as $category => $services) {
                $this->components->twoColumnDetail(strtoupper($category), $services->count().' plans');
                foreach ($services as $s) {
                    $this->line('  '.$s->network_or_provider.' | '.str_pad((string) $s->type_or_subcategory, 18).' | '.str_pad($s->name, 38).' | '.number_format((float) $s->selling_price, 2));
                }
            }
        }

        $pdfPath = storage_path('app/swiftsub-price-list.pdf');
        Pdf::loadView('pricelist', [
            'generatedAt' => now(),
            'catalog' => $rows,
        ])->save($pdfPath);

        $this->components->info('✓ Customer price list written to '.$pdfPath);
        $this->components->twoColumnDetail('Plans listed', (string) $rows->flatten()->count());

        return self::SUCCESS;
    }

    /**
     * Sensible display order inside a category: data by network then type
     * then price; everything else alphabetically.
     *
     * @param  \Illuminate\Support\Collection<int, Service>  $services
     * @return \Illuminate\Support\Collection<int, Service>
     */
    private function orderCategory($services)
    {
        if ($services->first()?->category === Service::CATEGORY_DATA) {
            return $services->sort(fn ($a, $b) => [
                $this->networkRank($a->network_or_provider),
                (string) $a->type_or_subcategory,
                (float) $a->selling_price,
            ] <=> [
                $this->networkRank($b->network_or_provider),
                (string) $b->type_or_subcategory,
                (float) $b->selling_price,
            ])->values();
        }

        return $services->sort(fn ($a, $b) => [
            (string) $a->network_or_provider,
            $a->name,
        ] <=> [
            (string) $b->network_or_provider,
            $b->name,
        ])->values();
    }

    private function networkRank(string $network): int
    {
        $i = array_search(strtoupper($network), self::NETWORK_ORDER, true);

        return $i === false ? 99 : (int) $i;
    }
}
