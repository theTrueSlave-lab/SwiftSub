<?php

namespace App\Services;

use App\Models\PendingDeposit;
use App\Models\User;
use App\Models\VirtualAccount;
use App\Support\Money;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Monnify payment gateway driver — mirrors PaymentPointService's structure:
 * credential resolution (DB payment_gateways row → .env-free defaults →
 * sandbox simulation), encrypted keys at rest, HMAC-verified webhook.
 *
 * Wire contract (per Monnify's documented API):
 *   Auth       : POST /api/v1/auth/login, Authorization: Basic base64(apiKey:secretKey)
 *                → responseBody.accessToken (Bearer, ~1h; cached, not re-fetched)
 *   DVA        : POST /api/v2/bank-transfer/reserved-accounts (Bearer)
 *                {accountReference, accountName, currencyCode:"NGN",
 *                 contractCode (= business_id column), customerEmail,
 *                 getAllAvailableBanks | preferredBanks (= bank_codes column)}
 *   Checkout   : POST /api/v1/merchant/transactions/init-transaction (Bearer)
 *                → responseBody.checkoutUrl (same redirect pattern as PaymentPoint)
 *   Webhook    : POST /webhook/monnify — header `monnify-signature` =
 *                HMAC-SHA512(raw body, secret_key). eventType
 *                SUCCESSFUL_TRANSACTION = deposit credit; other types logged
 *                and ignored (SUCCESSFUL_DISBURSEMENT, SETTLEMENT, …).
 *
 * Sandbox mode (row sandbox or keys missing): deterministic simulated
 * reserved accounts + the shared sandbox-checkout confirmation screen, so
 * deposit → webhook → ledger works locally without real credentials.
 */
class MonnifyService
{
    private ?\App\Models\PaymentGateway $cachedGateway = null;
    private bool $gatewayResolved = false;

    /* ── credential resolution (PaymentPointService pattern) ─────────── */

    public function gateway(): ?\App\Models\PaymentGateway
    {
        if (! $this->gatewayResolved) {
            $this->cachedGateway = \App\Models\PaymentGateway::query()
                ->where('slug', 'monnify')
                ->where('is_active', true)
                ->first();
            $this->gatewayResolved = true;
        }

        return $this->cachedGateway;
    }

    /** Binds a specific row (used by the admin Test button + webhook). */
    public function forGateway(?\App\Models\PaymentGateway $gateway): static
    {
        $this->cachedGateway = $gateway;
        $this->gatewayResolved = true;

        return $this;
    }

    /** @return array{base_url: string, api_key: string, secret_key: string, contract_code: string, banks: array<int, string>} */
    private function credentials(): array
    {
        $g = $this->gateway();

        return [
            'base_url'     => rtrim((string) ($g?->base_url ?: 'https://sandbox.monnify.com'), '/'),
            'api_key'      => (string) ($g?->api_key ?? ''),
            'secret_key'   => (string) ($g?->secret_key ?? ''),
            'contract_code'=> (string) ($g?->business_id ?? ''),
            'banks'        => array_values(array_filter(explode(',', (string) ($g?->bank_codes ?? '')))),
        ];
    }

    public function isSandbox(): bool
    {
        $g = $this->gateway();

        return ! $g || $g->is_sandbox || $g->api_key === '' || $g->secret_key === '' || $g->business_id === '';
    }

    /* ── access token (cached, never re-login per call) ──────────────── */

    protected function accessToken(): string
    {
        $creds = $this->credentials();
        $cacheKey = 'monnify.token.'.sha1($creds['api_key'].'|'.$creds['secret_key']);

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($creds): string {
            $response = $this->client($creds['base_url'])
                ->withBasicAuth($creds['api_key'], $creds['secret_key'])
                ->post('/api/v1/auth/login')
                ->throw()
                ->json();

            $token = $response['responseBody']['accessToken'] ?? null
                ?? throw new RuntimeException('Monnify auth failed: no accessToken.');

            return (string) $token;
        });
    }

    /* ── reserved accounts (DVA equivalent) ──────────────────────────── */

    public function ensureVirtualAccount(User $user): VirtualAccount
    {
        return $this->createVirtualAccount($user);
    }

    public function createVirtualAccount(User $user): VirtualAccount
    {
        if ($this->isSandbox()) {
            $response = $this->simulateReservedAccount($user);
        } else {
            $creds = $this->credentials();
            $body = [
                'accountReference' => $this->accountReference($user),
                'accountName'      => 'SWIFTSUB '.strtoupper($user->name),
                'currencyCode'     => 'NGN',
                'contractCode'     => $creds['contract_code'],
                'customerEmail'    => $user->email,
            ];
            if ($creds['banks'] !== []) {
                $body['getAllAvailableBanks'] = false;
                $body['preferredBanks'] = $creds['banks'];
            } else {
                $body['getAllAvailableBanks'] = true;
            }

            $response = $this->authedClient($creds['base_url'])
                ->post('/api/v2/bank-transfer/reserved-accounts', $body)
                ->throw()
                ->json();

            $response = (array) ($response['responseBody'] ?? []);
        }

        $account = $response['accounts'][0]
            ?? $response['reservedAccounts'][0]
            ?? (isset($response['accountNumber']) ? $response : null)
            ?? throw new RuntimeException('Monnify: reserved account missing in response: '.json_encode($response));

        return VirtualAccount::updateOrCreate(
            [
                'provider'       => 'monnify',
                'account_number' => (string) $account['accountNumber'],
            ],
            [
                'user_id'      => $user->id,
                'account_name' => (string) ($account['accountName'] ?? $user->name),
                'bank_name'    => (string) ($account['bankName'] ?? 'Monnify Bank'),
                'bank_code'    => (string) ($account['bankCode'] ?? ''),
                'raw_response' => $response,
            ],
        );
    }

    /** Deterministic per-user account reference (stable across retries). */
    private function accountReference(User $user): string
    {
        return 'swiftsub-user-'.$user->id;
    }

    /** Provision DVAs for users missing a Monnify reserved account. */
    public function provisionMissingVirtualAccounts(int $limit = 200): array
    {
        $result = ['created' => 0, 'failed' => 0, 'errors' => []];

        $users = User::whereDoesntHave('virtualAccounts', fn ($q) => $q->where('provider', 'monnify'))
            ->limit($limit)->get();

        foreach ($users as $user) {
            try {
                $this->createVirtualAccount($user);
                $result['created']++;
            } catch (Throwable $e) {
                $result['failed']++;
                $result['errors'][] = "{$user->email}: ".$e->getMessage();
            }
        }

        return $result;
    }

    /* ── card / checkout deposits ────────────────────────────────────── */

    /** @return array{0: string, 1: PendingDeposit} [checkoutUrl, deposit] */
    public function initializeCardDeposit(User $user, float $amount): array
    {
        $reference = 'MON-CARD-'.strtoupper(Str::random(12));

        $deposit = PendingDeposit::create([
            'user_id'         => $user->id,
            'reference'       => $reference,
            'gateway_slug'    => 'monnify',
            'expected_amount' => Money::fromKobo(Money::toKobo($amount)),
            'status'          => PendingDeposit::STATUS_PENDING,
            'expires_at'      => now()->addMinutes(30),
        ]);

        if ($this->isSandbox()) {
            return [route('wallet.fund.card.sandbox', ['reference' => $reference]), $deposit];
        }

        $creds = $this->credentials();
        $response = $this->authedClient($creds['base_url'])
            ->post('/api/v1/merchant/transactions/init-transaction', [
                'amount'            => $amount,
                'customerName'      => $user->name,
                'customerEmail'     => $user->email,
                'paymentReference'  => $reference,
                'paymentDescription'=> 'SwiftSub wallet funding',
                'currencyCode'      => 'NGN',
                'contractCode'      => $creds['contract_code'],
                'redirectUrl'       => route('dashboard'),
            ])
            ->throw()
            ->json();

        $url = (string) ($response['responseBody']['checkoutUrl']
            ?? $response['checkoutUrl']
            ?? '');

        return [$url, $deposit];
    }

    /* ── webhook ─────────────────────────────────────────────────────── */

    /**
     * `monnify-signature` header = HMAC-SHA512 of the RAW body, keyed with
     * the gateway row's secret_key. hash_equals() — never loose comparison.
     */
    public function verifyWebhookSignature(string $rawBody, ?string $signatureHeader): bool
    {
        $secret = (string) ($this->gateway()?->secret_key ?? '');

        if (! $signatureHeader || $secret === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha512', $rawBody, $secret), strtolower(trim($signatureHeader)));
    }

    /* ── disbursements (vendor auto-funding) ────────────────────────── */

    /**
     * Get wallet balance - used to check if we can fund vendors
     * @return array{availableBalance: float, ledgerBalance: float, accountNumber: string}|null
     */
    public function getWalletBalance(?string $walletAccountNumber = null): ?array
    {
        if ($this->isSandbox()) {
            return ['availableBalance' => 999999.00, 'ledgerBalance' => 999999.00, 'accountNumber' => '0000000000'];
        }

        try {
            $creds = $this->credentials();
            // Monnify wallet balance endpoint - try multiple known paths
            $endpoints = [
                '/api/v2/disbursements/wallet-balance?accountNumber=' . ($walletAccountNumber ?? $this->getDefaultWalletAccount()),
                '/api/v1/disbursements/wallet-balance?accountNumber=' . ($walletAccountNumber ?? $this->getDefaultWalletAccount()),
                '/api/v2/disbursements/wallet/balance',
            ];

            foreach ($endpoints as $ep) {
                try {
                    $res = $this->authedClient($creds['base_url'])->get($ep);
                    if ($res->successful()) {
                        $body = $res->json();
                        $rb = $body['responseBody'] ?? $body;
                        if (isset($rb['availableBalance'])) {
                            return [
                                'availableBalance' => (float) $rb['availableBalance'],
                                'ledgerBalance' => (float) ($rb['ledgerBalance'] ?? $rb['availableBalance']),
                                'accountNumber' => (string) ($rb['accountNumber'] ?? $walletAccountNumber ?? ''),
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    continue;
                }
            }

            // Try listing wallets first
            $wallets = $this->getWalletAccounts();
            if (!empty($wallets)) {
                $first = $wallets[0];
                return [
                    'availableBalance' => (float) ($first['availableBalance'] ?? 0),
                    'ledgerBalance' => (float) ($first['ledgerBalance'] ?? 0),
                    'accountNumber' => (string) ($first['accountNumber'] ?? ''),
                ];
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Monnify wallet balance failed: ".$e->getMessage());
        }

        return null;
    }

    public function getWalletAccounts(): array
    {
        if ($this->isSandbox()) return [];
        
        try {
            $creds = $this->credentials();
            $res = $this->authedClient($creds['base_url'])->get('/api/v1/disbursements/wallet-accounts');
            if ($res->successful()) {
                $body = $res->json();
                return $body['responseBody'] ?? $body['data'] ?? [];
            }
        } catch (\Throwable $e) {
            // fallback
        }
        return [];
    }

    public function getDefaultWalletAccount(): string
    {
        $g = $this->gateway();
        // business_id is contractCode, but wallet account is often stored in bank_codes or we fetch it
        // Try to get from env or gateway extra
        $wallet = env('MONNIFY_WALLET_ACCOUNT_NUMBER') ?: env('MONNIFY_SOURCE_ACCOUNT') ?: '';
        if ($wallet) return $wallet;
        
        // Try to fetch from wallet accounts
        $accounts = $this->getWalletAccounts();
        if (!empty($accounts) && isset($accounts[0]['accountNumber'])) {
            return $accounts[0]['accountNumber'];
        }
        
        return '';
    }

    /**
     * Name enquiry before transfer - verify recipient
     */
    public function verifyAccountName(string $accountNumber, string $bankCode): ?string
    {
        if ($this->isSandbox()) return "TEST ACCOUNT";

        try {
            $creds = $this->credentials();
            $res = $this->authedClient($creds['base_url'])
                ->get('/api/v1/disbursements/account/validate', [
                    'accountNumber' => $accountNumber,
                    'bankCode' => $bankCode,
                ]);
            if ($res->successful()) {
                $body = $res->json();
                return $body['responseBody']['accountName'] ?? $body['responseBody']['account_name'] ?? null;
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::info("Monnify name enquiry failed {$accountNumber}: ".$e->getMessage());
        }
        return null;
    }

    /**
     * Initiate single disbursement - TRUE auto-funding!
     * @return array{success: bool, message: string, reference: string, status: string, raw: array}
     */
    public function initiateSingleTransfer(
        float $amount,
        string $destinationBankCode,
        string $destinationAccountNumber,
        string $destinationAccountName,
        string $narration,
        string $reference,
        ?string $sourceAccountNumber = null
    ): array {
        if ($this->isSandbox()) {
            return [
                'success' => true,
                'message' => 'Sandbox simulated transfer',
                'reference' => $reference,
                'status' => 'SUCCESS',
                'raw' => ['sandbox' => true],
            ];
        }

        try {
            $creds = $this->credentials();
            $source = $sourceAccountNumber ?: $this->getDefaultWalletAccount();

            if (!$source) {
                return ['success' => false, 'message' => 'Monnify source wallet account not configured - set MONNIFY_WALLET_ACCOUNT_NUMBER in .env or fetch from wallet-accounts endpoint', 'reference' => $reference, 'status' => 'FAILED', 'raw' => []];
            }

            // Verify account name first if not provided
            if (!$destinationAccountName) {
                $verifiedName = $this->verifyAccountName($destinationAccountNumber, $destinationBankCode);
                $destinationAccountName = $verifiedName ?: $destinationAccountName;
            }

            $payload = [
                'amount' => $amount,
                'reference' => $reference,
                'narration' => substr($narration, 0, 100),
                'destinationBankCode' => $destinationBankCode,
                'destinationAccountNumber' => $destinationAccountNumber,
                'destinationAccountName' => $destinationAccountName,
                'currency' => 'NGN',
                'sourceAccountNumber' => $source,
            ];

            // Remove empty account name if deprecated
            if (empty($payload['destinationAccountName'])) {
                unset($payload['destinationAccountName']);
            }

            $response = $this->authedClient($creds['base_url'])
                ->post('/api/v2/disbursements/single', $payload);

            $body = $response->json() ?? [];
            $responseBody = $body['responseBody'] ?? $body;

            $isSuccess = $response->successful() && (
                ($body['requestSuccessful'] ?? false) === true ||
                ($body['responseCode'] ?? '') === '0' ||
                in_array($responseBody['status'] ?? '', ['SUCCESS', 'PENDING', 'PENDING_AUTHORIZATION', 'AWAITING_PROCESSING', 'IN_PROGRESS'])
            );

            if ($isSuccess) {
                $status = $responseBody['status'] ?? 'PENDING';
                
                // If pending authorization (MFA enabled), notify admin to authorize via email OTP
                if ($status === 'PENDING_AUTHORIZATION') {
                    return [
                        'success' => true,
                        'message' => 'Transfer pending OTP authorization - check email for OTP and authorize via Monnify dashboard or API',
                        'reference' => $reference,
                        'status' => $status,
                        'requires_otp' => true,
                        'raw' => $body,
                    ];
                }

                return [
                    'success' => true,
                    'message' => 'Transfer initiated: '.$status,
                    'reference' => $responseBody['reference'] ?? $reference,
                    'status' => $status,
                    'raw' => $body,
                ];
            }

            return [
                'success' => false,
                'message' => $body['responseMessage'] ?? $responseBody['message'] ?? 'Transfer failed: '.json_encode($body),
                'reference' => $reference,
                'status' => $responseBody['status'] ?? 'FAILED',
                'raw' => $body,
            ];

        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Monnify transfer exception: '.$e->getMessage(),
                'reference' => $reference,
                'status' => 'FAILED',
                'raw' => ['exception' => $e->getMessage()],
            ];
        }
    }

    public function getTransferStatus(string $reference): ?array
    {
        if ($this->isSandbox()) return ['status' => 'SUCCESS', 'reference' => $reference];

        try {
            $creds = $this->credentials();
            $res = $this->authedClient($creds['base_url'])
                ->get('/api/v2/disbursements/single/summary', ['reference' => $reference]);
            if ($res->successful()) {
                return $res->json()['responseBody'] ?? $res->json();
            }
        } catch (\Throwable $e) {}
        return null;
    }

    /* ── admin: connection test ──────────────────────────────────────── */

    /** @return array{ok: bool, message: string} */
    public function testConnection(?\App\Models\PaymentGateway $gateway = null): array
    {
        if ($gateway) {
            $this->forGateway($gateway);
        }

        if ($this->isSandbox()) {
            return ['ok' => true, 'message' => 'Sandbox mode — simulated reserved accounts (add API key, secret key & contract code, then disable sandbox to go live).'];
        }

        try {
            Cache::forget('monnify.token.'.sha1($this->credentials()['api_key'].'|'.$this->credentials()['secret_key']));
            $this->accessToken();

            return ['ok' => true, 'message' => 'Monnify credentials accepted (access token issued).'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Monnify auth failed: '.$e->getMessage()];
        }
    }

    /* ── HTTP ────────────────────────────────────────────────────────── */

    private function client(string $baseUrl): PendingRequest
    {
        $baseUrl = rtrim(trim($baseUrl), '/');

        // Never send API credentials over cleartext or follow redirects.
        if (! str_starts_with(strtolower($baseUrl), 'https://')) {
            throw new RuntimeException('Monnify base URL must be HTTPS.');
        }

        return Http::baseUrl($baseUrl)
            ->timeout(20)
            ->connectTimeout(5)
            ->withoutRedirecting()
            ->acceptJson();
    }

    private function authedClient(string $baseUrl): PendingRequest
    {
        return $this->client($baseUrl)->withToken($this->accessToken());
    }

    /* ── sandbox simulation (PaymentPoint pattern) ───────────────────── */

    /** @return array<string, mixed> */
    private function simulateReservedAccount(User $user): array
    {
        $banks = [
            ['bankName' => 'Wema Bank',     'bankCode' => '035'],
            ['bankName' => 'Monnify MFB',   'bankCode' => '50515'],
            ['bankName' => 'Providus Bank', 'bankCode' => '101'],
        ];
        $bank = $banks[$user->id % count($banks)];

        return [
            'status'   => true,
            'mode'     => 'sandbox',
            'accounts' => [[
                'accountNumber' => str_pad((string) (3000000000 + $user->id * 52967 % 5999999999), 10, '0', STR_PAD_LEFT),
                'accountName'   => 'SWIFTSUB '.strtoupper($user->name),
                'bankName'      => $bank['bankName'],
                'bankCode'      => $bank['bankCode'],
            ]],
        ];
    }
}
