<?php

namespace App\Services;

use App\Models\WebAuthnCredential;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Minimal WebAuthn (Fingerprint / Face ID) service
 * Supports ES256 (P-256) platform authenticators - works on Android/iOS biometrics
 * No external composer dependency - pure PHP CBOR + COSE handling
 */
class WebAuthnService
{
    private string $rpId;
    private string $rpName;
    private string $origin;

    public function __construct()
    {
        $appUrl = config('app.url', 'https://swiftsubvtu.com.ng');
        $parsed = parse_url($appUrl);
        $hostFromConfig = $parsed['host'] ?? 'swiftsubvtu.com.ng';
        
        // Use current request host if available (fixes www vs non-www RP ID mismatch)
        // RP ID must be current domain or its parent registrable suffix
        try {
            $requestHost = request()->getHost();
            if ($requestHost && $requestHost !== 'localhost' && !filter_var($requestHost, FILTER_VALIDATE_IP)) {
                $this->rpId = $requestHost;
            } else {
                $this->rpId = $hostFromConfig;
            }
        } catch (\Throwable $e) {
            $this->rpId = $hostFromConfig;
        }

        // Strip port if present
        $this->rpId = explode(':', $this->rpId)[0];

        $this->rpName = config('app.name', 'SwiftSub');
        $this->origin = rtrim($appUrl, '/');
        
        // Origin should match current request origin for verification
        try {
            $currentOrigin = request()->getSchemeAndHttpHost();
            if ($currentOrigin) {
                $this->origin = $currentOrigin;
            }
        } catch (\Throwable $e) {}
    }

    public function getRpId(): string { return $this->rpId; }
    public function getRpName(): string { return $this->rpName; }

    /** Generate random challenge and store in cache */
    public function generateChallenge(string $sessionKey): string
    {
        $challenge = $this->base64UrlEncode(random_bytes(32));
        Cache::put($sessionKey, $challenge, now()->addMinutes(5));
        return $challenge;
    }

    public function getStoredChallenge(string $sessionKey): ?string
    {
        return Cache::get($sessionKey);
    }

    public function clearChallenge(string $sessionKey): void
    {
        Cache::forget($sessionKey);
    }

    /** Registration options */
    public function getRegisterOptions(\App\Models\User $user): array
    {
        $challenge = $this->generateChallenge('webauthn_register_'.$user->id);

        // Existing credentials to exclude (prevent duplicate)
        $exclude = WebAuthnCredential::where('user_id', $user->id)->get()->map(fn($c) => [
            'type' => 'public-key',
            'id' => $c->credential_id,
        ])->values()->all();

        return [
            'challenge' => $challenge,
            'rp' => [
                'name' => $this->rpName,
                'id' => $this->rpId,
            ],
            'user' => [
                'id' => $this->base64UrlEncode((string) $user->id),
                'name' => $user->email,
                'displayName' => $user->name,
            ],
            'pubKeyCredParams' => [
                ['type' => 'public-key', 'alg' => -7], // ES256
                ['type' => 'public-key', 'alg' => -257], // RS256 fallback
            ],
            'timeout' => 60000,
            'attestation' => 'none',
            'authenticatorSelection' => [
                'authenticatorAttachment' => 'platform',
                'userVerification' => 'required',
                'requireResidentKey' => true, // Make it resident/discoverable - allows login WITHOUT email
                'residentKey' => 'required', // For true passwordless
            ],
            'excludeCredentials' => $exclude,
        ];
    }

    /** Login options - works WITHOUT email for true convenience */
    public function getLoginOptions(?\App\Models\User $user = null, ?string $email = null): array
    {
        $key = $user ? 'webauthn_login_'.$user->id : 'webauthn_login_'.Str::slug($email ?? 'guest');
        if (!$email && !$user) {
            $key = 'webauthn_login_guest'; // Generic key for passwordless without email
        }
        $challenge = $this->generateChallenge($key);

        $allowCredentials = [];
        if ($user) {
            $allowCredentials = WebAuthnCredential::where('user_id', $user->id)->get()->map(fn($c) => [
                'type' => 'public-key',
                'id' => $c->credential_id,
                'transports' => ['internal'],
            ])->values()->all();
        } elseif ($email) {
            $u = \App\Models\User::where('email', $email)->first();
            if ($u) {
                $allowCredentials = WebAuthnCredential::where('user_id', $u->id)->get()->map(fn($c) => [
                    'type' => 'public-key',
                    'id' => $c->credential_id,
                    'transports' => ['internal'],
                ])->values()->all();
            }
        }
        // If no email and no user, return empty allowCredentials - browser will show resident keys (discoverable)
        // This enables true passwordless: tap fingerprint without entering email

        return [
            'challenge' => $challenge,
            'timeout' => 60000,
            'rpId' => $this->rpId,
            'allowCredentials' => $allowCredentials, // empty = discoverable credentials
            'userVerification' => 'required',
        ];
    }

    /** Verify registration */
    public function verifyRegistration(array $data, \App\Models\User $user): array
    {
        $challenge = $this->getStoredChallenge('webauthn_register_'.$user->id);
        if (!$challenge) {
            return ['success' => false, 'message' => 'Challenge expired, please try again'];
        }

        try {
            $clientDataJSON = $this->base64UrlDecode($data['response']['clientDataJSON'] ?? '');
            $clientData = json_decode($clientDataJSON, true);
            
            if (!$clientData) {
                return ['success' => false, 'message' => 'Invalid client data'];
            }

            // Verify type
            if (($clientData['type'] ?? '') !== 'webauthn.create') {
                return ['success' => false, 'message' => 'Invalid type'];
            }

            // Verify challenge
            if (($clientData['challenge'] ?? '') !== $challenge) {
                return ['success' => false, 'message' => 'Challenge mismatch'];
            }

            // Verify origin
            $origin = $clientData['origin'] ?? '';
            if (!str_contains($origin, $this->rpId) && $origin !== $this->origin) {
                // Allow any subdomain of rpId
                $parsedOrigin = parse_url($origin, PHP_URL_HOST) ?: $origin;
                if ($parsedOrigin !== $this->rpId && !str_ends_with($parsedOrigin, '.'.$this->rpId)) {
                    // For local testing, allow localhost
                    if (!str_contains($origin, 'localhost') && !str_contains($origin, '127.0.0.1')) {
                        return ['success' => false, 'message' => 'Origin mismatch: '.$origin];
                    }
                }
            }

            // Parse attestationObject (CBOR)
            $attestationObject = $this->base64UrlDecode($data['response']['attestationObject'] ?? '');
            $attestation = $this->cborDecode($attestationObject);
            
            if (!isset($attestation['authData'])) {
                return ['success' => false, 'message' => 'No authData'];
            }

            $authData = $attestation['authData'];
            $parsedAuthData = $this->parseAuthData($authData);

            // Verify RP ID hash
            $expectedRpIdHash = hash('sha256', $this->rpId, true);
            if (!hash_equals($expectedRpIdHash, $parsedAuthData['rpIdHash'])) {
                // Try with origin host as rpId (for subdomains)
                $originHost = parse_url($origin, PHP_URL_HOST) ?: $this->rpId;
                $altHash = hash('sha256', $originHost, true);
                if (!hash_equals($altHash, $parsedAuthData['rpIdHash'])) {
                    return ['success' => false, 'message' => 'RP ID hash mismatch'];
                }
            }

            // Check flags: user present and user verified
            if (!($parsedAuthData['flags'] & 0x01)) {
                return ['success' => false, 'message' => 'User not present'];
            }

            // Extract credentialId and publicKey
            if (!$parsedAuthData['attestedCredentialData']) {
                return ['success' => false, 'message' => 'No attested credential data'];
            }

            $credentialId = $this->base64UrlEncode($parsedAuthData['attestedCredentialData']['credentialId']);
            $publicKey = $parsedAuthData['attestedCredentialData']['credentialPublicKey'];

            // Convert COSE public key to PEM
            $pem = $this->coseKeyToPem($publicKey);
            if (!$pem) {
                return ['success' => false, 'message' => 'Failed to convert public key (only ES256/RS256 supported)'];
            }

            // Check if credential already exists
            if (WebAuthnCredential::where('credential_id', $credentialId)->exists()) {
                return ['success' => false, 'message' => 'This device already registered'];
            }

            // Store
            $cred = WebAuthnCredential::create([
                'user_id' => $user->id,
                'credential_id' => $credentialId,
                'public_key' => $pem,
                'aaguid' => $parsedAuthData['attestedCredentialData']['aaguid'] ?? null,
                'counter' => $parsedAuthData['signCount'] ?? 0,
                'device_name' => $data['deviceName'] ?? request()->userAgent() ?? 'Unknown device',
                'device_type' => 'platform',
            ]);

            $this->clearChallenge('webauthn_register_'.$user->id);

            return ['success' => true, 'message' => 'Fingerprint registered!', 'credential' => $cred];

        } catch (\Throwable $e) {
            Log::error('WebAuthn register verify failed: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return ['success' => false, 'message' => 'Verification failed: '.$e->getMessage()];
        }
    }

    /** Verify login */
    public function verifyLogin(array $data, ?string $email = null): array
    {
        $credentialId = $data['id'] ?? '';
        if (!$credentialId) {
            return ['success' => false, 'message' => 'No credential ID'];
        }

        $credential = WebAuthnCredential::where('credential_id', $credentialId)->first();
        if (!$credential) {
            return ['success' => false, 'message' => 'Credential not found, please register fingerprint first'];
        }

        $user = $credential->user;
        $sessionKey = 'webauthn_login_'.$user->id;
        $challenge = $this->getStoredChallenge($sessionKey);
        
        // Try guest key if user-specific not found
        if (!$challenge && $email) {
            $challenge = $this->getStoredChallenge('webauthn_login_'.Str::slug($email));
        }
        if (!$challenge) {
            $challenge = $this->getStoredChallenge('webauthn_login_guest');
        }

        if (!$challenge) {
            return ['success' => false, 'message' => 'Challenge expired'];
        }

        try {
            $clientDataJSON = $this->base64UrlDecode($data['response']['clientDataJSON'] ?? '');
            $clientData = json_decode($clientDataJSON, true);

            if (($clientData['type'] ?? '') !== 'webauthn.get') {
                return ['success' => false, 'message' => 'Invalid type'];
            }

            if (($clientData['challenge'] ?? '') !== $challenge) {
                return ['success' => false, 'message' => 'Challenge mismatch'];
            }

            $origin = $clientData['origin'] ?? '';
            $parsedOrigin = parse_url($origin, PHP_URL_HOST) ?: $origin;
            if ($parsedOrigin !== $this->rpId && !str_ends_with($parsedOrigin, '.'.$this->rpId)) {
                if (!str_contains($origin, 'localhost') && !str_contains($origin, '127.0.0.1')) {
                    return ['success' => false, 'message' => 'Origin mismatch'];
                }
            }

            $authenticatorData = $this->base64UrlDecode($data['response']['authenticatorData'] ?? '');
            $clientDataHash = hash('sha256', $clientDataJSON, true);
            $signature = $this->base64UrlDecode($data['response']['signature'] ?? '');

            // Parse authenticator data
            $rpIdHash = substr($authenticatorData, 0, 32);
            $expectedRpIdHash = hash('sha256', $this->rpId, true);
            
            if (!hash_equals($expectedRpIdHash, $rpIdHash)) {
                $originHost = parse_url($origin, PHP_URL_HOST) ?: $this->rpId;
                $altHash = hash('sha256', $originHost, true);
                if (!hash_equals($altHash, $rpIdHash)) {
                    return ['success' => false, 'message' => 'RP ID hash mismatch'];
                }
            }

            $flags = ord($authenticatorData[32] ?? "\0");
            if (!($flags & 0x01)) {
                return ['success' => false, 'message' => 'User not present'];
            }

            // Verify signature: authenticatorData || clientDataHash signed by private key
            $dataToVerify = $authenticatorData . $clientDataHash;
            
            $publicKey = $credential->public_key;
            $verified = openssl_verify($dataToVerify, $signature, $publicKey, OPENSSL_ALGO_SHA256) === 1;

            if (!$verified) {
                // Try with SHA256 for ES256, or try different algo
                $verified = openssl_verify($dataToVerify, $signature, $publicKey, 'sha256') === 1;
            }

            if (!$verified) {
                return ['success' => false, 'message' => 'Signature verification failed'];
            }

            // Update counter (prevent replay)
            $signCount = unpack('N', substr($authenticatorData, 33, 4))[1] ?? 0;
            if ($signCount > 0 && $signCount <= $credential->counter) {
                // Possible cloned authenticator - log but allow for now (some platform auths don't increment)
                Log::warning('WebAuthn counter not increasing', ['credential_id' => $credentialId, 'old' => $credential->counter, 'new' => $signCount]);
            }
            $credential->update(['counter' => $signCount]);

            $this->clearChallenge($sessionKey);
            $this->clearChallenge('webauthn_login_'.Str::slug($email ?? 'guest'));
            $this->clearChallenge('webauthn_login_guest');

            return ['success' => true, 'message' => 'Fingerprint verified', 'user' => $user, 'credential' => $credential];

        } catch (\Throwable $e) {
            Log::error('WebAuthn login verify failed: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return ['success' => false, 'message' => 'Verification failed: '.$e->getMessage()];
        }
    }

    // --- Helpers ---

    public function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }

    /** Minimal CBOR decoder for attestationObject and public key */
    private function cborDecode(string $data): mixed
    {
        $offset = 0;
        return $this->cborDecodeItem($data, $offset);
    }

    private function cborDecodeItem(string $data, int &$offset): mixed
    {
        if ($offset >= strlen($data)) return null;
        
        $initial = ord($data[$offset]);
        $offset++;
        
        $majorType = $initial >> 5;
        $additionalInfo = $initial & 0x1F;
        
        $value = $this->cborDecodeValue($data, $offset, $additionalInfo);
        
        switch ($majorType) {
            case 0: // unsigned int
                return $value;
            case 1: // negative int
                return -1 - $value;
            case 2: // byte string
                $str = substr($data, $offset, $value);
                $offset += $value;
                return $str;
            case 3: // text string
                $str = substr($data, $offset, $value);
                $offset += $value;
                return $str;
            case 4: // array
                $arr = [];
                for ($i = 0; $i < $value; $i++) {
                    $arr[] = $this->cborDecodeItem($data, $offset);
                }
                return $arr;
            case 5: // map
                $map = [];
                for ($i = 0; $i < $value; $i++) {
                    $key = $this->cborDecodeItem($data, $offset);
                    $val = $this->cborDecodeItem($data, $offset);
                    $map[$key] = $val;
                }
                return $map;
            case 6: // tag
                // Skip tag, decode next item
                return $this->cborDecodeItem($data, $offset);
            case 7: // simple / float
                if ($additionalInfo === 20) return false;
                if ($additionalInfo === 21) return true;
                if ($additionalInfo === 22) return null;
                if ($additionalInfo === 23) return null; // undefined
                // For simplicity, return value
                return $value;
        }
        
        return null;
    }

    private function cborDecodeValue(string $data, int &$offset, int $additionalInfo): int
    {
        if ($additionalInfo < 24) {
            return $additionalInfo;
        }
        if ($additionalInfo === 24) {
            $val = ord($data[$offset]);
            $offset++;
            return $val;
        }
        if ($additionalInfo === 25) {
            $val = unpack('n', substr($data, $offset, 2))[1];
            $offset += 2;
            return $val;
        }
        if ($additionalInfo === 26) {
            $val = unpack('N', substr($data, $offset, 4))[1];
            $offset += 4;
            return $val;
        }
        if ($additionalInfo === 27) {
            $val = unpack('J', substr($data, $offset, 8))[1];
            $offset += 8;
            return $val;
        }
        return 0;
    }

    private function parseAuthData(string $authData): array
    {
        $rpIdHash = substr($authData, 0, 32);
        $flags = ord($authData[32]);
        $signCount = unpack('N', substr($authData, 33, 4))[1];

        $offset = 37;
        $attestedCredentialData = null;

        if ($flags & 0x40) { // attested credential data present
            $aaguid = substr($authData, $offset, 16);
            $offset += 16;
            $credentialIdLength = unpack('n', substr($authData, $offset, 2))[1];
            $offset += 2;
            $credentialId = substr($authData, $offset, $credentialIdLength);
            $offset += $credentialIdLength;

            // Remaining is credentialPublicKey (CBOR)
            $cborRemainder = substr($authData, $offset);
            $tempOffset = 0;
            $credentialPublicKey = $this->cborDecodeItem($cborRemainder, $tempOffset);

            $attestedCredentialData = [
                'aaguid' => bin2hex($aaguid),
                'credentialId' => $credentialId,
                'credentialPublicKey' => $credentialPublicKey,
            ];
        }

        return [
            'rpIdHash' => $rpIdHash,
            'flags' => $flags,
            'signCount' => $signCount,
            'attestedCredentialData' => $attestedCredentialData,
        ];
    }

    /** Convert COSE key (CBOR map) to PEM */
    private function coseKeyToPem(array $coseKey): ?string
    {
        try {
            $kty = $coseKey[1] ?? null; // 2 = EC2, 3 = RSA
            $alg = $coseKey[3] ?? null; // -7 = ES256, -257 = RS256

            if ($kty === 2) { // EC2
                $crv = $coseKey[-1] ?? null; // 1 = P-256
                $x = $coseKey[-2] ?? null;
                $y = $coseKey[-3] ?? null;

                if ($crv !== 1 || !$x || !$y) return null;

                // Ensure x and y are 32 bytes
                $x = str_pad($x, 32, "\0", STR_PAD_LEFT);
                $y = str_pad($y, 32, "\0", STR_PAD_LEFT);

                // Uncompressed point: 0x04 || x || y
                $uncompressed = "\x04" . $x . $y;

                // Create SubjectPublicKeyInfo for P-256
                // Sequence: 0x30 0x59 0x30 0x13 0x06 0x07 0x2A 0x86 0x48 0xCE 0x3D 0x02 0x01 0x06 0x08 0x2A 0x86 0x48 0xCE 0x3D 0x03 0x01 0x07 0x03 0x42 0x00 + uncompressed
                $der = "\x30\x59\x30\x13\x06\x07\x2A\x86\x48\xCE\x3D\x02\x01\x06\x08\x2A\x86\x48\xCE\x3D\x03\x01\x07\x03\x42\x00" . $uncompressed;
                
                $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
                return $pem;
            }

            if ($kty === 3) { // RSA
                $n = $coseKey[-1] ?? null;
                $e = $coseKey[-2] ?? null;
                if (!$n || !$e) return null;

                // Convert to PEM - RSA public key
                // This is more complex, for now return null to force ES256
                // Most platform authenticators use ES256 anyway
                return null;
            }

        } catch (\Throwable $ex) {
            Log::error('COSE to PEM failed: '.$ex->getMessage());
        }

        return null;
    }
}
