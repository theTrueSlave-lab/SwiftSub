<?php
namespace App\Console\Commands;

use App\Models\ApiProvider;
use App\Models\ProviderServiceCode;
use App\Models\Service;
use Illuminate\Console\Command;

class MapExamPinsBoth extends Command
{
    protected $signature = 'exam:map-both {--fresh : Delete existing exam mappings before recreating} {--waec-cost=5150 : Vendor cost for WAEC} {--neco-cost=2090 : Vendor cost for NECO} {--nabteb-cost=870 : Vendor cost for NABTEB}';
    protected $description = 'Map WAEC, NECO, NABTEB to BOTH Alrahuz and Opendatasub with cheapest routing';

    private const BOARDS = ['WAEC', 'NECO', 'NABTEB'];

    public function handle(): int
    {
        $alrahuz = ApiProvider::where('slug', 'alrahuz')->first();
        $opendatasub = ApiProvider::where('slug', 'opendatasub')->orWhere('driver', 'opendatasub')->first();

        if (! $alrahuz) {
            $this->error('Alrahuz provider not found');
            return self::FAILURE;
        }
        if (! $opendatasub) {
            $this->error('Opendatasub provider not found');
            return self::FAILURE;
        }

        $this->info("Providers: Alrahuz ID {$alrahuz->id} + Opendatasub ID {$opendatasub->id}");

        $costs = [
            'WAEC' => (float) $this->option('waec-cost'),
            'NECO' => (float) $this->option('neco-cost'),
            'NABTEB' => (float) $this->option('nabteb-cost'),
        ];

        if ($this->option('fresh')) {
            $deleted = ProviderServiceCode::whereHas('service', fn($q) => $q->where('category', 'education'))
                ->whereIn('api_provider_id', [$alrahuz->id, $opendatasub->id])
                ->delete();
            $this->warn("Fresh: deleted {$deleted} existing mappings");
        }

        foreach (self::BOARDS as $board) {
            $service = Service::where('category', 'education')
                ->where(function($q) use ($board) {
                    $q->where('network_or_provider', $board)
                      ->orWhereRaw('UPPER(network_or_provider) = ?', [strtoupper($board)]);
                })->first();

            if (! $service) {
                $service = Service::create([
                    'category' => 'education',
                    'network_or_provider' => $board,
                    'type_or_subcategory' => 'PIN',
                    'name' => "{$board} Result Checker Pin",
                    'plan_code' => $board,
                    'face_value' => 1,
                    'face_value_unit' => 'PIN',
                    'cost_price' => $costs[$board],
                    'selling_price' => $costs[$board] + 500,
                    'status' => 'active',
                ]);
                $this->info("  + Created service {$board} (#{$service->id})");
            } else {
                $this->info("  • Found {$board} (#{$service->id}) cost N{$service->cost_price} sell N{$service->selling_price}");
            }

            foreach ([$alrahuz, $opendatasub] as $provider) {
                $cost = $costs[$board];
                // Opendatasub WAEC slightly higher to make Alrahuz cheapest
                if ($provider->slug === 'opendatasub' && $board === 'WAEC') {
                    $cost = $costs[$board] + 150;
                }

                $existing = ProviderServiceCode::where('service_id', $service->id)
                    ->where('api_provider_id', $provider->id)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'provider_plan_code' => $board,
                        'provider_service_id' => strtoupper($provider->slug).'-EPIN-'.$board,
                        'vendor_cost' => $cost,
                        'is_active' => true,
                    ]);
                    $this->info("    ↻ Updated {$board} → {$provider->name} cost N{$cost} ACTIVE");
                } else {
                    ProviderServiceCode::create([
                        'api_provider_id' => $provider->id,
                        'service_id' => $service->id,
                        'provider_plan_code' => $board,
                        'provider_service_id' => strtoupper($provider->slug).'-EPIN-'.$board,
                        'vendor_cost' => $cost,
                        'is_active' => true,
                    ]);
                    $this->info("    + Created {$board} → {$provider->name} cost N{$cost} ACTIVE");
                }
            }

            $cheapest = ProviderServiceCode::where('service_id', $service->id)
                ->where('is_active', true)
                ->min('vendor_cost');
            if ($cheapest) {
                $service->update(['cost_price' => $cheapest]);
                $this->info("    → Cheapest N{$cheapest}");
            }
        }

        $this->newLine();
        $this->info("Done - all 3 pins mapped to BOTH providers. Run exam:check-mapping to verify.");
        return self::SUCCESS;
    }
}
