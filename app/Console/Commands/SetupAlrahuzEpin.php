<?php

namespace App\Console\Commands;

use App\Models\ApiProvider;
use App\Models\ProviderServiceCode;
use App\Models\Service;
use Illuminate\Console\Command;

/**
 * One-shot cutover: Alrahuz exam-pin mappings + Bilaldasub demotion.
 *
 *   php artisan alrahuz:setup-epin
 *
 * ① EPIN MAPPINGS (Alrahuz driver, board-routed hosts):
 *      WAEC   → alrahuzdata.com.ng  cost ₦5,300
 *      NECO   → opendatasub.com     cost ₦2,100
 *      NABTEB → opendatasub.com     cost ₦    870
 *    MARGIN GUARD: a mapping is activated ONLY where sell > cost. Anything
 *    at zero/negative margin is left INACTIVE and flagged for a price
 *    adjustment — never routed live at a loss.
 *
 * ② BILALDASUB DEMOTION: provider is_active=false (driver, migrations and
 *    mappings all retained — ready to reactivate). Cable/education fall back
 *    to the remaining active mappings; Alrahuz has no cable endpoint in our
 *    driver (throws) so cable is served by the remaining sandbox mappings.
 *
 * ③ DATA COMPARISON RE-RUN between the remaining LIVE providers (Alrahuz vs
 *    Afrisub — inactive providers are excluded automatically).
 */
class SetupAlrahuzEpin extends Command
{
    /** Board → [host label, vendor cost from the live pricing page]. */
    private const EPIN = [
        'WAEC'   => 5150.00, // from Alrahuz (cheaper than opendatasub's 5300)
        'NECO'   => 2010.00,
        'NABTEB' => 870.00,
    ];

    protected $signature = 'alrahuz:setup-epin';

    protected $description = 'Set up Alrahuz exam-pin mappings (margin-guarded) and demote Bilaldasub';

    public function handle(): int
    {
        $alrahuz = ApiProvider::where('slug', 'alrahuz')->first();
        $opendatasub = ApiProvider::where('slug', 'opendatasub')->first()
            ?? ApiProvider::where('driver', ApiProvider::DRIVER_OPENDATASUB)->orderByDesc('priority')->first();
        if (! $alrahuz) {
            $this->error('Alrahuz provider not found — run alrahuz:import-pricelist first.');
            return self::FAILURE;
        }
        if (! $opendatasub) {
            $this->error('OpenDataSub provider not found — add it under Admin → API Providers and enter its own API key.');
            return self::FAILURE;
        }

        // ── ① EPIN mappings with margin guard ──────────────────────────
        $flagged = [];
        foreach (self::EPIN as $board => $cost) {
            $service = Service::active()->where('category', 'education')
                ->where('network_or_provider', $board)->first();
            if (! $service) {
                $this->warn("  ↷ {$board}: not in the catalogue — skipped.");

                continue;
            }

            $vendor = $board === 'WAEC' ? $alrahuz : $opendatasub;
            $sell = (float) $service->selling_price;
            $safe = $sell > $cost;

            // Disable any old mapping for this board so routing is deterministic.
            ProviderServiceCode::where('service_id', $service->id)
                ->where('api_provider_id', '!=', $vendor->id)
                ->update(['is_active' => false]);

            ProviderServiceCode::updateOrCreate(
                ['service_id' => $service->id, 'api_provider_id' => $vendor->id],
                [
                    'provider_plan_code'  => $board,
                    'provider_service_id' => strtoupper($vendor->slug).'-EPIN-'.$board,
                    'vendor_cost'         => $cost,
                    'is_active'           => $safe,
                ],
            );

            if ($safe) {
                $this->info("  ✓ {$board}: sell ₦{$sell} vs cost ₦{$cost} (margin ₦".number_format($sell - $cost, 2).") — ACTIVATED on {$vendor->name} with its own API key.");
            } else {
                $flagged[] = [$board, $sell, $cost];
                $this->warn("  ⚠ {$board}: sell ₦{$sell} ≤ cost ₦{$cost} — mapping left INACTIVE (needs a price increase before going live).");
            }
        }

        // ── ② Bilaldasub demotion (retain everything) ──────────────────
        $bil = ApiProvider::where('slug', 'bilaldasub')->first();
        if ($bil?->is_active) {
            $bil->update(['is_active' => false]);
            $this->info('  ✓ Bilaldasub deactivated (is_active=false) — driver, migrations and mappings retained for reactivation.');
        } else {
            $this->line('  • Bilaldasub already inactive.');
        }

        // ── ③ Data comparison re-run among ACTIVE providers ────────────
        $switched = app(ImportBilaldasubPriceList::class)->applyCheapestProviderRouting('data');
        $this->info("  ✓ Data comparison re-run (Alrahuz vs Afrisub): {$switched} plan(s) switched.");

        // Also clear the demoted provider's stale active flags on cable and
        // education (no costed survivors exist for cable → sandbox serves it;
        // education survivors were already activated in step ①).
        // Education mappings were deliberately assigned board-by-board above;
        // do not run cheapest-provider routing over them.
        app(ImportBilaldasubPriceList::class)->applyCheapestProviderRouting('cable');
        $this->line('  • Cable mapping flags swept; education routing preserved (WAEC → Alrahuz, NECO/NABTEB → OpenDataSub).');

        // Fallback state report
        $cableActive = ProviderServiceCode::join('api_providers', 'api_providers.id', '=', 'provider_service_codes.api_provider_id')
            ->where('api_providers.is_active', true)->where('provider_service_codes.is_active', true)
            ->join('services', 'services.id', '=', 'provider_service_codes.service_id')
            ->where('services.category', 'cable')->count();
        $this->line("  • Cable: no live endpoint remains (Alrahuz cable undocumented, Afrisub none) — {$cableActive} sandbox mapping(s) serve it meanwhile.");

        if ($flagged !== []) {
            $this->newLine();
            $this->warn('FLAGGED FOR PRICE ADJUSTMENT (zero/negative margin, NOT activated):');
            foreach ($flagged as [$board, $sell, $cost]) {
                $this->warn("    · {$board}: sell ₦".number_format($sell, 2)." ≤ vendor cost ₦".number_format($cost, 2));
            }
        }

        return self::SUCCESS;
    }
}
