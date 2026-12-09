<?php

namespace App\Services;

use App\Models\Service;
use App\Models\User;

/**
 * Tier-based pricing for SwiftSub (updated 2026-09-28):
 * User requested tier discount for ALL services, not just data.
 *
 *   Tier 2 users → discount of 10% of SwiftSub's PROFIT on ALL services.
 *   Tier 3 users → discount of 50% of SwiftSub's PROFIT on ALL services.
 *
 * PROFIT = selling_price − cost_price (cost = cheapest ACTIVE provider,
 * kept realigned by the routing engine). The discount comes OFF the
 * profit only, so a discounted price can NEVER drop below cost — margin
 * is preserved at every tier.
 *
 * Example: sell ₦295, cost ₦285 → profit ₦10
 *   Tier 1 pays ₦295.00 (no discount)
 *   Tier 2 pays ₦294.00 (₦1.00 off = 10% of profit)
 *   Tier 3 pays ₦290.00 (₦5.00 off = 50% of profit)
 *
 * Applies to: data, airtime, cable, electricity, education, etc.
 */
final class TierPricing
{
    /** @var array<int, float> tier_level => share of profit returned as discount */
    private const TIER_PROFIT_SHARE = [
        2 => 0.10,
        3 => 0.50,
    ];

    /** Discount (₦) a user gets on a service — now for ALL categories */
    public function discountFor(?User $user, Service $service): float
    {
        if (! $user) {
            return 0.0;
        }

        // Apply to ALL service categories (data, airtime, cable, electricity, education, etc.)
        $share = self::TIER_PROFIT_SHARE[$user->tier_level] ?? 0.0;
        if ($share <= 0.0) {
            return 0.0;
        }

        $profit = max(0.0, (float) $service->selling_price - (float) $service->cost_price);

        // If no profit (cost >= selling), no discount to preserve margin
        if ($profit <= 0) {
            return 0.0;
        }

        return round($profit * $share, 2);
    }

    /** Final price (₦) the user pays for a service after their tier discount. */
    public function priceFor(?User $user, Service $service): float
    {
        return round((float) $service->selling_price - $this->discountFor($user, $service), 2);
    }

    /** Get profit share percent for tier */
    public function shareFor(?User $user): float
    {
        if (! $user) return 0.0;
        return self::TIER_PROFIT_SHARE[$user->tier_level] ?? 0.0;
    }

    /** Check if user gets discount */
    public function hasDiscount(?User $user): bool
    {
        return $this->shareFor($user) > 0;
    }
}
