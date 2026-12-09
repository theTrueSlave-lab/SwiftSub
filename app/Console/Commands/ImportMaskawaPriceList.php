<?php

namespace App\Console\Commands;

use App\Models\ApiProvider;
use App\Models\Service;
use Illuminate\Console\Command;

/**
 * Imports the Maskawa Sub price list (maskawasubapi.com — parsed from their
 * "New Price List" PDF, Sept 2026) into the live catalog:
 *
 *   php artisan maskawa:import-pricelist                # import + keep matched sell prices
 *   php artisan maskawa:import-pricelist --markup=5     # NEW plans priced at cost + 5%
 *
 * What it does:
 *  • Upserts the `maskawa` provider row (Token-VTU driver — same wire contract
 *    as Alrahuz) with their network IDs (MTN=1 GLO=2 9MOBILE=3 AIRTEL=4),
 *    sandbox until you paste a live token (Admin → API Providers → Edit).
 *  • For every plan: matches an internal Service by (network, type, size,
 *    validity) → updates its cost + attaches Maskawa's numeric Data ID;
 *    or creates it when new. Existing SELL prices are preserved.
 *  • Every plan gets a provider_service_code mapping WITH vendor_cost, so the
 *    runtime router pools it cheapest-first with Alrahuz/Afrisub/OpenDataSub
 *    and fails over automatically when a provider is down.
 *
 * Rows the PDF garbled (scrambled decimals / missing validity) were SKIPPED —
 * see uploads/maskawa-skipped.json; add them by hand in Admin → API Providers
 * → Maskawa → Plans if you want them.
 */
class ImportMaskawaPriceList extends Command
{
    /** @var array<int, string> */
    private const NETWORK_IDS = [
        'MTN'     => '1',
        'GLO'     => '2',
        '9MOBILE' => '3',
        'AIRTEL'  => '4',
    ];

    protected $signature = 'maskawa:import-pricelist
                            {--json=database/maskawa-pricelist.json : Path to the parsed price list}
                            {--markup=3.5 : Percent markup applied to NEW plans\' selling price}';

    protected $description = 'Import Maskawa Sub price list (data-plan IDs + costs) into the catalog';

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
        $existingKey = ApiProvider::where('slug', 'maskawa')->value('api_key');
        $provider = ApiProvider::updateOrCreate(
            ['slug' => 'maskawa'],
            [
                'name'       => 'Maskawa Sub',
                'driver'     => ApiProvider::DRIVER_MASKAWA,
                'base_url'   => 'https://maskawasubapi.com/api',
                'api_key'    => (string) ($existingKey ?? ''),
                'secret_key' => '',
                'priority'   => 45, // below Alrahuz (50): ties in cost prefer Alrahuz
                'is_active'  => true,
                'is_sandbox' => ! filled($existingKey),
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
                    'provider_plan_code' => (string) $plan['id'],
                    'provider_service_id' => 'MSK-'.$plan['id'],
                    'vendor_cost'        => (float) $plan['cost'],
                    'is_active'          => true,
                ],
            );
        }

        // ── 2. Pool routing: margin guard + catalogue cost = cheapest ──
        $switched = app(ImportBilaldasubPriceList::class)->applyCheapestProviderRouting('data');

        $this->info(sprintf(
            'Maskawa import complete: %d plans (%d new, %d updated) · provider "%s" (%s) · pool routing adjusted %d mapping(s).',
            count($plans), $created, $updated,
            $provider->name,
            $provider->is_sandbox ? 'sandbox — paste a live token in Admin → API Providers' : 'LIVE',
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
