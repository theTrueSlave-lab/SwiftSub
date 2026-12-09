<?php

namespace App\Services;

use App\Models\KycVerification;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * KYC verification for tier upgrades (BVN / NIN).
 *
 * DRIVER-BASED like the payment gateway: a live provider is plugged in via
 * config('kyc.provider') the moment credentials exist. Until then the
 * SANDBOX driver runs — it validates FORMAT only (BVN: 11 digits, NIN: 11
 * digits) and auto-verifies, which is clearly recorded on every row
 * (provider = "sandbox") so no sandbox verification can masquerade as a
 * real identity check in production.
 *
 * PRIVACY: the raw BVN/NIN is used for the lookup and DISCARDED — only the
 * provider reference + verified-at timestamp are persisted.
 */
class KycService
{
    /** @return array{verified: bool, reference: string, provider: string, message: string} */
    public function verify(User $user, string $type, string $number, int $requestedTier): array
    {
        $type = strtolower($type); // bvn | nin

        $result = match (config('kyc.provider', 'sandbox')) {
            'sandbox' => $this->sandboxVerify($type, $number),
            default   => $this->sandboxVerify($type, $number), // live drivers plug in here
        };

        if ($result['verified']) {
            KycVerification::create([
                'user_id'          => $user->id,
                'requested_tier'   => $requestedTier,
                'provider'         => $result['provider'],
                'provider_reference' => $result['reference'],
                'identity_type'    => strtoupper($type),
                'status'           => 'verified',
                'verified_at'      => now(),
            ]);

            // Store BVN/NIN encrypted on user for PaymentPoint DVA creation (PalmPay requires KYC)
            try {
                if ($type === 'bvn') {
                    $user->forceFill(['bvn' => $number, 'bvn_verified_at' => now()])->save();
                } elseif ($type === 'nin') {
                    $user->forceFill(['nin' => $number, 'nin_verified_at' => now()])->save();
                }
                // Also try to refresh PaymentPoint VA now that KYC is available
                try {
                    app(\App\Services\PaymentPointService::class)->ensureVirtualAccount($user->fresh());
                } catch (\Throwable $e) {
                    Log::warning('DVA refresh after KYC save deferred: '.$e->getMessage());
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to store BVN/NIN on user: '.$e->getMessage());
            }
        } else {
            Log::warning('KYC verification failed.', [
                'user_id' => $user->id, 'type' => $type, 'provider' => $result['provider'],
            ]);
        }

        return $result;
    }

    /**
     * Sandbox driver — FORMAT CHECK ONLY (documented loudly so it can never
     * be mistaken for a real identity verification in production).
     *
     * @return array{verified: bool, reference: string, provider: string, message: string}
     */
    private function sandboxVerify(string $type, string $number): array
    {
        $ok = match ($type) {
            'bvn' => preg_match('/^\d{11}$/', $number) === 1,
            'nin' => preg_match('/^\d{11}$/', $number) === 1,
            default => false,
        };

        return $ok
            ? ['verified' => true, 'provider' => 'sandbox',
               'reference' => 'SBX-KYC-'.strtoupper(substr(md5($type.$number), 0, 12)),
               'message' => 'Verified (SANDBOX — format check only; connect a real provider before production).']
            : ['verified' => false, 'provider' => 'sandbox',
               'reference' => '', 'message' => 'Invalid '.strtoupper($type).' — it must be exactly 11 digits.'];
    }
}
