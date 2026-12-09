<?php
namespace App\Console\Commands;

use App\Services\ReferralService;
use Illuminate\Console\Command;

class ProcessReferralMonthlyBonuses extends Command
{
    protected $signature = 'referral:monthly-bonuses {--limit=100 : Max referrals to process}';
    protected $description = 'Process 5% monthly volume bonuses for referrals that hit 30 days';

    public function handle(ReferralService $service): int
    {
        $limit = (int) $this->option('limit');
        $this->info("Processing monthly referral bonuses (limit {$limit})...");

        $result = $service->processMonthlyBonuses($limit);

        $this->info("Processed: {$result['processed']}, Failed: {$result['failed']}, Total amount: ₦{$result['total_amount']}");

        return self::SUCCESS;
    }
}
