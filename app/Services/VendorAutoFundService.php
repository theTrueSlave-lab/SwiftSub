<?php

namespace App\Services;

use App\Models\ApiProvider;
use Illuminate\Support\Facades\Log;

/**
 * DEPRECATED — Auto-funding removed 2026-09-20
 *
 * This class is kept for backward compatibility only.
 * - autoFundOnInsufficient, checkAndFundLowBalances, manualFund now return disabled messages
 * - getProviderBalance delegates to ProviderLiveBalanceService (live wallet from API response)
 *
 * New logic: ProviderLiveBalanceService extracts wallet from vendor API response after purchase.
 */
class VendorAutoFundService
{
    public function __construct(
        private readonly ProviderLiveBalanceService $liveBalance
    ) {}

    public function getProviderBalance(ApiProvider $provider): ?float
    {
        return $this->liveBalance->getProviderBalance($provider);
    }

    public function autoFundOnInsufficient(ApiProvider $provider, $transaction = null): array
    {
        Log::info("VendorAutoFundService::autoFundOnInsufficient called but auto-funding is disabled for {$provider->slug}");
        return [
            'funded' => false,
            'message' => 'Auto-funding disabled — live balance mode. Please fund '.$provider->name.' manually on their website.',
        ];
    }

    public function checkAndFundLowBalances(): array
    {
        return [
            'checked' => 0,
            'funded' => 0,
            'details' => [['status' => 'auto_funding_disabled', 'message' => 'Auto-funding removed, live balance mode active']],
        ];
    }

    public function manualFund(ApiProvider $provider, float $amount): array
    {
        return [
            'success' => false,
            'message' => 'Auto-funding removed. Fund '.$provider->name.' manually.',
            'manual_required' => true,
        ];
    }
}
