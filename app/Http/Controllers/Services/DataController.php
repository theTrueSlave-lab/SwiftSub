<?php

namespace App\Http\Controllers\Services;

use App\Models\Service;
use Illuminate\Http\Request;

/**
 * Buy Data flow grouped by validity: Daily, Weekly, Monthly, Yearly.
 * Filters: remove <500MB and all social plans (user + admin)
 */
class DataController extends AbstractServiceController
{
    protected function view(): string
    {
        return 'services.data';
    }

    private const VALIDITY_ORDER = ['Daily', 'Weekly', 'Monthly', 'Yearly'];

    private function validityGroup(?int $days): string
    {
        if ($days === null) return 'Monthly';
        if ($days <= 1) return 'Daily';
        if ($days <= 7) return 'Weekly';
        if ($days <= 31) return 'Monthly';
        return 'Yearly';
    }

    private function extractDays(Service $s): ?int
    {
        $name = $s->name;
        if (preg_match('/(\d+)\s*(?:day|days)/i', $name, $m)) {
            return (int)$m[1];
        } elseif (preg_match('/weekly/i', $name)) {
            return 7;
        } elseif (preg_match('/monthly|30\s*days/i', $name)) {
            return 30;
        } elseif (preg_match('/yearly|365/i', $name)) {
            return 365;
        }
        if ($s->description && preg_match('/(\d+)\s*(?:day|days)/i', $s->description, $m)) {
            return (int)$m[1];
        }
        return 30;
    }

    protected function viewData(): array
    {
        $tierPricing = app(\App\Services\TierPricing::class);
        $user = auth()->user();

        $rawPlans = Service::active()
                ->category(Service::CATEGORY_DATA)
                ->where('is_social', false)
                ->where(function($q){
                    $q->where(function($q2){
                        $q2->where('face_value_unit', 'MB')->where('face_value', '>=', 500);
                    })->orWhere(function($q2){
                        $q2->where('face_value_unit', 'GB')->where('face_value', '>=', 0.5);
                    });
                })
                ->orderBy('network_or_provider')
                ->orderBy('face_value')
                ->get()
                ->map(function (Service $s) use ($tierPricing, $user) {
                    $sizeMb = $s->face_value_unit === 'GB' ? (float)$s->face_value * 1000 : (float)$s->face_value;
                    $days = $this->extractDays($s);

                    if ($s->is_social) {
                        $social = [
                            'is_social' => true,
                            'label' => $s->social_label ?: 'Social Bundle',
                            'badge' => $s->social_badge ?: 'SOCIAL ONLY',
                            'display_name' => $s->social_label ? (self::formatSize($sizeMb) . ' N' . number_format((float)$s->selling_price,0) . ' ' . $s->social_label) : ($s->name . ' - SOCIAL'),
                            'reason' => 'Manually marked as social',
                            'confidence' => 'manual',
                            'type' => $s->social_type ?: 'MANUAL',
                        ];
                    } else {
                        $detected = \App\Support\SocialBundleDetector::detect(
                            $s->name,
                            $sizeMb,
                            (float)$s->selling_price,
                            $days,
                            $s->type_or_subcategory ?? ''
                        );
                        $social = $detected;
                    }

                    $correctedNetwork = strtoupper($s->network_or_provider);
                    $lowerLabel = strtolower($social['label'] . ' ' . $s->name . ' ' . $social['type']);
                    if ($social['is_social']) {
                        if (in_array($social['type'], ['MY_G', 'WTF'])
                            || str_contains($lowerLabel, 'my-g')
                            || str_contains($lowerLabel, 'my g')
                            || str_contains($lowerLabel, 'my_g')
                            || str_contains($lowerLabel, 'wtf')) {
                            $correctedNetwork = 'GLO';
                        }
                    }
                    if (str_contains(strtolower($s->name), 'my-g') || str_contains(strtolower($s->name), 'my g') || str_contains(strtolower($s->name), 'wtf')) {
                        $correctedNetwork = 'GLO';
                    }

                    $sizeStr = $s->face_value_unit === 'GB' ? rtrim(rtrim(number_format((float)$s->face_value, 1), '0'), '.') . 'GB' : (int)$s->face_value . 'MB';
                    $afrisubName = $sizeStr;
                    $adminDescription = $s->description;
                    $description = $adminDescription ?: '';

                    $validityShort = $days ? $days . ' Days' : '30 Days';
                    $validityGroup = $this->validityGroup($days);

                    // Normalize description for dedup - keep distinct descriptions separate
                    $descKey = strtolower(trim($description));
                    // If description empty, use empty string; if contains "not for all sims" or similar, keep it distinct
                    $descKey = preg_replace('/\s+/', ' ', $descKey);
                    $descKey = substr($descKey, 0, 100); // limit length for key

                    return [
                        'id'        => $s->id,
                        'network'   => $correctedNetwork,
                        'original_network' => $s->network_or_provider,
                        'category'  => $s->type_or_subcategory,
                        'validity_group' => $validityGroup,
                        'name'      => $s->name,
                        'afrisub_name' => $afrisubName,
                        'size'      => (float) $s->face_value,
                        'unit'      => $s->face_value_unit,
                        'validity'  => $s->name,
                        'validity_short' => $validityShort,
                        'price'     => $tierPricing->priceFor($user, $s),
                        'list_price'=> (float) $s->selling_price,
                        'is_social' => $social['is_social'],
                        'social_label' => $social['label'],
                        'social_badge' => $social['badge'],
                        'social_display' => $social['display_name'],
                        'description' => $description,
                        'admin_description' => $adminDescription,
                        'is_manual_social' => (bool)$s->is_social,
                        'days' => $days,
                        // FIX: Dedup by network + size + exact days + description
                        // So 1GB 2days and 1GB 7days both Weekly but different days both show
                        // Same size+days but different description (e.g., "Not for all sims") also both show
                        // Cheapest logic still applies for identical size+days+description (e.g., two providers both 1GB 7days normal -> cheapest wins)
                        'dedup_key' => strtolower($correctedNetwork.'|'.(float)$s->face_value.'|'.$s->face_value_unit.'|'.($days ?? $validityGroup).'|'.$descKey),
                    ];
                })
                ->filter(function($p){
                    if ($p['is_social']) return false;
                    $sizeMb = 0;
                    if (($p['unit'] ?? '') === 'GB') $sizeMb = (float)$p['size'] * 1000;
                    elseif (($p['unit'] ?? '') === 'MB') $sizeMb = (float)$p['size'];
                    else $sizeMb = 1000;
                    return $sizeMb >= 500;
                });

        $cheapestPlans = $rawPlans
            ->groupBy('dedup_key')
            ->map(function ($group) {
                $cheapest = $group->sortBy('price')->first();
                // If cheapest has no description but another in group has, use that description (so admin note like "not for all sims" shows)
                if (empty($cheapest['description'])) {
                    $withDesc = $group->firstWhere(fn($p) => !empty($p['description']));
                    if ($withDesc) {
                        $cheapest['description'] = $withDesc['description'];
                        $cheapest['admin_description'] = $withDesc['admin_description'];
                    }
                }
                return $cheapest;
            })
            ->values()
            ->sortBy(function($p){
                $mb = ($p['unit'] === 'GB') ? $p['size']*1000 : $p['size'];
                return $mb;
            })->values();

        $hasGroups = $cheapestPlans->pluck('validity_group')->unique()->values();
        $ordered = collect(self::VALIDITY_ORDER)->filter(fn ($g) => $hasGroups->contains($g))->values();
        if ($ordered->isEmpty()) {
            $ordered = collect(self::VALIDITY_ORDER);
        }

        return [
            'savedNumbers' => \App\Models\Beneficiary::where('user_id', auth()->id())->where('category','data')->orderBy('label')->get(['id','label','value','network_or_provider']),
            'networks'   => ['MTN', 'GLO', 'AIRTEL', '9MOBILE'],
            'logos'      => \App\Support\BrandLogos::urlMap(['MTN', 'GLO', 'AIRTEL', '9MOBILE']),
            'categories' => $ordered->all(),
            'plans'      => $cheapestPlans,
        ];
    }

    private static function formatSize(float $sizeMb): string
    {
        if ($sizeMb >= 1000) {
            return rtrim(rtrim(number_format($sizeMb/1000, 1), '0'), '.') . 'GB';
        }
        return (int)$sizeMb . 'MB';
    }

    protected function rules(Request $request): array
    {
        return array_merge_recursive([
            'network'    => ['required', 'string', 'in:MTN,GLO,AIRTEL,9MOBILE'],
            'category'   => ['required', 'string', 'max:40', 'in:Daily,Weekly,Monthly,Yearly,SME,GIFTING,CORPORATE,CORPORATE GIFTING,SME2,GIFTING2,DAILY,WEEKLY,MONTHLY,YEARLY'],
            'plan_id'    => ['required', 'integer', 'exists:services,id'],
            'phone'      => ['required', 'digits:11', 'regex:/^[0-9]{11}$/'],
        ], $this->networkAgreementRules($request));
    }

    protected function resolveService(Request $request): Service
    {
        return Service::active()
            ->category(Service::CATEGORY_DATA)
            ->whereKey((int) $request->input('plan_id'))
            ->firstOrFail();
    }

    protected function recipientDetails(Request $request, Service $service): array
    {
        return [
            'network'   => $request->input('network'),
            'category'  => $request->input('category'),
            'bundle'    => $service->name,
            'size_gb'   => (float) $service->face_value * ($service->face_value_unit === 'GB' ? 1 : 0.001),
            'phone'     => $request->input('phone'),
        ];
    }

    protected function amount(Request $request, Service $service): float
    {
        return (float) $service->selling_price;
    }

    protected function discount(Request $request, Service $service): float
    {
        return app(\App\Services\TierPricing::class)->discountFor($request->user(), $service);
    }
}
