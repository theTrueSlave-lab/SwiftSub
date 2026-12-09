<?php

namespace App\Http\Controllers;

use App\Models\PendingDeposit;
use App\Models\Transaction;
use App\Models\VirtualAccount;
use App\Services\WalletService;
use App\Services\WhatsApp\NotificationBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Primary webhook receiver for the PaymentPoint gateway.
 *
 * Route: POST /webhook/paymentpoint  (CSRF-exempted in bootstrap/app.php —
 * authenticity is instead enforced by HMAC signature validation).
 */
class PaymentPointWebhookController extends Controller
{
    public function __construct(
        private readonly WalletService $wallets,
        private readonly \App\Services\PaymentPointService $paymentPoint,
        private readonly NotificationBotService $notifier,
    ) {
    }

    public function __invoke(Request $request): JsonResponse
    {
        // ── 1. Secret-key / HMAC signature validation ─────────────────
        $signature = $request->header('PaymentPoint-Signature')
            ?? $request->header('Authorization');

        if (! $this->paymentPoint->verifyWebhookSignature($request->getContent(), $signature)) {
            // DIAGNOSTIC MODE: capture the incoming scheme so the exact
            // signature format can be identified and pinned. Remove the
            // payload dump after go-live (keep headers until then).
            $raw = $request->getContent();
            $candidateSecrets = array_filter([
                'webhook_secret' => $this->paymentPoint->gateway()?->webhook_secret,
                'secret_key'     => $this->paymentPoint->gateway()?->secret_key,
                'api_key'        => $this->paymentPoint->gateway()?->api_key,
                'business_id'    => $this->paymentPoint->gateway()?->business_id,
            ]);

            $computed = [];
            foreach ($candidateSecrets as $label => $secret) {
                $secret = (string) $secret;
                $computed[$label] = [
                    'hmac_sha512' => substr(hash_hmac('sha512', $raw, $secret), 0, 16).'…',
                    'hmac_sha256' => substr(hash_hmac('sha256', $raw, $secret), 0, 16).'…',
                    'sha256_cat'  => substr(hash('sha256', $raw.$secret), 0, 16).'…',
                    'md5_hmac'    => substr(hash_hmac('md5', $raw, $secret), 0, 16).'…',
                ];
            }

            Log::warning('PaymentPoint webhook rejected: invalid signature.', [
                'ip'               => $request->ip(),
                'signature_header' => substr((string) $signature, 0, 64),
                'all_sig_headers'  => array_filter([
                    'pp-sig'      => $request->header('Paymentpoint-Signature'),
                    'x-sig'       => $request->header('X-Signature'),
                    'verif-hash'  => $request->header('Verif-Hash'),
                    'x-verif-hash'=> $request->header('X-Verif-Hash'),
                ]),
                'body_head'        => substr($raw, 0, 200),
                'expected_prefixes'=> $computed,
            ]);

            return response()->json(['status' => 'error', 'message' => 'Invalid signature'], 401);
        }

        // ── 2. Parse the inbound payment payload ──────────────────────
        $payload = $request->json()->all();
        $data    = $payload['data'] ?? $payload;

        $event        = $payload['event'] ?? $payload['notification_status'] ?? $data['event'] ?? 'transfer.received';
        // PaymentPoint DVA format: transaction_id + amount_paid/settlement_amount + account_number/customer.account_number
        $reference    = (string) ($data['reference'] ?? $payload['reference'] ?? $data['transaction_id'] ?? $payload['transaction_id'] ?? $data['id'] ?? '');

        // ── Extract gross, net, fee robustly ──────────────────────────
        // PaymentPoint sends: amount_paid (gross), settlement_amount (net), fee
        $gross = (float) ($data['amount_paid'] ?? $data['amount'] ?? $payload['amount_paid'] ?? $payload['amount'] ?? 0);
        $net   = (float) ($data['settlement_amount'] ?? $data['settlementAmount'] ?? $payload['settlement_amount'] ?? $payload['settlementAmount'] ?? 0);
        $fee   = (float) ($data['fee'] ?? $data['fees'] ?? $data['charge'] ?? $data['charges'] ?? $data['gateway_fee'] ?? $data['gatewayFee'] ?? $data['transaction_fee'] ?? $payload['fee'] ?? $payload['fees'] ?? $payload['gateway_fee'] ?? 0);

        // Fallback logic to derive missing values
        if ($gross <= 0) {
            $gross = (float) ($data['amount'] ?? $payload['amount'] ?? 0);
        }
        if ($net <= 0 && $gross > 0 && $fee > 0) {
            $net = $gross - $fee;
        }
        if ($fee <= 0 && $gross > 0 && $net > 0) {
            $fee = $gross - $net;
        }
        if ($net <= 0) {
            $net = $gross;
        }
        if ($fee < 0) $fee = 0;
        if ($net < 0) $net = 0;

        // Amount to credit user = net (user bears gateway fee)
        // If setting says platform bears fee, we credit gross instead – check Setting
        $deductFeeFromUser = true; // default user bears fee as per business requirement
        try {
            $setting = \App\Models\Setting::where('key', 'gateway_fee_bearer')->value('value');
            if ($setting === 'platform') {
                $deductFeeFromUser = false;
            }
            // Also support boolean setting gateway_fee_deduct_from_user
            $deductSetting = \App\Models\Setting::where('key', 'gateway_fee_deduct_from_user')->value('value');
            if ($deductSetting !== null) {
                $deductFeeFromUser = filter_var($deductSetting, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $deductFeeFromUser;
            }
        } catch (\Throwable $e) {
            // ignore, default user bears fee
        }

        $amountToCredit = $deductFeeFromUser ? $net : $gross;
        if ($amountToCredit <= 0) $amountToCredit = $gross; // safety

        $amount       = $amountToCredit; // for backward compat variable used in logs
        $destination  = (string) ($data['destinationAccountNumber']
                                ?? $payload['data']['accountNumber']
                                ?? $payload['destinationAccountNumber']
                                ?? $payload['account_number']
                                ?? $payload['data']['account_number']
                                ?? $payload['receiver']['account_number'] ?? $payload['data']['receiver']['account_number']
                                ?? $payload['receiver']['accountNumber'] ?? $payload['data']['receiver']['accountNumber']
                                ?? $payload['customer']['account_number'] ?? $payload['data']['customer']['account_number']
                                ?? $payload['accountNumber'] ?? $payload['data']['accountNumber']
                                ?? '');

        if ($reference === '' || $amount <= 0.0 || $destination === '') {
            Log::warning('PaymentPoint webhook malformed payload', ['payload' => $payload]);
            return response()->json(['status' => 'error', 'message' => 'Malformed payload'], 422);
        }

        // Normalize DVA event names: payment_successful → transfer.received
        if (in_array($event, ['payment_successful', 'transfer.received', 'charge.success', 'payment.success'], true)) {
            $event = 'transfer.received';
        }

        if (! in_array($event, ['transfer.received', 'charge.success', 'payment.success'], true)) {
            return response()->json(['status' => 'success', 'message' => 'Event ignored']);
        }

        $creditedTransaction = null;
        $isDuplicate = false;

        try {
            DB::transaction(function () use ($reference, $amount, $amountToCredit, $gross, $net, $fee, $deductFeeFromUser, $destination, $payload, $data, &$creditedTransaction, &$isDuplicate): void {
                // ── 3a. Resolve the user via the dedicated virtual
                //        account destination number (bank-transfer rail)…
                $account = VirtualAccount::query()
                    ->where('provider', 'paymentpoint')
                    ->where('account_number', $destination)
                    ->lockForUpdate()
                    ->first();

                // …or via a card-checkout pending deposit reference.
                $deposit = $account?->user_id
                    ? null
                    : PendingDeposit::where('reference', $reference)
                        ->where('gateway_slug', 'paymentpoint')
                        ->lockForUpdate()
                        ->first();

                $user = $account?->user ?? $deposit?->user;

                abort_unless((bool) $user, 422, 'No matching virtual account or deposit reference.');

                // ── 3b. Idempotent wallet credit (double funding is
                //        structurally impossible — unique ledger/txn
                //        references + row locks).
                // Pass fee info so WalletService can credit net and record expense
                $result = $this->wallets->creditDeposit(
                    user:              $user,
                    gatewayReference:  $reference,
                    amount:            $amountToCredit,
                    description:       $deductFeeFromUser && $fee > 0
                        ? "PaymentPoint Transfer - Ref: {$reference} - Gross ₦{$gross} Fee ₦{$fee} Net ₦{$net}"
                        : "PaymentPoint Transfer - Ref: {$reference}",
                    provider:          'paymentpoint',
                    meta: [
                        'channel' => 'paymentpoint_transfer',
                        'gross_amount' => $gross,
                        'settlement_amount' => $net,
                        'net_amount' => $net,
                        'fee' => $fee,
                        'gateway_fee' => $fee,
                        'deduct_fee_from_user' => $deductFeeFromUser,
                        'raw_payload' => $payload,
                    ]
                );

                $creditedTransaction = $result['transaction'] ?? null;
                $isDuplicate = $result['duplicate'] ?? false;

                // Close out any pending card deposit.
                if ($deposit && $deposit->status === PendingDeposit::STATUS_PENDING) {
                    $deposit->forceFill([
                        'status'         => PendingDeposit::STATUS_COMPLETED,
                        'settled_amount' => number_format($amountToCredit, 2, '.', ''),
                        'expected_amount' => $deposit->expected_amount, // keep original
                    ])->save();
                }

                Log::info('PaymentPoint webhook settled.', [
                    'user'       => $user->id,
                    'reference'  => $reference,
                    'gross'      => $gross,
                    'fee'        => $fee,
                    'net'        => $net,
                    'credited'   => $amountToCredit,
                    'deduct_fee' => $deductFeeFromUser,
                    'duplicate'  => $result['duplicate'],
                ]);
            });

            // ── Referral bonus: N90 on first funding ──
            if (!$isDuplicate && $user) {
                try {
                    app(\App\Services\ReferralService::class)->creditSignupBonusIfEligible($user->fresh(), (float) ($net ?? $gross ?? 0));
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Referral bonus failed: '.$e->getMessage(), ['user_id' => $user->id ?? 0]);
                }
            }

            // ── 3c. Deposit notification (outside transaction, queued) ──
            if ($creditedTransaction && !$isDuplicate) {
                try {
                    $this->notifier->handleDeposit($creditedTransaction);
                } catch (Throwable $e) {
                    Log::error('Deposit notification failed: '.$e->getMessage(), ['ref' => $reference]);
                }
            }

        } catch (Throwable $e) {
            Log::error('PaymentPoint webhook failed: '.$e->getMessage(), ['reference' => $reference]);

            // 422 lets PaymentPoint retry later; we never report success for unsettled funds.
            return response()->json(['status' => 'error', 'message' => 'Could not settle payment'], 422);
        }

        // ── 4. Always acknowledge once processed ──────────────────────
        return response()->json(['status' => 'success', 'message' => 'Webhook processed']);
    }
}
