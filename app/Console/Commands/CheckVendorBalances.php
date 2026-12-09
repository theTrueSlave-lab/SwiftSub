<?php

namespace App\Console\Commands;

use App\Models\ApiProvider;
use App\Services\ProviderLiveBalanceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckVendorBalances extends Command
{
    protected $signature = 'vendors:check-balances {--refresh : Force refresh from remote /user/ endpoint}';
    protected $description = 'Check all vendor live wallet balances (from DB cache + optional remote refresh). Auto-funding removed — live balance mode.';

    public function handle(ProviderLiveBalanceService $live): int
    {
        $this->info('Checking vendor live balances (live wallet mode, no auto-funding)...');

        $providers = ApiProvider::where('is_active', true)->orderByDesc('priority')->get();
        $refresh = (bool) $this->option('refresh');

        foreach ($providers as $p) {
            if ($refresh) {
                $result = $live->fetchRemoteBalance($p);
                $bal = $result['balance'];
                $msg = $result['message'];
            } else {
                $bal = $live->getLiveBalance($p);
                $msg = $bal !== null ? "₦".number_format($bal,2)." (cached/DB)" : "unknown — no purchase yet";
            }

            $line = "{$p->name} ({$p->slug}): {$msg}";
            $this->line($line);
            Log::info("LiveBalance check: {$p->slug} = ".($bal ?? 'null'));

            if ($bal !== null && $bal < 2000) {
                $this->warn("  ⚠️ LOW BALANCE! Please fund {$p->name} manually on their website.");
            }
        }

        $this->info('Done. Auto-funding is disabled — balances come from vendor API response after each purchase.');
        return 0;
    }
}
