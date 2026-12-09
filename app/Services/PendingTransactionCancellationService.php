<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\ReconciliationIssue;
use App\Models\Transaction;
use Illuminate\Support\Facades\Log;

/** Cancels stale purchase transactions and refunds their wallet debit exactly once. */
class PendingTransactionCancellationService
{
    public function __construct(
        private readonly WalletService $wallets,
        private readonly NotificationService $notifications,
    ) {}

    /** @return array{scanned:int,cancelled:int,escalated:int,failed:int} */
    public function cancelStale(int $minutes = 15): array
    {
        $cutoff = now()->subMinutes($minutes);
        $stats = ['scanned' => 0, 'cancelled' => 0, 'escalated' => 0, 'failed' => 0];

        Transaction::query()
            ->whereIn('status', [Transaction::STATUS_PENDING, Transaction::STATUS_PROCESSING])
            ->where('service_type', '!=', Transaction::SERVICE_DEPOSIT)
            ->where('created_at', '<=', $cutoff)
            ->orderBy('id')
            ->chunkById(100, function ($transactions) use (&$stats): void {
                foreach ($transactions as $transaction) {
                    $stats['scanned']++;
                    try {
                        // `processing` = indeterminate vendor outcome. A refund
                        // here could pay back a purchase the vendor actually
                        // delivered. Without a vendor status query we escalate
                        // for human reconciliation instead.
                        if ($transaction->status === Transaction::STATUS_PROCESSING) {
                            if ($this->escalateForReconciliation($transaction)) {
                                $stats['escalated']++;
                            }
                            continue;
                        }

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

    /**
     * An indeterminate transaction must be checked against the vendor before
     * any refund. The router has no uniform vendor status endpoint, so open a
     * reconciliation issue (once) and leave the money untouched.
     */
    private function escalateForReconciliation(Transaction $transaction): bool
    {
        $alreadyOpen = ReconciliationIssue::where('transaction_id', $transaction->id)
            ->where('status', 'open')
            ->exists();

        if ($alreadyOpen) {
            return false;
        }

        ReconciliationIssue::create([
            'type' => ReconciliationIssue::TYPE_DEBITED_VENDOR_FAILED,
            'reference' => $transaction->reference,
            'transaction_id' => $transaction->id,
            'user_id' => $transaction->user_id,
            'amount' => $transaction->total_debited,
            'provider' => $transaction->provider_slug,
            'description' => "Indeterminate vendor outcome for {$transaction->reference} (still processing after 15+ minutes). No vendor status endpoint is available - reconcile manually BEFORE refunding.",
            'meta' => [
                'reconciliation' => $transaction->vendor_response_payload['reconciliation'] ?? null,
                'transaction' => $transaction->only(['id', 'reference', 'service_type', 'status', 'total_debited', 'created_at']),
            ],
            'status' => 'open',
        ]);

        Log::warning('Processing transaction escalated for reconciliation (no auto-refund)', [
            'transaction_id' => $transaction->id,
            'reference' => $transaction->reference,
        ]);

        return true;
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

        // NOTE: the refund notice goes ONLY to the affected user. Never
        // broadcast another customer's reference/amount to a wider audience
        // (e.g. AUDIENCE_TIER_3) — that leaks transaction data across users.

        Log::warning('Pending transaction automatically cancelled and refunded', [
            'transaction_id' => $refunded->id,
            'reference' => $refunded->reference,
            'user_id' => $refunded->user_id,
            'amount' => $refunded->total_debited,
        ]);

        return true;
    }
}
