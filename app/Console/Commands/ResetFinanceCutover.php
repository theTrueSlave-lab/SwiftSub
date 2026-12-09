<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;

class ResetFinanceCutover extends Command
{
    protected $signature = 'finance:reset-cutover {--force : Reset without interactive confirmation}';
    protected $description = 'Start the live Finance Dashboard from now and archive earlier finance records';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Archive all finance records before now and start the live dashboard from now?')) {
            $this->info('Cancelled. No finance records were changed.');
            return self::SUCCESS;
        }

        $cutover = now();
        Setting::updateOrCreate(
            ['key' => 'finance_cutover_at'],
            ['value' => $cutover->toIso8601String()],
        );

        $this->info('Live Finance Dashboard reset. Reporting now starts at '.$cutover->format('Y-m-d H:i:s T').'.');
        $this->line('Earlier transactions and expenses remain archived and available in customer history.');

        return self::SUCCESS;
    }
}
