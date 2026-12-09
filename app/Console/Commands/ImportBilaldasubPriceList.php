<?php

namespace App\Console\Commands;

use App\Models\ApiProvider;
use App\Models\ProviderServiceCode;
use App\Models\Service;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Bilaldasub price-list import + DATA price-comparison routing.
 *
 *   php artisan bilaldasub:import-pricelist              # from the bundled JSON snapshot
 *   php artisan bilaldasub:import-pricelist --from-api   # live: GET /api/v1/plans?data|cable|exam
 *   php artisan bilaldasub:import-pricelist --markup=4   # selling price for NEW plans
 *
 * Behaviour:
 *  • Upserts the `bilaldasub` provider (own driver, network IDs MTN=1 AIRTEL=2
 *    GLO=3 9MOBILE=4 — NOT Alrahuz's table), sandbox until a live key is set.
 *  • DATA:   matches internal services by network + size(±5%) + validity →
 *            stores Bilaldasub's cost on the mapping (vendor_cost) but keeps
 *            Bilaldasub INACTIVE — excluded from routing per admin request.
 *  • CABLE:  matches by plan-name tokens (Smallie/Jinja/Yanga/Compact/…) →
 *            maps Bilaldasub's integer plan IDs (inactive).
 *  • EXAM:   imports WAEC/NECO/NABTEB ONLY — JAMB UTME, JAMB Mock and Direct
 *            Entry are skipped entirely. Current SELL prices are never touched.
 *  • PRICE-COMPARISON (data): Bilaldasub is EXCLUDED — comparison is now
 *    2-way Alrahuz vs Afrisub only. Bilaldasub mappings stay inactive.
 */
class ImportBilaldasubPriceList extends Command
{
    private const NETWORK_IDS = ['MTN' => '1', 'AIRTEL' => '2', 'GLO' => '3', '9MOBILE' => '4'];

    /** Boards we import — everything else (JAMB*, Direct Entry) is skipped. */
    private const EXAM_BOARDS = ['WAEC', 'NECO', 'NABTEB'];

    protected $signature = 'bilaldasub:import-pricelist
                            {--json=database/bilaldasub-pricelist.json : Parsed price-list snapshot}
                            {--from-api : Fetch live from GET /api/v1/plans (needs a provider API key)}
                            {--markup=4 : Percent markup for NEW services\' selling price}';

    protected $description = 'Import Bilaldasub price list (data/cable/exam) — Bilaldasub excluded from cheapest routing';

    public function handle(): int
    {
        $list = $this->option('from-api') ? $this->fetchFromApi() : $this->loadJson();
        if ($list === null) {
            return self::FAILURE;
        }

        // ── Provider row ────────────────────────────────────────────────
        $hasKey = (string) ApiProvider::where('slug', 'bilaldasub')->value('api_key') !== '';
        $provider = ApiProvider::updateOrCreate(
            ['slug' => 'bilaldasub'],
            [
                'name'       => 'Bilaldasub',
                'driver'     => ApiProvider::DRIVER_BILALDASUB,
                'base_url'   => 'https://bilalsadasub.com/api',
                'api_key'    => ApiProvider::where('slug', 'bilaldasub')->value('api_key') ?? '',
                'secret_key' => '',
                'priority'   => 45, // below Alrahuz (50): ties resolve to Alrahuz
                'is_active'  => true,
                'is_sandbox' => ! $hasKey,
                'meta'       => ['network_ids' => self::NETWORK_IDS],
            ],
        );

        $counts = ['data' => 0, 'cable' => 0, 'exam' => 0];
        $counts['data'] = $this->importData($provider, $list['data'] ?? []);
        $counts['cable'] = $this->importCable($provider, $list['cable'] ?? []);
        $counts['exam']  = $this->importExam($provider, $list['exam'] ?? []);

        // REMOVED from routing comparison per admin request - deactivate Bilaldasub mappings so they never win
        ProviderServiceCode::where('api_provider_id', $provider->id)->update(['is_active' => false]);
        $switched = $this->applyCheapestProviderRouting('data');

        $this->info(sprintf(
            'Bilaldasub import: %d data mappings, %d cable mappings, %d exam mappings (WAEC/NECO/NABTEB only; JAMB*/DE skipped) · provider %s · cheapest-provider routing switched %d data plans.',
            $counts['data'], $counts['cable'], $counts['exam'],
            $provider->is_sandbox ? 'sandbox — add a live key in Admin → API Providers' : 'LIVE',
            $switched,
        ));

        return self::SUCCESS;
    }

    /* ── sources ─────────────────────────────────────────────────── */

    /** @return array<string, mixed>|null */
    private function loadJson(): ?array
    {
        $path = base_path((string) $this->option('json'));
        if (! is_file($path)) {
            $this->error("Price list not found at [{$path}].");

            return null;
        }

        return json_decode((string) file_get_contents($path), true) ?: null;
    }

    /** @return array<string, mixed>|null */
    private function fetchFromApi(): ?array
    {
        $provider = ApiProvider::where('slug', 'bilaldasub')->first();
        if (! $provider || $provider->api_key === '') {
            $this->error('--from-api needs a Bilaldasub API key (Admin → API Providers).');

            return null;
        }

        $list = [];
        foreach (['data', 'cable', 'exam'] as $type) {
            $res = Http::withToken($provider->api_key, 'Token')
                ->acceptJson()
                ->get(rtrim($provider->base_url, '/')."/api/v1/plans", [$type => 1]);
            if (! $res->successful()) {
                $this->error("plans?{$type} failed: HTTP ".$res->status());

                return null;
            }
            $list[$type] = $res->json($type, $res->json('data', []));
        }

        return $list;
    }

    /* ── importers ────────────────────────────────────────────────── */

    private function importData(ApiProvider $provider, array $plans): int
    {
        // Per-service closest-plan matching: exactly ONE Bilaldasub mapping per
        // internal service, always the closest (size ±5%, then validity) plan.
        $mapped = 0;
        Service::active()->where('category', 'data')->chunk(100, function ($services) use ($provider, $plans, &$mapped): void {
            foreach ($services as $service) {
                $best = null; $bestScore = null;
                foreach ($plans as $plan) {
                    if (($plan['network'] ?? '') !== $service->network_or_provider) {
                        continue;
                    }
                    $planMb = ($plan['unit'] ?? 'GB') === 'MB' ? (float) $plan['size'] : (float) $plan['size'] * 1024;
                    $svcMb  = $service->face_value_unit === 'MB' ? (float) $service->face_value : (float) $service->face_value * 1024;
                    if ($svcMb <= 0 || abs($planMb - $svcMb) / $svcMb > 0.05) {
                        continue; // outside ±5% size window
                    }
                    $score = abs($planMb - $svcMb) / 1024 + abs((int) ($plan['days'] ?? 0) - $this->validityDays($service)) / 30.0;
                    if ($bestScore === null || $score < $bestScore) {
                        $best = $plan; $bestScore = $score;
                    }
                }
                if ($best === null) {
                    continue;
                }

                ProviderServiceCode::updateOrCreate(
                    ['service_id' => $service->id, 'api_provider_id' => $provider->id],
                    [
                        'provider_plan_code' => (string) $best['id'],
                        'provider_service_id' => 'BIL-DATA-'.$best['id'],
                        'vendor_cost'         => (float) $best['cost'],
                        'is_active'           => true, // comparison below decides the winner
                    ],
                );
                $mapped++;
            }
        });

        return $mapped;
    }

    private function importCable(ApiProvider $provider, array $plans): int
    {
        $mapped = 0;
        foreach ($plans as $plan) {
            $service = $this->matchCableService($plan['provider'] ?? '', $plan['name'] ?? '');
            if (! $service) {
                continue;
            }

            ProviderServiceCode::updateOrCreate(
                ['service_id' => $service->id, 'api_provider_id' => $provider->id],
                [
                    'provider_plan_code' => (string) $plan['id'],
                    'provider_service_id' => 'BIL-CABLE-'.$plan['id'],
                    'vendor_cost'         => (float) ($plan['vendor_cost'] ?? $plan['cost'] ?? 0),
                    'is_active'           => true, // first live-capable provider for cable
                ],
            );
            // Keep services.cost_price aligned with the newly-mapped vendor cost.
            if ((float) ($plan['vendor_cost'] ?? 0) > 0 && (float) $service->cost_price <= 0) {
                $service->update(['cost_price' => $plan['vendor_cost']]);
            }
            $mapped++;
        }

        return $mapped;
    }

    private function importExam(ApiProvider $provider, array $plans): int
    {
        $mapped = 0;
        foreach ($plans as $plan) {
            $board = strtoupper((string) ($plan['board'] ?? $plan['name'] ?? ''));
            if (! in_array($board, self::EXAM_BOARDS, true)) {
                continue; // JAMB UTME / JAMB Mock / Direct Entry — skipped entirely
            }

            $service = Service::active()->where('category', 'education')
                ->where('network_or_provider', $board)->first();
            if (! $service) {
                // Spec: new boards need pricing approval first — never auto-activate at raw cost.
                $this->warn("  ↷ skipping {$board}: not in the catalogue — needs pricing approval before import.");

                continue;
            }

            ProviderServiceCode::updateOrCreate(
                ['service_id' => $service->id, 'api_provider_id' => $provider->id],
                [
                    'provider_plan_code' => (string) $plan['id'],
                    'provider_service_id' => 'BIL-EXAM-'.$plan['id'],
                    'vendor_cost'         => (float) ($plan['cost'] ?? 0),
                    'is_active'           => true,
                ],
            );
            $mapped++;
        }

        return $mapped;
    }

    /* ── matching (closest reasonable equivalent, not exact strings) ── */

    private function matchDataService(string $network, float $size, string $unit, int $days): ?Service
    {
        if ($network === '' || $size <= 0) {
            return null;
        }
        $mb = $unit === 'MB' ? $size : $size * 1024;

        return Service::active()->where('category', 'data')
            ->where('network_or_provider', $network)
            ->whereBetween('face_value', [$mb * 0.95 / 1024, $mb * 1.05 / 1024]) // ±5% on size
            ->get()
            ->filter(fn (Service $s) => $this->faceValueMb($s) >= $mb * 0.95 && $this->faceValueMb($s) <= $mb * 1.05)
            ->sortBy(fn (Service $s) => abs($this->validityDays($s) - $days) + abs($this->faceValueMb($s) - $mb) / 1024)
            ->first();
    }

    private function faceValueMb(Service $s): float
    {
        return $s->face_value_unit === 'MB' ? (float) $s->face_value : (float) $s->face_value * 1024;
    }

    private function validityDays(Service $s): int
    {
        if (preg_match('/(\d+)\s*day|(\d+)\s*month|1\s*year|no\s*expir/i', (string) $s->name, $m)) {
            if (isset($m[2])) {
                return (int) $m[2] * 30;
            }
            if (stripos((string) $s->name, 'year') !== false) {
                return 365;
            }
            if (stripos((string) $s->name, 'no expir') !== false) {
                return 0;
            }

            return (int) ($m[1] ?? 0);
        }

        return 30; // default bucket
    }

    private function matchCableService(string $providerName, string $planName): ?Service
    {
        // Token match on the distinguishing word (Yanga, Compact, Jinja, Nova…).
        $tokens = ['padi', 'yanga', 'confam', 'compact plus', 'compact', 'premium asia',
            'premiun asia', 'premium', 'premiun', 'smallie', 'jinja', 'jolli', 'max', 'supa',
            'nova', 'basic', 'smart', 'classic', 'super'];
        $name = strtolower($planName);
        $token = null;
        foreach ($tokens as $t) {
            if (str_contains($name, $t)) {
                $token = $t;
                break;
            }
        }
        if ($token === null) {
            return null;
        }
        $alias = str_replace('premiun', 'premium', $token);

        return Service::active()->where('category', 'cable')
            ->where('network_or_provider', strtoupper($providerName))
            ->get()
            ->first(fn (Service $s) => str_contains(strtolower(str_replace('dstv-', '', $s->name)), $alias)
                || str_contains(strtolower(str_replace('gotv-', '', $s->name)), $alias));
    }

    /* ── price-comparison routing (data only — spec item 4) ────────── */

    /**
     * For every service mapped by multiple providers with stored vendor costs,
     * activate the CHEAPEST mapping and deactivate the pricier one (kept for
     * instant switching). Also aligns services.cost_price to the winner.
     *
     * @return int number of plans whose active provider CHANGED
     */
    public function applyCheapestProviderRouting(string $category = 'data'): int
    {
        $switched = 0;

        // Offline providers (is_active=false, e.g. a demoted Bilaldasub) must
        // carry NO active mappings — otherwise flags lie even though runtime
        // routing already skips them. Deactivate first; their rows stay for
        // instant reactivation.
        ProviderServiceCode::where('is_active', true)
            ->whereHas('apiProvider', fn ($q) => $q->where('is_active', false))
            ->whereHas('service', fn ($q) => $q->where('category', $category))
            ->update(['is_active' => false]);

        Service::active()->where('category', $category)->chunk(100, function ($services) use (&$switched, $category): void {
            foreach ($services as $service) {
                $mappings = ProviderServiceCode::where('service_id', $service->id)
                    ->whereHas('apiProvider', fn ($q) => $q->where('is_active', true)->where('slug', '!=', 'bilaldasub'))
                    ->whereNotNull('vendor_cost')
                    ->with('apiProvider')
                    ->get();
                if ($mappings->isEmpty()) {
                    continue; // nothing costed among online providers — sandbox fallback serves it
                }

                // MARGIN GUARD (global): never activate a mapping whose vendor
                // cost would make the sale zero-or-negative margin — even as a
                // sole survivor (protects setups like WAEC epin at a loss).
                $profitable = $mappings
                    ->filter(fn ($m) => (float) $m->vendor_cost < (float) $service->selling_price);

                // POOL semantics: every PROFITABLE mapping stays active so the
                // runtime router can fail over between them cheapest-first
                // (a paused provider's plan is a click away from rejoining).
                // Unprofitable rows are parked inactive (margin guard) — they
                // would sell at a loss, so they never enter the pool.
                foreach ($mappings as $m) {
                    $should = $profitable->firstWhere('id', $m->id) !== null;
                    if ($m->is_active !== $should) {
                        $m->update(['is_active' => $should]);
                        $switched++;
                    }
                }

                // Catalogue cost mirrors the CHEAPEST active mapping so the
                // admin's pricing floor and margin reports stay honest.
                if ($profitable->isNotEmpty()) {
                    $cheapest = (float) $profitable->sortBy('vendor_cost')->first()->vendor_cost;
                    if ((float) $service->cost_price !== $cheapest) {
                        $service->update(['cost_price' => $cheapest]);
                    }
                }
            }
        });

        return $switched;
    }
}
