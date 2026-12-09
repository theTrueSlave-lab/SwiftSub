<?php

namespace App\Console\Commands;

use App\Models\ApiProvider;
use App\Models\ProviderServiceCode;
use App\Models\Service;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Afrisub price-list import - FIXED for unique IDs (2026-09-22).
 *
 *   php artisan afrisub:import-pricelist
 *   php artisan afrisub:import-pricelist --fresh
 *
 *  PDF source: Afrisub_Price_List_Only.pdf (190 data plans, IDs 282-498, no duplicates)
 *  JSON: database/afrisub-pricelist.json (generated from PDF, each id unique)
 *
 *  Guarantees:
 *   - No plan MUST share same ID - provider_plan_code is unique per Afrisub provider.
 *     Existing duplicates are deleted (keep newest).
 *   - Each plan has its unique ID based on PDF - mapping provider_plan_code = PDF id.
 *   - Only cost price (vendor_cost + Service cost_price) is set from PDF vendor price.
 *     Selling price is NEVER overwritten for existing services - admin sets manually.
 *     For newly created services, selling_price is initialized to subscriber_cost from PDF.
 *   - Disabled plans (e.g. ID 318 "disabled pls dont buy") are imported as inactive.
 */
class ImportAfrisubPriceList extends Command
{
    protected $signature = 'afrisub:import-pricelist
                            {--json=database/afrisub-pricelist.json : Parsed Afrisub price list}
                            {--fresh : Delete all existing Afrisub data mappings and recreate from PDF}';

    protected $description = 'Import Afrisub price list from PDF (unique IDs, vendor_cost only, no sell overwrite)';

    public function handle(): int
    {
        $path = base_path((string) $this->option('json'));
        if (! is_file($path)) {
            $this->error("Price list not found at [{$path}].");
            return self::FAILURE;
        }

        /** @var array<int, array{id:int,network:string,type:string,size:float,unit:string,subscriber_cost:float,vendor_cost:float,days:int,plan_name:string}> $plans */
        $plans = json_decode((string) file_get_contents($path), true);
        if (! is_array($plans) || $plans === []) {
            $this->error('Price list JSON is empty or malformed.');
            return self::FAILURE;
        }

        // Validate uniqueness in JSON
        $ids = array_column($plans, 'id');
        $uniqueIds = array_unique($ids);
        if (count($ids) !== count($uniqueIds)) {
            $dups = array_diff_assoc($ids, $uniqueIds);
            $this->error('JSON contains duplicate IDs: '.implode(', ', $dups));
            return self::FAILURE;
        }

        $this->info('Loaded '.count($plans).' plans from JSON - all IDs unique.');

        $hasKey = (string) ApiProvider::where('slug', 'afrisub')->value('api_key') !== '';
        $provider = ApiProvider::updateOrCreate(
            ['slug' => 'afrisub'],
            [
                'name'       => 'Afrisub',
                'driver'     => ApiProvider::DRIVER_AFRISUB,
                'base_url'   => 'https://afrisub.com.ng/api',
                'api_key'    => ApiProvider::where('slug', 'afrisub')->value('api_key') ?? '',
                'secret_key' => '',
                'priority'   => 40,
                'is_active'  => true,
                'is_sandbox' => ! $hasKey,
                'meta'       => ['network_names' => ['MTN', 'GLO', 'AIRTEL', '9MOBILE']],
            ],
        );

        $this->info("Provider: {$provider->name} (ID {$provider->id}) - ".($provider->is_sandbox ? 'SANDBOX' : 'LIVE'));

        //  Fresh mode: delete all Afrisub data mappings 
        if ($this->option('fresh')) {
            $deleted = ProviderServiceCode::where('api_provider_id', $provider->id)
                ->whereHas('service', fn($q) => $q->where('category', 'data'))
                ->delete();
            $this->warn("Fresh mode: deleted {$deleted} existing Afrisub data mappings.");
        }

        //  Step 1: Deduplicate existing mappings - ensure provider_plan_code unique per provider 
        $dupGroups = ProviderServiceCode::where('api_provider_id', $provider->id)
            ->select('provider_plan_code', DB::raw('COUNT(*) as cnt'))
            ->groupBy('provider_plan_code')
            ->having('cnt', '>', 1)
            ->get();

        $dupsRemoved = 0;
        foreach ($dupGroups as $group) {
            $codes = ProviderServiceCode::where('api_provider_id', $provider->id)
                ->where('provider_plan_code', $group->provider_plan_code)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->get();
            // Keep first (newest), delete rest
            $keep = $codes->shift();
            foreach ($codes as $del) {
                $del->delete();
                $dupsRemoved++;
            }
            $this->warn("Dedup: plan ID {$group->provider_plan_code} had {$group->cnt} mappings - kept service #{$keep->service_id}, deleted ".($group->cnt-1));
        }
        if ($dupsRemoved > 0) {
            $this->info("Deduplication complete: removed {$dupsRemoved} duplicate mappings.");
        } else {
            $this->info("No duplicate plan IDs found - all unique.");
        }

        //  Step 2: Import each plan from PDF 
        $createdServices = 0;
        $createdMappings = 0;
        $updatedMappings = 0;
        $updatedCostOnly = 0;
        $skippedDisabled = 0;

        // Cache existing services mapped to Afrisub to avoid re-matching
        $alreadyMappedServiceIds = ProviderServiceCode::where('api_provider_id', $provider->id)
            ->pluck('service_id')
            ->toArray();
        $alreadyMappedServiceIds = array_flip($alreadyMappedServiceIds); // for isset check

        // Build lookup of all data services for matching
        $allDataServices = Service::where('category', 'data')->get();

        foreach ($plans as $plan) {
            $planId = (string) $plan['id'];
            $network = strtoupper($plan['network']);
            $type = strtoupper($plan['type'] ?? 'UNKNOWN');
            $size = (float) ($plan['size'] ?? 0);
            $unit = strtoupper($plan['unit'] ?? 'GB');
            $vendorCost = (float) $plan['vendor_cost'];
            $subscriberCost = (float) ($plan['subscriber_cost'] ?? $vendorCost);
            $days = (int) ($plan['days'] ?? 30);
            $planName = trim($plan['plan_name'] ?? "{$size}{$unit} {$type} {$days} days");

            $isDisabled = str_contains(strtolower($planName), 'disabled') || str_contains(strtolower($planName), 'pls dont buy');
            $shouldBeActive = ! $isDisabled;

            // Check if mapping already exists for this plan ID
            $existingMapping = ProviderServiceCode::where('api_provider_id', $provider->id)
                ->where('provider_plan_code', $planId)
                ->first();

            if ($existingMapping) {
                // Update vendor_cost only - NEVER overwrite selling_price
                $needsUpdate = false;
                $changes = [];

                if ((float) $existingMapping->vendor_cost !== $vendorCost) {
                    $changes['vendor_cost'] = $vendorCost;
                    $needsUpdate = true;
                }
                if ((bool) $existingMapping->is_active !== $shouldBeActive) {
                    $changes['is_active'] = $shouldBeActive;
                    $needsUpdate = true;
                }
                if ($needsUpdate) {
                    $existingMapping->update($changes);
                    $updatedMappings++;
                }

                // Update Service cost_price only (not selling_price)
                $service = $existingMapping->service;
                if ($service) {
                    if ((float) $service->cost_price !== $vendorCost) {
                        // Only update cost_price, keep selling_price intact
                        $service->update(['cost_price' => $vendorCost]);
                        $updatedCostOnly++;
                    }
                }

                if ($isDisabled) $skippedDisabled++;
                continue;
            }

            // No mapping exists - need to find or create service
            $matchedService = $this->findMatchingService($allDataServices, $network, $type, $size, $unit, $days, $alreadyMappedServiceIds);

            if (! $matchedService) {
                // Create new service - selling_price initialized to subscriber_cost, but admin will set manually later
                // FIX: Use firstOrCreate to avoid duplicate key crash (data-GLO-CORPORATE-1GB... already exists)
                $faceValue = $size;
                $faceUnit = $unit;
                // Handle unlimited (size 999999)
                if ($size >= 999999) {
                    $faceValue = 0;
                    $faceUnit = 'GB';
                }

                try {
                    $matchedService = Service::firstOrCreate(
                        [
                            'category' => 'data',
                            'network_or_provider' => $network,
                            'type_or_subcategory' => $type,
                            'name' => $planName,
                        ],
                        [
                            'plan_code' => $planId,
                            'face_value' => $faceValue,
                            'face_value_unit' => $faceUnit,
                            'cost_price' => $vendorCost,
                            'selling_price' => $subscriberCost,
                            'status' => 'active',
                            'description' => $planName,
                        ]
                    );
                    if ($matchedService->wasRecentlyCreated) {
                        $allDataServices->push($matchedService);
                        $createdServices++;
                    } else {
                        // Existing service found via unique key — update cost if cheaper, keep selling_price
                        if ((float) $matchedService->cost_price === 0.0 || (float) $matchedService->cost_price > $vendorCost) {
                            $matchedService->update(['cost_price' => $vendorCost]);
                        }
                    }
                } catch (\Illuminate\Database\QueryException $e) {
                    // Race/unique violation — try to fetch existing
                    if (str_contains($e->getMessage(), 'services_unique_idx') || str_contains($e->getMessage(), 'Duplicate entry')) {
                        $matchedService = Service::where('category','data')
                            ->where('network_or_provider',$network)
                            ->where('type_or_subcategory',$type)
                            ->where('name',$planName)
                            ->first();
                        if (!$matchedService) {
                            $this->error("Failed to create or find service for {$planName} after duplicate error: ".$e->getMessage());
                            continue;
                        }
                    } else {
                        throw $e;
                    }
                }
            }

            // Create mapping - enforce both uniques: plan_code per provider AND service per provider
            // Delete any conflicting mappings first (prevents 476-6 and 377-6 duplicate errors)
            ProviderServiceCode::where('api_provider_id', $provider->id)
                ->where(function($q) use ($planId, $matchedService) {
                    $q->where('provider_plan_code', $planId)
                      ->orWhere('service_id', $matchedService->id);
                })->delete();

            ProviderServiceCode::create([
                'api_provider_id' => $provider->id,
                'service_id' => $matchedService->id,
                'provider_plan_code' => $planId,
                'provider_service_id' => 'AFR-DATA-'.$planId,
                'vendor_cost' => $vendorCost,
                'is_active' => $shouldBeActive,
            ]);

            $alreadyMappedServiceIds[$matchedService->id] = true;
            $createdMappings++;

            // Ensure service cost_price = vendor_cost (if service was existing, we already have cost, but update to vendor_cost if cheaper? We only set if not already mapped)
            // For newly matched existing service, update cost_price only if current cost_price is 0 or higher than vendor_cost? But per requirement "only set cost price"
            // We will set cost_price to vendor_cost if service cost_price is 0 or > vendor_cost, but never touch selling_price.
            if ((float) $matchedService->cost_price === 0.0 || (float) $matchedService->cost_price > $vendorCost) {
                $matchedService->update(['cost_price' => $vendorCost]);
            }

            if ($isDisabled) $skippedDisabled++;
        }

        //  Step 3: Deactivate orphaned mappings (plan IDs not in PDF) 
        $pdfIds = array_map('strval', $ids);
        $orphaned = ProviderServiceCode::where('api_provider_id', $provider->id)
            ->whereNotIn('provider_plan_code', $pdfIds)
            ->whereHas('service', fn($q) => $q->where('category', 'data'))
            ->get();
        $orphanedDeactivated = 0;
        foreach ($orphaned as $o) {
            // Don't delete, just deactivate to preserve history
            if ($o->is_active) {
                $o->update(['is_active' => false]);
                $orphanedDeactivated++;
            }
        }

        //  Step 4: Re-run cheapest routing for cost_price sync (optional, but keeps cost_price = cheapest) 
        // We will update cost_price to cheapest vendor_cost across active providers, but never touch selling_price
        $cheapestUpdated = 0;
        Service::where('category', 'data')->chunk(100, function ($services) use (&$cheapestUpdated) {
            foreach ($services as $service) {
                $cheapest = ProviderServiceCode::where('service_id', $service->id)
                    ->where('is_active', true)
                    ->whereNotNull('vendor_cost')
                    ->min('vendor_cost');
                if ($cheapest !== null && (float) $service->cost_price !== (float) $cheapest) {
                    // Only update cost_price, preserve selling_price
                    $service->update(['cost_price' => $cheapest]);
                    $cheapestUpdated++;
                }
            }
        });

        $this->info(sprintf(
            "Afrisub import complete: %d plans in PDF (unique IDs), %d new services created, %d new mappings, %d mappings updated (vendor_cost), %d services cost_price updated, %d orphaned deactivated, %d disabled (inactive), %d cheapest cost_price synced.",
            count($plans),
            $createdServices,
            $createdMappings,
            $updatedMappings,
            $updatedCostOnly,
            $orphanedDeactivated,
            $skippedDisabled,
            $cheapestUpdated
        ));

        $this->info("All Afrisub plan IDs are now unique per PDF. Cost price = vendor price (N). Selling price untouched for existing services - set manually in Admin  Services & Pricing.");

        return self::SUCCESS;
    }

    /**
     * Find best matching data service that is not yet mapped to Afrisub.
     */
    private function findMatchingService($allServices, string $network, string $type, float $size, string $unit, int $days, array $alreadyMapped): ?Service
    {
        $best = null;
        $bestScore = null;

        foreach ($allServices as $service) {
            if (isset($alreadyMapped[$service->id])) {
                continue; // already has Afrisub mapping
            }
            if ($service->network_or_provider !== $network) {
                continue;
            }
            // Type match bonus (SME/CORPORATE/GIFTING)
            if ($service->type_or_subcategory && strtoupper($service->type_or_subcategory) !== $type) {
                // Allow mismatch but penalize
                $typePenalty = 5;
            } else {
                $typePenalty = 0;
            }

            $planMb = $unit === 'MB' ? $size : ($unit === 'TB' ? $size * 1024 * 1024 : $size * 1024);
            if ($planMb >= 999999) {
                // Unlimited - match any unlimited service
                $svcMb = $service->face_value_unit === 'MB' ? (float) $service->face_value : (float) $service->face_value * 1024;
                if ($svcMb < 100000) continue; // not unlimited
            } else {
                $svcMb = $service->face_value_unit === 'MB' ? (float) $service->face_value : (float) $service->face_value * 1024;
                if ($svcMb <= 0) continue;
                if (abs($planMb - $svcMb) / max($svcMb, 1) > 0.08) { // 8% tolerance (was 5%)
                    continue;
                }
            }

            $serviceDays = $this->validityDays($service);
            $score = abs($planMb - ($service->face_value_unit === 'MB' ? (float)$service->face_value : (float)$service->face_value * 1024)) / 1024
                + abs($days - $serviceDays) / 30.0
                + $typePenalty;

            if ($bestScore === null || $score < $bestScore) {
                $best = $service;
                $bestScore = $score;
            }
        }

        // Only return if score is reasonable (< 5)
        if ($bestScore !== null && $bestScore < 5) {
            return $best;
        }

        return null;
    }

    private function validityDays(Service $s): int
    {
        $name = (string) $s->name;
        if (preg_match('/(\d+)\s*day|(\d+)\s*month|1\s*year|no\s*expir/i', $name, $m)) {
            if (!empty($m[2])) {
                return (int) $m[2] * 30;
            }
            if (stripos($name, 'year') !== false) {
                return 365;
            }
            if (stripos($name, 'no expir') !== false) {
                return 0;
            }
            return (int) ($m[1] ?? 0);
        }
        return 30;
    }
}
