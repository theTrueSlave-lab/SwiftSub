<?php

namespace App\Console\Commands;

use App\Models\Service;
use Illuminate\Console\Command;

/**
 * Fix social bundles showing under wrong network.
 * My-G and WTF are GLO exclusive - must show under GLO page only.
 * 
 * Usage: php artisan swiftsub:fix-social-network --force
 */
class FixSocialNetworkMapping extends Command
{
    protected $signature = 'swiftsub:fix-social-network {--force : Skip confirmation} {--dry : Dry run}';

    protected $description = 'Fix My-G showing under Airtel - forces My-G/WTF to GLO network only';

    public function handle(): int
    {
        $this->info('SwiftSub - Fix Social Network Mapping');
        $this->line('My-G is GLO only, Airtel social under Airtel, MTN under MTN, etc');
        $this->line('');

        $query = Service::where('category', 'data')
            ->where(function ($q) {
                $q->where('name', 'like', '%My-G%')
                  ->orWhere('name', 'like', '%MY-G%')
                  ->orWhere('name', 'like', '%My G%')
                  ->orWhere('name', 'like', '%WTF%')
                  ->orWhere('social_label', 'like', '%My-G%')
                  ->orWhere('social_label', 'like', '%My G%')
                  ->orWhere('social_type', 'MY_G')
                  ->orWhere('social_type', 'WTF');
            });

        $count = $query->count();
        $wrongNetwork = (clone $query)->where('network_or_provider', '!=', 'GLO')->count();

        $this->info("Found {$count} My-G/WTF plans total");
        $this->info("Found {$wrongNetwork} with WRONG network (not GLO) - e.g. showing under Airtel");
        $this->line('');

        if ($this->option('dry')) {
            $plans = (clone $query)->where('network_or_provider', '!=', 'GLO')->get(['id','network_or_provider','name','selling_price','social_label']);
            foreach ($plans as $p) {
                $this->line(" WRONG: ID {$p->id} {$p->network_or_provider} | {$p->name} N{$p->selling_price} | {$p->social_label} => Should be GLO");
            }
            return 0;
        }

        if ($wrongNetwork === 0) {
            $this->info('✅ All My-G already correctly mapped to GLO');
            return 0;
        }

        if (!$this->option('force') && !$this->confirm("Fix {$wrongNetwork} plans to GLO?")) {
            return 0;
        }

        $fixed = 0;
        foreach ((clone $query)->where('network_or_provider', '!=', 'GLO')->get() as $service) {
            $old = $service->network_or_provider;
            $service->update(['network_or_provider' => 'GLO']);
            $this->line("Fixed ID {$service->id}: {$old} -> GLO | {$service->name}");
            $fixed++;
        }

        $this->info('');
        $this->info("✅ Fixed {$fixed} plans - My-G now only under GLO page");
        $this->info('Run: php artisan config:clear && php artisan view:clear');

        return 0;
    }
}
