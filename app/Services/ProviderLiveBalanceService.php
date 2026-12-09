<?php

namespace App\Services;

use App\Models\ApiProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Live Wallet Balance Service
 *
 * REPLACES VendorAutoFundService (auto-funding removed).
 * After each VTU purchase, vendor APIs often return current wallet/balance
 * in the response payload. This service extracts it and stores it live.
 *
 * Supports all drivers:
 *  - Alrahuz / Maskawa / OpenDataSub : /user/ returns {data:{balance}} + purchase may contain balance/wallet
 *  - Bilaldasub : no official balance endpoint, but purchase response may include balance
 *  - Afrisub : GET /api/user/ with Authorization: Token {api_key} (verified via user curl)
 *  - Generic : tries common keys
 *
 * Usage:
 *  1. After successful dispatch in VendorRouterService, call updateFromApiResponse()
 *  2. Admin page reads wallet_balance from DB + cache provider_live_balance_{id}
 *  3. Manual refresh button calls fetchRemoteBalance() which probes /user/ /balance etc.
 */
class ProviderLiveBalanceService
{
    /** Cache key prefix for live balances */
    public const CACHE_PREFIX = 'provider_live_balance_';

    /** Keys that may contain wallet balance in vendor responses (case-insensitive scan) */
    private const BALANCE_KEYS = [
        'balance',
        'wallet',
        'wallet_balance',
        'user_balance',
        'current_balance',
        'available_balance',
        'credit',
        'wallet_amount',
    ];

    /** Keys that may contain ACTUAL vendor cost / amount charged in purchase response */
    private const COST_KEYS = [
        'amount_charged',
        'charged_amount',
        'actual_amount',
        'actual_cost',
        'cost',
        'amount_paid',
        'paid_amount',
        'deducted_amount',
        'price_charged',
        'purchase_amount',
        'total_amount',
        'amount',
    ];

    /** Keys that should NOT be treated as cost (to avoid false positives with balance) */
    private const COST_EXCLUDE_CONTEXT = ['balance', 'wallet', 'selling_price', 'profit'];

    /**
     * Extract balance float from ANY vendor API response payload.
     * Handles nested structures and string amounts with commas/₦.
     *
     * @param array<string,mixed> $payload
     * @return float|null null when no balance found
     */
    public function extractBalance(array $payload): ?float
    {
        // Direct recursive search
        $found = $this->recursiveFindBalance($payload);
        if ($found !== null) {
            return $found;
        }

        // Some APIs wrap in data.data.balance etc - try deep scan 3 levels
        // Already covered by recursive, but also check common top-level wrappers
        $candidates = [
            $payload['data'] ?? null,
            $payload['result'] ?? null,
            $payload['wallet'] ?? null,
            $payload['user'] ?? null,
            $payload['data']['data'] ?? null,
        ];

        foreach ($candidates as $cand) {
            if (is_array($cand)) {
                $f = $this->recursiveFindBalance($cand);
                if ($f !== null) return $f;
            } elseif (is_numeric($cand) && $this->looksLikeBalanceKey('balance', $cand)) {
                // edge
                return (float) $cand;
            }
        }

        return null;
    }

    /**
     * Extract ACTUAL vendor cost from purchase API response.
     * Looks for amount_charged, cost, amount, etc. in the response.
     * Returns null if not found or if value looks like balance (too large diff).
     *
     * @param array<string,mixed> $payload
     * @param float|null $expectedCost Current stored cost for sanity check (if provided, must be within 50% diff to be considered cost, not balance)
     */
    public function extractActualCost(array $payload, ?float $expectedCost = null): ?float
    {
        // Try direct keys first (most reliable)
        $candidates = [];
        $candidatesWithKey = []; // keep key name for filtering

        // Check top-level and common nested locations
        $searchRoots = [
            $payload,
            $payload['data'] ?? null,
            $payload['result'] ?? null,
            $payload['data']['data'] ?? null,
            $payload['response'] ?? null,
            $payload['raw_response'] ?? null,
        ];

        foreach ($searchRoots as $root) {
            if (!is_array($root)) continue;
            foreach (self::COST_KEYS as $key) {
                // Exact match
                if (array_key_exists($key, $root)) {
                    $val = $root[$key];
                    $parsed = $this->parseAmount($val);
                    if ($parsed !== null && $parsed > 0 && $parsed < 1000000) {
                        $candidates[] = $parsed;
                        $candidatesWithKey[] = ['value'=>$parsed, 'key'=>$key];
                    }
                }
                // Case-insensitive
                foreach ($root as $k => $v) {
                    if (strtolower((string)$k) === strtolower($key)) {
                        $parsed = $this->parseAmount($v);
                        if ($parsed !== null && $parsed > 0 && $parsed < 1000000) {
                            $candidates[] = $parsed;
                            $candidatesWithKey[] = ['value'=>$parsed, 'key'=>$k];
                        }
                    }
                }
            }
        }

        if (empty($candidates)) {
            return null;
        }

        // Prioritize more specific cost keys over generic 'amount' to avoid picking balance
        // Keys like amount_charged, actual_cost, cost are more reliable than generic amount
        $priorityKeys = ['amount_charged','charged_amount','actual_cost','actual_amount','cost','amount_paid','paid_amount','deducted_amount'];
        $priorityCandidates = [];
        foreach ($candidatesWithKey as $c) {
            if (in_array(strtolower($c['key']), $priorityKeys)) {
                $priorityCandidates[] = $c['value'];
            }
        }
        // If we have priority candidates, use them first
        $pool = !empty($priorityCandidates) ? $priorityCandidates : $candidates;

        // If expectedCost provided, pick candidate closest to expected
        // NEW: Allow up to 200% diff for price changes (vendor price doubled), but still avoid balance
        if ($expectedCost !== null && $expectedCost > 0) {
            $filtered = [];
            foreach ($pool as $c) {
                // Cost should be within 200% of expected to allow price hikes, but not balance
                // e.g., if price list says 1052, API cost 2104 (100% increase) is ok, but balance 50000 is not
                // Also avoid candidates that are >5x expected (likely balance)
                if ($c > $expectedCost * 5) continue; // too large, likely balance
                $diff = abs($c - $expectedCost) / max($expectedCost, 1);
                if ($diff <= 2.0) { // within 200% - allows vendor to double price
                    $filtered[] = $c;
                }
            }
            if (!empty($filtered)) {
                // Return closest to expected
                usort($filtered, fn($a,$b) => abs($a-$expectedCost) <=> abs($b-$expectedCost));
                return $filtered[0];
            }
            // If no candidate within 200%, maybe vendor price changed drastically - return smallest candidate
            // that is not obviously balance (less than 100k and less than 10x expected)
            $smallCandidates = array_filter($pool, fn($c) => $c < 100000 && $c < $expectedCost * 10);
            if (!empty($smallCandidates)) {
                sort($smallCandidates);
                // Return smallest that is at least 10% of expected (to avoid tiny fees)
                foreach ($smallCandidates as $sc) {
                    if ($sc >= $expectedCost * 0.1) return $sc;
                }
                return $smallCandidates[0];
            }
            return null;
        }

        // No expected cost - return smallest candidate that looks like cost, not balance
        // Prefer smaller values (costs typically < 50000, balances larger)
        // Filter out very large values that are likely balances
        $costLike = array_filter($pool, fn($c) => $c < 50000);
        if (!empty($costLike)) {
            sort($costLike);
            return $costLike[0];
        }
        sort($pool);
        return $pool[0];
    }

    /**
     * Recursive scan for balance keys. Returns first numeric balance found.
     *
     * @param mixed $node
     * @param int $depth
     */
    private function recursiveFindBalance(mixed $node, int $depth = 0): ?float
    {
        if ($depth > 6) return null; // prevent deep recursion

        if (!is_array($node)) return null;

        // First, check this level for known keys
        foreach (self::BALANCE_KEYS as $key) {
            // exact match
            if (array_key_exists($key, $node)) {
                $val = $node[$key];
                $parsed = $this->parseAmount($val);
                if ($parsed !== null) return $parsed;
                // if value is array, dig inside
                if (is_array($val)) {
                    $inner = $this->recursiveFindBalance($val, $depth + 1);
                    if ($inner !== null) return $inner;
                }
            }
            // case-insensitive match
            foreach ($node as $k => $v) {
                if (strtolower((string) $k) === strtolower($key)) {
                    $parsed = $this->parseAmount($v);
                    if ($parsed !== null) return $parsed;
                }
            }
        }

        // If not found at this level, recurse into child arrays (except large numeric lists)
        foreach ($node as $k => $v) {
            if (is_array($v)) {
                // Skip lists that look like pins/tokens (avoid false positives)
                if (isset($v[0]) && is_string($v[0]) && strlen($v[0]) > 10) continue;
                if (in_array(strtolower((string) $k), ['pins', 'tokens', 'cards', 'epins'])) continue;

                $found = $this->recursiveFindBalance($v, $depth + 1);
                if ($found !== null) return $found;
            }
        }

        return null;
    }

    /**
     * Parse amount that may be string like "₦2,000.50" or 2000 or "2000.00"
     */
    private function parseAmount(mixed $value): ?float
    {
        if ($value === null || $value === '') return null;

        if (is_numeric($value)) {
            $f = (float) $value;
            // sanity: wallet balances are typically 0 - 10,000,000
            if ($f >= 0 && $f <= 10000000) return $f;
            // still return if outside but numeric (could be large)
            return $f;
        }

        if (is_string($value)) {
            // Remove currency symbols, commas, spaces
            $clean = preg_replace('/[₦,\s]/', '', $value);
            // Keep only digits, dot, minus
            $clean = preg_replace('/[^0-9.\-]/', '', $clean);
            if ($clean !== '' && is_numeric($clean)) {
                return (float) $clean;
            }
        }

        return null;
    }

    private function looksLikeBalanceKey(string $key, mixed $value): bool
    {
        return in_array(strtolower($key), self::BALANCE_KEYS, true) && is_numeric($value);
    }

    /**
     * Update provider live balance from API response after purchase.
     * Saves to DB + cache. Returns new balance or null.
     *
     * @param array<string,mixed> $apiResponse raw vendor response
     */
    public function updateFromApiResponse(ApiProvider $provider, array $apiResponse): ?float
    {
        $balance = $this->extractBalance($apiResponse);

        if ($balance === null) {
            Log::info("LiveBalance: no balance key in response for {$provider->slug}", ['response_keys' => array_keys($apiResponse)]);
            return null;
        }

        return $this->storeBalance($provider, $balance, $apiResponse);
    }

    /**
     * Store balance to DB and cache.
     */
    public function storeBalance(ApiProvider $provider, float $balance, ?array $rawResponse = null): float
    {
        try {
            // Update DB columns if they exist (migration may not have run yet on prod)
            if (\Illuminate\Support\Facades\Schema::hasColumn('api_providers', 'wallet_balance')) {
                $provider->update([
                    'wallet_balance' => round($balance, 2),
                    'wallet_balance_updated_at' => now(),
                    'last_api_response' => $rawResponse ? array_slice($rawResponse, 0, 20) : null, // limit size
                ]);
            } else {
                // Fallback: store in meta if migration not yet run
                $meta = $provider->meta ?? [];
                $meta['wallet_balance'] = round($balance, 2);
                $meta['wallet_balance_updated_at'] = now()->toIso8601String();
                $provider->update(['meta' => $meta]);
            }

            // Cache for 10 minutes (live)
            Cache::put(self::CACHE_PREFIX . $provider->id, $balance, now()->addMinutes(10));
            Cache::put('provider_balance_' . $provider->id, $balance, now()->addMinutes(10)); // legacy key compat

            Log::info("LiveBalance updated for {$provider->slug}: ₦{$balance}");

            return $balance;
        } catch (Throwable $e) {
            Log::error("LiveBalance store failed for {$provider->slug}: {$e->getMessage()}");
            return $balance;
        }
    }

    /**
     * Fetch balance from remote provider endpoint (for manual refresh button).
     * Probes known endpoints per driver.
     *
     * @return array{ok: bool, balance: ?float, message: string, raw: ?array}
     */
    public function fetchRemoteBalance(ApiProvider $provider): array
    {
        try {
            $raw = null;

            if ($provider->isTokenVtuDriver()) {
                // Try multiple user endpoints — different providers use /api/user/ vs /user/ and trailing slash matters
                $endpoints = ['/user/', '/api/user/', '/user', '/api/user', '/api/v1/user/', '/me/', '/api/me/'];
                $lastStatus = null;
                $lastRaw = null;
                foreach ($endpoints as $ep) {
                    try {
                        $res = Http::baseUrl(rtrim($provider->base_url, '/'))
                            ->timeout(12)
                            ->withHeaders(['Authorization' => 'Token ' . $provider->api_key, 'Accept' => 'application/json'])
                            ->get($ep);
                        $lastStatus = $res->status();
                        if ($res->successful()) {
                            $raw = (array) $res->json();
                            $lastRaw = $raw;
                            $bal = $this->extractBalance($raw);
                            if ($bal !== null) {
                                $this->storeBalance($provider, $bal, $raw);
                                return ['ok' => true, 'balance' => $bal, 'message' => "Balance ₦" . number_format($bal, 2) . " via {$ep}", 'raw' => $raw];
                            }
                            // Got 200 but no balance key — keep trying other endpoints before failing
                            Log::info("LiveBalance probe {$ep} for {$provider->slug} returned no balance, keys: " . implode(', ', array_keys($raw)));
                            continue;
                        }
                    } catch (Throwable $e) {
                        Log::info("LiveBalance probe {$ep} failed for {$provider->slug}: {$e->getMessage()}");
                        continue;
                    }
                }
                // All endpoints tried, none returned balance
                $msg = $lastRaw
                    ? 'Provider did not return balance in /user/ response. Top keys: ' . implode(', ', array_keys($lastRaw)) . ' | Sample: ' . substr(json_encode($lastRaw), 0, 300)
                    : "HTTP {$lastStatus} from /user/ endpoints — check token/base URL. Tried: " . implode(', ', $endpoints);
                return ['ok' => false, 'balance' => null, 'message' => $msg, 'raw' => $lastRaw];
            }

            if ($provider->driver === ApiProvider::DRIVER_BILALDASUB) {
                // Bilaldasub: try /api/user/ and /api/balance (undocumented)
                $endpoints = ['/api/user/', '/api/balance', '/user/', '/balance'];
                foreach ($endpoints as $ep) {
                    try {
                        $res = Http::baseUrl(rtrim($provider->base_url, '/'))
                            ->timeout(10)
                            ->withHeaders(['Authorization' => 'Token ' . $provider->api_key, 'Accept' => 'application/json'])
                            ->get($ep);
                        if ($res->successful()) {
                            $raw = (array) $res->json();
                            $bal = $this->extractBalance($raw);
                            if ($bal !== null) {
                                $this->storeBalance($provider, $bal, $raw);
                                return ['ok' => true, 'balance' => $bal, 'message' => "Balance ₦" . number_format($bal, 2) . " via {$ep}", 'raw' => $raw];
                            }
                        }
                    } catch (Throwable $e) {
                        continue;
                    }
                }
                return ['ok' => false, 'balance' => null, 'message' => 'Bilaldasub balance endpoint not found - will capture from purchase response after next sale', 'raw' => null];
            }

            if ($provider->driver === ApiProvider::DRIVER_AFRISUB) {
                // ✅ VERIFIED: Afrisub balance endpoint (user provided curl)
                // GET https://afrisub.com.ng/api/user/  Header: Authorization: Token {api_key}
                // This is the OFFICIAL endpoint — previous POST /api/balance was wrong per their docs.
                $endpoints = ['/api/user/', '/api/user', '/user/', '/user', '/api/v1/user/'];
                $lastStatus = null;
                $lastRaw = null;
                foreach ($endpoints as $ep) {
                    try {
                        $res = Http::baseUrl(rtrim($provider->base_url, '/'))
                            ->timeout(12)
                            ->withHeaders([
                                'Authorization' => 'Token ' . $provider->api_key,
                                'Content-Type' => 'application/json',
                                'Accept' => 'application/json',
                            ])
                            ->get($ep);
                        $lastStatus = $res->status();
                        if ($res->successful()) {
                            $raw = (array) $res->json();
                            $lastRaw = $raw;
                            $bal = $this->extractBalance($raw);
                            if ($bal !== null) {
                                $this->storeBalance($provider, $bal, $raw);
                                return ['ok' => true, 'balance' => $bal, 'message' => "Balance ₦" . number_format($bal, 2) . " via {$ep} (Afrisub)", 'raw' => $raw];
                            }
                            Log::info("Afrisub probe {$ep} for {$provider->slug} returned no balance, keys: " . implode(', ', array_keys($raw)));
                        } else {
                            Log::info("Afrisub probe {$ep} for {$provider->slug} HTTP {$res->status()} body: " . substr($res->body(), 0, 300));
                        }
                    } catch (Throwable $e) {
                        Log::info("Afrisub probe {$ep} failed for {$provider->slug}: {$e->getMessage()}");
                        continue;
                    }
                }
                // Fallback: try legacy POST /api/balance with apikey body (old docs) just in case
                try {
                    $res = Http::baseUrl(rtrim($provider->base_url, '/'))
                        ->timeout(10)
                        ->acceptJson()
                        ->post('/api/balance', ['apikey' => $provider->api_key]);
                    if ($res->successful()) {
                        $raw = (array) $res->json();
                        $bal = $this->extractBalance($raw);
                        if ($bal !== null) {
                            $this->storeBalance($provider, $bal, $raw);
                            return ['ok' => true, 'balance' => $bal, 'message' => "Balance ₦" . number_format($bal, 2) . " via POST /api/balance (legacy)", 'raw' => $raw];
                        }
                    }
                } catch (Throwable $e) {
                    // ignore
                }

                $msg = $lastRaw
                    ? 'Afrisub /api/user/ returned no balance. Keys: ' . implode(', ', array_keys($lastRaw)) . ' Sample: ' . substr(json_encode($lastRaw), 0, 400)
                    : "Afrisub balance check failed HTTP {$lastStatus} — check API key / base URL. Tried: " . implode(', ', $endpoints);
                return ['ok' => false, 'balance' => null, 'message' => $msg, 'raw' => $lastRaw];
            }

            // Generic
            $endpoints = ['/balance', '/user', '/api/balance', '/api/user'];
            foreach ($endpoints as $ep) {
                try {
                    $res = Http::baseUrl(rtrim($provider->base_url, '/'))
                        ->timeout(10)
                        ->withHeaders([
                            'Authorization' => 'Bearer ' . $provider->api_key,
                            'X-Secret-Key' => $provider->secret_key,
                            'Accept' => 'application/json'
                        ])
                        ->get($ep);
                    if ($res->successful()) {
                        $raw = (array) $res->json();
                        $bal = $this->extractBalance($raw);
                        if ($bal !== null) {
                            $this->storeBalance($provider, $bal, $raw);
                            return ['ok' => true, 'balance' => $bal, 'message' => "Balance ₦" . number_format($bal, 2) . " via {$ep}", 'raw' => $raw];
                        }
                    }
                } catch (Throwable $e) {
                    continue;
                }
            }

            return ['ok' => false, 'balance' => null, 'message' => 'No balance endpoint responded with balance', 'raw' => null];
        } catch (Throwable $e) {
            Log::error("fetchRemoteBalance failed {$provider->slug}: {$e->getMessage()}");
            return ['ok' => false, 'balance' => null, 'message' => 'Error: ' . $e->getMessage(), 'raw' => null];
        }
    }

    /**
     * Get live balance for admin page - from cache, DB, or meta fallback.
     */
    public function getLiveBalance(ApiProvider $provider): ?float
    {
        // 1. Cache
        $cached = Cache::get(self::CACHE_PREFIX . $provider->id);
        if ($cached !== null) return (float) $cached;

        $legacy = Cache::get('provider_balance_' . $provider->id);
        if ($legacy !== null) return (float) $legacy;

        // 2. DB column
        if (isset($provider->wallet_balance) && $provider->wallet_balance !== null) {
            return (float) $provider->wallet_balance;
        }

        // 3. Meta fallback
        $metaBal = $provider->meta['wallet_balance'] ?? null;
        if ($metaBal !== null && is_numeric($metaBal)) {
            return (float) $metaBal;
        }

        return null;
    }

    /**
     * Get all live balances keyed by provider id (for admin index)
     *
     * @param \Illuminate\Support\Collection<int, ApiProvider> $providers
     * @return array<int, ?float>
     */
    public function getAllLiveBalances($providers): array
    {
        $out = [];
        foreach ($providers as $p) {
            $out[$p->id] = $this->getLiveBalance($p);
        }
        return $out;
    }

    /**
     * Legacy compat: old code calls getProviderBalance()
     */
    public function getProviderBalance(ApiProvider $provider): ?float
    {
        $live = $this->getLiveBalance($provider);
        if ($live !== null) return $live;

        $result = $this->fetchRemoteBalance($provider);
        return $result['balance'];
    }
}
