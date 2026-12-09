<?php

namespace App\Console\Commands;

use App\Models\ApiProvider;
use App\Models\Service;
use Illuminate\Console\Command;

/**
 * Imports the Alrahuz Data price list (network IDs + numeric data-plan IDs +
 * cost prices) from database/alrahuz-pricelist.json into the live catalog:
 *
 *   php artisan alrahuz:import-pricelist                # import + keep matched sell prices
 *   php artisan alrahuz:import-pricelist --markup=5     # new plans priced at cost + 5%
 *   php artisan alrahuz:import-pricelist --prune        # also deactivate data plans NOT in the list
 *
 * What it does:
 *  • Upserts the `alrahuz` provider row (Token-VTU driver) with the REAL
 *    network IDs from their Network List (MTN=1 GLO=2 9MOBILE=3 AIRTEL=4),
 *    sandbox until you paste a live token (Admin → API Providers → Edit).
 *  • For every plan: matches an internal Service by (network, type, size,
 *    validity) → updates its cost price + attaches Alrahuz's numeric plan ID;
 *    or creates it when new. Existing SELL prices are preserved — set them
 *    in Admin → Services & Pricing.
 *  • Every imported plan gets a provider_service_code mapping, so purchases
 *    dispatch the exact {plan: <data id>} payload the moment the provider
 *    goes live.
 */
class ImportAlrahuzPriceList extends Command
{
    /** @var array<int, string> */
    private const NETWORK_IDS = [
        'MTN'     => '1',
        'GLO'     => '2',
        '9MOBILE' => '3',
        'AIRTEL'  => '4',
    ];

    protected $signature = 'alrahuz:import-pricelist
                            {--json=database/alrahuz-pricelist.json : Path to the parsed price list}
                            {--markup=3.5 : Percent markup applied to NEW plans\' selling price}
                            {--prune : Also deactivate internal data plans not present in the list}';

    protected $description = 'Import Alrahuz price list (network IDs + data-plan IDs + costs) into the catalog';

    public function handle(): int
    {
        $path = base_path((string) $this->option('json'));
        if (! is_file($path)) {
            $this->error("Price list not found at [{$path}].");

            return self::FAILURE;
        }

        /** @var array<int, array{id:int,network:string,type:string,cost:float,size:float,unit:string,days:int}> $plans */
        $plans = json_decode((string) file_get_contents($path), true);
        if (! is_array($plans) || $plans === []) {
            $this->error('Price list JSON is empty or malformed.');

            return self::FAILURE;
        }

        // ── 1. Provider row (Token-VTU driver, real network IDs) ──────
        $provider = ApiProvider::updateOrCreate(
            ['slug' => 'alrahuz'],
            [
                'name'       => 'Alrahuz Data',
                'driver'     => ApiProvider::DRIVER_ALRAHUZ,
                'base_url'   => 'https://alrahuzdata.com.ng/api',
                'api_key'    => ApiProvider::where('slug', 'alrahuz')->value('api_key') ?? '',
                'secret_key' => '',
                'priority'   => 50, // above the seeded sandbox rows (10/8/5)
                'is_active'  => true,
                'is_sandbox' => ! ApiProvider::where('slug', 'alrahuz')->whereNotNull('api_key')->where('api_key', '!=', '')->exists(),
                'meta'       => ['network_ids' => self::NETWORK_IDS],
            ],
        );

        $markup = (float) $this->option('markup');
        $created = $updated = 0;
        $importedIds = [];

        foreach ($plans as $plan) {
            $subcategory = strtoupper((string) $plan['type']);          // SME, GIFTING, CORPORATE GIFTING, DATA COUPONS, DATA SHARE
            $name = $this->planName($plan['size'], $plan['unit'], $plan['days']);

            $service = Service::query()
                ->where('category', 'data')
                ->where('network_or_provider', $plan['network'])
                ->where('type_or_subcategory', $subcategory)
                ->where('name', $name)
                ->first();

            $data = [
                'cost_price'      => $plan['cost'],
                'plan_code'       => (string) $plan['id'], // Alrahuz data ID
                'face_value'      => $plan['size'],
                'face_value_unit' => $plan['unit'],
                'status'          => 'active',
            ];

            if ($service) {
                // Preserve the admin's selling price on match.
                $service->update($data);
                $updated++;
            } else {
                $data['selling_price'] = $this->markupPrice($plan['cost'], $markup);
                $service = Service::create(array_merge($data, [
                    'category'              => 'data',
                    'network_or_provider'   => $plan['network'],
                    'type_or_subcategory'   => $subcategory,
                    'name'                  => $name,
                ]));
                $created++;
            }

            \App\Models\ProviderServiceCode::updateOrCreate(
                ['service_id' => $service->id, 'api_provider_id' => $provider->id],
                [
                    'provider_plan_code' => (string) $plan['id'],
                    'provider_service_id' => 'ALR-'.$plan['id'],
                    'vendor_cost'        => (float) $plan['cost'], // pool routing: cheapest-first + failover
                    'is_active'          => true,
                ],
            );

            $importedIds[] = $service->id;
        }

        // ── 2. Optional prune: deactivate demo data plans not in the list ──
        $pruned = 0;
        if ($this->option('prune')) {
            $pruned = Service::active()
                ->where('category', 'data')
                ->whereNotIn('id', $importedIds)
                ->update(['status' => 'inactive']);
        }

        // ── 3. Pool routing: margin guard + catalogue cost = cheapest ──
        $switched = app(\App\Console\Commands\ImportBilaldasubPriceList::class)->applyCheapestProviderRouting('data');

        $this->info(sprintf(
            'Alrahuz import complete: %d plans (%d new, %d updated) · provider "%s" (%s) · network IDs %s · pool routing adjusted %d mapping(s).%s',
            count($plans), $created, $updated,
            $provider->name,
            $provider->is_sandbox ? 'sandbox — paste a live token in Admin → API Providers' : 'LIVE',
            json_encode(self::NETWORK_IDS),
            $switched,
            $pruned ? " · pruned {$pruned} demo data plans" : '',
        ));

        return self::SUCCESS;
    }

    private function planName(float $size, string $unit, int $days): string
    {
        $sizeLabel = (fmod($size, 1.0) === 0.0 ? (string) (int) $size : (string) $size).$unit;

        return match (true) {
            $days === 0     => "{$sizeLabel} - No expiry",
            $days === 1     => "{$sizeLabel} - 1 day",
            $days === 365   => "{$sizeLabel} - 1 year",
            default         => "{$sizeLabel} - {$days} days",
        };
    }

    /** Cost + markup, rounded UP to the nearest ₦5. */
    private function markupPrice(float $cost, float $percent): float
    {
        return ceil(($cost * (1 + $percent / 100)) / 5) * 5;
    }
}
