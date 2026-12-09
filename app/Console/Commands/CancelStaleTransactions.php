<?php

namespace App\Console\Commands;

use App\Services\PendingTransactionCancellationService;
use Illuminate\Console\Command;

class CancelStaleTransactions extends Command
{
    protected $signature = 'transactions:cancel-stale {--minutes=15 : Cancel pending/processing purchases older than this many minutes}';
    protected $description = 'Automatically cancel stale pending purchases and refund their wallet debit';

    public function handle(PendingTransactionCancellationService $canceller): int
    {
        $minutes = max(1, (int) $this->option('minutes'));
        $stats = $canceller->cancelStale($minutes);

        $this->info(sprintf(
            'Scanned %d; cancelled/refunded %d; failed %d.',
            $stats['scanned'], $stats['cancelled'], $stats['failed']
        ));

        return $stats['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
