<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Transaction;
use Illuminate\Support\Facades\Log;

/** Cancels stale purchase transactions and refunds their wallet debit exactly once. */
class PendingTransactionCancellationService
{
    public function __construct(
        private readonly WalletService $wallets,
        private readonly NotificationService $notifications,
    ) {}

    /** @return array{scanned:int,cancelled:int,failed:int} */
    public function cancelStale(int $minutes = 15): array
    {
        $cutoff = now()->subMinutes($minutes);
        $stats = ['scanned' => 0, 'cancelled' => 0, 'failed' => 0];

        Transaction::query()
            ->whereIn('status', [Transaction::STATUS_PENDING, Transaction::STATUS_PROCESSING])
            ->where('service_type', '!=', Transaction::SERVICE_DEPOSIT)
            ->where('created_at', '<=', $cutoff)
            ->orderBy('id')
            ->chunkById(100, function ($transactions) use (&$stats): void {
                foreach ($transactions as $transaction) {
                    $stats['scanned']++;
                    try {
                        $result = $this->cancelOne($transaction);
                        if ($result) {
                            $stats['cancelled']++;
                        }
                    } catch (\Throwable $e) {
                        $stats['failed']++;
                        Log::error('Automatic pending transaction cancellation failed', [
                            'transaction_id' => $transaction->id,
                            'reference' => $transaction->reference,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        return $stats;
    }

    private function cancelOne(Transaction $transaction): bool
    {
        // reverseFailure locks the transaction and is idempotent: a concurrent provider
        // success wins if it locked first, so this job cannot refund a successful purchase.
        $refunded = $this->wallets->reverseFailure($transaction, [
            'reason' => 'automatic_pending_timeout',
            'message' => 'Automatically cancelled after remaining pending for 15 minutes.',
            'cancelled_at' => now()->toIso8601String(),
        ]);

        if ($refunded->status !== Transaction::STATUS_REFUNDED) {
            return false;
        }

        $this->notifications->create([
            'title' => 'Transaction cancelled and refunded',
            'body' => "Your {$refunded->service_type} transaction ({$refunded->reference}) was automatically cancelled after 15 minutes without a final provider response. ₦" . number_format((float) $refunded->total_debited, 2) . ' has been returned to your wallet.',
            'type' => Notification::TYPE_WARNING,
            'audience' => Notification::AUDIENCE_SPECIFIC_USER,
            'target_user_id' => $refunded->user_id,
        ]);

        $this->notifications->create([
            'title' => 'Automatic transaction refund',
            'body' => "Transaction {$refunded->reference} was cancelled and ₦" . number_format((float) $refunded->total_debited, 2) . ' refunded after the 15-minute pending timeout.',
            'type' => Notification::TYPE_INFO,
            'audience' => Notification::AUDIENCE_TIER_3,
        ]);

        Log::warning('Pending transaction automatically cancelled and refunded', [
            'transaction_id' => $refunded->id,
            'reference' => $refunded->reference,
            'user_id' => $refunded->user_id,
            'amount' => $refunded->total_debited,
        ]);

        return true;
    }
}
