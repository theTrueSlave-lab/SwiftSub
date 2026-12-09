<?php

namespace App\Http\Controllers;

use App\Models\PendingDeposit;
use App\Models\VirtualAccount;
use App\Services\MonnifyService;
use App\Services\WalletService;
use App\Services\WhatsApp\NotificationBotService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Monnify webhook receiver — CSRF-exempted in bootstrap/app.php; authenticity
 * enforced by the `monnify-signature` HMAC-SHA512 header instead.
 *
 * Route: POST /webhook/monnify
 *
 * eventType SUCCESSFUL_TRANSACTION = deposit credit (the ONLY ledger-touching
 * event). Everything else (SUCCESSFUL_DISBURSEMENT, SETTLEMENT, …) is logged
 * and acknowledged without touching money — same posture as the PaymentPoint
 * controller: strict signature first, idempotent credit second.
 */
class MonnifyWebhookController extends Controller
{
    public function __construct(
        private readonly WalletService $wallets,
        private readonly MonnifyService $monnify,
        private readonly NotificationBotService $notifier,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        // ── 1. Signature gate — reject BEFORE touching the ledger ──────
        if (! $this->monnify->verifyWebhookSignature($request->getContent(), $request->header('monnify-signature'))) {
            Log::warning('Monnify webhook rejected: invalid signature.', ['ip' => $request->ip()]);

            return response()->json(['status' => 'error', 'message' => 'Invalid signature'], 401);
        }

        $payload = $request->json()->all();
        $eventType = (string) ($payload['eventType'] ?? '');

        // ── 2. Only deposits touch the ledger; other events acknowledged ──
        if ($eventType !== 'SUCCESSFUL_TRANSACTION') {
            Log::info('Monnify webhook event ignored.', ['eventType' => $eventType]);

            return response()->json(['status' => 'success', 'message' => 'Event ignored']);
        }

        $event = (array) ($payload['eventData'] ?? []);
        // Per-transfer references first: product.reference is the merchant
        // account reference (stable per reserved account), so using it as the
        // ledger idempotency key would silently swallow every deposit after
        // the first one. It is only a last-resort fallback.
        $reference = (string) ($event['paymentReference']
            ?? $event['transactionReference']
            ?? $payload['transactionReference']
            ?? $event['product']['reference']
            ?? '');
        $gross = (float) ($event['amountPaid'] ?? $event['amount'] ?? 0);
        $fee   = (float) ($event['fee'] ?? $event['fees'] ?? $event['gatewayFee'] ?? $event['transactionFee'] ?? 0);
        $net   = (float) ($event['settlementAmount'] ?? $event['settlement_amount'] ?? 0);

        if ($net <= 0 && $gross > 0 && $fee > 0) $net = $gross - $fee;
        if ($fee <= 0 && $gross > 0 && $net > 0) $fee = $gross - $net;
        if ($net <= 0) $net = $gross;

        $deductFeeFromUser = true;
        try {
            $bearer = \App\Models\Setting::where('key', 'gateway_fee_bearer')->value('value');
            if ($bearer === 'platform') $deductFeeFromUser = false;
        } catch (\Throwable $e) {}

        $amount = $deductFeeFromUser ? $net : $gross;
        $destination = (string) ($event['destinationAccountInformation']['accountNumber'] ?? '');

        // Currency/unit guard: a USD or kobo-denominated payload must never
        // be credited as naira. Only an explicit NGN is accepted.
        $currency = strtoupper((string) ($event['currency'] ?? $payload['currency'] ?? ''));
        if ($currency !== '' && $currency !== 'NGN') {
            Log::warning('Monnify webhook rejected: unsupported currency.', ['currency' => $currency, 'reference' => $reference]);

            return response()->json(['status' => 'error', 'message' => 'Unsupported currency'], 422);
        }

        if ($reference === '' || ! is_finite($amount) || $amount <= 0.0) {
            return response()->json(['status' => 'error', 'message' => 'Malformed payload'], 422);
        }

        $creditedTransaction = null;
        $isDuplicate = false;
        $user = null;

        try {
            $result = \Illuminate\Support\Facades\DB::transaction(function () use ($reference, $amount, $gross, $net, $fee, $deductFeeFromUser, $destination, &$creditedTransaction, &$isDuplicate, &$user): array {
                // Resolve the user via the reserved account destination OR the
                // card-deposit reference (paymentReference we generated).
                $account = VirtualAccount::where('provider', 'monnify')
                    ->where('account_number', $destination)
                    ->lockForUpdate()
                    ->first();

                $deposit = $account?->user_id ? null : PendingDeposit::where('reference', $reference)
                    ->where('gateway_slug', 'monnify')
                    ->lockForUpdate()
                    ->first();

                $user = $account?->user ?? $deposit?->user;
                abort_unless((bool) $user, 422, 'No matching Monnify account or deposit reference.');

                // A checkout deposit must settle for exactly what was requested.
                if ($deposit) {
                    $expected = Money::toKobo($deposit->expected_amount);
                    $settled  = Money::toKobo($gross > 0 ? $gross : $amount);
                    if ($expected > 0 && $settled !== $expected) {
                        abort(422, 'Settled amount does not match the expected checkout amount.');
                    }
                }

                $credit = $this->wallets->creditDeposit(
                    user:             $user,
                    gatewayReference: $reference,
                    amount:           $amount,
                    description:      $deductFeeFromUser && $fee > 0
                        ? "Monnify Transfer - Ref: {$reference} - Gross ₦{$gross} Fee ₦{$fee} Net ₦{$net}"
                        : "Monnify Transfer - Ref: {$reference}",
                    provider:         'monnify',
                    meta: [
                        'channel' => 'monnify_transfer',
                        'gross_amount' => $gross,
                        'settlement_amount' => $net,
                        'net_amount' => $net,
                        'fee' => $fee,
                        'gateway_fee' => $fee,
                        'deduct_fee_from_user' => $deductFeeFromUser,
                    ]
                );

                $creditedTransaction = $credit['transaction'] ?? null;
                $isDuplicate = $credit['duplicate'] ?? false;

                if ($deposit && $deposit->status === PendingDeposit::STATUS_PENDING) {
                    $deposit->forceFill([
                        'status'         => PendingDeposit::STATUS_COMPLETED,
                        'settled_amount' => number_format($amount, 2, '.', ''),
                    ])->save();
                }

                return $credit;
            });

            Log::info('Monnify webhook settled.', [
                'reference' => $reference, 'amount' => $amount,
                'duplicate' => $result['duplicate'] ?? false,
            ]);

            // Referral bonus: N90 on first funding
            if (!$isDuplicate && isset($user) && $user) {
                try {
                    app(\App\Services\ReferralService::class)->creditSignupBonusIfEligible($user->fresh(), (float) $amount);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Referral bonus failed: '.$e->getMessage(), ['user_id' => $user->id ?? 0]);
                }
            }

            if ($creditedTransaction && !$isDuplicate) {
                try {
                    $this->notifier->handleDeposit($creditedTransaction);
                } catch (Throwable $e) {
                    Log::error('Monnify deposit notification failed: '.$e->getMessage(), ['ref' => $reference]);
                }
            }

        } catch (Throwable $e) {
            Log::error('Monnify webhook failed: '.$e->getMessage(), ['reference' => $reference]);

            return response()->json(['status' => 'error', 'message' => 'Could not settle payment'], 422);
        }

        return response()->json(['status' => 'success', 'message' => 'Webhook processed']);
    }
}
