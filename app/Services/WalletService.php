<?php

namespace App\Services;

use App\Exceptions\InsufficientFundsException;
use App\Models\LedgerEntry;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Finance\FinanceService;
use App\Services\Finance\LedgerService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Atomic two-phase wallet execution engine — now using LedgerService.
 *
 * All wallet changes go through LedgerService (immutable, idempotent, lockForUpdate).
 * This service remains the purchase orchestration layer (Phase 1 debit, Phase 2 settle).
 */
class WalletService
{
    public function __construct(
        private readonly LedgerService $ledger,
        private readonly FinanceService $finance
    ) {}

    /**
     * PHASE 1 — atomically debit the wallet and open a pending purchase.
     *
     * The wallet debit (LedgerService), the pending Transaction row and the
     * ledger→transaction link all live in ONE outer DB transaction, so a
     * crash/DB error between the debit and the transaction insert rolls back
     * both. The optional idempotency key is stored on the transaction under a
     * (user_id, idempotency_key) unique index; a concurrent duplicate aborts
     * this transaction (including the debit) with a unique-violation the
     * caller can turn into an idempotent replay.
     */
    public function debitForPurchase(
        User $user,
        string $serviceType,
        float $amount,
        float $fee = 0.0,
        float $discount = 0.0,
        array $recipientDetails = [],
        ?string $ipAddress = null,
        ?string $idempotencyKey = null,
    ): Transaction {
        $totalDebited = Money::toKobo($amount) + Money::toKobo($fee) - Money::toKobo($discount);
        $reference = $this->reference($serviceType);

        // Idempotency: if reference already exists (shouldn't, but safe), return existing tx
        if ($existingTx = Transaction::where('reference', $reference)->first()) {
            return $existingTx;
        }

        return DB::transaction(function () use ($user, $reference, $serviceType, $amount, $fee, $discount, $recipientDetails, $ipAddress, $totalDebited, $idempotencyKey): Transaction {
            // LedgerService handles lockForUpdate + immutable entry + user_id + category
            // (nested DB::transaction becomes a savepoint inside this one).
            $result = $this->ledger->debit(
                user: $user,
                reference: $reference,
                amount: $totalDebited / 100,
                category: LedgerEntry::CATEGORY_PURCHASE,
                description: sprintf('%s purchase - Ref: %s', ucfirst($serviceType), $reference),
                transactionId: null, // will link after tx creation
                provider: $recipientDetails['provider'] ?? $recipientDetails['network'] ?? null,
                meta: [
                    'service_type' => $serviceType,
                    'amount' => $amount,
                    'fee' => $fee,
                    'discount' => $discount,
                    'recipient' => $recipientDetails,
                    'ip' => $ipAddress,
                ]
            );

            if ($result['duplicate']) {
                // Should not happen for a fresh reference, but repair safely:
                // reuse the transaction if it exists, else link the entry below.
                $existing = Transaction::where('reference', $reference)->first();
                if ($existing) {
                    return $existing;
                }
            }

            $tx = Transaction::create([
                'user_id' => $user->id,
                'reference' => $reference,
                'service_type' => $serviceType,
                'amount' => Money::fromKobo(Money::toKobo($amount)),
                'fee' => Money::fromKobo(Money::toKobo($fee)),
                'discount' => Money::fromKobo(Money::toKobo($discount)),
                'total_debited' => Money::fromKobo($totalDebited),
                'status' => Transaction::STATUS_PENDING,
                'recipient_details' => $recipientDetails,
                'ip_address' => $ipAddress,
                'idempotency_key' => $idempotencyKey,
            ]);

            // Link ledger entry to transaction
            $result['entry']->forceFill(['transaction_id' => $tx->id])->saveQuietly();

            return $tx;
        });
    }

    /**
     * PHASE 2 (success path) — confirm the pending purchase + profit tracking.
     * Calculates vendor_cost, selling_price, profit, provider_slug.
     * Idempotent.
     */
    public function markSuccessful(Transaction $transaction, array $vendorPayload): Transaction
    {
        return DB::transaction(function () use ($transaction, $vendorPayload): Transaction {
            /** @var Transaction $tx */
            $tx = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if (!$tx->isReversible()) {
                return $tx;
            }

            // Profit tracking: extract vendor cost and provider from routing payload
            $vendorCost = $vendorPayload['routing']['vendor_cost'] ?? $vendorPayload['vendor_cost'] ?? $vendorPayload['cost'] ?? null;
            $providerSlug = $vendorPayload['routing']['provider'] ?? $vendorPayload['provider'] ?? $vendorPayload['driver'] ?? null;
            $sellingPrice = (float) $tx->amount; // amount charged to user

            // If vendor_cost not in payload, try to get from provider_service_codes mapping
            if ($vendorCost === null) {
                try {
                    $mapping = \App\Models\ProviderServiceCode::where('api_provider_id', function ($q) use ($providerSlug) {
                        $q->select('id')->from('api_providers')->where('slug', $providerSlug)->limit(1);
                    })->where('service_id', function ($q) use ($tx) {
                        // Try to find service by category — fallback
                        $q->select('id')->from('services')->where('category', $tx->service_type)->limit(1);
                    })->first();
                    if ($mapping && $mapping->vendor_cost !== null) {
                        $vendorCost = (float) $mapping->vendor_cost;
                    }
                } catch (\Throwable $e) {
                    // ignore
                }
            }

            // Education vendor prices are per PIN, while a transaction can buy
            // several pins. Store the total provider cost for the transaction,
            // not the one-pin cost (otherwise finance overstates profit).
            if ($vendorCost !== null && $tx->service_type === 'education') {
                $quantity = max(1, (int) ($tx->recipient_details['quantity'] ?? 1));
                $vendorCost = round((float) $vendorCost * $quantity, 2);
            }

            $profit = null;
            if ($vendorCost !== null) {
                $profit = round($sellingPrice - (float) $vendorCost, 2);
            }

            $tx->forceFill([
                'status' => Transaction::STATUS_SUCCESSFUL,
                'external_reference' => $vendorPayload['external_reference'] ?? $vendorPayload['id'] ?? $vendorPayload['reference'] ?? null,
                'vendor_response_payload' => $vendorPayload,
                'vendor_cost' => $vendorCost !== null ? number_format((float) $vendorCost, 2, '.', '') : null,
                'selling_price' => number_format($sellingPrice, 2, '.', ''),
                'profit' => $profit !== null ? number_format($profit, 2, '.', '') : null,
                'provider_slug' => $providerSlug ? substr((string) $providerSlug, 0, 60) : null,
            ])->save();

            return $tx->refresh();
        });
    }

    /**
     * PHASE 2 (indeterminate path) — the vendor outcome is UNKNOWN (timeout,
     * connection reset, 5xx, malformed response). The wallet debit is kept
     * (never refunded here) and the transaction moves to `processing` with the
     * outbound request id persisted for vendor status reconciliation.
     * Idempotent: only a still-pending transaction transitions.
     */
    public function markProcessing(Transaction $transaction, array $context = []): Transaction
    {
        return DB::transaction(function () use ($transaction, $context): Transaction {
            /** @var Transaction $tx */
            $tx = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($tx->status !== Transaction::STATUS_PENDING) {
                return $tx;
            }

            $provider = isset($context['provider']) && $context['provider'] !== ''
                ? substr((string) $context['provider'], 0, 60)
                : $tx->provider_slug;

            $reason = $context['reason'] ?? 'indeterminate vendor response';
            if (is_array($reason)) {
                $reason = json_encode($reason);
            }

            $payload = $tx->vendor_response_payload ?? [];
            $payload['reconciliation'] = [
                'outcome'    => 'unknown',
                'provider'   => $provider,
                'request_id' => (string) ($context['request_id'] ?? $tx->reference),
                'reason'     => mb_substr((string) $reason, 0, 300),
                'at'         => now()->toIso8601String(),
            ];

            $tx->forceFill([
                'status' => Transaction::STATUS_PROCESSING,
                'provider_slug' => $provider ?: $tx->provider_slug,
                'vendor_response_payload' => $payload,
            ])->save();

            return $tx->refresh();
        });
    }

    /**
     * PHASE 2 (failure path) — auto-reverse via LedgerService credit refund.
     */
    public function reverseFailure(Transaction $transaction, array $reason): Transaction
    {
        return DB::transaction(function () use ($transaction, $reason): Transaction {
            /** @var Transaction $tx */
            $tx = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($tx->status !== Transaction::STATUS_PENDING) {
                return $tx;
            }

            $user = User::findOrFail($tx->user_id);
            $reversalRef = $this->reference('reversal');

            $result = $this->ledger->credit(
                user: $user,
                reference: $reversalRef,
                amount: (float) $tx->total_debited,
                category: LedgerEntry::CATEGORY_REFUND,
                description: sprintf('Auto reversal - failed %s purchase - Ref: %s', $tx->service_type, $tx->reference),
                transactionId: $tx->id,
                provider: $tx->recipient_details['provider'] ?? null,
                meta: [
                    'original_reference' => $tx->reference,
                    'reason' => $reason,
                    'auto_reversed' => true,
                ]
            );

            // Profit reversal: refunded transaction has 0 profit (or negative if you want to track loss)
            // We set profit to 0 and keep original vendor_cost for audit
            $tx->forceFill([
                'status' => Transaction::STATUS_REFUNDED,
                'vendor_response_payload' => array_merge($reason, ['auto_reversed' => true, 'reversal_reference' => $reversalRef]),
                'profit' => '0.00',
            ])->save();

            return $tx->refresh();
        });
    }

    /**
     * Credit a wallet deposit (used by webhooks).
     * Idempotent via LedgerService + transaction reference.
     *
     * @return array{transaction: Transaction, duplicate: bool}
     */
    public function creditDeposit(
        User $user,
        string $gatewayReference,
        float $amount,
        string $description,
        ?string $provider = null,
        ?array $meta = null,
    ): array {
        // Fast idempotency check before any lock
        if ($existingLedger = LedgerEntry::where('reference', $gatewayReference)->first()) {
            $existingTx = Transaction::where('reference', $gatewayReference)->first();
            return ['transaction' => $existingTx, 'duplicate' => true, 'ledger' => $existingLedger];
        }

        if (Transaction::where('reference', $gatewayReference)->exists()) {
            $existingTx = Transaction::where('reference', $gatewayReference)->first();
            return ['transaction' => $existingTx, 'duplicate' => true];
        }

        $result = $this->ledger->credit(
            user: $user,
            reference: $gatewayReference,
            amount: $amount,
            category: LedgerEntry::CATEGORY_FUNDING,
            description: $description,
            transactionId: null,
            provider: $provider ?? 'paymentpoint',
            meta: $meta ?? ['channel' => 'paymentpoint_transfer']
        );

        if ($result['duplicate']) {
            $existingTx = Transaction::where('reference', $gatewayReference)->first();
            return ['transaction' => $existingTx, 'duplicate' => true, 'ledger' => $result['entry']];
        }

        $transaction = DB::transaction(function () use ($user, $gatewayReference, $amount, $result, $provider, $meta) {
            $gatewayFee = $meta['fee'] ?? $meta['gateway_fee'] ?? $meta['fees'] ?? null;
            $grossAmount = $meta['gross_amount'] ?? $meta['settlement_amount'] ?? $amount + ($meta['fee'] ?? 0);
            $tx = Transaction::create([
                'user_id' => $user->id,
                'reference' => $gatewayReference,
                'service_type' => Transaction::SERVICE_DEPOSIT,
                'amount' => Money::fromKobo(Money::toKobo($amount)),
                'fee' => '0.00',
                'discount' => '0.00',
                'total_debited' => '0.00',
                'status' => Transaction::STATUS_SUCCESSFUL,
                'recipient_details' => ['channel' => $provider ?? 'paymentpoint_transfer'] + ($meta ?? []),
                'gateway_fee_amount' => $gatewayFee !== null ? Money::fromKobo(Money::toKobo($gatewayFee)) : null,
            ]);

            $result['entry']->forceFill(['transaction_id' => $tx->id])->saveQuietly();

            // Auto-record gateway fee as expense if known
            if ($gatewayFee !== null && (float) $gatewayFee > 0) {
                try {
                    $this->finance->recordGatewayFee(
                        provider: $provider ?? 'paymentpoint',
                        amount: $gatewayFee,
                        reference: $gatewayReference,
                        transactionId: $tx->id,
                        userId: $user->id,
                        meta: ['original_amount' => $amount, 'fee' => $gatewayFee]
                    );
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error("Failed to record gateway fee: ".$e->getMessage(), ['ref' => $gatewayReference]);
                }
            }

            return $tx;
        });

        // Send wallet credit email (queued) - with fee breakdown
        try {
            $gross = $meta['gross_amount'] ?? $meta['settlement_amount'] ?? ($amount + ($meta['fee'] ?? 0));
            $fee = $meta['fee'] ?? $meta['gateway_fee'] ?? 0;
            $channel = $meta['channel'] ?? $provider ?? 'transfer';
            \Illuminate\Support\Facades\Mail::to($user->email)->queue(new \App\Mail\WalletCreditMail(
                user: $user,
                tx: $transaction,
                grossAmount: (float) $gross,
                fee: (float) $fee,
                netAmount: (float) $amount,
                channel: $channel
            ));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Wallet credit email failed: ".$e->getMessage(), ['ref' => $gatewayReference]);
        }

        return ['transaction' => $transaction, 'duplicate' => false, 'ledger' => $result['entry']];
    }

    private function reference(string $prefix): string
    {
        return strtoupper($prefix) . '-' . strtoupper(Str::random(10));
    }

    /**
     * Admin wallet adjustment — via LedgerService.
     *
     * @param  'credit'|'debit'  $direction
     */
    public function adminAdjust(
        User $user,
        float $amount,
        string $direction,
        string $reason,
        User $admin,
    ): LedgerEntry {
        $ref = $this->reference('admin');
        $category = LedgerEntry::CATEGORY_ADJUSTMENT;

        if ($direction === 'debit') {
            $result = $this->ledger->debit(
                user: $user,
                reference: $ref,
                amount: $amount,
                category: $category,
                description: sprintf('Admin %s by %s — %s', $direction, $admin->name, $reason ?: 'no reason'),
                provider: 'admin',
                meta: ['direction' => $direction, 'reason' => $reason, 'admin' => $admin->email, 'admin_id' => $admin->id]
            );
        } else {
            $result = $this->ledger->credit(
                user: $user,
                reference: $ref,
                amount: $amount,
                category: $category,
                description: sprintf('Admin %s by %s — %s', $direction, $admin->name, $reason ?: 'no reason'),
                provider: 'admin',
                meta: ['direction' => $direction, 'reason' => $reason, 'admin' => $admin->email, 'admin_id' => $admin->id]
            );
        }

        // Create adjustment transaction linked to ledger
        $tx = Transaction::create([
            'user_id' => $user->id,
            'reference' => $ref,
            'service_type' => 'adjustment',
            'amount' => Money::fromKobo(Money::toKobo($amount)),
            'total_debited' => $direction === 'debit' ? Money::fromKobo(Money::toKobo($amount)) : '0.00',
            'status' => Transaction::STATUS_SUCCESSFUL,
            'recipient_details' => ['direction' => $direction, 'reason' => $reason, 'admin' => $admin->email],
        ]);

        // Send wallet credit email for admin credit adjustments
        if ($direction === 'credit') {
            try {
                \Illuminate\Support\Facades\Mail::to($user->email)->queue(new \App\Mail\WalletCreditMail(
                    user: $user,
                    tx: $tx,
                    grossAmount: (float) $amount,
                    fee: 0,
                    netAmount: (float) $amount,
                    channel: 'admin_adjustment'
                ));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("Admin adjustment credit email failed: ".$e->getMessage(), ['ref' => $ref]);
            }
        }

        return $result['entry'];
    }
}
