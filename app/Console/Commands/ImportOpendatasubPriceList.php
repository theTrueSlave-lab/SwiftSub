<?php

namespace App\Console\Commands;

use App\Models\ApiProvider;
use App\Models\Service;
use Illuminate\Console\Command;

/**
 * Imports the OpenDataSub data price list (opendatasub.com — parsed from
 * their "New Price List" PDF, Sept 2026) into the live catalog:
 *
 *   php artisan opendatasub:import-pricelist                # import + keep matched sell prices
 *   php artisan opendatasub:import-pricelist --markup=5     # NEW plans priced at cost + 5%
 *
 * What it does:
 *  • Upserts the `opendatasub` provider row (Token-VTU driver — same wire
 *    contract as Alrahuz: /data/ + /topup/ + Token auth; their Network List
 *    IDs are identical: MTN=1 GLO=2 9MOBILE=3 AIRTEL=4).
 *  • Keeps the OpenDataSub token on the OpenDataSub provider row — set it
 *    under Admin → API Providers → OpenDataSub → API key.
 *  • For every plan: matches an internal Service by (network, type, size,
 *    validity) → creates when new; existing SELL prices are preserved.
 *  • Every plan gets a provider_service_code mapping WITH vendor_cost, so the
 *    runtime router pools it cheapest-first and fails over automatically.
 *
 * Rows the PDF garbled were SKIPPED — see uploads/opendatasub-skipped.json.
 */
class ImportOpendatasubPriceList extends Command
{
    /** @var array<int, string> */
    private const NETWORK_IDS = [
        'MTN'     => '1',
        'GLO'     => '2',
        '9MOBILE' => '3',
        'AIRTEL'  => '4',
    ];

    protected $signature = 'opendatasub:import-pricelist
                            {--json=database/opendatasub-pricelist.json : Path to the parsed price list}
                            {--markup=3.5 : Percent markup applied to NEW plans\' selling price}';

    protected $description = 'Import OpenDataSub data price list (plan IDs + costs) into the catalog';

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
        // OpenDataSub credentials belong only to the OpenDataSub provider row.
        // Never copy or read them from Alrahuz metadata.
        $apiKey = (string) (ApiProvider::where('slug', 'opendatasub')->value('api_key') ?? '');

        $provider = ApiProvider::updateOrCreate(
            ['slug' => 'opendatasub'],
            [
                'name'       => 'OpenDataSub',
                'driver'     => ApiProvider::DRIVER_OPENDATASUB,
                'base_url'   => 'https://opendatasub.com/api',
                'api_key'    => $apiKey,
                'secret_key' => '',
                'priority'   => 40, // below Maskawa (45) and Alrahuz (50)
                'is_active'  => true,
                'is_sandbox' => ! filled($apiKey),
                'meta'       => ['network_ids' => self::NETWORK_IDS],
            ],
        );

        $markup  = (float) $this->option('markup');
        $created = $updated = 0;

        foreach ($plans as $plan) {
            $subcategory = strtoupper((string) $plan['type']);
            $name = $this->planName((float) $plan['size'], (string) $plan['unit'], (int) $plan['days']);

            $service = Service::query()
                ->where('category', 'data')
                ->where('network_or_provider', $plan['network'])
                ->where('type_or_subcategory', $subcategory)
                ->where('name', $name)
                ->first();

            $data = [
                'face_value'      => (float) $plan['size'],
                'face_value_unit' => (string) $plan['unit'],
                'status'          => 'active',
            ];

            if ($service) {
                $service->update($data); // selling price preserved; cost = cheapest pool cost (below)
                $updated++;
            } else {
                $data['selling_price'] = $this->markupPrice((float) $plan['cost'], $markup);
                $data['cost_price']    = (float) $plan['cost'];
                $data['plan_code']     = (string) $plan['id'];
                $service = Service::create(array_merge($data, [
                    'category'            => 'data',
                    'network_or_provider' => $plan['network'],
                    'type_or_subcategory' => $subcategory,
                    'name'                => $name,
                ]));
                $created++;
            }

            \App\Models\ProviderServiceCode::updateOrCreate(
                ['service_id' => $service->id, 'api_provider_id' => $provider->id],
                [
                    'provider_plan_code'  => (string) $plan['id'],
                    'provider_service_id' => 'ODS-'.$plan['id'],
                    'vendor_cost'         => (float) $plan['cost'],
                    'is_active'           => true,
                ],
            );
        }

        // ── 2. Pool routing: margin guard + catalogue cost = cheapest ──
        $switched = app(ImportBilaldasubPriceList::class)->applyCheapestProviderRouting('data');

        $this->info(sprintf(
            'OpenDataSub import complete: %d plans (%d new, %d updated) · provider "%s" (%s) · pool routing adjusted %d mapping(s).',
            count($plans), $created, $updated,
            $provider->name,
            $provider->is_sandbox ? 'sandbox — paste a live token in Admin → API Providers' : 'LIVE (token found: '.substr($apiKey, 0, 6).'…'.substr($apiKey, -4).')',
            $switched,
        ));

        return self::SUCCESS;
    }

    private function planName(float $size, string $unit, int $days): string
    {
        $sizeLabel = (fmod($size, 1.0) === 0.0 ? (string) (int) $size : (string) $size).$unit;

        return match (true) {
            $days === 0   => "{$sizeLabel} - No expiry",
            $days === 1   => "{$sizeLabel} - 1 day",
            $days === 365 => "{$sizeLabel} - 1 year",
            default       => "{$sizeLabel} - {$days} days",
        };
    }

    /** Cost + markup, rounded UP to the nearest ₦5. */
    private function markupPrice(float $cost, float $percent): float
    {
        return ceil(($cost * (1 + $percent / 100)) / 5) * 5;
    }
}
