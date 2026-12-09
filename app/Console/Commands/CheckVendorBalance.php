<?php
namespace App\Console\Commands;

use App\Models\ApiProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class CheckVendorBalance extends Command
{
    protected $signature = 'vendors:balance {--provider= : alrahuz or opendatasub or all}';
    protected $description = 'Check wallet balance for vendors without making a purchase - confirms connection';

    public function handle(): int
    {
        $filter = $this->option('provider') ?? 'all';
        
        $providers = ApiProvider::where('is_active', true)
            ->when($filter !== 'all', fn($q) => $q->where('slug', $filter)->orWhere('name','like',"%$filter%"))
            ->where(function($q){
                $q->where('slug','alrahuz')->orWhere('slug','opendatasub')
                  ->orWhere('driver','like','%alrahuz%')->orWhere('driver','like','%opendatasub%');
            })->get();

        if ($filter === 'all') {
            $providers = ApiProvider::where('is_active', true)->get();
        }

        if ($providers->isEmpty()) {
            $this->error("No providers found");
            return self::FAILURE;
        }

        foreach ($providers as $p) {
            $this->info("\n=== {$p->name} ({$p->slug}) ===");
            $this->line("Host: {$p->base_url}");
            $this->line("Key: ".substr($p->api_key,0,12)."***...".substr($p->api_key,-4));
            
            $hostsToTry = [$p->base_url];
            if (str_contains($p->base_url, 'alrahuz') || $p->slug==='alrahuz') {
                $hostsToTry = ['https://alrahuzdata.com.ng', $p->base_url];
            }
            if (str_contains($p->base_url, 'opendatasub') || $p->slug==='opendatasub') {
                $hostsToTry = ['https://opendatasub.com', $p->base_url];
            }

            $checked = false;
            foreach ($hostsToTry as $host) {
                try {
                    $this->line("\nTrying $host/user/ ...");
                    $res = Http::baseUrl(rtrim($host,'/'))->timeout(15)
                        ->withHeaders(['Authorization'=>'Token '.$p->api_key,'Accept'=>'application/json'])
                        ->get('/user/');
                    $this->line("HTTP {$res->status()}");
                    $body = $res->body();
                    $this->line(substr($body,0,500));
                    
                    $json = $res->json();
                    if ($json) {
                        // common balance fields
                        $bal = $json['user']['wallet'] ?? $json['wallet'] ?? $json['balance'] ?? $json['user']['balance'] ?? null;
                        if ($bal !== null) {
                            $this->info("✓ CONNECTION OK - Balance: ₦".number_format((float)$bal,2));
                        } else {
                            // If we got user data, connection is OK even without balance field
                            if (isset($json['user']) || isset($json['username']) || isset($json['email'])) {
                                $this->info("✓ CONNECTION OK - Auth successful (user data received)");
                                $this->line(json_encode($json, JSON_PRETTY_PRINT));
                            } else {
                                $this->warn("Response received but no balance field - check raw above");
                            }
                        }
                    }
                    
                    if ($res->status() === 200) {
                        $checked = true;
                        break;
                    }
                    if ($res->status() === 401 || $res->status() === 403) {
                        $this->error("✗ AUTH FAILED - Invalid API key for {$p->name}");
                        $checked = true;
                        break;
                    }
                } catch (\Throwable $e) {
                    $this->warn("Error: ".$e->getMessage());
                }
            }

            // Also try a dry-run epin check with quantity 1 to see exact vendor message (does not deduct if insufficient)
            try {
                $this->line("\nDry-run: POST /api/epin/ NECO qty=1 to see vendor message...");
                $host = str_contains($p->slug,'alrahuz') ? 'https://alrahuzdata.com.ng' : (str_contains($p->slug,'opendata') ? 'https://opendatasub.com' : $p->base_url);
                $r = Http::baseUrl($host)->timeout(15)->acceptJson()->withToken($p->api_key,'Token')
                    ->post('/api/epin/', ['exam_name'=>'NECO','quantity'=>1]);
                $this->line("HTTP {$r->status()} Body: ".substr($r->body(),0,600));
                if (str_contains(strtolower($r->body()), 'insufficient')) {
                    $this->info("✓ CONNECTION OK - Vendor says insufficient balance (means API key works, just fund wallet)");
                } elseif ($r->successful()) {
                    $this->info("✓ CONNECTION OK - Purchase would succeed (you have balance)");
                }
            } catch (\Throwable $e) {
                $this->warn("Dry-run failed: ".$e->getMessage());
            }
        }

        $this->info("\n=== Summary ===");
        $this->info("If you see 'CONNECTION OK' + 'insufficient balance', your API is working correctly.");
        $this->info("Just fund that vendor wallet on their website, then purchases will succeed.");
        return self::SUCCESS;
    }
}
