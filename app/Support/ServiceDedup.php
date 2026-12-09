<?php

namespace App\Support;

use App\Models\Service;
use Illuminate\Support\Collection;

/**
 * Cheapest-plan deduplication — ensures same validity+size shows only cheapest.
 * Used by DataController, CableController, and Reseller API services endpoints.
 *
 * Data dedup_key: network|face_value|unit|validity_group
 * Cable/electricity/airtime/education: network|name (cheapest price wins)
 */
final class ServiceDedup
{
    private const VALIDITY_ORDER = ['Daily', 'Weekly', 'Monthly', 'Yearly'];

    public static function validityGroup(?int $days): string
    {
        if ($days === null) return 'Monthly';
        if ($days <= 1) return 'Daily';
        if ($days <= 7) return 'Weekly';
        if ($days <= 31) return 'Monthly';
        return 'Yearly';
    }

    public static function extractDays(Service $s): ?int
    {
        $name = $s->name.' '.($s->description ?? '');
        if (preg_match('/(\d+)\s*(?:day|days)/i', $name, $m)) {
            return (int) $m[1];
        }
        if (preg_match('/weekly/i', $name)) return 7;
        if (preg_match('/monthly|30\s*days/i', $name)) return 30;
        if (preg_match('/yearly|365/i', $name)) return 365;
        return 30;
    }

    /**
     * Dedup a collection of Service models to cheapest per size/exact-days/network+description.
     * FIX: Previously used validity_group (Daily/Weekly/Monthly/Yearly) which hid 1GB 2days vs 1GB 7days (both Weekly).
     * Now uses exact days + description so 1GB 2days and 1GB 7days both show, and same size+days but different description (e.g., "Not for all sims") also both show.
     * Cheapest logic still applies for identical size+days+description.
     * Returns Collection of Service (cheapest per group) sorted by size.
     */
    public static function cheapestData(Collection $services, ?callable $priceResolver = null): Collection
    {
        // $priceResolver: fn(Service): float  — if null uses selling_price
        $mapped = $services->map(function (Service $s) use ($priceResolver) {
            $days = self::extractDays($s);
            $group = self::validityGroup($days);
            $network = strtoupper($s->network_or_provider);
            // Include description so same plan+validity but different description both show
            $descKey = strtolower(trim($s->description ?? ''));
            $descKey = preg_replace('/\s+/', ' ', $descKey);
            $descKey = substr($descKey, 0, 100);
            // FIX: use exact days + description for dedup, not just validity_group
            $dedupKey = strtolower($network.'|'.(float)$s->face_value.'|'.$s->face_value_unit.'|'.($days ?? $group).'|'.$descKey);
            $price = $priceResolver ? $priceResolver($s) : (float) $s->selling_price;

            return [
                'service' => $s,
                'dedup_key' => $dedupKey,
                'price' => $price,
                'size_mb' => $s->face_value_unit === 'GB' ? (float)$s->face_value * 1000 : (float)$s->face_value,
                'days' => $days,
                'group' => $group,
                'network' => $network,
            ];
        });

        $cheapest = $mapped
            ->groupBy('dedup_key')
            ->map(fn ($g) => $g->sortBy('price')->first())
            ->values()
            ->sortBy(fn ($item) => $item['size_mb'])
            ->values();

        return $cheapest->map(fn ($item) => $item['service']);
    }

    /**
     * Dedup for non-data categories: provider|name (cheapest wins)
     */
    public static function cheapestByProviderAndName(Collection $services, ?callable $priceResolver = null): Collection
    {
        $mapped = $services->map(function (Service $s) use ($priceResolver) {
            $key = strtolower($s->network_or_provider.'|'.$s->name);
            $price = $priceResolver ? $priceResolver($s) : (float) $s->selling_price;
            return [
                'service' => $s,
                'dedup_key' => $key,
                'price' => $price,
            ];
        });

        return $mapped
            ->groupBy('dedup_key')
            ->map(fn ($g) => $g->sortBy('price')->first()['service'])
            ->values();
    }

    /**
     * Build deduped payload for API responses — returns array of cheapest services
     * with tier-adjusted price.
     */
    public static function apiPayload(Collection $services, $user, $tierPricing): Collection
    {
        // Separate data vs others for correct dedup
        $data = $services->where('category', 'data');
        $others = $services->where('category', '!=', 'data');

        $cheapestData = self::cheapestData($data, fn (Service $s) => $tierPricing->priceFor($user, $s));
        $cheapestOthers = self::cheapestByProviderAndName($others, fn (Service $s) => $tierPricing->priceFor($user, $s));

        $all = $cheapestData->merge($cheapestOthers)
            ->sortBy(fn (Service $s) => $s->category.'|'.$s->network_or_provider.'|'.$s->face_value)
            ->values();

        return $all->map(fn (Service $s) => [
            'id' => $s->id,
            'category' => $s->category,
            'provider' => $s->network_or_provider,
            'type' => $s->type_or_subcategory,
            'name' => $s->name,
            'size' => (float) $s->face_value,
            'unit' => $s->face_value_unit,
            'price_ngn' => $tierPricing->priceFor($user, $s),
        ]);
    }
}
