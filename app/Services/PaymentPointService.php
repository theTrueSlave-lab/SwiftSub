<?php

namespace App\Services;

use App\Models\PaymentGateway;
use App\Models\User;
use App\Models\VirtualAccount;
use App\Support\Money;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * PaymentPoint — SwiftSub's PRIMARY payment gateway.
 *
 * Credential resolution order (per call, admin-editable in the admin panel):
 *   1. Active `payment_gateways` row (slug = paymentpoint) — when it carries
 *      live keys and is not in sandbox mode, REAL API calls are made.
 *   2. Fallback to .env configuration (PAYMENTPOINT_*).
 *   3. No credentials anywhere → deterministic sandbox simulation, so the
 *      full deposit → webhook → ledger pipeline works out of the box.
 */
class PaymentPointService
{
    private ?PaymentGateway $cachedGateway = null;
    private bool $gatewayResolved = false;

    /* ── Credential resolution ─────────────────────────────────── */

    public function gateway(): ?PaymentGateway
    {
        if (! $this->gatewayResolved) {
            $this->cachedGateway = PaymentGateway::query()
                ->where('slug', 'paymentpoint')
                ->where('is_active', true)
                ->first();
            $this->gatewayResolved = true;
        }

        return $this->cachedGateway;
    }

    /** @return array{base_url: string, api_key: string, secret_key: string, business_id: string, bank_codes: array<int, string>} */
    private function credentials(): array
    {
        $g = $this->gateway();

        return [
            'base_url'    => rtrim((string) ($g?->base_url ?: config('paymentpoint.base_url')), '/'),
            'api_key'     => (string) ($g?->api_key ?: config('paymentpoint.api_key')),
            'secret_key'  => (string) ($g?->secret_key ?: config('paymentpoint.secret_key')),
            'business_id' => (string) ($g?->business_id ?: config('paymentpoint.business_id')),
            'bank_codes'  => array_values(array_filter(explode(',', (string) ($g?->bank_codes ?: implode(',', (array) config('paymentpoint.bank_codes')))))),
        ];
    }

    public function isSandbox(): bool
    {
        if ($g = $this->gateway()) {
            return ! $g->isLive();
        }

        // env fallback: sandbox unless a real key is configured
        return ! config('paymentpoint.api_key');
    }

    public function modeLabel(): string
    {
        return $this->isSandbox() ? 'sandbox' : 'live';
    }

    /* ── Dedicated Virtual Accounts ────────────────────────────── */

    public function ensureVirtualAccount(User $user): VirtualAccount
    {
        return $this->createVirtualAccount($user);
    }

    /**
     * Create/refresh a dedicated virtual account via PaymentPoint.
     *
     * LIVE:   POST {base_url}/api/v1/createVirtualAccount
     *         Headers: Authorization: Bearer {secret_key}, api-key: {api_key}
     *         Body: email, name, phoneNumber, bankCode[], businessId
     * SANDBOX: deterministic simulated account.
     */
    public function createVirtualAccount(User $user): VirtualAccount
    {
        $creds = $this->credentials();
        $primaryBankCodes = $creds['bank_codes'];

        if ($this->isSandbox()) {
            $response = $this->simulateVirtualAccount($user);
            $payload = [];
        } else {
            $payload = [
                'email'       => $user->email,
                'name'        => $user->name,
                'phoneNumber' => $user->phone,
                'bankCode'    => $primaryBankCodes,
                'businessId'  => $creds['business_id'],
            ];

            // PalmPay / PaymentPoint now requires BVN/NIN KYC for new accounts (CBN regulation)
            // Include if user has verified BVN/NIN from KYC
            try {
                $freshUser = $user->fresh() ?? $user;
                if (!empty($freshUser->bvn)) {
                    $payload['bvn'] = $freshUser->bvn;
                }
                if (!empty($freshUser->nin)) {
                    $payload['nin'] = $freshUser->nin;
                }
                // Also check latest KYC verification for BVN/NIN if user model doesn't have it yet
                if (empty($payload['bvn']) && empty($payload['nin'])) {
                    $latestKyc = \App\Models\KycVerification::where('user_id', $user->id)->latest()->first()
                        ?? \App\Models\KycRequest::where('user_id', $user->id)->where('status','approved')->latest()->first();
                    // We don't have number stored in old records, but new flow will have it on user
                }
            } catch (\Throwable $e) {
                // Don't block account creation if KYC fetch fails
            }

            $response = null;
            $lastException = null;

            // Bank code fallback chain: try configured codes, then each individually, then empty (let PP assign default)
            $bankCodeAttempts = [
                $primaryBankCodes,
                ['20946'],
                ['20897'],
                ['20946', '20897'],
                ['035'],
                ['232'],
                ['101'],
                [], // No bankCode = let PaymentPoint assign default
            ];
            // Deduplicate attempts
            $seen = [];
            $uniqueAttempts = [];
            foreach ($bankCodeAttempts as $attempt) {
                $key = json_encode($attempt);
                if (!isset($seen[$key])) {
                    $seen[$key] = true;
                    $uniqueAttempts[] = $attempt;
                }
            }

            foreach ($uniqueAttempts as $bankCodes) {
                $payload['bankCode'] = $bankCodes;
                try {
                    $httpResponse = $this->client($creds['base_url'])
                        ->withToken($creds['secret_key'])
                        ->withHeader('api-key', $creds['api_key'])
                        ->post('/api/v1/createVirtualAccount', $payload);

                    $response = $httpResponse->json();

                    if (!$httpResponse->successful()) {
                        \Illuminate\Support\Facades\Log::warning('PaymentPoint createVirtualAccount non-2xx', [
                            'status' => $httpResponse->status(),
                            'body' => $response,
                            'payload' => $payload,
                        ]);

                        $bodyStr = json_encode($response);
                        if (stripos($bodyStr, 'already exists') !== false || stripos($bodyStr, 'customer exists') !== false || $httpResponse->status() === 409) {
                            $existing = $this->tryFetchExistingAccount($user, $creds);
                            if ($existing) {
                                $response = ['bankAccounts' => [$existing]];
                                break;
                            }
                            $acct = $this->extractAccount($response);
                            if ($acct) {
                                $response = ['bankAccounts' => [$acct]];
                                break;
                            }
                            throw new RuntimeException('PaymentPoint: customer exists but no account found: '.json_encode($response));
                        }

                        // If error is about bank code, try next bank code
                        if (stripos($bodyStr, 'bank code') !== false || stripos($bodyStr, 'Failed to create reserved account') !== false) {
                            \Illuminate\Support\Facades\Log::info('PaymentPoint bankCode '.json_encode($bankCodes).' failed, trying next', ['response' => $response]);
                            $lastException = new RuntimeException('Bank code failed: '.json_encode($response));
                            continue;
                        }

                        $httpResponse->throw();
                    }

                    // Check if response has errors but status success (your current case)
                    if (isset($response['errors']) && !empty($response['errors'])) {
                        $bodyStr = json_encode($response);
                        if (stripos($bodyStr, 'bank code') !== false || stripos($bodyStr, 'Failed to create reserved account') !== false) {
                            \Illuminate\Support\Facades\Log::info('PaymentPoint bankCode '.json_encode($bankCodes).' returned errors, trying next', ['response' => $response]);
                            $lastException = new RuntimeException('Bank code error: '.json_encode($response));
                            continue;
                        }
                    }

                    // Check if we actually got account
                    $acct = $this->extractAccount($response);
                    if ($acct) {
                        break; // Success
                    }

                    // No account in response, try next bank code
                    if (!empty($bankCodes)) {
                        \Illuminate\Support\Facades\Log::info('PaymentPoint no account with bankCode '.json_encode($bankCodes).', trying next', ['response' => $response]);
                        $lastException = new RuntimeException('No account with bankCode '.json_encode($bankCodes).': '.json_encode($response));
                        continue;
                    }

                    // Last attempt with empty bankCodes also failed
                    $response = $response; // keep last response
                    break;

                } catch (\Illuminate\Http\Client\RequestException $e) {
                    $resp = $e->response ? $e->response->json() : null;
                    \Illuminate\Support\Facades\Log::error('PaymentPoint createVirtualAccount failed', [
                        'error' => $e->getMessage(),
                        'response' => $resp,
                        'payload' => $payload,
                    ]);

                    $bodyStr = json_encode($resp ?? []);
                    if (stripos($bodyStr, 'already exists') !== false || stripos($bodyStr, 'exists') !== false) {
                        $existing = $this->tryFetchExistingAccount($user, $creds);
                        if ($existing) {
                            $response = ['bankAccounts' => [$existing]];
                            break;
                        }
                        $acct = $this->extractAccount($resp ?? []);
                        if ($acct) {
                            $response = ['bankAccounts' => [$acct]];
                            break;
                        }
                    }

                    if (stripos($bodyStr, 'bank code') !== false || stripos($bodyStr, 'Failed to create') !== false) {
                        \Illuminate\Support\Facades\Log::info('PaymentPoint bankCode '.json_encode($bankCodes).' exception, trying next');
                        $lastException = $e;
                        continue;
                    }

                    throw $e;
                }
            }

            if ($response === null && $lastException) {
                throw $lastException;
            }
        }

        $account = $this->extractAccount($response ?? [])
            ?? throw new RuntimeException('PaymentPoint: virtual account missing in response: '.json_encode($response).' | payload: '.json_encode($payload ?? []));

        return VirtualAccount::updateOrCreate(
            [
                'provider'       => 'paymentpoint',
                'account_number' => (string) $account['accountNumber'],
            ],
            [
                'user_id'      => $user->id,
                'account_name' => (string) ($account['accountName'] ?? $user->name),
                'bank_name'    => (string) ($account['bankName'] ?? 'Wema Bank'),
                'bank_code'    => (string) ($account['bankCode'] ?? ''),
                'raw_response' => $response,
            ],
        );
    }

    /**
     * Provision DVAs for every user that doesn't have one yet.
     * Called from the admin panel after gateway keys are configured.
     *
     * @return array{created: int, failed: int, errors: string[]}
     */
    public function provisionMissingVirtualAccounts(int $limit = 200): array
    {
        $result = ['created' => 0, 'failed' => 0, 'errors' => []];

        $users = User::whereDoesntHave('virtualAccounts', fn ($q) => $q->where('provider', 'paymentpoint'))
            ->limit($limit)
            ->get();

        foreach ($users as $user) {
            try {
                $this->createVirtualAccount($user);
                $result['created']++;
                \Illuminate\Support\Facades\Log::info("PP VA provisioned for {$user->email}");
            } catch (Throwable $e) {
                $result['failed']++;
                $result['errors'][] = "{$user->email}: ".$e->getMessage();
                \Illuminate\Support\Facades\Log::warning("PP VA provision failed for {$user->email}: ".$e->getMessage(), ['trace' => $e->getTraceAsString()]);
            }
        }

        return $result;
    }

    /** @return array<string, mixed>|null */
    private function extractAccount(array $response): ?array
    {
        // Try all known container locations
        $possibleContainers = [
            $response['bankAccounts'] ?? null,
            $response['data']['bankAccounts'] ?? null,
            $response['response']['bankAccounts'] ?? null,
            $response['data']['billingAccounts'] ?? null,
            $response['data']['accounts'] ?? null,
            $response['accounts'] ?? null,
            $response['data']['bank_accounts'] ?? null,
            $response['customer']['bankAccounts'] ?? null,
            $response['data']['customer']['bankAccounts'] ?? null,
        ];

        foreach ($possibleContainers as $container) {
            if (is_array($container) && !empty($container)) {
                $a = $container[0];
                if (is_array($a)) {
                    $acct = $a['accountNumber'] ?? $a['account_number'] ?? $a['accountNo'] ?? null;
                    if ($acct) {
                        return [
                            'accountNumber' => $acct,
                            'accountName'   => $a['accountName'] ?? $a['account_name'] ?? $a['accountName'] ?? null,
                            'bankName'      => $a['bankName'] ?? $a['bank_name'] ?? $a['bankName'] ?? null,
                            'bankCode'      => $a['bankCode'] ?? $a['bank_code'] ?? $a['bankCode'] ?? '',
                        ];
                    }
                }
            }
        }

        // Direct account fields (some versions return single account, not array)
        $direct = $response['accountNumber'] ?? $response['account_number'] ?? $response['data']['accountNumber'] ?? $response['data']['account_number'] ?? null;
        if ($direct) {
            return [
                'accountNumber' => $direct,
                'accountName'   => $response['accountName'] ?? $response['account_name'] ?? $response['data']['accountName'] ?? $response['data']['account_name'] ?? null,
                'bankName'      => $response['bankName'] ?? $response['bank_name'] ?? $response['data']['bankName'] ?? $response['data']['bank_name'] ?? null,
                'bankCode'      => $response['bankCode'] ?? $response['bank_code'] ?? $response['data']['bankCode'] ?? $response['data']['bank_code'] ?? '',
            ];
        }

        // Customer object with accounts
        $custAccounts = $response['customer']['bankAccounts'] ?? $response['data']['customer']['bankAccounts'] ?? null;
        if (is_array($custAccounts) && !empty($custAccounts)) {
            $a = $custAccounts[0];
            return [
                'accountNumber' => $a['accountNumber'] ?? $a['account_number'] ?? null,
                'accountName'   => $a['accountName'] ?? $a['account_name'] ?? null,
                'bankName'      => $a['bankName'] ?? $a['bank_name'] ?? null,
                'bankCode'      => $a['bankCode'] ?? $a['bank_code'] ?? '',
            ];
        }

        return null;
    }

    /**
     * Try to fetch existing virtual accounts for a customer (when create says already exists)
     */
    private function tryFetchExistingAccount(User $user, array $creds): ?array
    {
        try {
            // Some PaymentPoint versions have endpoint to get customer by email
            $endpoints = [
                '/api/v1/customer/'.$user->email,
                '/api/v1/customers?email='.$user->email,
                '/api/v1/getVirtualAccounts?email='.$user->email,
                '/api/v1/virtualAccounts?email='.$user->email,
            ];

            foreach ($endpoints as $ep) {
                try {
                    $res = $this->client($creds['base_url'])
                        ->withToken($creds['secret_key'])
                        ->withHeader('api-key', $creds['api_key'])
                        ->get($ep)
                        ->json();
                    if (is_array($res)) {
                        $acct = $this->extractAccount($res);
                        if ($acct) return $acct;
                    }
                } catch (\Throwable $e) {
                    continue;
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('PaymentPoint fetch existing failed: '.$e->getMessage());
        }
        return null;
    }

    /* ── Card checkout ─────────────────────────────────────────── */

    public function initializeCardDeposit(User $user, float $amount): array
    {
        $reference = 'PP-CARD-'.strtoupper(Str::random(12));

        $deposit = \App\Models\PendingDeposit::create([
            'user_id'         => $user->id,
            'reference'       => $reference,
            'gateway_slug'    => 'paymentpoint',
            'expected_amount' => Money::fromKobo(Money::toKobo($amount)),
            'status'          => \App\Models\PendingDeposit::STATUS_PENDING,
            'expires_at'      => now()->addMinutes(30),
        ]);

        if ($this->isSandbox()) {
            return [route('wallet.fund.card.sandbox', ['reference' => $reference]), $deposit];
        }

        $creds = $this->credentials();

        $response = $this->client($creds['base_url'])
            ->withToken($creds['secret_key'])
            ->withHeader('api-key', $creds['api_key'])
            ->post('/api/v1/checkout/initiate', [
                'reference' => $reference,
                'amount'    => $amount,
                'email'     => $user->email,
                'currency'  => 'NGN',
            ])
            ->throw()
            ->json();

        return [(string) ($response['checkoutUrl'] ?? $response['data']['checkoutUrl'] ?? ''), $deposit];
    }

    /* ── Webhook signature ─────────────────────────────────────── */

    /**
     * Values that look like secrets but are the shipped placeholders /
     * common copy-paste defaults. They must never verify a webhook.
     */
    private const PLACEHOLDER_WEBHOOK_SECRETS = [
        'generate-32-plus-random-bytes',
        'changeme',
        'change-me',
        'your-webhook-secret',
        'webhook-secret',
        'placeholder',
        'secret',
        'test',
    ];

    /**
     * PaymentPoint sends header `PaymentPoint-Signature: <hmac>` where hmac is
     * HMAC of the raw body. We accept SHA256 and SHA512, but ONLY against the
     * DEDICATED webhook secret (gateway row `webhook_secret` or
     * PAYMENTPOINT_WEBHOOK_SECRET). The live API `secret_key`/`api_key` must
     * never double as the webhook HMAC key: a leaked API credential would
     * otherwise allow forged deposit webhooks. Empty/placeholder/URL-like
     * secret values are rejected outright.
     */
    public function verifyWebhookSignature(string $rawBody, ?string $signatureHeader): bool
    {
        if (! $signatureHeader) {
            return false;
        }

        $provided = preg_match('/v1=([0-9a-f]+)/i', $signatureHeader, $m)
            ? $m[1]
            : trim($signatureHeader);
        $provided = strtolower($provided);

        $candidates = array_values(array_filter([
            $this->gateway()?->webhook_secret,
            config('paymentpoint.webhook_secret'),
        ], fn ($s) => $this->isUsableWebhookSecret($s)));

        if ($candidates === []) {
            return false;
        }

        foreach ($candidates as $secret) {
            $secret = (string) $secret;
            foreach (['sha256', 'sha512'] as $algo) {
                $expected = hash_hmac($algo, $rawBody, $secret);
                if (hash_equals($expected, $provided)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function isUsableWebhookSecret(mixed $secret): bool
    {
        if ($secret === null) {
            return false;
        }

        $secret = trim((string) $secret);

        if ($secret === '' || str_starts_with($secret, 'http')) {
            return false;
        }

        return ! in_array(strtolower($secret), self::PLACEHOLDER_WEBHOOK_SECRETS, true);
    }

    /* ── Admin: connection test ────────────────────────────────── */

    /** @return array{ok: bool, message: string} */
    public function testConnection(): array
    {
        if ($this->isSandbox()) {
            return ['ok' => true, 'message' => 'Sandbox mode — simulated accounts (add API + secret keys and disable sandbox to go live).'];
        }

        try {
            $creds = $this->credentials();
            $res = $this->client($creds['base_url'])
                ->withToken($creds['secret_key'])
                ->withHeader('api-key', $creds['api_key'])
                ->get('/api/v1/balance');

            if ($res->successful()) {
                return ['ok' => true, 'message' => 'Live credentials accepted by PaymentPoint ('.$res->status().').'];
            }

            return ['ok' => false, 'message' => 'PaymentPoint responded HTTP '.$res->status().' — check the API keys.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Connection failed: '.$e->getMessage()];
        }
    }

    /* ── HTTP ──────────────────────────────────────────────────── */

    private function client(string $baseUrl): PendingRequest
    {
        $baseUrl = rtrim(trim($baseUrl), '/');

        // Never send API credentials over cleartext or follow redirects.
        if (! str_starts_with(strtolower($baseUrl), 'https://')) {
            throw new RuntimeException('PaymentPoint base URL must be HTTPS.');
        }

        return Http::baseUrl($baseUrl)
            ->timeout((int) config('paymentpoint.timeouts.request', 20))
            ->connectTimeout((int) config('paymentpoint.timeouts.connect', 5))
            ->withoutRedirecting()
            ->acceptJson();
    }

    /* ── Sandbox simulation ────────────────────────────────────── */

    /** @return array<string, mixed> */
    private function simulateVirtualAccount(User $user): array
    {
        $banks = [
            ['bankName' => 'Wema Bank',     'bankCode' => '035'],
            ['bankName' => 'Sterling Bank', 'bankCode' => '232'],
            ['bankName' => 'Providus Bank', 'bankCode' => '101'],
        ];

        $accountNumber = str_pad((string) (1000000000 + $user->id * 73811 % 8999999999), 10, '0', STR_PAD_LEFT);
        $bank = $banks[$user->id % count($banks)];

        return [
            'status'       => true,
            'mode'         => 'sandbox',
            'bankAccounts' => [[
                'accountNumber' => $accountNumber,
                'accountName'   => 'SWIFTSUB/'.strtoupper(Str::slug($user->name, '')),
                'bankName'      => $bank['bankName'],
                'bankCode'      => $bank['bankCode'],
            ]],
        ];
    }
}
