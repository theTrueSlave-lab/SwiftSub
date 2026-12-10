<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Transaction;
use App\Services\VendorRouterService;
use App\Services\WalletService;
use App\Services\WhatsApp\NotificationBotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Template for the five VTU flows. Implements the canonical two-phase
 * purchase pipeline shared by Data / Airtime / Electricity / Cable /
 * Education controllers:
 *
 *   validate → resolve Service → PHASE 1 debit (WalletService)
 *            → PHASE 2 vendor call (VendorRouterService, outside DB tx)
 *            → settle (success | auto-reverse) → notifications + webhooks
 */
abstract class AbstractServiceController extends Controller
{
    public function __construct(
        protected readonly WalletService $wallets,
        protected readonly VendorRouterService $router,
        protected readonly NotificationBotService $notifier,
    ) {
    }

    abstract protected function view(): string;

    abstract protected function viewData(): array;

    abstract protected function resolveService(Request $request): Service;

    /** @return array<string, mixed> */
    abstract protected function recipientDetails(Request $request, Service $service): array;

    /** @return array<string, mixed> */
    protected function vendorPayload(Request $request, Service $service): array
    {
        return [
            'service'    => $service->category,
            'provider'   => $service->network_or_provider,
            'plan'       => $service->name,
            'recipient'  => $this->recipientDetails($request, $service),
        ];
    }

    protected function amount(Request $request, Service $service): float
    {
        return (float) $service->selling_price;
    }

    /**
     * Tier/volume discount (₦) deducted from what the user actually pays
     * (amount + fee − discount = total debited). Now applies to ALL services
     * per owner request 2026-09-28 - Tier 2 gets 10% of profit, Tier 3 gets 50%.
     */
    protected function discount(Request $request, Service $service): float
    {
        try {
            return app(\App\Services\TierPricing::class)->discountFor($request->user(), $service);
        } catch (\Throwable $e) {
            return 0.0;
        }
    }

    public function index(Request $request)
    {
        return view($this->view(), array_merge(
            $this->viewData(),
            ['wallet' => $request->user()->wallet],
        ));
    }

    /**
     * POST purchase endpoint (protected by ProtectPinAttempts middleware).
     */
    public function purchase(Request $request)
    {
        $request->validate(array_merge($this->rules($request), [
            // Injected by the PIN dialog (resources/js/app.js) per checkout.
            'idempotency_key' => ['nullable', 'uuid'],
        ]));

        $service = $this->resolveService($request);
        $amount  = $this->amount($request, $service);

        // "Save this number" (optional) — persisted after the money path so a
        // beneficiary can never block or fail a purchase. Deduped + capped.
        $numberSaved = false;
        if ($request->boolean('save_beneficiary') && in_array($service->category, \App\Models\Beneficiary::CATEGORIES, true)) {
            $number = (string) ($request->input('phone') ?? $request->input('meter_number') ?? $request->input('iuc_number') ?? '');
            if ($number !== '') {
                $numberSaved = \App\Http\Controllers\BeneficiaryController::saveFromPurchase(
                    $request->user(), $service->category, $number,
                    (string) $request->input('beneficiary_label', ''),
                    $service->network_or_provider,
                ) !== null;
            }
        }

        try {
            // ── PHASE 1: atomic pre-debit ────────────────────────────
            try {
                $transaction = $this->wallets->debitForPurchase(
                    user:              $request->user(),
                    serviceType:       $service->category,
                    amount:            $amount,
                    discount:          $this->discount($request, $service),
                    recipientDetails:  array_merge(
                        $this->recipientDetails($request, $service),
                        ['service_name' => $service->name],
                    ),
                    ipAddress:         $request->ip(),
                    idempotencyKey:    $request->input('idempotency_key'),
                );
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                // A duplicate submit with the same key: the whole debit was
                // rolled back by the unique index. Answer with the original.
                $existing = $request->input('idempotency_key')
                    ? \App\Models\Transaction::where('user_id', $request->user()->id)
                        ->where('idempotency_key', $request->input('idempotency_key'))
                        ->latest('id')
                        ->first()
                    : null;

                if ($existing !== null) {
                    return $this->respond($request, $existing,
                        $existing->status === \App\Models\Transaction::STATUS_SUCCESSFUL,
                        'This purchase was already submitted ('.$existing->status.'). Ref: '.$existing->reference);
                }

                throw $e;
            }

            // ── PHASE 2: vendor fulfilment (no locks held) ───────────
            try {
                $result = $this->router->execute($transaction, $service, $this->vendorPayload($request, $service));
            } catch (Throwable $e) {
                Log::error('Vendor call threw: '.$e->getMessage(), ['ref' => $transaction->reference]);
                $result = ['successful' => false, 'payload' => ['error' => $e->getMessage()]];
            }

            $outcome = $result['outcome']
                ?? (($result['successful'] ?? false) ? VendorRouterService::OUTCOME_SUCCESS : VendorRouterService::OUTCOME_FAILED);

            if ($outcome === VendorRouterService::OUTCOME_UNKNOWN) {
                // The vendor may have fulfilled: never refund here. Keep the
                // debit, mark processing and reconcile with the vendor later.
                $transaction = $this->wallets->markProcessing($transaction, [
                    'provider'   => $result['payload']['provider'] ?? ($result['payload']['routing']['provider'] ?? null),
                    'request_id' => $result['payload']['request_id'] ?? $transaction->reference,
                    'reason'     => $result['payload']['reason'] ?? ($result['payload']['error'] ?? 'indeterminate vendor response'),
                ]);

                Log::warning('Purchase outcome indeterminate - debit kept, awaiting vendor reconciliation.', [
                    'ref' => $transaction->reference,
                ]);

                return $this->respond($request, $transaction, false,
                    'Your purchase is being processed. We could not confirm the vendor response yet — your wallet will be reconciled automatically and you will be notified. Ref: '.$transaction->reference,
                    202);
            }

            if ($outcome === VendorRouterService::OUTCOME_SUCCESS) {
                $transaction = $this->wallets->markSuccessful($transaction, $result['payload']);

                // ── NOTIFICATIONS + WEBHOOKS (never breaks flow) ───────
                try {
                    $this->notifier->handle($transaction->fresh(), $result['payload'], $service);
                } catch (Throwable $e) {
                    Log::error('Notifier failed after success: '.$e->getMessage(), ['ref' => $transaction->reference]);
                }

                return $this->respond($request, $transaction, true,
                    ucfirst($service->category).' purchase successful. A receipt has been saved to your transactions.'
                    .($numberSaved ? ' Number saved for next time.' : ''));
            }

            $transaction = $this->wallets->reverseFailure($transaction, $result['payload']);

            // ── NOTIFICATIONS + WEBHOOKS for failure path ───────────
            try {
                $this->notifier->handle($transaction->fresh(), $result['payload'], $service);
            } catch (Throwable $e) {
                Log::error('Notifier failed after failure: '.$e->getMessage(), ['ref' => $transaction->reference]);
            }

            return $this->respond($request, $transaction, false,
                'Vendor could not fulfil this purchase. Your wallet has been auto-refunded.');
        } catch (\App\Exceptions\InsufficientFundsException $e) {
            return $this->respond($request, null, false, $e->getMessage());
        }
    }

    /** @return array<string, string> */
    protected function rules(Request $request): array
    {
        return [];
    }

    /**
     * Network↔phone-prefix agreement rules for DATA & AIRTIME — blocks the
     * classic wrong-network purchase (MTN plan + GLO number) BEFORE any
     * wallet debit:
     *   ① phone must carry a known MTN/GLO/Airtel/9mobile prefix
     *   ② the selected network must match the number's prefix-detected
     *      network — unless the user explicitly acknowledged a PORTED number
     *      (ported_ack=1; ported lines keep their original prefix forever).
     * The JS wizard (SwiftSub.detectNetwork) mirrors this gate client-side;
     * these server rules are the authoritative ones (API clients included).
     *
     * @return array<string, array<int, mixed>>
     */
    protected function networkAgreementRules(Request $request): array
    {
        return [
            'phone' => [
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $phone = preg_replace('/\D/', '', (string) $value) ?? '';
                    if (strlen($phone) === 11 && \App\Support\NetworkPrefixes::detect($phone) === null) {
                        $fail('This number does not match any MTN, GLO, Airtel or 9mobile prefix. Please double-check the recipient number.');
                    }
                },
            ],
            'network' => [
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    $detected = \App\Support\NetworkPrefixes::detect((string) $request->input('phone'));
                    if ($detected !== null
                        && strtoupper((string) $value) !== $detected
                        && ! $request->boolean('ported_ack')) {
                        $fail("This number ({$request->input('phone')}) is a {$detected} line, but ".strtoupper((string) $value).' was selected. Choose '.$detected.", or tick 'My number is ported' if it was ported to ".strtoupper((string) $value).'.');
                    }
                },
            ],
        ];
    }

    protected function respond(Request $request, ?Transaction $transaction, bool $success, string $message, int $status = 0)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'status'      => $success ? 'success' : ($status === 202 ? 'processing' : 'error'),
                'message'     => $message,
                'transaction' => $transaction?->only(['reference', 'service_type', 'amount', 'total_debited', 'status']),
            ], $status ?: ($success ? 200 : 422));
        }

        // A 202 (indeterminate/processing) is not an error the user can fix:
        // flash it as info instead of a red failure.
        $flashKey = ($success || $status === 202) ? 'purchase.success' : 'purchase.error';

        return redirect()
            ->route($this->successRoute())
            ->with($flashKey, $message)
            ->with('tx.reference', $transaction?->reference);
    }

    protected function successRoute(): string
    {
        return 'transactions.index';
    }
}
