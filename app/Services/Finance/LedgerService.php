<?php

namespace App\Services\Finance;

use App\Models\LedgerEntry;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Central finance ledger — all wallet movements MUST go through here.
 *
 * Guarantees:
 * - DB transaction + lockForUpdate on wallet row
 * - Immutable ledger (no updates/deletes)
 * - Idempotency via unique reference — duplicate webhook/retry never posts twice
 * - DECIMAL(15,2) safe, arithmetic in kobo (integer)
 * - category, transaction_id, provider, meta for finance dashboard
 */
class LedgerService
{
    /**
     * Credit wallet (funding, refund, adjustment, commission).
     *
     * @param string $category funding|refund|commission|adjustment
     * @param string|null $provider gateway slug or vendor slug
     * @param array|null $meta extra context
     * @return array{entry: LedgerEntry, duplicate: bool, wallet: Wallet}
     */
    public function credit(
        User $user,
        string $reference,
        float|string $amount,
        string $category = LedgerEntry::CATEGORY_FUNDING,
        ?string $description = null,
        ?int $transactionId = null,
        ?string $provider = null,
        ?array $meta = null,
    ): array {
        $reference = trim($reference);
        $kobo = Money::toKobo($amount);

        if ($kobo <= 0) {
            throw new \InvalidArgumentException("Credit amount must be > 0, got {$amount}");
        }

        return DB::transaction(function () use ($user, $reference, $kobo, $category, $description, $transactionId, $provider, $meta) {
            // Idempotency wall — unique reference prevents double credit from webhook retry
            $existing = LedgerEntry::where('reference', $reference)->first();
            if ($existing) {
                $wallet = Wallet::where('user_id', $user->id)->first();
                Log::info("LedgerService credit idempotent hit", ['ref' => $reference, 'user' => $user->id]);
                return ['entry' => $existing, 'duplicate' => true, 'wallet' => $wallet];
            }

            // Also check transaction reference to prevent double funding via different ledger ref
            if ($transactionId) {
                $dupTx = LedgerEntry::where('transaction_id', $transactionId)->where('type', LedgerEntry::TYPE_CREDIT)->first();
                if ($dupTx) {
                    $wallet = Wallet::where('user_id', $user->id)->first();
                    Log::warning("LedgerService credit duplicate by transaction_id", ['tx_id' => $transactionId, 'ref' => $reference]);
                    return ['entry' => $dupTx, 'duplicate' => true, 'wallet' => $wallet];
                }
            }

            /** @var Wallet $wallet */
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->firstOrFail();

            $before = Money::toKobo($wallet->main_balance);
            $after = $before + $kobo;

            $wallet->forceFill([
                'main_balance' => Money::fromKobo($after),
                'version' => $wallet->version + 1,
            ])->save();

            $entry = LedgerEntry::create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'reference' => $reference,
                'type' => LedgerEntry::TYPE_CREDIT,
                'category' => $category,
                'amount' => Money::fromKobo($kobo),
                'balance_before' => Money::fromKobo($before),
                'balance_after' => Money::fromKobo($after),
                'description' => $description ?? ucfirst($category) . " - Ref: {$reference}",
                'transaction_id' => $transactionId,
                'provider' => $provider,
                'meta' => $meta,
            ]);

            return ['entry' => $entry, 'duplicate' => false, 'wallet' => $wallet];
        });
    }

    /**
     * Debit wallet (purchase, adjustment).
     *
     * @return array{entry: LedgerEntry, duplicate: bool, wallet: Wallet}
     */
    public function debit(
        User $user,
        string $reference,
        float|string $amount,
        string $category = LedgerEntry::CATEGORY_PURCHASE,
        ?string $description = null,
        ?int $transactionId = null,
        ?string $provider = null,
        ?array $meta = null,
    ): array {
        $reference = trim($reference);
        $kobo = Money::toKobo($amount);

        if ($kobo <= 0) {
            throw new \InvalidArgumentException("Debit amount must be > 0, got {$amount}");
        }

        return DB::transaction(function () use ($user, $reference, $kobo, $category, $description, $transactionId, $provider, $meta) {
            $existing = LedgerEntry::where('reference', $reference)->first();
            if ($existing) {
                $wallet = Wallet::where('user_id', $user->id)->first();
                Log::info("LedgerService debit idempotent hit", ['ref' => $reference, 'user' => $user->id]);
                return ['entry' => $existing, 'duplicate' => true, 'wallet' => $wallet];
            }

            /** @var Wallet $wallet */
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->firstOrFail();

            $before = Money::toKobo($wallet->main_balance);

            if ($before < $kobo) {
                throw new \App\Exceptions\InsufficientFundsException("Insufficient funds", $kobo / 100, $before / 100);
            }

            $after = $before - $kobo;

            $wallet->forceFill([
                'main_balance' => Money::fromKobo($after),
                'version' => $wallet->version + 1,
            ])->save();

            $entry = LedgerEntry::create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'reference' => $reference,
                'type' => LedgerEntry::TYPE_DEBIT,
                'category' => $category,
                'amount' => Money::fromKobo($kobo),
                'balance_before' => Money::fromKobo($before),
                'balance_after' => Money::fromKobo($after),
                'description' => $description ?? ucfirst($category) . " - Ref: {$reference}",
                'transaction_id' => $transactionId,
                'provider' => $provider,
                'meta' => $meta,
            ]);

            return ['entry' => $entry, 'duplicate' => false, 'wallet' => $wallet];
        });
    }

    /**
     * Generate unique reference with prefix.
     */
    public function generateReference(string $prefix = 'LEDGER'): string
    {
        return strtoupper($prefix) . '-' . strtoupper(Str::random(10)) . '-' . time();
    }

    /**
     * Check if reference already exists (idempotency check).
     */
    public function exists(string $reference): bool
    {
        return LedgerEntry::where('reference', $reference)->exists();
    }

    /**
     * Verify ledger balance equals wallet balance for a user.
     * Returns [ok: bool, ledger_balance: float, wallet_balance: float, diff: float]
     */
    public function verifyUserBalance(User $user): array
    {
        $wallet = $user->wallet;
        if (!$wallet) {
            return ['ok' => false, 'error' => 'No wallet'];
        }

        // Sum all ledger entries: credits - debits = should equal wallet balance
        // Starting from 0, assuming wallet started at 0
        $credits = LedgerEntry::where('wallet_id', $wallet->id)->where('type', LedgerEntry::TYPE_CREDIT)->sum('amount');
        $debits = LedgerEntry::where('wallet_id', $wallet->id)->where('type', LedgerEntry::TYPE_DEBIT)->sum('amount');

        $ledgerBalance = (float) $credits - (float) $debits;
        $walletBalance = (float) $wallet->main_balance;
        $diff = round($ledgerBalance - $walletBalance, 2);

        return [
            'ok' => abs($diff) < 0.01,
            'ledger_balance' => $ledgerBalance,
            'wallet_balance' => $walletBalance,
            'diff' => $diff,
            'credits' => (float) $credits,
            'debits' => (float) $debits,
        ];
    }
}
