<?php

namespace App\Services;

use App\Exceptions\VendorGatewayException;
use App\Models\ApiProvider;
use App\Models\ProviderServiceCode;
use App\Models\Service;
use App\Models\Transaction;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Routes a purchase to the highest-priority ACTIVE ApiProvider that has a
 * mapped provider_service_code for the requested internal Service.
 *
 * LIVE WALLET MODE (2026-09-20):
 * - All auto-funding logic REMOVED (no Monnify disbursement, no ProviderFundingAccount)
 * - After each successful purchase, vendor API response is scanned for wallet/balance
 *   (e.g. data.balance, balance, wallet, wallet_balance) and stored live.
 * - Admin → Live Balances shows current wallet per provider, updated after each sale
 *   and via manual Refresh (probes /user/ endpoint for Token-VTU drivers).
 */
class VendorRouterService
{
    private const BILALDASUB_NETWORK_IDS = [
        'MTN' => '1', 'AIRTEL' => '2', 'GLO' => '3', '9MOBILE' => '4',
    ];

    private const BILALDASUB_CABLE_IDS = [
        'GOTV' => 1, 'DSTV' => 2, 'STARTIMES' => 3,
    ];

    private const AFRISUB_NETWORK_IDS = ['MTN' => 1, 'GLO' => 2, '9MOBILE' => 3, 'AIRTEL' => 4];

    /**
     * Afrisub bill-provider codes (POST /api/electricity/ + /api/cabletv/).
     * Source: Afrisub in-app API docs (2026-09-25). Only "ikeja" + "dstv"
     * were visible in the doc examples — the rest follow the same lowercase
     * pattern. Override any single code WITHOUT a deploy via the provider
     * row meta: electricity_provider_codes / cable_provider_codes
     * (e.g. {"PORTHARCOURT_ELECTRIC": "ph"}).
     */
    private const AFRISUB_DISCO_CODES = [
        'IKEJA_ELECTRIC' => 'ikeja',
        'EKO_ELECTRIC' => 'eko',
        'KANO_ELECTRIC' => 'kano',
        'PORTHARCOURT_ELECTRIC' => 'portharcourt',
        'JOS_ELECTRIC' => 'jos',
        'IBADAN_ELECTRIC' => 'ibadan',
        'KADUNA_ELECTRIC' => 'kaduna',
        'ABUJA_ELECTRIC' => 'abuja',
    ];

    private const AFRISUB_CABLE_CODES = [
        'DSTV' => 'dstv',
        'GOTV' => 'gotv',
        'STARTIMES' => 'startimes',
    ];

    private const ALRAHUZ_EPIN_HOSTS = [
        'WAEC'   => 'https://alrahuzdata.com.ng',
        'NECO'   => 'https://alrahuzdata.com.ng',
        'NABTEB' => 'https://alrahuzdata.com.ng',
    ];
    
    private const OPENDATASUB_EPIN_HOST = 'https://opendatasub.com';

    private const OK_STATUSES = ['success', 'successful', 'delivered', 'completed', 'approved', 'true', 1, true];

    /** Normalized fulfilment outcomes. */
    public const OUTCOME_SUCCESS = 'success';
    public const OUTCOME_FAILED  = 'failed';
    /** Indeterminate: the vendor may or may not have fulfilled. Never fail over or refund. */
    public const OUTCOME_UNKNOWN = 'unknown';

    public function __construct(
        private readonly ?ProviderLiveBalanceService $liveBalance = null
    ) {}

    /**
     * Execute fulfilment for an (already debited, pending) transaction.
     *
     * Returns `outcome` = success|failed|unknown alongside the legacy
     * `successful` boolean. `unknown` means the request MAY have reached the
     * vendor (timeout, reset, 5xx, malformed 2xx): the router stops there — no
     * secondary vendor attempt — and the caller must keep the debit and
     * reconcile instead of refunding.
     *
     * @param  array<string, mixed>  $payload
     * @return array{successful: bool, outcome: string, payload: array<string, mixed>}
     */
    public function execute(Transaction $transaction, Service $service, array $payload): array
    {
        $mappings = ProviderServiceCode::query()
            ->where('provider_service_codes.service_id', $service->id)
            ->where('provider_service_codes.is_active', true)
            ->join('api_providers', 'api_providers.id', '=', 'provider_service_codes.api_provider_id')
            ->where('api_providers.is_active', true)
            ->orderByRaw('COALESCE(provider_service_codes.vendor_cost, 999999999) ASC, api_providers.priority DESC')
            ->select('provider_service_codes.*')
            ->with('apiProvider')
            ->get();

        if ($mappings->isEmpty()) {
            throw new VendorGatewayException("No active upstream provider mapped for service #{$service->id}.");
        }

        $live = $mappings->filter(fn ($m) => ! $m->apiProvider->is_sandbox);
        $sandbox = $mappings->filter(fn ($m) => $m->apiProvider->is_sandbox);
        
        // Primary pool: live providers, cheapest first, up to 10
        $pool = ($live->isNotEmpty() ? $live : $mappings)->take(10);
        
        // If live pool exists but has less than 2 providers, also include sandbox as fallback
        $hasSandboxFallback = false;
        if ($live->isNotEmpty() && $live->count() < 3 && $sandbox->isNotEmpty()) {
            $hasSandboxFallback = true;
        }

        $attempts = [];
        $triedProviders = 0;
        
        // Try live pool first
        foreach ($pool as $mapping) {
            $provider = $mapping->apiProvider;

            try {
                if ($provider->driver === ApiProvider::DRIVER_BILALDASUB) {
                    $result = $this->dispatchBilaldasub($provider, $mapping, $transaction, $payload);
                } elseif ($provider->is_sandbox) {
                    $result = $this->simulate($mapping, $transaction, $payload);
                } else {
                    $result = $this->dispatch($mapping, $transaction, $payload);
                }
            } catch (Throwable $e) {
                if ($this->isInvalidPlanError($e->getMessage())) {
                    $this->handleInvalidPlan($mapping, $provider, $e->getMessage());
                    $attempts[] = ['provider' => $provider->slug, 'ok' => false, 'error' => 'invalid_plan_deleted', 'message' => 'Plan deleted - invalid on vendor'];
                    continue;
                }

                $result = ['successful' => false, 'payload' => ['error' => $e->getMessage()]];

                // A timeout/reset may have reached the vendor: never fail over.
                if ($this->classifyOutcome($result) === self::OUTCOME_UNKNOWN) {
                    return $this->indeterminate($provider, $mapping, $transaction, $e->getMessage(), $attempts, $pool, $result['payload']);
                }

                Log::warning("Routing failover: {$provider->slug} threw for {$transaction->reference}: {$e->getMessage()}");
                $attempts[] = ['provider' => $provider->slug, 'ok' => false, 'error' => mb_substr($e->getMessage(), 0, 200)];
                continue;
            }

            $result['outcome'] = $this->classifyOutcome($result);

            // Indeterminate: stop here. Trying another vendor could fulfil
            // twice, and refunding could give value + money back.
            if ($result['outcome'] === self::OUTCOME_UNKNOWN) {
                $reason = $result['payload']['vendor_error'] ?? $result['payload']['error'] ?? 'indeterminate vendor response';
                if (is_array($reason)) {
                    $reason = (string) json_encode($reason);
                }

                return $this->indeterminate($provider, $mapping, $transaction, (string) $reason, $attempts, $pool, $result['payload']);
            }

            if ($result['outcome'] === self::OUTCOME_FAILED) {
                $errorMsg = json_encode($result['payload']);
                if ($this->isInvalidPlanError($errorMsg)) {
                    $this->handleInvalidPlan($mapping, $provider, $errorMsg);
                    $attempts[] = ['provider' => $provider->slug, 'ok' => false, 'error' => 'invalid_plan_deleted', 'response' => $result['payload']];
                    continue;
                }
            }

            if ($result['outcome'] === self::OUTCOME_SUCCESS) {
                // ── LIVE BALANCE EXTRACTION (replaces auto-funding) ──
                $this->captureLiveBalance($provider, $result['payload']);

                // ── AUTO-UPDATE VENDOR COST FROM API RESPONSE (if different from price list) ──
                $this->autoUpdateVendorCostFromResponse($provider, $mapping, $result['payload']);

                $result['payload']['routing'] = [
                    'provider'    => $provider->slug,
                    'vendor_cost' => $mapping->vendor_cost !== null ? (float) $mapping->vendor_cost : null,
                    'pool_size'   => $pool->count(),
                ];
                if ($attempts !== []) {
                    $result['payload']['routing']['failed_over_from'] = $attempts;
                }

                return $result;
            }

            Log::warning("Routing failover: {$provider->slug} declined {$transaction->reference}.", ['response' => $result['payload']]);

            // Insufficient balance is now just logged + admin WhatsApp alert (no auto-fund)
            if ($this->isInsufficientBalanceResponse(json_encode($result['payload']))) {
                Log::warning("Provider {$provider->slug} reports insufficient balance for {$transaction->reference}");
                $this->notifyAdminLowBalance($provider, $result['payload']);
            }

            // Use actual vendor error message instead of generic 'declined' so user sees reason
            $actualError = $result['payload']['vendor_error'] ?? $result['payload']['error'] ?? 'declined';
            if (is_array($actualError)) $actualError = implode(', ', array_map(fn($v)=>is_array($v)?json_encode($v):$v, $actualError));
            $actualError = substr((string)$actualError,0,300);

            $attempts[] = ['provider' => $provider->slug, 'ok' => false, 'error' => $actualError, 'response' => $result['payload']];
            $triedProviders++;
        }

        // Fallback: if live pool failed and we have sandbox providers, try them too
        if ($hasSandboxFallback && $triedProviders === $pool->count()) {
            Log::info("Routing: live pool failed ({$pool->count()} providers), trying sandbox fallback");
            foreach ($sandbox->take(3) as $mapping) {
                $provider = $mapping->apiProvider;
                try {
                    $result = $this->simulate($mapping, $transaction, $payload);
                } catch (Throwable $e) {
                    $attempts[] = ['provider' => $provider->slug, 'ok' => false, 'error' => mb_substr($e->getMessage(), 0, 200)];
                    continue;
                }

                if (($result['successful'] ?? false) === true) {
                    $this->captureLiveBalance($provider, $result['payload']);
                    $this->autoUpdateVendorCostFromResponse($provider, $mapping, $result['payload']);
                    $result['payload']['routing'] = [
                        'provider'    => $provider->slug,
                        'vendor_cost' => $mapping->vendor_cost !== null ? (float) $mapping->vendor_cost : null,
                        'pool_size'   => $pool->count() + $sandbox->count(),
                        'fallback'    => 'sandbox',
                    ];
                    if ($attempts !== []) {
                        $result['payload']['routing']['failed_over_from'] = $attempts;
                    }
                    Log::info("Routing: sandbox fallback succeeded via {$provider->slug} for {$transaction->reference}");
                    $result['outcome'] = self::OUTCOME_SUCCESS;
                    return $result;
                }

                $attempts[] = ['provider' => $provider->slug, 'ok' => false, 'error' => 'declined_sandbox', 'response' => $result['payload']];
            }
        }

        Log::warning("Routing: ALL providers failed for service #{$service->id} ref {$transaction->reference}", ['attempts' => $attempts]);

        return [
            'successful' => false,
            'outcome'    => self::OUTCOME_FAILED,
            'payload'    => [
                'error'    => 'All providers in the routing pool failed for this plan. Tried '.count($attempts).' providers.',
                'attempts' => $attempts,
            ],
        ];
    }

    /**
     * Normalize a dispatch result into success|failed|unknown.
     *
     * unknown = the vendor MAY have processed the request: transport timeout /
     * reset, HTTP 5xx/408, any 2xx we could not parse as a success, or an
     * explicit pending/processing status. Definite errors (4xx, refused
     * connection, DNS failure, declined/pending-less vendor messages) stay
     * failed so failover and refund remain safe.
     */
    public function classifyOutcome(array $result): string
    {
        if (($result['outcome'] ?? null) === self::OUTCOME_UNKNOWN) {
            return self::OUTCOME_UNKNOWN;
        }

        if (($result['successful'] ?? false) === true) {
            return self::OUTCOME_SUCCESS;
        }

        $payload = (array) ($result['payload'] ?? []);
        $status = isset($payload['http_status']) ? (int) $payload['http_status'] : null;
        $haystack = strtolower((string) json_encode($payload));

        if ($status !== null && ($status >= 500 || $status === 408)) {
            return self::OUTCOME_UNKNOWN;
        }

        // The vendor explicitly says the work is not finished yet.
        foreach ([
            '"status":"pending"', '"status": "pending"', '"status":"processing"',
            '"status": "processing"', '"status":"queued"', '"status": "queued"', 'in progress',
        ] as $needle) {
            if (str_contains($haystack, $needle)) {
                return self::OUTCOME_UNKNOWN;
            }
        }

        // A 2xx that was not recognized as success: an explicit vendor
        // answer (status/message/error present) is a definite failure; an
        // empty or unparsable body is ambiguous.
        if ($status !== null && $status >= 200 && $status < 300) {
            $explicit = isset($payload['status']) || isset($payload['message']) || isset($payload['error'])
                || isset($payload['vendor_error']) || isset($payload['success']);

            return $explicit ? self::OUTCOME_FAILED : self::OUTCOME_UNKNOWN;
        }

        foreach ([
            'timed out', 'timeout', 'curl error 28', 'curl error 52', 'curl error 56',
            'connection reset', 'broken pipe', 'empty reply from server', 'unexpected eof',
        ] as $needle) {
            if (str_contains($haystack, $needle)) {
                return self::OUTCOME_UNKNOWN;
            }
        }

        return self::OUTCOME_FAILED;
    }

    /**
     * Stop routing on an indeterminate vendor response: no failover (a second
     * vendor could double-fulfil) and no refund. The caller keeps the debit
     * and reconciles with the vendor using the request id.
     */
    private function indeterminate(
        ApiProvider $provider,
        ProviderServiceCode $mapping,
        Transaction $transaction,
        string $reason,
        array $attempts,
        $pool,
        array $payload = [],
    ): array {
        Log::warning("Routing: INDETERMINATE outcome from {$provider->slug} for {$transaction->reference} - no failover, no refund; reconciliation required.");

        $payload['routing'] = [
            'provider'    => $provider->slug,
            'vendor_cost' => $mapping->vendor_cost !== null ? (float) $mapping->vendor_cost : null,
            'pool_size'   => $pool->count(),
            'outcome'     => self::OUTCOME_UNKNOWN,
            'request_id'  => $transaction->reference,
        ];
        if ($attempts !== []) {
            $payload['routing']['failed_over_from'] = $attempts;
        }

        return [
            'successful' => false,
            'outcome'    => self::OUTCOME_UNKNOWN,
            'payload'    => array_merge($payload, [
                'outcome'    => self::OUTCOME_UNKNOWN,
                'provider'   => $provider->slug,
                'request_id' => $transaction->reference,
                'reason'     => mb_substr($reason, 0, 300),
            ]),
        ];
    }

    /**
     * Auto-update vendor cost if API response contains different actual cost than price list.
     * This keeps your price list in sync with vendor's live pricing.
     *
     * @param array<string,mixed> $apiPayload
     */
    private function autoUpdateVendorCostFromResponse(\App\Models\ApiProvider $provider, \App\Models\ProviderServiceCode $mapping, array $apiPayload): void
    {
        try {
            // Check if provider has auto-update enabled (default true)
            $autoUpdate = $provider->meta['auto_update_cost'] ?? true;
            if (!$autoUpdate) {
                return;
            }

            $svc = $this->liveBalance ?? app(ProviderLiveBalanceService::class);
            $expected = $mapping->vendor_cost !== null ? (float) $mapping->vendor_cost : null;
            
            // Try to extract actual cost from response
            $actualCost = $svc->extractActualCost($apiPayload, $expected);
            
            if ($actualCost === null) {
                return;
            }

            // NEW: Handle quantity for education - vendor returns total amount for qty, we need per-unit
            // e.g., qty 2 returns amount 3960, per-pin cost = 1980
            $quantity = 1;
            if (isset($apiPayload['quantity'])) $quantity = max(1, (int)$apiPayload['quantity']);
            elseif (isset($apiPayload['data']['quantity'])) $quantity = max(1, (int)$apiPayload['data']['quantity']);
            elseif (isset($apiPayload['request']['body']['quantity'])) $quantity = max(1, (int)$apiPayload['request']['body']['quantity']);
            
            // If quantity >1 and actualCost looks like total (close to expected*qty), divide to get per-unit
            if ($quantity > 1 && $expected !== null) {
                $expectedTotal = $expected * $quantity;
                $diffTotal = abs($actualCost - $expectedTotal) / max($expectedTotal,1);
                $diffSingle = abs($actualCost - $expected) / max($expected,1);
                // If actual is closer to total than single, it's total amount - convert to per-unit
                if ($diffTotal < $diffSingle && $diffTotal <= 2.0) {
                    $actualCost = $actualCost / $quantity;
                    \Illuminate\Support\Facades\Log::info("AutoUpdateCost: Detected total amount for qty {$quantity}, converted to per-unit N{$actualCost}");
                }
            }

            // Sanity: only update if diff > 1 Naira, allow up to 200% diff for price hikes
            if ($expected !== null) {
                $diff = abs($actualCost - $expected);
                if ($diff < 1) return; // same
                $diffPercent = $diff / max($expected, 1);
                if ($diffPercent > 2.0) { // allow up to 200% change (price doubled)
                    // But still allow if actualCost is reasonable (<100k and <5x expected)
                    if ($actualCost > 100000 || $actualCost > $expected * 5) {
                        \Illuminate\Support\Facades\Log::info("AutoUpdateCost: skipping - diff too large (".round($diffPercent*100,1)."%): expected N{$expected}, got N{$actualCost} for {$provider->slug} plan {$mapping->provider_plan_code}");
                        return;
                    }
                }
            }

            // Update mapping vendor_cost
            $oldCost = $mapping->vendor_cost;
            if ($oldCost === null || abs((float)$oldCost - $actualCost) >= 1) {
                $mapping->update(['vendor_cost' => round($actualCost, 2)]);
                \Illuminate\Support\Facades\Log::info("AutoUpdateCost: Updated {$provider->slug} plan {$mapping->provider_plan_code} vendor_cost N{$oldCost} -> N{$actualCost} from API response");

                // Also update service cost_price to cheapest active vendor_cost
                $serviceId = $mapping->service_id;
                $service = \App\Models\Service::where('id', $serviceId)->first();
                $oldServiceCost = $service ? (float) $service->cost_price : null;
                $oldSelling = $service ? (float) $service->selling_price : null;

                $cheapest = \App\Models\ProviderServiceCode::where('service_id', $serviceId)
                    ->where('is_active', true)
                    ->whereNotNull('vendor_cost')
                    ->min('vendor_cost');
                if ($cheapest !== null) {
                    \App\Models\Service::where('id', $serviceId)->update(['cost_price' => $cheapest]);
                    \Illuminate\Support\Facades\Log::info("AutoUpdateCost: Service #{$serviceId} cost_price synced to cheapest N{$cheapest} (was N{$oldServiceCost})");

                    // NEW: Auto-update selling_price to maintain same profit % - now default FALSE so Provider A change doesn't reset Provider B selling
                    // Each provider's vendor_cost is always independent and auto-updates
                    // Selling price only auto-updates if you enable it in provider meta
                    $autoUpdateSell = $provider->meta['auto_update_selling_price'] ?? false; // default false - selling stays manual
                    $strategy = $provider->meta['selling_price_strategy'] ?? 'percentage'; // percentage or fixed_profit
                    
                    if ($autoUpdateSell && $service && $oldServiceCost && $oldSelling && $oldServiceCost > 0) {
                        $newSell = null;
                        
                        // If provider has explicit markup %, use that (overrides service calc)
                        $markup = $provider->meta['markup_percent'] ?? null;
                        $autoApplyMarkup = $provider->meta['auto_apply_markup_on_cost_change'] ?? false;
                        if ($markup !== null && $autoApplyMarkup) {
                            $baseCost = $cheapest;
                            $newSell = $baseCost * (1 + (float)$markup / 100);
                            \Illuminate\Support\Facades\Log::info("AutoUpdateCost: Using provider markup {$markup}% for selling price");
                        } else {
                            // Calculate from existing service profit
                            if ($strategy === 'fixed_profit') {
                                $profit = $oldSelling - $oldServiceCost;
                                $newSell = $cheapest + $profit;
                                \Illuminate\Support\Facades\Log::info("AutoUpdateCost: Maintaining fixed profit N{$profit} -> new selling N{$newSell}");
                            } else {
                                // percentage strategy (default) - maintain same %
                                $markupPercent = ($oldSelling - $oldServiceCost) / max($oldServiceCost, 1) * 100;
                                $newSell = $cheapest * (1 + $markupPercent / 100);
                                \Illuminate\Support\Facades\Log::info("AutoUpdateCost: Maintaining percentage ".round($markupPercent,2)."% -> new selling N{$newSell}");
                            }
                        }

                        if ($newSell !== null && $newSell > 0) {
                            $round = $provider->meta['markup_round'] ?? $provider->meta['selling_price_round'] ?? 'none';
                            if ($round === '5') $newSell = ceil($newSell / 5) * 5;
                            elseif ($round === '10') $newSell = ceil($newSell / 10) * 10;
                            elseif ($round === '50') $newSell = ceil($newSell / 50) * 50;
                            elseif ($round === '100') $newSell = ceil($newSell / 100) * 100;
                            else $newSell = round($newSell, 2);
                            
                            // Only update if changed by at least 1 Naira
                            if (abs($newSell - $oldSelling) >= 1) {
                                \App\Models\Service::where('id', $serviceId)->update(['selling_price' => $newSell]);
                                \Illuminate\Support\Facades\Log::info("AutoUpdateCost: Service #{$serviceId} selling_price auto-updated N{$oldSelling} -> N{$newSell} (cost N{$oldServiceCost} -> N{$cheapest})");
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("AutoUpdateCost failed for {$provider->slug} plan {$mapping->provider_plan_code}: {$e->getMessage()}");
        }
    }

    /**
     * Extract wallet balance from vendor response after purchase and store live.
     * FIXED: If purchase response has NO balance key (most vendors don't),
     * immediately fetch from remote /api/user/ endpoint so Live Balances page
     * reflects instantly after refresh (not only after Live Probe).
     *
     * @param array<string,mixed> $apiPayload
     */
    private function captureLiveBalance(ApiProvider $provider, array $apiPayload): void
    {
        try {
            $svc = $this->liveBalance ?? app(ProviderLiveBalanceService::class);
            $bal = $svc->extractBalance($apiPayload);

            if ($bal !== null) {
                $svc->storeBalance($provider, $bal, $apiPayload);
                Log::info("LiveBalance captured from purchase response for {$provider->slug}: ₦{$bal}");
                return;
            }

            // No balance in purchase response — this is NORMAL for most vendors
            // (Afrisub, Alrahuz, Bilaldasub rarely return wallet in data/airtime response).
            // So we auto-fetch from remote /api/user/ right now, with small delay to let vendor update.
            Log::info("LiveBalance: purchase response for {$provider->slug} had no balance key, will auto-fetch remote", [
                'keys' => array_keys($apiPayload),
                'sample' => substr(json_encode($apiPayload), 0, 500)
            ]);

            // Small delay so vendor wallet has time to deduct
            usleep(800000); // 0.8s

            try {
                $result = $svc->fetchRemoteBalance($provider);
                if ($result['ok'] && $result['balance'] !== null) {
                    Log::info("LiveBalance auto-fetched remote after purchase for {$provider->slug}: ₦{$result['balance']} via {$result['message']}");
                } else {
                    Log::warning("LiveBalance auto-fetch after purchase failed for {$provider->slug}: {$result['message']}");
                    // Even if fetch fails, try one more time with raw Token-VTU endpoint directly
                    // (some providers need 1-2 sec to settle)
                    if ($provider->driver === ApiProvider::DRIVER_AFRISUB || $provider->isTokenVtuDriver()) {
                        usleep(1200000); // 1.2s more
                        $retry = $svc->fetchRemoteBalance($provider);
                        if ($retry['ok']) {
                            Log::info("LiveBalance retry after purchase succeeded for {$provider->slug}: ₦{$retry['balance']}");
                        }
                    }
                }
            } catch (Throwable $e) {
                Log::error("LiveBalance auto-fetch exception for {$provider->slug}: {$e->getMessage()}");
            }
        } catch (Throwable $e) {
            Log::error("LiveBalance capture failed for {$provider->slug}: {$e->getMessage()}");
        }
    }

    private function isInsufficientBalanceResponse(string $message): bool
    {
        $lower = strtolower($message);
        return str_contains($lower, 'insufficient') && (str_contains($lower, 'balance') || str_contains($lower, 'wallet'));
    }

    private function notifyAdminLowBalance(ApiProvider $provider, array $payload): void
    {
        try {
            // Send sensitive alert to admin WhatsApp only (no customer exposure)
            $notifier = app(\App\Services\WhatsApp\WhatsAppNotifier::class);
            $msg = "⚠️ *Low Vendor Wallet* — {$provider->name} ({$provider->slug}) reported insufficient balance.\nRef: " . json_encode($payload, JSON_UNESCAPED_SLASHES) . "\nTime: " . now()->format('Y-m-d H:i:s') . "\nPlease fund vendor wallet manually.";
            $notifier->sendToAdmin($msg);
        } catch (Throwable $e) {
            Log::error("Low balance admin alert failed: {$e->getMessage()}");
        }
    }

    public function verifyIdentity(string $serviceCategory, string $provider, string $identifier, array $extra = []): array
    {
        $apiProvider = ApiProvider::query()
            ->where('api_providers.is_active', true)
            ->whereExists(function ($q) use ($serviceCategory) {
                $q->selectRaw(1)
                    ->from('provider_service_codes')
                    ->join('services', 'services.id', '=', 'provider_service_codes.service_id')
                    ->whereColumn('provider_service_codes.api_provider_id', 'api_providers.id')
                    ->where('provider_service_codes.is_active', true)
                    ->where('services.category', $serviceCategory);
            })
            ->orderByDesc('priority')
            ->first();

        if (! $apiProvider || $apiProvider->is_sandbox) {
            $digits = preg_replace('/\D/', '', $identifier) ?: '0';
            return [
                'valid'         => strlen($digits) >= 6,
                'customer_name' => $this->pseudoName($provider.$digits),
            ];
        }

        // Afrisub speaks its own verify contract (GET + query params) —
        // it must never hit the generic POST /verify.
        if ($apiProvider->driver === ApiProvider::DRIVER_AFRISUB
            && in_array($serviceCategory, ['cable', 'electricity'], true)) {
            return $this->verifyAfrisub($apiProvider, $serviceCategory, $provider, $identifier, $extra);
        }

        try {
            $response = $this->client($apiProvider)
                ->post('/verify', [
                    'category'   => $serviceCategory,
                    'provider'   => $provider,
                    'identifier' => $identifier,
                ]);

            $body = (array) $response->json();
            $name = $body['customer_name'] ?? $body['data']['customer_name'] ?? $body['CustomerName'] ?? null;

            return [
                'valid'         => $response->successful() && filled($name),
                'customer_name' => (string) $name,
            ];
        } catch (Throwable) {
            return ['valid' => false, 'customer_name' => ''];
        }
    }

    /**
     * Afrisub meter / smartcard validation.
     *
     *   Electricity: GET /api/electricity/verify/?provider=ikeja&meter_number=…&type=prepaid
     *   Cable:       GET /api/cabletv/verify/?provider=dstv&smartcard_number=…
     *
     * NOTE: the query-parameter names are inferred — the API-doc screenshots
     * show both verify URLs but truncate the curl lines. They mirror the
     * documented POST bodies exactly, so this is the vendor's most likely
     * shape. Every call is logged (URL + HTTP status + 400-char sample), so
     * if Afrisub answers differently the fix is a one-line change below.
     */
    private function verifyAfrisub(ApiProvider $apiProvider, string $serviceCategory, string $provider, string $identifier, array $extra = []): array
    {
        try {
            if ($serviceCategory === 'electricity') {
                $code = $this->afrisubDiscoCode($apiProvider, $provider);
                if ($code === null) {
                    Log::warning("Afrisub verify: no disco code for '{$provider}'.");
                    return ['valid' => false, 'customer_name' => ''];
                }
                $query = ['provider' => $code, 'meter_number' => $identifier];
                if (isset($extra['meter_type']) && $extra['meter_type'] !== '') {
                    $query['type'] = strtolower((string) $extra['meter_type']) === 'postpaid' ? 'postpaid' : 'prepaid';
                }
                $endpoint = '/electricity/verify/';
            } else {
                $code = $this->afrisubCableCode($apiProvider, $provider);
                if ($code === null) {
                    Log::warning("Afrisub verify: no cable code for '{$provider}'.");
                    return ['valid' => false, 'customer_name' => ''];
                }
                $query = ['provider' => $code, 'smartcard_number' => $identifier];
                $endpoint = '/cabletv/verify/';
            }

            $response = $this->httpClient($apiProvider->base_url, 20)
                ->withToken($apiProvider->api_key, 'Token')
                ->get($endpoint, $query);

            $body = (array) $response->json();

            Log::info("Afrisub verify {$serviceCategory} HTTP {$response->status()}", [
                'endpoint' => $endpoint, 'query' => $query, 'sample' => substr($response->body(), 0, 400),
            ]);

            $name = null;
            foreach (['customer_name', 'CustomerName', 'name', 'account_name'] as $key) {
                $top = $body[$key] ?? null;
                if (is_string($top) && trim($top) !== '') {
                    $name = trim($top);
                    break;
                }
                if (isset($body['data']) && is_array($body['data'])) {
                    $nested = $body['data'][$key] ?? null;
                    if (is_string($nested) && trim($nested) !== '') {
                        $name = trim($nested);
                        break;
                    }
                }
            }

            // A present-but-failing status vetoes; an absent status with a
            // real name still verifies (verify shape is not fully documented).
            $status = $body['status'] ?? $body['Status'] ?? null;
            $statusOk = $status === null || (is_string($status) && strtolower(trim($status)) === 'success');

            $valid = $response->successful() && $statusOk && $name !== null;

            return ['valid' => $valid, 'customer_name' => $valid ? (string) $name : ''];
        } catch (Throwable $e) {
            Log::warning("Afrisub verify {$serviceCategory} threw: {$e->getMessage()}");
            return ['valid' => false, 'customer_name' => ''];
        }
    }

    /** Afrisub electricity provider code for a SwiftSub disco (meta-overridable). */
    private function afrisubDiscoCode(ApiProvider $provider, string $disco): ?string
    {
        $disco = strtoupper(trim($disco));
        $overrides = $provider->meta['electricity_provider_codes'] ?? [];
        if (is_array($overrides) && isset($overrides[$disco]) && trim((string) $overrides[$disco]) !== '') {
            return trim((string) $overrides[$disco]);
        }

        return self::AFRISUB_DISCO_CODES[$disco] ?? null;
    }

    /** Afrisub cable provider code for DSTV/GOTV/STARTIMES (meta-overridable). */
    private function afrisubCableCode(ApiProvider $provider, string $cable): ?string
    {
        $cable = strtoupper(trim($cable));
        $overrides = $provider->meta['cable_provider_codes'] ?? [];
        if (is_array($overrides) && isset($overrides[$cable]) && trim((string) $overrides[$cable]) !== '') {
            return trim((string) $overrides[$cable]);
        }

        return self::AFRISUB_CABLE_CODES[$cable] ?? null;
    }

    public function testProvider(ApiProvider $provider): array
    {
        if ($provider->is_sandbox) {
            return ['ok' => true, 'message' => 'Sandbox provider — fulfilment is simulated.'];
        }

        if ($provider->driver === ApiProvider::DRIVER_AFRISUB) {
            // ✅ Verified balance endpoint: GET /api/user/ with Token auth
            try {
                $res = $this->httpClient($provider->base_url, 12)
                    ->withHeaders(['Authorization' => 'Token ' . $provider->api_key, 'Accept' => 'application/json'])
                    ->get('/api/user/');
                if ($res->successful()) {
                    $body = (array) $res->json();
                    $live = app(ProviderLiveBalanceService::class);
                    $bal = $live->extractBalance($body);
                    if ($bal !== null) {
                        $live->storeBalance($provider, $bal, $body);
                        return ['ok' => true, 'message' => "Afrisub token valid. Wallet balance: ₦".number_format($bal,2)." (via GET /api/user/)"];
                    }
                    return ['ok' => true, 'message' => 'Afrisub token valid (GET /api/user/ returned 200, but no balance key — will capture from purchase response). Keys: '.implode(', ', array_keys($body))];
                }
                // If /api/user/ fails, fallback to old POST /api/data probe for key validation
                $res2 = $this->httpClient($provider->base_url, 15)
                    ->post('/api/data', ['apikey' => $provider->api_key, 'network' => 'MTN', 'plan' => '0', 'phone' => '08000000000']);
                $body2 = (array) $res2->json();
                $msg = strtolower((string) ($body2['message'] ?? ''));
                if (str_contains($msg, 'api') || str_contains($msg, 'key') || str_contains($msg, 'unauthor')) {
                    return ['ok' => false, 'message' => "Afrisub rejected the API key ({$body2['message']}) — /api/user/ returned HTTP {$res->status()} and data probe also failed."];
                }
                return ['ok' => true, 'message' => "Afrisub API key accepted (POST /api/data probe). /api/user/ returned HTTP {$res->status()} — will still capture balance from purchase responses."];
            } catch (Throwable $e) {
                return ['ok' => false, 'message' => 'Connection failed: '.$e->getMessage()];
            }
        }

        if ($provider->driver === ApiProvider::DRIVER_BILALDASUB) {
            try {
                $res = $this->bilaldasubClient($provider)->get('/api/v1/plans', ['data' => 1]);

                if ($res->status() === 401) {
                    return ['ok' => false, 'message' => "Bilaldasub rejected the token (HTTP 401) — check the API key (Authorization: Token …)."];
                }

                return ['ok' => true, 'message' => 'Bilaldasub token accepted (plans endpoint reachable, HTTP '.$res->status().').'];
            } catch (Throwable $e) {
                return ['ok' => false, 'message' => 'Connection failed: '.$e->getMessage()];
            }
        }

        if ($provider->isTokenVtuDriver()) {
            try {
                $res = $this->tokenVtuClient($provider)->get('/user/');

                if (! $res->successful()) {
                    return ['ok' => false, 'message' => "{$provider->name} responded HTTP {$res->status()} — check the token (Authorization: Token …)."];
                }

                $body = (array) $res->json();
                $balance = $body['data']['balance'] ?? $body['balance'] ?? null;

                // Also store live balance immediately
                if ($balance !== null) {
                    $svc = $this->liveBalance ?? app(ProviderLiveBalanceService::class);
                    $svc->storeBalance($provider, (float) $balance, $body);
                }

                return ['ok' => true, 'message' => "{$provider->name} token is valid."
                    .($balance !== null ? " Vendor wallet balance: {$balance}." : '')];
            } catch (Throwable $e) {
                return ['ok' => false, 'message' => 'Connection failed: '.$e->getMessage()];
            }
        }

        try {
            $res = $this->client($provider)->get('/status');

            return $res->successful()
                ? ['ok' => true, 'message' => "Provider responded HTTP {$res->status()}."]
                : ['ok' => false, 'message' => "Provider responded HTTP {$res->status()} — check base URL & keys."];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Connection failed: '.$e->getMessage()];
        }
    }

    public function autoMapCategories(ApiProvider $provider, array $categories): int
    {
        $created = 0;

        Service::active()
            ->whereIn('category', $categories)
            ->get()
            ->each(function (Service $service) use ($provider, &$created): void {
                ProviderServiceCode::firstOrCreate(
                    ['service_id' => $service->id, 'api_provider_id' => $provider->id],
                    [
                        'provider_plan_code'  => $service->plan_code ?? 'GEN-'.$service->id,
                        'provider_service_id' => strtoupper($service->category).'-'.$service->id,
                        'is_active'           => true,
                    ],
                ) && $created++;
            });

        return $created;
    }

    private function dispatch(ProviderServiceCode $mapping, Transaction $transaction, array $payload): array
    {
        $provider = $mapping->apiProvider;

        return match ($provider->driver) {
            ApiProvider::DRIVER_BILALDASUB
                => $this->dispatchBilaldasub($provider, $mapping, $transaction, $payload),
            ApiProvider::DRIVER_AFRISUB
                => $this->dispatchAfrisub($provider, $mapping, $transaction, $payload),
            default => match (true) {
                in_array($provider->driver, ApiProvider::TOKEN_VTU_DRIVERS, true)
                    => $this->dispatchTokenVtu($provider, $mapping, $transaction, $payload),
                default
                    => $this->dispatchGeneric($mapping, $transaction, $payload),
            },
        };
    }

    private function dispatchGeneric(ProviderServiceCode $mapping, Transaction $transaction, array $payload): array
    {
        $provider = $mapping->apiProvider;

        try {
            $response = $this->client($provider, 25)->post('/purchase', array_merge($payload, [
                'request_id'   => $transaction->reference,
                'plan_code'    => $mapping->provider_plan_code,
                'service_id'   => $mapping->provider_service_id,
                'callback_url' => route('webhook.paymentpoint'),
            ]));

            $body = (array) $response->json();
            $successful = $response->successful() && $this->looksSuccessful($body);

            return [
                'successful' => $successful,
                'payload'    => array_merge($body, ['http_status' => $response->status()]),
            ];
        } catch (Throwable $e) {
            return [
                'successful' => false,
                'payload'    => ['error' => $e->getMessage(), 'auto_reversed' => true],
            ];
        }
    }

    private function dispatchTokenVtu(ApiProvider $provider, ProviderServiceCode $mapping, Transaction $transaction, array $payload): array
    {
        $category = $transaction->service_type;

        if ($category === 'education') {
            // OpenDataSub owns its own token and endpoint. Never read education
            // credentials from Alrahuz metadata.
            if ($provider->driver === ApiProvider::DRIVER_OPENDATASUB) {
                return $this->dispatchOpenDataSubEpin($provider, $mapping, $transaction, $payload);
            }

            return $this->dispatchAlrahuzEpin($provider, $mapping, $transaction, $payload);
        }

        if (! in_array($category, ['data', 'airtime'], true)) {
            throw new VendorGatewayException(
                "Alrahuz integration does not support '{$category}' — its {$category} endpoints are not documented. Un-map {$category} from this provider or route it to another one."
            );
        }

        $networkName = strtoupper((string) ($payload['recipient']['network'] ?? $payload['provider'] ?? ''));
        $networkId = $provider->networkId($networkName);
        if ($networkId === null) {
            throw new VendorGatewayException(
                "Alrahuz network_id for '{$networkName}' is not configured. Set it under Admin → API Providers → Edit (Network IDs)."
            );
        }

        $mobile = (string) ($payload['recipient']['phone'] ?? '');
        if (! preg_match('/^\d{11}$/', $mobile)) {
            throw new VendorGatewayException("Alrahuz requires an 11-digit mobile_number, got '{$mobile}'.");
        }

        // FIX: base_url may be https://alrahuzdata.com.ng or https://alrahuzdata.com.ng/api
        // We must produce final URL https://alrahuzdata.com.ng/api/data/ in both cases
        $baseHasApi = str_contains(strtolower($provider->base_url), '/api');
        
        if ($category === 'data') {
            $body = [
                'network'        => (int) $networkId,
                'mobile_number'  => $mobile,
                'plan'           => (int) $mapping->provider_plan_code,
                'Ported_number'  => true,
            ];

            if ($provider->driver === ApiProvider::DRIVER_MASKAWA
                && ($medium = $provider->paymentMedium()) !== null) {
                $body['payment_medium'] = $medium;
            }

            $endpoint = $baseHasApi ? '/data/' : '/api/data/';
        } else {
            $airtimeType = strtoupper((string) ($payload['plan'] ?? 'VTU')) === 'SHARE_SELL'
                ? 'SHARE_SELL'
                : 'VTU';

            $body = [
                'network'        => (int) $networkId,
                'amount'         => (float) ($payload['amount'] ?? 0),
                'mobile_number'  => $mobile,
                'Ported_number'  => true,
                'airtime_type'   => $airtimeType,
            ];
            $endpoint = $baseHasApi ? '/topup/' : '/api/topup/';
        }

        try {
            $response = $this->tokenVtuClient($provider)->post($endpoint, $body);
            $raw = (array) $response->json();
            $successful = $response->successful() && $this->looksSuccessful($raw);

            return [
                'successful' => $successful,
                'payload'    => array_merge($raw, [
                    'http_status' => $response->status(),
                    'driver'  => $provider->driver,
                    'request' => ['endpoint' => $endpoint, 'body' => $body],
                ]),
            ];
        } catch (Throwable $e) {
            return [
                'successful' => false,
                'payload'    => ['error' => $e->getMessage(), 'driver' => $provider->driver, 'auto_reversed' => true],
            ];
        }
    }

    /**
     * OpenDataSub Exam PIN fulfilment using the OpenDataSub provider row's
     * encrypted api_key and base_url. This is deliberately independent of
     * Alrahuz metadata so each vendor can be configured like every other API.
     */
    private function dispatchOpenDataSubEpin(ApiProvider $provider, ProviderServiceCode $mapping, Transaction $transaction, array $payload): array
    {
        $exam = strtoupper(trim((string) ($mapping->provider_plan_code ?: ($payload['recipient']['exam_board'] ?? $payload['recipient']['exam'] ?? $payload['exam'] ?? ''))));
        $quantity = max(1, min(5, (int) ($payload['quantity'] ?? $payload['recipient']['quantity'] ?? 1)));
        $key = trim((string) $provider->api_key);

        if ($key === '') {
            throw new VendorGatewayException('OpenDataSub API token is missing. Enter it under Admin → API Providers → OpenDataSub → Edit.');
        }
        if (! in_array($exam, ['WAEC', 'NECO', 'NABTEB'], true)) {
            throw new VendorGatewayException("OpenDataSub: unknown exam board '{$exam}'. Set the provider plan code to WAEC, NECO, or NABTEB.");
        }

        try {
            // FIX: handle base_url with or without /api
            $baseHasApi = str_contains(strtolower($provider->base_url), '/api');
            $epinEndpoint = $baseHasApi ? '/epin/' : '/api/epin/';
            $response = $this->tokenVtuClient($provider)->post($epinEndpoint, [
                'exam_name' => $exam,
                'quantity' => $quantity,
            ]);
            $bodyText = $response->body();
            $raw = [];
            try { $raw = (array) $response->json(); } catch (\Throwable $je) { $raw = ['raw_body' => $bodyText]; }
            $successful = $response->successful() && $this->looksSuccessful($raw);

            $vendorError = $raw['error'] ?? $raw['message'] ?? null;
            if (is_array($vendorError)) $vendorError = implode(', ', array_map(fn($v)=>is_array($v)?json_encode($v):$v, $vendorError));

            if (!$successful) {
                // Never log raw e-pin bodies or parsed payloads (they carry
                // the exam PINs). Status + redacted vendor message only.
                \Illuminate\Support\Facades\Log::info("OpenDataSub epin {$exam} failed", [
                    'http_status' => $response->status(),
                    'provider' => $provider->slug,
                    'vendor_error' => $this->redactForLog((string) ($vendorError ?? '')),
                ]);
            }

            $merged = array_merge(
                $this->normalizeEpinPins($raw),
                [
                    'driver' => 'opendatasub-epin',
                    'host' => parse_url($provider->base_url, PHP_URL_HOST) ?: $provider->base_url,
                    'http_status' => $response->status(),
                    'raw_body' => substr($bodyText,0,2000),
                    'vendor_error' => $vendorError,
                    'request' => ['endpoint' => $epinEndpoint, 'body' => ['exam_name' => $exam, 'quantity' => $quantity]],
                    'provider' => $provider->slug,
                ],
            );
            if ($vendorError && !isset($merged['error'])) $merged['error'] = $vendorError;
            if (!isset($merged['error']) && isset($raw['error'])) $merged['error'] = $raw['error'];

            return [
                'successful' => $successful,
                'payload' => $merged,
            ];
        } catch (Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("OpenDataSub epin {$exam} threw: {$e->getMessage()}, will failover");
            return [
                'successful' => false,
                'payload' => ['error' => $e->getMessage(), 'vendor_error' => $e->getMessage(), 'http_status'=>0, 'driver' => 'opendatasub-epin', 'provider' => $provider->slug, 'auto_reversed' => false, 'failover' => true],
            ];
        }
    }

    private function dispatchAlrahuzEpin(ApiProvider $provider, ProviderServiceCode $mapping, Transaction $transaction, array $payload): array
    {
        $exam = strtoupper(trim((string) ($mapping->provider_plan_code !== '' && $mapping->provider_plan_code !== null
            ? $mapping->provider_plan_code
            : ($payload['recipient']['exam_board'] ?? $payload['recipient']['exam'] ?? ''))));

        if (! isset(self::ALRAHUZ_EPIN_HOSTS[$exam])) {
            throw new VendorGatewayException("Alrahuz epin: unknown exam board '{$exam}' (expected WAEC/NECO/NABTEB). Check the mapping's plan code.");
        }

        $host = $provider->driver === \App\Models\ApiProvider::DRIVER_OPENDATASUB 
            ? self::OPENDATASUB_EPIN_HOST 
            : (self::ALRAHUZ_EPIN_HOSTS[$exam] ?? 'https://alrahuzdata.com.ng');
        
        // Use provider's own base_url if set, otherwise use const host
        if (!empty($provider->base_url) && str_contains($provider->base_url, 'http')) {
            $host = rtrim($provider->base_url, '/');
        }

        // FIX: handle base_url with or without /api
        // Final URL must always be https://host/api/epin/
        // If host already contains /api, use /epin/, else use /api/epin/
        $baseHasApi = str_contains(strtolower($host), '/api');
        $endpoint = $baseHasApi ? '/epin/' : '/api/epin/';

        $key = trim((string) $provider->api_key);

        $quantity = max(1, min(5, (int) ($payload['quantity'] ?? $payload['recipient']['quantity'] ?? 1)));

        try {
            $response = $this->httpClient($host, 25)
                ->withToken($key, 'Token')
                ->post($endpoint, ['exam_name' => $exam, 'quantity' => $quantity]);
            $bodyText = $response->body();
            $raw = [];
            try { $raw = (array) $response->json(); } catch (\Throwable $je) { $raw = ['raw_body' => $bodyText]; }
            $successful = $response->successful() && $this->looksSuccessful($raw);

            // Extract vendor error message for logging/display
            $vendorError = $raw['error'] ?? $raw['message'] ?? null;
            if (is_array($vendorError)) $vendorError = implode(', ', array_map(fn($v)=>is_array($v)?json_encode($v):$v, $vendorError));
            
            // Detect 404 HTML page - means base_url misconfigured with double /api
            if ($response->status() === 404 || str_contains(strtolower($bodyText), '<!doctype html')) {
                $vendorError = $vendorError ?: "HTTP 404 - endpoint not found. Provider base_url is '{$host}' with endpoint '{$endpoint}' => full URL '{$host}{$endpoint}'. Fix: set base_url to https://alrahuzdata.com.ng (without /api) in Admin → API Providers → Edit. Raw: ".substr($bodyText,0,200);
            }

            // Log for failover debugging without the e-pin payload.
            if (!$successful) {
                \Illuminate\Support\Facades\Log::info("Alrahuz epin {$exam} failed via {$host}", [
                    'http_status' => $response->status(),
                    'endpoint' => $endpoint,
                    'vendor_error' => $this->redactForLog((string) ($vendorError ?? '')),
                ]);
            }

            $merged = array_merge(
                $this->normalizeEpinPins($raw),
                [
                    'driver' => 'alrahuz-epin',
                    'host' => str_replace('https://', '', $host),
                    'http_status' => $response->status(),
                    'raw_body' => substr($bodyText,0,2000),
                    'vendor_error' => $vendorError,
                    'request' => ['endpoint' => $endpoint, 'full_url' => $host.$endpoint, 'body' => ['exam_name' => $exam, 'quantity' => $quantity]],
                    'provider' => $provider->slug
                ],
            );
            // Ensure error field preserved
            if ($vendorError && !isset($merged['error'])) {
                $merged['error'] = $vendorError;
            }
            if (!isset($merged['error']) && isset($raw['error'])) {
                $merged['error'] = $raw['error'];
            }

            return [
                'successful' => $successful,
                'payload'    => $merged,
            ];
        } catch (Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Alrahuz epin {$exam} threw: {$e->getMessage()}, will failover");
            return ['successful' => false,
                'payload' => ['error' => $e->getMessage(), 'driver' => 'alrahuz-epin', 'host' => $host, 'http_status' => 0, 'vendor_error' => $e->getMessage(), 'auto_reversed' => false, 'failover' => true]];
        }
    }

    private function normalizeEpinPins(array $raw): array
    {
        // STRICT: Only numeric PINs 10-16 digits, not reference_no, not dates, not amounts
        $allPins = [];
        
        $addPin = function($val, $serial = null) use (&$allPins) {
            if (!is_string($val) && !is_numeric($val)) return;
            $v = trim((string)$val);
            if ($v === '' || $v === '----------' || $v === '---------') return;
            if (str_starts_with($v, '{') || str_starts_with($v, '[') || str_starts_with($v, '<')) return;
            // Must be numeric only, 10-16 digits (NECO/WAEC/NABTEB are 12 digits)
            if (!ctype_digit($v)) return;
            $len = strlen($v);
            if ($len < 10 || $len > 16) return;
            foreach ($allPins as $existing) {
                if (($existing['pin'] ?? '') === $v) return;
            }
            $allPins[] = ['pin' => $v, 'serial' => $serial ? trim((string)$serial) : null];
        };
        
        // Check exact pin keys only (pin, pin2, pin3, pin4, pin5, code, token)
        for ($i = 1; $i <= 5; $i++) {
            $keys = [
                $i === 1 ? 'pin' : 'pin'.$i,
                $i === 1 ? 'code' : 'code'.$i,
                $i === 1 ? 'token' : 'token'.$i,
            ];
            foreach ($keys as $key) {
                if (isset($raw[$key])) $addPin($raw[$key], $raw['serial'] ?? null);
                if (isset($raw['data'][$key])) $addPin($raw['data'][$key]);
                if (isset($raw['result'][$key])) $addPin($raw['result'][$key]);
                if (isset($raw['response'][$key])) $addPin($raw['response'][$key]);
                if (isset($raw['data']['data'][$key])) $addPin($raw['data']['data'][$key]);
            }
        }
        
        if (!empty($allPins)) {
            return array_merge($raw, ['pins' => $allPins]);
        }
        
        // Check pins array containers
        $candidates = [
            $raw['pins'] ?? null,
            $raw['data']['pins'] ?? null,
            $raw['result']['pins'] ?? null,
            $raw['cards'] ?? null,
        ];
        foreach ($candidates as $cand) {
            if (!is_array($cand) || empty($cand)) continue;
            foreach ($cand as $entry) {
                if (is_string($entry) || is_numeric($entry)) $addPin($entry);
                elseif (is_array($entry)) {
                    $p = $entry['pin'] ?? $entry['code'] ?? null;
                    if ($p) $addPin($p, $entry['serial'] ?? null);
                }
            }
            if (!empty($allPins)) return array_merge($raw, ['pins' => $allPins]);
        }
        
        // Regex from raw_body for numeric pins only
        $rawBody = $raw['raw_body'] ?? $raw['body'] ?? '';
        if ($rawBody && is_string($rawBody)) {
            if (preg_match_all('/"pin\d*"\s*:\s*"(\d{10,16})"/i', $rawBody, $matches)) {
                foreach ($matches[1] as $mpin) $addPin($mpin);
                if (!empty($allPins)) return array_merge($raw, ['pins' => $allPins]);
            }
        }
        
        return $raw;
    }

    private function dispatchBilaldasub(ApiProvider $provider, ProviderServiceCode $mapping, Transaction $transaction, array $payload): array
    {
        $category = $transaction->service_type;

        if ($category === 'airtime') {
            throw new VendorGatewayException('Bilaldasub has no airtime endpoint — airtime must never route through this provider.');
        }

        if ($category === 'electricity') {
            throw new VendorGatewayException("Bilaldasub integration does not support 'electricity' — its electricity endpoint is not documented.");
        }

        if (! in_array($category, ['data', 'cable', 'education'], true)) {
            throw new VendorGatewayException("Bilaldasub does not support '{$category}'.");
        }

        if ($provider->is_sandbox) {
            return $this->simulateBilaldasub($mapping, $transaction, $payload);
        }

        $phone = (string) ($payload['recipient']['phone'] ?? $payload['phone'] ?? '');
        $body = ['request-id' => $transaction->reference];

        if ($category === 'data') {
            $networkName = strtoupper((string) ($payload['recipient']['network'] ?? $payload['provider'] ?? ''));
            $networkId = $provider->networkId($networkName)
                ?? (self::BILALDASUB_NETWORK_IDS[$networkName] ?? null);
            if ($networkId === null) {
                throw new VendorGatewayException("Bilaldasub network_id for '{$networkName}' is not configured.");
            }

            $body += [
                'network'   => (int) $networkId,
                'phone'     => $phone,
                'data_plan' => (int) $mapping->provider_plan_code,
                'bypass'    => false,
            ];
            $endpoint = '/api/data';
        } elseif ($category === 'cable') {
            $providerName = strtoupper((string) ($payload['recipient']['provider'] ?? $payload['provider'] ?? ''));
            $cableId = self::BILALDASUB_CABLE_IDS[$providerName] ?? null;
            if ($cableId === null) {
                throw new VendorGatewayException("Bilaldasub cable_id for '{$providerName}' is not configured.");
            }
            $iuc = (string) ($payload['recipient']['iuc'] ?? '');
            if (! preg_match('/^\d{8,13}$/', $iuc)) {
                throw new VendorGatewayException("Bilaldasub requires the smartcard/IUC number, got '{$iuc}'.");
            }

            $body += [
                'cable'   => $cableId,
                'iuc'     => $iuc,
                'plan_id' => (int) $mapping->provider_plan_code,
            ];
            if ($phone !== '') $body['phone'] = $phone;
            $endpoint = '/api/cable';
        } else {
            $quantity = (int) ($payload['quantity'] ?? $payload['recipient']['quantity'] ?? 1);
            $body += [
                'exam_id'  => (int) $mapping->provider_plan_code,
                'quantity' => max(1, min(10, $quantity)),
            ];
            if ($phone !== '') $body['phone'] = $phone;
            $endpoint = '/api/exam';
        }

        try {
            $response = $this->bilaldasubClient($provider)->post($endpoint, $body);
            $raw = (array) $response->json();
            $successful = ($raw['status'] ?? null) === 'success';

            return [
                'successful' => $successful,
                'payload'    => array_merge($raw, [
                    'http_status' => $response->status(),
                    'driver'  => 'bilaldasub',
                    'request' => ['endpoint' => $endpoint, 'body' => $body],
                ]),
            ];
        } catch (Throwable $e) {
            return [
                'successful' => false,
                'payload'    => ['error' => $e->getMessage(), 'driver' => 'bilaldasub', 'auto_reversed' => true],
            ];
        }
    }

    private function dispatchAfrisub(ApiProvider $provider, ProviderServiceCode $mapping, Transaction $transaction, array $payload): array
    {
        $category = $transaction->service_type;

        if (! in_array($category, ['airtime', 'data', 'cable', 'electricity'], true)) {
            throw new VendorGatewayException("Afrisub does not support '{$category}' — only airtime, data, cable and electricity.");
        }

        if ($provider->is_sandbox) {
            return $this->simulateAfrisub($mapping, $transaction, $payload);
        }

        // ── Cable TV (docs: POST /api/cabletv/ {provider, plan, smartcard_number}) ──
        if ($category === 'cable') {
            $cableName = strtoupper((string) ($payload['recipient']['provider'] ?? $payload['provider'] ?? ''));
            $cableCode = $this->afrisubCableCode($provider, $cableName);
            if ($cableCode === null) {
                throw new VendorGatewayException("Afrisub cable provider code not found for '{$cableName}'.");
            }
            $iuc = (string) ($payload['recipient']['iuc'] ?? '');
            if (! preg_match('/^\d{8,13}$/', $iuc)) {
                throw new VendorGatewayException("Afrisub requires the smartcard/IUC number (8-13 digits), got '{$iuc}'.");
            }
            $plan = trim((string) $mapping->provider_plan_code);
            if ($plan === '') {
                throw new VendorGatewayException("Afrisub cable plan code is missing — set it under Admin → API Providers → {$provider->name} → Plan IDs (e.g. dstv-padi).");
            }

            return $this->postAfrisub($provider, '/cabletv/', [
                'provider' => $cableCode,
                'plan' => $plan,
                'smartcard_number' => $iuc,
            ]);
        }

        // ── Electricity (docs: POST /api/electricity/ {provider, meter_number, type, amount}) ──
        if ($category === 'electricity') {
            $disco = strtoupper((string) ($payload['recipient']['disco'] ?? $payload['provider'] ?? ''));
            $discoCode = $this->afrisubDiscoCode($provider, $disco);
            if ($discoCode === null) {
                throw new VendorGatewayException("Afrisub electricity provider code not found for '{$disco}'.");
            }
            $meter = (string) ($payload['recipient']['meter_number'] ?? '');
            if (! preg_match('/^\d{10,13}$/', $meter)) {
                throw new VendorGatewayException("Afrisub requires a 10-13 digit meter number, got '{$meter}'.");
            }
            $meterType = strtolower((string) ($payload['recipient']['meter_type'] ?? ''));
            if (! in_array($meterType, ['prepaid', 'postpaid'], true)) {
                $serviceType = strtolower((string) ($mapping->service->type_or_subcategory ?? ''));
                $meterType = $serviceType === 'postpaid' ? 'postpaid' : 'prepaid';
            }
            $amount = (float) ($payload['amount'] ?? $transaction->amount ?? 0);
            if ($amount <= 0) {
                throw new VendorGatewayException("Afrisub electricity amount must be greater than ₦0, got {$amount}.");
            }

            // Docs send amount as a string ("2000") — match that shape exactly.
            return $this->postAfrisub($provider, '/electricity/', [
                'provider' => $discoCode,
                'meter_number' => $meter,
                'type' => $meterType,
                'amount' => (string) $amount,
            ]);
        }

        $phone  = (string) ($payload['recipient']['phone'] ?? $payload['phone'] ?? '');
        $network = strtoupper((string) ($payload['recipient']['network'] ?? $payload['provider'] ?? ''));
        $networkId = self::AFRISUB_NETWORK_IDS[$network] ?? null;
        if ($networkId === null) {
            throw new VendorGatewayException("Afrisub network id not found for '{$network}'.");
        }
        if (! preg_match('/^\d{11}$/', $phone)) {
            throw new VendorGatewayException("Afrisub requires an 11-digit phone number, got '{$phone}'.");
        }

        $body = ['network' => $networkId, 'phone' => $phone];

        if ($category === 'airtime') {
            $amount = (float) ($payload['amount'] ?? 0);
            if ($amount < 50) {
                throw new VendorGatewayException("Afrisub airtime amount must be at least ₦50, got {$amount}.");
            }
            $body['amount'] = $amount;
            $endpoint = '/airtime/';
        } else {
            $body['plan'] = (string) $mapping->provider_plan_code;
            $endpoint = '/data/';
        }

        try {
            $response = $this->httpClient($provider->base_url, 25)
                ->withToken($provider->api_key, 'Token')
                ->post($endpoint, $body);
            $raw = (array) $response->json();
            $successful = ($raw['status'] ?? null) === 'success';

            return [
                'successful' => $successful,
                'payload'    => array_merge($raw, [
                    'http_status' => $response->status(),
                    'driver'  => 'afrisub',
                    'request' => ['endpoint' => $endpoint, 'body' => $body],
                ]),
            ];
        } catch (Throwable $e) {
            return [
                'successful' => false,
                'payload'    => ['error' => $e->getMessage(), 'driver' => 'afrisub', 'auto_reversed' => true],
            ];
        }
    }

    /**
     * Shared Afrisub POST (Token header, trailing-slash endpoints).
     * Success = "status":"success" (tolerates the capital-S "Status"
     * variant their API also emits — airtime/data carry both keys).
     */
    private function postAfrisub(ApiProvider $provider, string $endpoint, array $body): array
    {
        try {
            $response = $this->httpClient($provider->base_url, 25)
                ->withToken($provider->api_key, 'Token')
                ->post($endpoint, $body);
            $raw = (array) $response->json();
            $status = $raw['status'] ?? $raw['Status'] ?? null;
            $successful = is_string($status) && strtolower($status) === 'success';

            return [
                'successful' => $successful,
                'payload'    => array_merge($raw, [
                    'http_status' => $response->status(),
                    'driver'  => 'afrisub',
                    'request' => ['endpoint' => $endpoint, 'body' => $body],
                ]),
            ];
        } catch (Throwable $e) {
            return [
                'successful' => false,
                'payload'    => ['error' => $e->getMessage(), 'driver' => 'afrisub', 'auto_reversed' => true],
            ];
        }
    }

    private function simulateAfrisub(ProviderServiceCode $mapping, Transaction $transaction, array $payload): array
    {
        $failed = config('vendor.sandbox_failures', true) && random_int(1, 12) === 7;

        return [
            'successful' => ! $failed,
            'payload'    => [
                'status'  => $failed ? 'failed' : 'success',
                'message' => $failed ? 'Simulated vendor failure' : ucfirst($transaction->service_type).' purchase successful (sandbox)',
                'phone'   => (string) ($payload['recipient']['phone'] ?? ''),
                'driver'  => 'afrisub',
                'sandbox' => true,
                'request' => ['body' => ['request-id' => $transaction->reference, 'plan' => $mapping->provider_plan_code]],
            ] + ($failed ? ['auto_reversed' => true] : []),
        ];
    }

    private function bilaldasubClient(ApiProvider $provider, int $timeout = 25): PendingRequest
    {
        return $this->httpClient($provider->base_url, $timeout)
            ->withHeaders([
                'Authorization' => 'Token '.$provider->api_key,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ]);
    }

    private function simulateBilaldasub(ProviderServiceCode $mapping, Transaction $transaction, array $payload): array
    {
        $failed = config('vendor.sandbox_failures', true) && random_int(1, 12) === 7;

        $extra = [];
        if ($transaction->service_type === 'education' && ! $failed) {
            $qty = (int) ($payload['quantity'] ?? $payload['recipient']['quantity'] ?? 1);
            $extra['pins'] = collect(range(1, max(1, $qty)))
                ->map(fn () => ['pin' => (string) random_int(1000000000, 9999999999), 'serial' => 'SN'.random_int(100000, 999999)])
                ->all();
        }

        return [
            'successful' => ! $failed,
            'payload'    => array_merge([
                'status'   => $failed ? 'failed' : 'success',
                'message'  => $failed ? 'Simulated vendor failure' : 'Delivered (sandbox)',
                'oldbal'   => 100000, 'newbal' => 100000 - (int) ($payload['amount'] ?? 0),
                'driver'   => 'bilaldasub',
                'sandbox'  => true,
                'request'  => ['body' => ['request-id' => $transaction->reference, 'plan' => $mapping->provider_plan_code]],
            ], $extra, $failed ? ['auto_reversed' => true] : []),
        ];
    }

    private function tokenVtuClient(ApiProvider $provider, int $timeout = 25): PendingRequest
    {
        return $this->httpClient($provider->base_url, $timeout)
            ->withHeaders([
                'Authorization' => 'Token '.$provider->api_key,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ]);
    }

    private function looksSuccessful(array $body): bool
    {
        if (array_key_exists('success', $body) && is_bool($body['success'])) {
            return $body['success'];
        }

        $status = null;
        foreach ($body as $key => $value) {
            $lower = strtolower((string) $key);
            if (in_array($lower, ['status', 'code', 'responsecode'], true)) {
                $status ??= $value;
            }
        }

        if ($status !== null && ! is_bool($status)) {
            $normalized = strtolower(trim((string) $status));
            if (in_array($normalized, ['failed', 'failure', 'error', 'false', 'pending'], true)) {
                return false;
            }
            return in_array($normalized, array_map('strtolower', array_map('strval', self::OK_STATUSES)), true);
        }

        return (bool) $status;
    }

    private function simulate(ProviderServiceCode $mapping, Transaction $transaction, array $payload): array
    {
        $failed = config('vendor.sandbox_failures', true) && random_int(1, 12) === 7;

        return [
            'successful' => ! $failed,
            'payload'    => [
                'sandbox'            => true,
                'provider'           => $mapping->apiProvider->slug,
                'provider_plan_code' => $mapping->provider_plan_code,
                'external_reference' => 'VND-'.strtoupper(dechex($transaction->id)).'-'.random_int(1000, 9999),
                'status'             => $failed ? 'failed' : 'delivered',
                'request'            => $payload,
                'auto_reversed'      => $failed,
            ],
        ];
    }

    private function client(ApiProvider $provider, int $timeout = 20): PendingRequest
    {
        $http = $this->httpClient($provider->base_url, $timeout)
            ->withHeaders([
                'Authorization' => 'Bearer '.$provider->api_key,
                'X-Secret-Key'  => $provider->secret_key,
            ]);

        if ($provider->access_code) {
            $http->withHeader('X-Access-Code', $provider->access_code);
        }

        return $http;
    }

    private function pseudoName(string $seed): string
    {
        $first = ['ADEREMI', 'CHIDINMA', 'MOHAMMED', 'TOLUWANI', 'EJIRO', 'NNENNA', 'OLUWASEUN', 'BILAL', 'FORTUNE', 'HALIMA'];
        $last  = ['OKONKWO', 'ADEBAYO', 'BELLO', 'EZE', 'OGUNLEYE', 'DANJUMA', 'NWOSU', 'LAWAL'];

        return $first[crc32($seed) % count($first)].' '.$last[crc32(strrev($seed)) % count($last)];
    }

    /**
     * Guarded outbound client: HTTPS only, explicit timeouts, never follows
     * redirects (a 3xx could bounce credentials to another host).
     */
    private function httpClient(string $baseUrl, int $timeout = 20): PendingRequest
    {
        $baseUrl = rtrim(trim($baseUrl), '/');

        if (! str_starts_with(strtolower($baseUrl), 'https://')) {
            throw new VendorGatewayException('Refusing a non-HTTPS vendor URL: '.(parse_url($baseUrl, PHP_URL_HOST) ?: $baseUrl));
        }

        return Http::baseUrl($baseUrl)
            ->timeout($timeout)
            ->connectTimeout(5)
            ->withoutRedirecting()
            ->acceptJson();
    }

    /**
     * Strip PIN-like digit runs and token-ish values from vendor text before
     * it reaches a log line. Keeps logs useful without leaking exam PINs or
     * credentials echoed back by a provider.
     */
    private function redactForLog(string $text): string
    {
        $text = preg_replace('/\b\d{10,16}\b/', '[REDACTED]', $text) ?? $text;
        $text = preg_replace('/\b(sk|pk|whsec|Bearer|Token)[_:\s-]*[A-Za-z0-9._-]{8,}/i', '$1 [REDACTED]', $text) ?? $text;

        return mb_substr($text, 0, 200);
    }

    private function isInvalidPlanError(string $message): bool
    {
        $lower = strtolower($message);
        $patterns = [
            'invalid pk',
            'object does not exist',
            'pk object',
            'plan does not exist',
            'plan not found',
            'invalid plan',
            'plan id does not exist',
            'data plan does not exist',
            'invalid data plan',
            'package does not exist',
        ];

        foreach ($patterns as $p) {
            if (str_contains($lower, $p)) return true;
        }
        return false;
    }

    private function handleInvalidPlan(ProviderServiceCode $mapping, ApiProvider $provider, string $error): void
    {
        try {
            $serviceName = $mapping->service ? $mapping->service->name : "service #{$mapping->service_id}";
            $mapping->delete();
            Log::warning("Auto-deleted invalid plan mapping: {$serviceName} (ID {$mapping->service_id}) for provider {$provider->slug} - Error: {$error}");
        } catch (Throwable $e) {
            Log::error("Failed to auto-delete invalid plan mapping #{$mapping->id}: {$e->getMessage()}");
        }
    }
}
