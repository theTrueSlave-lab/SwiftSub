<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Transaction;
use App\Services\ApiV2\SandboxSimulator;
use App\Services\VendorRouterService;
use App\Services\WalletService;
use App\Services\WhatsApp\NotificationBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * SwiftSub API v2 — B2B Reseller API with webhooks + sandbox.
 * 
 * Differences from v1:
 *   - Supports ss_test_… sandbox keys (no real vendor call, no wallet debit)
 *   - Every transaction fires outgoing webhook to reseller's registered endpoint
 *   - Uses same NotificationBotService classification for consistent payloads
 *   - X-Simulate-Scenario header for testing failure modes
 *   - Idempotency-Key header supported (prevents double debit on retry)
 *   - Cheapest-only dedup on services endpoint
 * 
 * Routes:
 *   GET  /api/v2/services
 *   POST /api/v2/purchase
 *   GET  /api/v2/transactions/{reference}
 *   GET  /api/v2/wallet
 *   POST /api/v2/webhooks (register)
 *   GET  /api/v2/webhooks (list)
 *   DELETE /api/v2/webhooks/{id}
 */
class ResellerApiV2Controller extends Controller
{
    public function __construct(
        private readonly WalletService $wallets,
        private readonly VendorRouterService $router,
        private readonly NotificationBotService $notifier,
        private readonly SandboxSimulator $sandbox,
    ) {}

    public function services(Request $request): JsonResponse
    {
        $tierPricing = app(\App\Services\TierPricing::class);
        $isSandbox = $request->attributes->get('is_sandbox', false);
        $user = $request->user();

        $services = Service::active()
            ->orderBy('category')->orderBy('network_or_provider')->orderBy('selling_price')
            ->get();

        $deduped = \App\Support\ServiceDedup::apiPayload($services, $user, $tierPricing);

        return response()->json([
            'status' => 'success',
            'meta' => [
                'sandbox' => $isSandbox,
                'version' => 'v2',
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
            'phone'         => ['nullable', 'digits:11'],
            'amount'        => ['nullable', 'numeric', 'min:50', 'max:50000'],
            'meter_number'  => ['nullable', 'digits_between:10,13'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'iuc_number'    => ['nullable', 'digits_between:8,13'],
            'quantity'      => ['nullable', 'integer', 'min:1', 'max:5'],
            'external_ref'  => ['nullable', 'string', 'max:100'],
            'simulate'      => ['nullable', 'string', 'in:success,ineligible,insufficient_balance,failure,ok,successful,failed'],
        ]);

        // Idempotency: Idempotency-Key header OR external_ref — prevents double debit on retry
        $idempotencyKey = $request->header('Idempotency-Key') ?: ($validated['external_ref'] ?? null);
        if ($idempotencyKey) {
            $existing = Transaction::where('user_id', $request->user()->id)
                ->where('external_reference', $idempotencyKey)
                ->where('created_at', '>=', now()->subHours(24))
                ->latest('id')
                ->first();
            if ($existing) {
                return response()->json([
                    'status' => $existing->status === 'successful' ? 'success' : 'error',
                    'message' => 'Idempotent replay — original transaction returned (no new debit).',
                    'meta' => ['idempotent_replayed' => true, 'original_reference' => $existing->reference, 'sandbox' => (bool) ($existing->recipient_details['sandbox'] ?? false)],
                    'transaction' => $this->txPayload($existing),
                ])->header('X-Idempotent-Replayed', 'true');
            }
        }

        $service = Service::active()->findOrFail($validated['service_id']);
        $user = $request->user();
        $isSandbox = $request->attributes->get('is_sandbox', false);
        $scenario = $request->header('X-Simulate-Scenario') ?? $validated['simulate'] ?? $request->query('simulate');

        // Build recipient details (same as v1)
        $recipient = ['service_name' => $service->name];
        $amount = (float) $service->selling_price;

        switch ($service->category) {
            case 'data':
                if (empty($validated['phone'])) {
                    return $this->fail('"phone" (11 digits) is required for data purchases.');
                }
                $recipient += ['network' => $service->network_or_provider, 'category' => $service->type_or_subcategory, 'bundle' => $service->name, 'phone' => $validated['phone']];
                break;
            case 'airtime':
                foreach (['phone', 'amount'] as $field) {
                    if (empty($validated[$field])) {
                        return $this->fail("\"{$field}\" is required for airtime purchases.");
                    }
                }
                $recipient += ['network' => $service->network_or_provider, 'type' => $service->type_or_subcategory, 'phone' => $validated['phone']];
                $amount = (float) $validated['amount'];
                break;
            case 'electricity':
                foreach (['meter_number', 'customer_name', 'amount'] as $field) {
                    if (empty($validated[$field])) {
                        return $this->fail("\"{$field}\" is required for electricity purchases.");
                    }
                }
                $recipient += ['disco' => $service->network_or_provider, 'meter_type' => $service->type_or_subcategory, 'meter_number' => $validated['meter_number'], 'customer_name' => $validated['customer_name']];
                $amount = (float) $validated['amount'];
                break;
            case 'cable':
                foreach (['iuc_number', 'customer_name'] as $field) {
                    if (empty($validated[$field])) {
                        return $this->fail("\"{$field}\" is required for cable purchases.");
                    }
                }
                $recipient += ['provider' => $service->network_or_provider, 'iuc' => $validated['iuc_number'], 'customer_name' => $validated['customer_name'], 'plan' => $service->name];
                break;
            case 'education':
                $quantity = (int) ($validated['quantity'] ?? 1);
                $recipient += ['exam' => $service->name, 'quantity' => $quantity];
                $amount = ((float) $service->selling_price) * $quantity;
                break;
            default:
                return $this->fail('Unsupported service category.');
        }

        try {
            // ── SANDBOX PATH ─────────────────────────────────────
            if ($isSandbox) {
                $sim = $this->sandbox->simulate($validated, $service, $scenario);
                $transaction = $this->sandbox->createSandboxTransaction($user, $service, $recipient, $amount, $sim['outcome']);

                $finalExternalRef = $idempotencyKey ?: ($validated['external_ref'] ?? null);
                if (!empty($finalExternalRef)) {
                    $transaction->forceFill(['external_reference' => $finalExternalRef])->save();
                }

                // Fire notifications + webhooks with simulated payload (no wallet impact)
                try {
                    $this->notifier->handle($transaction, $sim['payload'], $service);
                } catch (Throwable $e) {
                    Log::error('Sandbox notifier failed: '.$e->getMessage(), ['ref' => $transaction->reference]);
                }

                $statusCode = $sim['successful'] ? 200 : 422;
                return response()->json([
                    'status' => $sim['successful'] ? 'success' : 'error',
                    'message' => $sim['payload']['message'],
                    'meta' => [
                        'sandbox' => true,
                        'scenario' => $sim['payload']['scenario'] ?? 'success',
                        'outcome' => $sim['outcome'],
                        'idempotent_key' => $finalExternalRef,
                    ],
                    'transaction' => $this->txPayload($transaction),
                    'webhook' => [
                        'event' => $sim['outcome'] === 'successful' ? 'transaction.successful' : 'transaction.'.($sim['outcome']),
                        'will_fire' => true,
                        'note' => 'Check your registered webhook endpoint for delivery',
                    ],
                ], $statusCode);
            }

            // ── LIVE PATH (same two-phase as web UI) ─────────────
            $transaction = $this->wallets->debitForPurchase(
                user: $user,
                serviceType: $service->category,
                amount: $amount,
                discount: app(\App\Services\TierPricing::class)->discountFor($user, $service),
                recipientDetails: $recipient,
                ipAddress: $request->ip(),
            );

            $finalExternalRef = $idempotencyKey ?: ($validated['external_ref'] ?? null);
            if (!empty($finalExternalRef)) {
                $transaction->forceFill(['external_reference' => $finalExternalRef])->save();
            }

            try {
                $result = $this->router->execute($transaction, $service, [
                    'service' => $service->category, 'provider' => $service->network_or_provider,
                    'amount' => $amount, 'recipient' => $recipient,
                ]);
            } catch (Throwable $e) {
                Log::error('API v2 vendor call threw: '.$e->getMessage(), ['ref' => $transaction->reference]);
                $result = ['successful' => false, 'payload' => ['error' => $e->getMessage()]];
            }

            if ($result['successful']) {
                $transaction = $this->wallets->markSuccessful($transaction, $result['payload']);

                try {
                    $this->notifier->handle($transaction->fresh(), $result['payload'], $service);
                } catch (Throwable $e) {
                    Log::error('Notifier failed after v2 success: '.$e->getMessage(), ['ref' => $transaction->reference]);
                }

                return response()->json([
                    'status' => 'success',
                    'message' => ucfirst($service->category).' purchase delivered.',
                    'transaction' => $this->txPayload($transaction->fresh()),
                ]);
            }

            $transaction = $this->wallets->reverseFailure($transaction, $result['payload']);

            try {
                $this->notifier->handle($transaction->fresh(), $result['payload'], $service);
            } catch (Throwable $e) {
                Log::error('Notifier failed after v2 failure: '.$e->getMessage(), ['ref' => $transaction->reference]);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Vendor could not fulfil this purchase. Wallet fully refunded.',
                'transaction' => $this->txPayload($transaction->fresh()),
                'error_code' => $this->extractErrorCode($result['payload']),
            ], 422);

        } catch (\App\Exceptions\InsufficientFundsException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage(), 'error_code' => 'INSUFFICIENT_USER_BALANCE'], 422);
        }
    }

    public function status(Request $request, string $reference): JsonResponse
    {
        $tx = Transaction::where('reference', $reference)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$tx) {
            return response()->json(['status' => 'error', 'message' => 'Transaction not found.'], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->txPayload($tx),
            'meta' => ['is_sandbox' => (bool) ($tx->recipient_details['sandbox'] ?? false)],
        ]);
    }

    public function wallet(Request $request): JsonResponse
    {
        $wallet = $request->user()->wallet;

        return response()->json([
            'status' => 'success',
            'meta' => ['is_sandbox' => $request->attributes->get('is_sandbox', false)],
            'data' => [
                'main_balance_ngn' => (float) $wallet->main_balance,
                'earning_balance_ngn' => (float) $wallet->earning_balance,
            ],
        ]);
    }

    private function txPayload(Transaction $tx): array
    {
        return [
            'reference' => $tx->reference,
            'external_reference' => $tx->external_reference,
            'service' => $tx->service_type,
            'amount_ngn' => (float) $tx->amount,
            'total_ngn' => (float) $tx->total_debited,
            'status' => $tx->status,
            'recipient' => $tx->recipient_details,
            'created_at' => $tx->created_at?->toIso8601String(),
            'is_sandbox' => (bool) ($tx->recipient_details['sandbox'] ?? false),
        ];
    }

    private function fail(string $message): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message], 422);
    }

    private function extractErrorCode(array $payload): ?string
    {
        $msg = strtolower(json_encode($payload));
        if (str_contains($msg, 'insufficient balance')) return 'INSUFFICIENT_PROVIDER_BALANCE';
        if (str_contains($msg, 'ineligible') || str_contains($msg, 'not eligible')) return 'INELIGIBLE_LINE';
        if (str_contains($msg, 'timeout')) return 'PROVIDER_TIMEOUT';
        return 'VENDOR_DECLINED';
    }
}
