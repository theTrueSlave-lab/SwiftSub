<?php

namespace App\Console\Commands;

use App\Models\LedgerEntry;
use App\Models\PendingDeposit;
use App\Models\ReconciliationIssue;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FinanceReconcileCommand extends Command
{
    protected $signature = 'finance:reconcile {--days=1 : Days to check back} {--fix : Auto-fix where possible}';
    protected $description = 'Reconcile gateway funding vs ledger credits and flag issues: paid but not credited, debited but vendor failed, negative balances, etc.';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $from = now()->subDays($days);

        $this->info("Reconciling last {$days} days from {$from}...");

        $issuesFound = 0;

        // 1. Paid but not credited — pending deposits completed but no ledger credit
        $pendingCompleted = PendingDeposit::where('status', PendingDeposit::STATUS_COMPLETED)
            ->where('updated_at', '>=', $from)
            ->get();

        foreach ($pendingCompleted as $deposit) {
            $exists = LedgerEntry::where('reference', $deposit->reference)->exists()
                || Transaction::where('reference', $deposit->reference)->where('status', Transaction::STATUS_SUCCESSFUL)->exists();

            if (!$exists) {
                $this->flagIssue(
                    type: ReconciliationIssue::TYPE_PAID_NOT_CREDITED,
                    reference: $deposit->reference,
                    transactionId: null,
                    userId: $deposit->user_id,
                    amount: $deposit->settled_amount ?? $deposit->expected_amount,
                    provider: $deposit->gateway_slug,
                    description: "Deposit {$deposit->reference} marked completed but no ledger credit found for user #{$deposit->user_id}",
                    meta: ['deposit' => $deposit->toArray()]
                );
                $issuesFound++;
            }
        }

        // 2. Debited but vendor failed — transaction pending too long or debited but vendor failed without reversal
        $stuckPending = Transaction::where('status', Transaction::STATUS_PENDING)
            ->where('created_at', '<=', now()->subMinutes(30))
            ->where('created_at', '>=', $from)
            ->get();

        foreach ($stuckPending as $tx) {
            $this->flagIssue(
                type: ReconciliationIssue::TYPE_DEBITED_VENDOR_FAILED,
                reference: $tx->reference,
                transactionId: $tx->id,
                userId: $tx->user_id,
                amount: $tx->total_debited,
                provider: $tx->provider_slug ?? $tx->recipient_details['provider'] ?? null,
                description: "Transaction {$tx->reference} stuck pending >30min, wallet debited but vendor not confirmed",
                meta: ['transaction' => $tx->toArray()]
            );
            $issuesFound++;
        }

        // 3. Negative balances — should never happen
        $negativeWallets = Wallet::where('main_balance', '<', 0)->get();
        foreach ($negativeWallets as $wallet) {
            $this->flagIssue(
                type: ReconciliationIssue::TYPE_NEGATIVE_BALANCE,
                reference: "WALLET-{$wallet->id}",
                userId: $wallet->user_id,
                amount: $wallet->main_balance,
                description: "Wallet #{$wallet->id} for user #{$wallet->user_id} has negative balance: {$wallet->main_balance}",
                meta: ['wallet' => $wallet->toArray()]
            );
            $issuesFound++;
        }

        // 4. Large refunds — flag refunds > 5000 for review
        $largeRefunds = Transaction::where('status', Transaction::STATUS_REFUNDED)
            ->where('created_at', '>=', $from)
            ->where('total_debited', '>=', 5000)
            ->get();

        foreach ($largeRefunds as $tx) {
            // Only flag if not already flagged
            $exists = ReconciliationIssue::where('transaction_id', $tx->id)->where('type', ReconciliationIssue::TYPE_LARGE_REFUND)->where('status', 'open')->exists();
            if (!$exists) {
                $this->flagIssue(
                    type: ReconciliationIssue::TYPE_LARGE_REFUND,
                    reference: $tx->reference,
                    transactionId: $tx->id,
                    userId: $tx->user_id,
                    amount: $tx->total_debited,
                    description: "Large refund: {$tx->reference} ₦{$tx->total_debited} for user #{$tx->user_id}",
                    meta: ['transaction' => $tx->toArray()]
                );
                $issuesFound++;
            }
        }

        // 5. Profit mismatch — selling_price < vendor_cost
        $profitMismatch = Transaction::where('status', Transaction::STATUS_SUCCESSFUL)
            ->where('service_type', '!=', Transaction::SERVICE_DEPOSIT)
            ->whereNotNull('vendor_cost')
            ->whereNotNull('selling_price')
            ->whereColumn('selling_price', '<', 'vendor_cost')
            ->where('created_at', '>=', $from)
            ->get();

        foreach ($profitMismatch as $tx) {
            $this->flagIssue(
                type: ReconciliationIssue::TYPE_PROFIT_MISMATCH,
                reference: $tx->reference,
                transactionId: $tx->id,
                userId: $tx->user_id,
                amount: $tx->profit,
                provider: $tx->provider_slug,
                description: "Profit mismatch: selling ₦{$tx->selling_price} < vendor cost ₦{$tx->vendor_cost} for {$tx->reference}",
                meta: ['transaction' => $tx->toArray()]
            );
            $issuesFound++;
        }

        // 6. Failed spike detection — >20 failed in last hour
        $failedLastHour = Transaction::where('status', Transaction::STATUS_FAILED)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($failedLastHour > 20) {
            $this->flagIssue(
                type: ReconciliationIssue::TYPE_FAILED_SPIKE,
                reference: 'SPIKE-' . now()->format('YmdHi'),
                amount: $failedLastHour,
                description: "Failed transaction spike: {$failedLastHour} failed in last hour",
                meta: ['count' => $failedLastHour, 'hour' => now()->subHour()->toIso8601String()]
            );
            $issuesFound++;
        }

        $this->info("Reconciliation complete. Issues found: {$issuesFound}");

        Log::info("Finance reconcile completed", ['days' => $days, 'issues' => $issuesFound]);

        return 0;
    }

    private function flagIssue(
        string $type,
        ?string $reference = null,
        ?int $transactionId = null,
        ?int $userId = null,
        $amount = null,
        ?string $provider = null,
        string $description = '',
        ?array $meta = null,
    ): void {
        // Avoid duplicate open issues for same reference+type
        $exists = ReconciliationIssue::where('type', $type)
            ->where('status', 'open')
            ->when($reference, fn($q) => $q->where('reference', $reference))
            ->when($transactionId, fn($q) => $q->where('transaction_id', $transactionId))
            ->exists();

        if ($exists) {
            return;
        }

        ReconciliationIssue::create([
            'type' => $type,
            'reference' => $reference,
            'transaction_id' => $transactionId,
            'user_id' => $userId,
            'amount' => $amount,
            'provider' => $provider,
            'description' => $description,
            'meta' => $meta,
            'status' => 'open',
        ]);
    }
}
