<?php
namespace App\Console\Commands;

use App\Models\ApiProvider;
use App\Models\ProviderServiceCode;
use App\Models\Service;
use Illuminate\Console\Command;

class CheckExamPinsMapping extends Command
{
    protected $signature = 'exam:check-mapping';
    protected $description = 'Check if all exam pins are mapped to both Alrahuz and Opendatasub';

    public function handle(): int
    {
        $this->info("=== Checking Exam Pins Mapping ===");
        
        $alrahuz = ApiProvider::where('slug', 'alrahuz')->first();
        $opendatasub = ApiProvider::where('slug', 'opendatasub')->orWhere('driver', 'opendatasub')->first();
        
        if (!$alrahuz) {
            $this->error("Alrahuz provider NOT FOUND (slug: alrahuz)");
            return self::FAILURE;
        }
        if (!$opendatasub) {
            $this->error("Opendatasub provider NOT FOUND (slug: opendatasub or driver: opendatasub)");
            return self::FAILURE;
        }
        
        $this->info("Alrahuz: ID {$alrahuz->id}, Active: ".($alrahuz->is_active?'YES':'NO').", Live: ".(!$alrahuz->is_sandbox?'YES':'NO (SANDBOX)').", Priority: {$alrahuz->priority}");
        $this->info("Opendatasub: ID {$opendatasub->id}, Active: ".($opendatasub->is_active?'YES':'NO').", Live: ".(!$opendatasub->is_sandbox?'YES':'NO (SANDBOX)').", Priority: {$opendatasub->priority}");
        $this->newLine();
        
        $boards = ['WAEC', 'NECO', 'NABTEB'];
        $allGood = true;
        
        foreach ($boards as $board) {
            $this->info("--- {$board} ---");
            $service = Service::where('category', 'education')
                ->where(function($q) use ($board) {
                    $q->where('network_or_provider', $board)
                      ->orWhereRaw('UPPER(network_or_provider) = ?', [strtoupper($board)]);
                })->first();
            
            if (!$service) {
                $this->error("  Service NOT FOUND for {$board} - run php artisan exam:map-both to create");
                $allGood = false;
                continue;
            }
            
            $this->info("  Service: ID {$service->id}, Name: {$service->name}, Cost: N{$service->cost_price}, Sell: N{$service->selling_price}, Active: ".($service->status === 'active' ? 'YES' : 'NO'));
            
            $mappings = ProviderServiceCode::where('service_id', $service->id)
                ->with('apiProvider')
                ->get();
            
            $activeMappings = $mappings->filter(fn($m) => $m->is_active && $m->apiProvider && $m->apiProvider->is_active);
            
            $this->info("  Total mappings: {$mappings->count()}, Active mappings: {$activeMappings->count()}");
            
            foreach ($mappings as $m) {
                $prov = $m->apiProvider;
                $provName = $prov ? $prov->name : 'Unknown';
                $provSlug = $prov ? $prov->slug : 'unknown';
                $provActive = $prov && $prov->is_active ? 'YES' : 'NO';
                $live = $prov && !$prov->is_sandbox ? 'LIVE' : 'SANDBOX';
                $this->line("    - {$provName} ({$provSlug}): plan_code={$m->provider_plan_code}, cost=N{$m->vendor_cost}, mapping_active=".($m->is_active?'YES':'NO').", provider_active={$provActive}, {$live}, priority={$prov->priority}");
            }
            
            // Check if both Alrahuz and Opendatasub are mapped and active
            $hasAlrahuz = $activeMappings->filter(fn($m) => $m->apiProvider && $m->apiProvider->slug === 'alrahuz')->count() > 0;
            $hasOpendatasub = $activeMappings->filter(fn($m) => $m->apiProvider && in_array($m->apiProvider->slug, ['opendatasub', 'open-data-sub']) || $m->apiProvider->driver === 'opendatasub')->count() > 0;
            
            if ($hasAlrahuz && $hasOpendatasub) {
                $this->info("  ✓ {$board} mapped to BOTH providers with failover");
                // Show routing order
                $sorted = $activeMappings->sortBy(fn($m) => [$m->vendor_cost ?? 999999, -$m->apiProvider->priority]);
                $this->info("  Routing order (cheapest first):");
                foreach ($sorted as $i => $m) {
                    $this->line("    ".($i+1).". {$m->apiProvider->name} - N{$m->vendor_cost} (priority {$m->apiProvider->priority})".($i===0?" ← WILL BE TRIED FIRST":""));
                }
            } else {
                $this->error("  ✗ {$board} NOT mapped to both - Alrahuz: ".($hasAlrahuz?'YES':'NO').", Opendatasub: ".($hasOpendatasub?'YES':'NO'));
                $this->error("    Run: php artisan exam:map-both --fresh");
                $allGood = false;
            }
            $this->newLine();
        }
        
        if ($allGood) {
            $this->info("=== All exam pins are correctly mapped to BOTH providers with failover ===");
        } else {
            $this->warn("=== Some exam pins are NOT mapped to both - run php artisan exam:map-both --fresh ===");
        }
        
        return $allGood ? self::SUCCESS : self::FAILURE;
    }
}
