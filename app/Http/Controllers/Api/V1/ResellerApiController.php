<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Services\VendorRouterService;
use App\Services\WalletService;
use App\Services\WhatsApp\NotificationBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * SwiftSub Reseller API v1 — authenticated by ApiKeyAuth (Bearer ss_live_…,
 * Tier-3-gated). Every purchase runs the SAME two-phase money pipeline as
 * the web UI: WalletService::debitForPurchase → VendorRouterService::execute
 * → markSuccessful / reverseFailure. No parallel implementation.
 *
 *   GET  /api/v1/services                 price list (active catalogue) — cheapest-only dedup
 *   POST /api/v1/purchase                 submit a purchase (Idempotency-Key supported)
 *   GET  /api/v1/transactions/{reference} status lookup
 *   GET  /api/v1/wallet                   balance
 *
 * NOTE: API purchases are authorised by the API key itself and therefore do
 * not prompt for the web transaction PIN (ProtectPinAttempts is a web
 * middleware); the two-phase debit/settle guarantees are identical.
 */
class ResellerApiController extends Controller
{
    public function __construct(
        private readonly WalletService $wallets,
        private readonly VendorRouterService $router,
        private readonly NotificationBotService $notifier,
    ) {}

    public function services(): JsonResponse
    {
        $tierPricing = app(\App\Services\TierPricing::class);
        $user = request()->user();

        $services = Service::active()
            ->orderBy('category')->orderBy('network_or_provider')->orderBy('selling_price')
            ->get();

        // Cheapest-only dedup: same validity+size → cheapest shows (user request)
        $deduped = \App\Support\ServiceDedup::apiPayload($services, $user, $tierPricing);

        return response()->json([
            'status' => 'success',
            'meta' => [
                'dedup' => 'cheapest_per_size_validity',
                'total_raw' => $services->count(),
                'total_deduped' => $deduped->count(),
            ],
            'data' => $deduped,
        ]);
    }

    public function purchase(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'service_id'    => ['required', 'integer', 'exists:services,id'],
            // category-specific extras:
            'phone'         => ['nullable', 'digits:11'],                     // data / airtime
            'amount'        => ['nullable', 'numeric', 'min:50', 'max:50000'], // airtime / electricity
            'meter_number'  => ['nullable', 'digits_between:10,13'],           // electricity
            'customer_name' => ['nullable', 'string', 'max:120'],              // electricity / cable
            'iuc_number'    => ['nullable', 'digits_between:8,13'],            // cable
            'quantity'      => ['nullable', 'integer', 'min:1', 'max:5'],      // education
            'external_ref'  => ['nullable', 'string', 'max:100'],              // reseller's own reference
        ]);

        $service = Service::active()->findOrFail($validated['service_id']);
        $user = $request->user();

        // Category requirements — mirror the web rules() per flow.
        $recipient = ['service_name' => $service->name];
        $amount = (float) $service->selling_price;

        switch ($service->category) {
            case 'data':
                if (empty($validated['phone'])) {
                    return $this->fail('"phone" (11 digits) is required for data purchases.');
                }
                $recipient += ['network' => $service->network_or_provider,
                    'category' => $service->type_or_subcategory, 'bundle' => $service->name,
                    'phone' => $validated['phone']];
                break;

            case 'airtime':
                foreach (['phone', 'amount'] as $field) {
                    if (empty($validated[$field])) {
                        return $this->fail("\"{$field}\" is required for airtime purchases.");
                    }
                }
                $recipient += ['network' => $service->network_or_provider,
                    'type' => $service->type_or_subcategory, 'phone' => $validated['phone']];
                $amount = (float) $validated['amount'];
                break;

            case 'electricity':
                foreach (['meter_number', 'customer_name', 'amount'] as $field) {
                    if (empty($validated[$field])) {
                        return $this->fail("\"{$field}\" is required for electricity purchases.");
                    }
                }
                $recipient += ['disco' => $service->network_or_provider,
                    'meter_type' => $service->type_or_subcategory,
                    'meter_number' => $validated['meter_number'],
                    'customer_name' => $validated['customer_name']];
                $amount = (float) $validated['amount'];
                break;

            case 'cable':
                foreach (['iuc_number', 'customer_name'] as $field) {
                    if (empty($validated[$field])) {
                        return $this->fail("\"{$field}\" is required for cable purchases.");
                    }
                }
                $recipient += ['provider' => $service->network_or_provider,
                    'iuc' => $validated['iuc_number'],
                    'customer_name' => $validated['customer_name'], 'plan' => $service->name];
                break;

            case 'education':
                $quantity = (int) ($validated['quantity'] ?? 1);
                $recipient += ['exam' => $service->name, 'quantity' => $quantity];
                $amount = ((float) $service->selling_price) * $quantity;
                break;

            default:
                return $this->fail('Unsupported service category.');
        }

        // Idempotency: Idempotency-Key header OR external_ref. Stored ONLY in
        // transactions.idempotency_key (never external_reference, which the
        // fulfilment step owns).
        $idempotencyKey = $this->idempotencyKey($request, $validated);

        if ($idempotencyKey !== null) {
            $replay = $this->replayResponseFor($user, $idempotencyKey, $service, $amount, $recipient);
            if ($replay !== null) {
                return $replay;
            }
        }

        try {
            // PHASE 1 — atomic pre-debit (same WalletService as the web UI).
            // The idempotency key rides on the transaction under a
            // (user_id, idempotency_key) unique index, so a concurrent duplicate
            // aborts the WHOLE debit and is answered as a replay below.
            try {
                $transaction = $this->wallets->debitForPurchase(
                    user: $user,
                    serviceType: $service->category,
                    amount: $amount,
                    discount: app(\App\Services\TierPricing::class)->discountFor($user, $service),
                    recipientDetails: $recipient,
                    ipAddress: $request->ip(),
                    idempotencyKey: $idempotencyKey,
                );
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                $existing = $idempotencyKey !== null ? $this->findByIdempotencyKey($user, $idempotencyKey) : null;
                if ($existing !== null) {
                    return $this->replayResponse($existing, $service, $amount, $recipient);
                }
                throw $e;
            }

            // PHASE 2 — vendor fulfilment outside the DB transaction.
            try {
                $result = $this->router->execute($transaction, $service, [
                    'service' => $service->category, 'provider' => $service->network_or_provider,
                    'amount' => $amount, 'recipient' => $recipient,
                ]);
            } catch (Throwable $e) {
                Log::error('API vendor call threw: '.$e->getMessage(), ['ref' => $transaction->reference]);
                $result = ['successful' => false, 'payload' => ['error' => $e->getMessage()]];
            }

            $outcome = $result['outcome']
                ?? (($result['successful'] ?? false) ? VendorRouterService::OUTCOME_SUCCESS : VendorRouterService::OUTCOME_FAILED);

            if ($outcome === VendorRouterService::OUTCOME_UNKNOWN) {
                // Indeterminate: keep the debit, no refund, reconcile later.
                $transaction = $this->wallets->markProcessing($transaction, [
                    'provider'   => $result['payload']['provider'] ?? ($result['payload']['routing']['provider'] ?? null),
                    'request_id' => $result['payload']['request_id'] ?? $transaction->reference,
                    'reason'     => $result['payload']['reason'] ?? ($result['payload']['error'] ?? 'indeterminate vendor response'),
                ]);

                return response()->json([
                    'status'      => 'processing',
                    'message'     => 'Vendor outcome is indeterminate. Your debit is held and will be reconciled; retry with the SAME Idempotency-Key.',
                    'transaction' => $this->txPayload($transaction->fresh()),
                ], 202);
            }

            if ($outcome === VendorRouterService::OUTCOME_SUCCESS) {
                $transaction = $this->wallets->markSuccessful($transaction, $result['payload']);

                // Notifications + webhooks (never breaks flow)
                try {
                    $this->notifier->handle($transaction->fresh(), $result['payload'], $service);
                } catch (Throwable $e) {
                    Log::error('Notifier failed after API success: '.$e->getMessage(), ['ref' => $transaction->reference]);
                }

                return response()->json([
                    'status'      => 'success',
                    'message'     => ucfirst($service->category).' purchase delivered.',
                    'transaction' => $this->txPayload($transaction->fresh()),
                ]);
            }

            $transaction = $this->wallets->reverseFailure($transaction, $result['payload']);

            try {
                $this->notifier->handle($transaction->fresh(), $result['payload'], $service);
            } catch (Throwable $e) {
                Log::error('Notifier failed after API failure: '.$e->getMessage(), ['ref' => $transaction->reference]);
            }

            return response()->json([
                'status'      => 'error',
                'message'     => 'Vendor could not fulfil this purchase. Wallet fully refunded.',
                'transaction' => $this->txPayload($transaction->fresh()),
            ], 422);
        } catch (\App\Exceptions\InsufficientFundsException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }
    }

    private function idempotencyKey(Request $request, array $validated): ?string
    {
        $key = $request->header('Idempotency-Key') ?: ($validated['external_ref'] ?? null);
        $key = is_string($key) ? trim($key) : '';

        return $key === '' ? null : mb_substr($key, 0, 100);
    }

    private function findByIdempotencyKey(User $user, string $key): ?Transaction
    {
        return Transaction::where('user_id', $user->id)
            ->where('idempotency_key', $key)
            ->latest('id')
            ->first();
    }

    private function replayResponseFor(User $user, string $key, Service $service, float $amount, array $recipient): ?JsonResponse
    {
        $existing = $this->findByIdempotencyKey($user, $key);

        return $existing ? $this->replayResponse($existing, $service, $amount, $recipient) : null;
    }

    /** Same key + same request → original response; same key + different request → 409. */
    private function replayResponse(Transaction $existing, Service $service, float $amount, array $recipient): JsonResponse
    {
        if (! $this->sameRequest($existing, $service, $amount, $recipient)) {
            return response()->json([
                'status'     => 'error',
                'message'    => 'Idempotency-Key was already used with different request parameters.',
                'error_code' => 'IDEMPOTENCY_KEY_REUSED',
            ], 409);
        }

        $status = match ($existing->status) {
            Transaction::STATUS_SUCCESSFUL => 'success',
            Transaction::STATUS_PROCESSING => 'processing',
            default => 'error',
        };

        return response()->json([
            'status'      => $status,
            'message'     => 'Idempotent replay — original transaction returned (no new debit).',
            'meta'        => ['idempotent_replayed' => true, 'original_reference' => $existing->reference],
            'transaction' => $this->txPayload($existing),
        ])->header('X-Idempotent-Replayed', 'true');
    }

    private function sameRequest(Transaction $existing, Service $service, float $amount, array $recipient): bool
    {
        $stored = (array) ($existing->recipient_details ?? []);

        return $existing->service_type === $service->category
            && abs((float) $existing->amount - $amount) < 0.01
            && ($stored['service_name'] ?? null) === ($recipient['service_name'] ?? null)
            && ($stored['phone'] ?? null) === ($recipient['phone'] ?? null)
            && ($stored['network'] ?? null) === ($recipient['network'] ?? null)
            && ($stored['provider'] ?? null) === ($recipient['provider'] ?? null)
            && ($stored['disco'] ?? null) === ($recipient['disco'] ?? null)
            && ($stored['meter_number'] ?? null) === ($recipient['meter_number'] ?? null)
            && ($stored['iuc'] ?? null) === ($recipient['iuc'] ?? null)
            && (int) ($stored['quantity'] ?? 1) === (int) ($recipient['quantity'] ?? 1);
    }

    public function status(Request $request, string $reference): JsonResponse
    {
        $tx = Transaction::where('reference', $reference)
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $tx) {
            return response()->json(['status' => 'error', 'message' => 'Transaction not found.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $this->txPayload($tx)]);
    }

    public function wallet(Request $request): JsonResponse
    {
        $wallet = $request->user()->wallet;

        return response()->json([
            'status' => 'success',
            'data'   => [
                'main_balance_ngn'    => (float) $wallet->main_balance,
                'earning_balance_ngn' => (float) $wallet->earning_balance,
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function txPayload(Transaction $tx): array
    {
        return [
            'reference'   => $tx->reference,
            'service'     => $tx->service_type,
            'amount_ngn'  => (float) $tx->amount,
            'total_ngn'   => (float) $tx->total_debited,
            'status'      => $tx->status,
            'recipient'   => $tx->recipient_details,
            'created_at'  => $tx->created_at?->toIso8601String(),
        ];
    }

    private function fail(string $message): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message], 422);
    }
}
