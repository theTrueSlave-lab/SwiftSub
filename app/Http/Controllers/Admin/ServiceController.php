<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Support\SocialBundleDetector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $showHidden = $request->boolean('show_hidden');

        $services = Service::query()
            ->with(['providerCodes.apiProvider'])
            ->when(!$showHidden, function($q){
                // Default: hide <500MB and social from admin list (user request)
                $q->where('is_social', false);
                $q->where(function($w){
                    $w->where(function($q2){
                        $q2->where('face_value_unit', 'MB')->where('face_value', '>=', 500);
                    })->orWhere(function($q2){
                        $q2->where('face_value_unit', 'GB')->where('face_value', '>=', 0.5);
                    })->orWhere(function($q2){
                        $q2->whereNotIn('category', ['data'])->orWhereNull('face_value');
                    });
                });
            })
            ->when($request->input('category'), fn ($q, $c) => $q->where('category', $c))
            ->when($request->input('type'), fn ($q, $t) => $q->where('type_or_subcategory', $t))
            ->when($request->input('validity'), function ($q, $validity) {
                if ($validity === 'Daily') {
                    $q->where(function($w){
                        $w->where('name', 'REGEXP', '[[:<:]](1|2)[[:space:]]*day')->orWhere('description', 'REGEXP', '[[:<:]](1|2)[[:space:]]*day');
                    });
                } elseif ($validity === 'Weekly') {
                    $q->where(function($w){
                        $w->where('name', 'REGEXP', '[2-7][[:space:]]*day')->orWhere('name', 'LIKE', '%weekly%');
                    });
                } elseif ($validity === 'Monthly') {
                    $q->where(function($w){
                        $w->where('name', 'REGEXP', '(14|21|30|31)[[:space:]]*day')->orWhere('name', 'LIKE', '%monthly%')->orWhere('name', 'LIKE', '%30 days%');
                    });
                } elseif ($validity === 'Yearly') {
                    $q->where(function($w){
                        $w->where('name', 'REGEXP', '(60|90|180|365)[[:space:]]*day')->orWhere('name', 'LIKE', '%yearly%');
                    });
                }
            })
            ->when($request->input('provider_id'), function ($q, $pid) {
                $q->whereHas('providerCodes', fn($w) => $w->where('api_provider_id', $pid));
            })
            ->when($request->input('filter'), function ($q, $filter) {
                if ($filter === 'social') $q->where('is_social', true);
                if ($filter === 'non_social') $q->where('is_social', false);
                if ($filter === 'small') {
                    $q->where(function($w){
                        $w->where(function($q2){ $q2->where('face_value_unit','MB')->where('face_value','<',500); })
                          ->orWhere(function($q2){ $q2->where('face_value_unit','GB')->where('face_value','<',0.5); });
                    });
                }
            })
            ->when($request->input('q'), function ($q, $term) {
                $q->where(fn ($w) => $w
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('network_or_provider', 'like', "%{$term}%")
                    ->orWhere('social_label', 'like', "%{$term}%")
                    ->orWhere('id', $term)
                    ->orWhere('plan_code', 'like', "%{$term}%"));
            })
            ->orderBy('category')
            ->orderBy('network_or_provider')
            ->orderBy('type_or_subcategory')
            ->orderBy('selling_price')
            ->paginate(50)
            ->withQueryString();

        $services->getCollection()->transform(function (Service $s) {
            $sizeMb = $s->face_value_unit === 'GB' ? (float)$s->face_value * 1000 : (float)$s->face_value;
            $days = null;
            if (preg_match('/(\d+)\s*(?:day|days)/i', $s->name, $m)) { $days = (int)$m[1]; }
            elseif (preg_match('/(\d+)\s*(?:day|days)/i', $s->description ?? '', $m)) { $days = (int)$m[1]; }
            elseif (preg_match('/weekly/i', $s->name)) { $days = 7; }
            elseif (preg_match('/monthly|30days|30\s*days/i', $s->name)) { $days = 30; }
            elseif (preg_match('/yearly|365/i', $s->name)) { $days = 365; }
            else { $days = 30; }

            if ($days <= 1) $validity = 'Daily';
            elseif ($days <= 7) $validity = 'Weekly';
            elseif ($days <= 31) $validity = 'Monthly';
            else $validity = 'Yearly';

            $detected = SocialBundleDetector::detect($s->name, $sizeMb, (float)$s->selling_price, $days, $s->type_or_subcategory ?? '');
            $s->auto_social = $detected;
            $s->validity_days = $days;
            $s->validity_group = $validity;
            $s->size_mb = $sizeMb;
            return $s;
        });

        $socialCount = Service::where('is_social', true)->count();
        $smallCount = Service::where('category','data')->where(function($q){
            $q->where(function($q2){ $q2->where('face_value_unit','MB')->where('face_value','<',500); })
              ->orWhere(function($q2){ $q2->where('face_value_unit','GB')->where('face_value','<',0.5); });
        })->count();
        $totalData = Service::where('category', 'data')->count();
        $filteredData = Service::where('category','data')->where('is_social', false)->where(function($q){
            $q->where(function($q2){ $q2->where('face_value_unit','MB')->where('face_value','>=',500); })
              ->orWhere(function($q2){ $q2->where('face_value_unit','GB')->where('face_value','>=',0.5); });
        })->count();

        $unmappedCount = Service::doesntHave('providerCodes')->count();

        $providers = \App\Models\ApiProvider::where('is_active', true)->orderByDesc('priority')->get();
        $types = Service::select('type_or_subcategory')->distinct()->whereNotNull('type_or_subcategory')->orderBy('type_or_subcategory')->pluck('type_or_subcategory');

        return view('admin.services.index', [
            'services'  => $services,
            'socialCount' => $socialCount,
            'smallCount' => $smallCount,
            'unmappedCount' => $unmappedCount,
            'filteredData' => $filteredData,
            'totalData' => $totalData,
            'providers' => $providers,
            'types' => $types,
            'summary'   => Service::selectRaw('category, COUNT(*) as cnt, SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) as active_cnt, SUM(CASE WHEN is_social = 1 THEN 1 ELSE 0 END) as social_cnt')
                ->groupBy('category')->get()->keyBy('category'),
        ]);
    }

    public function cleanupSmallAndSocial(Request $request): RedirectResponse
    {
        // Permanent delete: <500MB and all social for data category
        $smallQuery = Service::where('category','data')->where(function($q){
            $q->where(function($q2){ $q2->where('face_value_unit','MB')->where('face_value','<',500); })
              ->orWhere(function($q2){ $q2->where('face_value_unit','GB')->where('face_value','<',0.5); });
        });
        $smallCount = $smallQuery->count();
        $socialCount = Service::where('category','data')->where('is_social', true)->count();

        // Also auto-detected social that are not flagged yet
        $autoSocialIds = [];
        Service::where('category','data')->where('is_social', false)->chunk(200, function($chunk) use (&$autoSocialIds){
            foreach($chunk as $s){
                $sizeMb = $s->face_value_unit === 'GB' ? (float)$s->face_value * 1000 : (float)$s->face_value;
                $days = null;
                if (preg_match('/(\d+)\s*(?:day|days)/i', $s->name, $m)) $days = (int)$m[1];
                $det = SocialBundleDetector::detect($s->name, $sizeMb, (float)$s->selling_price, $days, $s->type_or_subcategory ?? '');
                if ($det['is_social']) $autoSocialIds[] = $s->id;
            }
        });

        // Delete
        $deletedSmall = 0;
        $deletedSocial = 0;
        if ($request->input('confirm') === 'yes') {
            $deletedSmall = Service::where('category','data')->where(function($q){
                $q->where(function($q2){ $q2->where('face_value_unit','MB')->where('face_value','<',500); })
                  ->orWhere(function($q2){ $q2->where('face_value_unit','GB')->where('face_value','<',0.5); });
            })->delete();
            $deletedSocial = Service::where('category','data')->where('is_social', true)->delete();
            if (!empty($autoSocialIds)) {
                $deletedSocial += Service::whereIn('id', $autoSocialIds)->delete();
            }
            return back()->with('admin.success', "Cleanup done: deleted {$deletedSmall} <500MB plans and {$deletedSocial} social plans (including auto-detected).");
        }

        return back()->with('admin.success', "Found {$smallCount} plans <500MB and {$socialCount} flagged social + ".count($autoSocialIds)." auto-detected social (".implode(', ', array_slice($autoSocialIds,0,10))."). Add ?confirm=yes to delete permanently.");
    }

    /**
     * Permanently delete every service that has NO provider mappings ("Not mapped").
     * Services mapped to at least one provider are never touched.
     */
    public function cleanupUnmapped(): RedirectResponse
    {
        $deleted = 0;
        Service::doesntHave('providerCodes')->chunkById(100, function ($chunk) use (&$deleted) {
            foreach ($chunk as $service) {
                // Safety: drop any stray codes first, then the service itself
                $service->providerCodes()->delete();
                $service->delete();
                $deleted++;
            }
        });

        return back()->with('admin.success', "Deleted {$deleted} not-mapped service(s). All remaining services have at least one provider mapping.");
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $validated = $request->validate([
            'selling_price' => ['required', 'numeric', 'min:0'],
            'cost_price'    => ['required', 'numeric', 'min:0'],
            'status'        => ['required', 'in:active,inactive'],
            'is_social'     => ['sometimes', 'boolean'],
            'social_type'   => ['nullable', 'string', 'max:30'],
            'social_label'  => ['nullable', 'string', 'max:80'],
            'social_badge'  => ['nullable', 'string', 'max:30'],
            'social_description' => ['nullable', 'string', 'max:255'],
            'description'   => ['nullable', 'string', 'max:255'],
        ]);

        if ((float) $validated['selling_price'] < (float) $validated['cost_price']) {
            return back()->withInput()->withErrors([
                'selling_price' => 'Selling price cannot be below the cost price (loss-making plan).',
            ]);
        }

        $validated['is_social'] = $request->has('is_social') ? (bool)$request->input('is_social') : $service->is_social;

        if ($validated['is_social'] && empty($validated['social_label'])) {
            $sizeMb = $service->face_value_unit === 'GB' ? (float)$service->face_value * 1000 : (float)$service->face_value;
            $days = null;
            if (preg_match('/(\d+)\s*(?:day|days)/i', $service->name, $m)) { $days = (int)$m[1]; }
            $detected = SocialBundleDetector::detect($service->name, $sizeMb, (float)$validated['selling_price'], $days, $service->type_or_subcategory ?? '');
            if ($detected['is_social']) {
                $validated['social_label'] = $validated['social_label'] ?? $detected['label'];
                $validated['social_badge'] = $validated['social_badge'] ?? $detected['badge'];
                $validated['social_type'] = $validated['social_type'] ?? $detected['type'];
                $validated['social_description'] = $validated['social_description'] ?? 'Works only on '.$detected['label'].' - not for general browsing';
            } else {
                $validated['social_label'] = $validated['social_label'] ?? 'Social Bundle';
                $validated['social_badge'] = $validated['social_badge'] ?? 'SOCIAL ONLY';
                $validated['social_type'] = $validated['social_type'] ?? 'MANUAL';
                $validated['social_description'] = $validated['social_description'] ?? 'Works only on specific social apps';
            }
        }

        if (!$validated['is_social']) {
            $validated['social_type'] = null;
            $validated['social_label'] = null;
            $validated['social_badge'] = null;
            $validated['social_description'] = null;
        }

        $service->update($validated);

        $msg = $service->name.' updated - now sells at N'.number_format((float) $validated['selling_price'], 2);
        if ($validated['is_social']) {
            $msg .= ' - marked as SOCIAL ('.$validated['social_label'].')';
        }

        return back()->with('admin.success', $msg);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category'              => ['required', 'in:data,airtime,cable,electricity,education'],
            'network_or_provider'   => ['required', 'string', 'max:60'],
            'type_or_subcategory'   => ['nullable', 'string', 'max:60'],
            'name'                  => ['required', 'string', 'max:120'],
            'plan_code'             => ['nullable', 'string', 'max:80'],
            'face_value'            => ['nullable', 'numeric', 'min:0'],
            'face_value_unit'       => ['nullable', 'in:GB,MB,NGN,DAY,PIN'],
            'cost_price'            => ['required', 'numeric', 'min:0'],
            'selling_price'         => ['required', 'numeric', 'min:0'],
            'is_social'             => ['sometimes', 'boolean'],
            'social_type'           => ['nullable', 'string', 'max:30'],
            'social_label'          => ['nullable', 'string', 'max:80'],
            'social_badge'          => ['nullable', 'string', 'max:30'],
        ]);

        if ((float) $validated['selling_price'] < (float) $validated['cost_price']) {
            return back()->withInput()->withErrors([
                'selling_price' => 'Selling price cannot be below the cost price (loss-making plan).',
            ]);
        }

        $subcategory = isset($validated['type_or_subcategory'])
            ? strtoupper($validated['type_or_subcategory'])
            : null;

        if ($validated['category'] === 'airtime') {
            $subcategory = $subcategory ?: 'VTU';
            if (! in_array($subcategory, ['VTU', 'SHARE_SELL'], true)) {
                return back()->withInput()
                    ->withErrors(['type_or_subcategory' => 'Airtime subcategory must be VTU or SHARE_SELL']);
            }
        }

        if ($validated['category'] === 'electricity') {
            $subcategory = $subcategory ?: 'PREPAID';
            if (! in_array($subcategory, ['PREPAID', 'POSTPAID'], true)) {
                return back()->withInput()
                    ->withErrors(['type_or_subcategory' => 'Electricity subcategory must be PREPAID or POSTPAID.']);
            }
        }

        $serviceKey = [
            'category'            => $validated['category'],
            'network_or_provider' => strtoupper($validated['network_or_provider']),
            'type_or_subcategory' => $subcategory,
            'name'                => $validated['name'],
        ];

        try {
            $service = Service::firstOrCreate(
                $serviceKey,
                [
                    'plan_code'      => $validated['plan_code'] ?? null,
                    'face_value'     => $validated['face_value'] ?? null,
                    'face_value_unit'=> $validated['face_value_unit'] ?? 'NGN',
                    'cost_price'     => $validated['cost_price'],
                    'selling_price'  => $validated['selling_price'],
                    'status'         => 'active',
                    'is_social'      => $validated['is_social'] ?? false,
                    'social_type'    => $validated['social_type'] ?? null,
                    'social_label'   => $validated['social_label'] ?? null,
                    'social_badge'   => $validated['social_badge'] ?? null,
                ],
            );
        } catch (\Illuminate\Database\QueryException $e) {
            // Duplicate entry safety net: reuse the existing service instead of a 500
            $service = Service::where($serviceKey)->first();
            if (! $service) {
                throw $e;
            }
        }

        $wasRecentlyCreated = $service->wasRecentlyCreated;
        $selectedProviderIds = $request->input('provider_ids', []);
        $mapToAllSandbox = $request->boolean('map_to_sandbox');
        $providersToMap = collect();

        if (!empty($selectedProviderIds)) {
            $providersToMap = \App\Models\ApiProvider::whereIn('id', $selectedProviderIds)
                ->where('is_active', true)
                ->get();
        } elseif ($mapToAllSandbox) {
            $providersToMap = \App\Models\ApiProvider::where('is_active', true)
                ->where('is_sandbox', true)
                ->whereExists(function ($q) use ($service) {
                    $q->selectRaw(1)->from('provider_service_codes')
                        ->join('services', 'services.id', '=', 'provider_service_codes.service_id')
                        ->whereColumn('provider_service_codes.api_provider_id', 'api_providers.id')
                        ->where('services.category', $service->category);
                })
                ->get();
        }

        $mappedCount = 0;
        $mappedNames = [];
        foreach ($providersToMap as $p) {
            $code = \App\Models\ProviderServiceCode::firstOrCreate(
                ['service_id' => $service->id, 'api_provider_id' => $p->id],
                ['provider_plan_code' => $service->plan_code ?? 'GEN-'.$service->id, 'is_active' => true],
            );
            if ($code->wasRecentlyCreated) {
                $mappedCount++;
                $mappedNames[] = $p->name;
            }
        }

        $message = $wasRecentlyCreated ? 'Service '.$service->name.' created' : 'Service '.$service->name.' already exists';
        if ($mappedCount > 0) {
            $message .= ' and mapped to '.implode(', ', $mappedNames).' ('.$mappedCount.' providers). Now set Data ID in each provider Plans page.';
        } else {
            $message .= '. Now go to Providers -> Plans to map Data ID for each provider you want.';
        }

        return back()->with('admin.success', $message);
    }

    public function toggle(Service $service): RedirectResponse
    {
        $service->update(['status' => $service->status === 'active' ? 'inactive' : 'active']);
        return back()->with('admin.success', $service->name.' is now '.$service->status.'.');
    }

    public function toggleSocial(Request $request, Service $service): RedirectResponse
    {
        $request->validate([
            'social_type' => ['nullable', 'string', 'max:30'],
            'social_label' => ['nullable', 'string', 'max:80'],
            'social_badge' => ['nullable', 'string', 'max:30'],
        ]);

        if ($service->is_social) {
            $service->update([
                'is_social' => false,
                'social_type' => null,
                'social_label' => null,
                'social_badge' => null,
                'social_description' => null,
            ]);
            return back()->with('admin.success', $service->name.' is no longer marked as SOCIAL - now shows as regular data.');
        } else {
            $sizeMb = $service->face_value_unit === 'GB' ? (float)$service->face_value * 1000 : (float)$service->face_value;
            $days = null;
            if (preg_match('/(\d+)\s*(?:day|days)/i', $service->name, $m)) { $days = (int)$m[1]; }
            $detected = SocialBundleDetector::detect($service->name, $sizeMb, (float)$service->selling_price, $days, $service->type_or_subcategory ?? '');

            $service->update([
                'is_social' => true,
                'social_type' => $request->input('social_type') ?: ($detected['type'] ?: 'MANUAL'),
                'social_label' => $request->input('social_label') ?: ($detected['label'] ?: 'Social Bundle'),
                'social_badge' => $request->input('social_badge') ?: ($detected['badge'] ?: 'SOCIAL ONLY'),
                'social_description' => 'Works only on '.($request->input('social_label') ?: $detected['label']).' - not for general browsing',
            ]);
            return back()->with('admin.success', $service->name.' marked as SOCIAL - '.$service->social_label);
        }
    }

    public function bulkMarkSocial(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:services,id'],
        ]);

        $count = 0;
        foreach ($validated['ids'] as $id) {
            $service = Service::find($id);
            if (!$service || $service->is_social) continue;
            $sizeMb = $service->face_value_unit === 'GB' ? (float)$service->face_value * 1000 : (float)$service->face_value;
            $days = null;
            if (preg_match('/(\d+)\s*(?:day|days)/i', $service->name, $m)) { $days = (int)$m[1]; }
            $detected = SocialBundleDetector::detect($service->name, $sizeMb, (float)$service->selling_price, $days, $service->type_or_subcategory ?? '');
            if ($detected['is_social']) {
                $service->update([
                    'is_social' => true,
                    'social_type' => $detected['type'],
                    'social_label' => $detected['label'],
                    'social_badge' => $detected['badge'],
                    'social_description' => 'Works only on '.$detected['label'],
                ]);
                $count++;
            }
        }

        return back()->with('admin.success', 'Marked '.$count.' plans as SOCIAL bundles');
    }

    public function bulkUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bulk_ids' => ['required', 'array', 'min:1'],
            'bulk_ids.*' => ['integer', 'exists:services,id'],
            'bulk_cost_action' => ['nullable', 'in:keep,set,add,sub,percent_add,percent_sub'],
            'bulk_cost_value' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'bulk_sell_action' => ['nullable', 'in:keep,set,add,sub,percent_add,percent_sub'],
            'bulk_sell_value' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'bulk_description' => ['nullable', 'string', 'max:255'],
            'bulk_social_action' => ['nullable', 'in:keep,mark_social,unmark_social'],
            'bulk_social_label' => ['nullable', 'string', 'max:80'],
            'bulk_social_badge' => ['nullable', 'string', 'max:30'],
            'bulk_status_action' => ['nullable', 'in:keep,active,inactive'],
            'bulk_provider_action' => ['nullable', 'in:keep,activate,deactivate'],
            'bulk_provider_id' => ['nullable', 'integer', 'exists:api_providers,id'],
        ]);

        $ids = $validated['bulk_ids'];
        $services = Service::whereIn('id', $ids)->get();
        $updated = 0;
        $skippedLoss = 0;

        foreach ($services as $service) {
            $changes = [];

            $costAction = $validated['bulk_cost_action'] ?? 'keep';
            $costVal = $validated['bulk_cost_value'] ?? null;
            if ($costAction !== 'keep' && $costVal !== null && $costVal !== '') {
                $current = (float) $service->cost_price;
                $new = $current;
                if ($costAction === 'set') $new = (float) $costVal;
                elseif ($costAction === 'add') $new = $current + (float) $costVal;
                elseif ($costAction === 'sub') $new = max(0, $current - (float) $costVal);
                elseif ($costAction === 'percent_add') $new = $current * (1 + (float)$costVal/100);
                elseif ($costAction === 'percent_sub') $new = $current * (1 - (float)$costVal/100);
                $changes['cost_price'] = round($new, 2);
            }

            $sellAction = $validated['bulk_sell_action'] ?? 'keep';
            $sellVal = $validated['bulk_sell_value'] ?? null;
            if ($sellAction !== 'keep' && $sellVal !== null && $sellVal !== '') {
                $current = (float) $service->selling_price;
                $new = $current;
                if ($sellAction === 'set') $new = (float) $sellVal;
                elseif ($sellAction === 'add') $new = $current + (float) $sellVal;
                elseif ($sellAction === 'sub') $new = max(0, $current - (float) $sellVal);
                elseif ($sellAction === 'percent_add') $new = $current * (1 + (float)$sellVal/100);
                elseif ($sellAction === 'percent_sub') $new = $current * (1 - (float)$sellVal/100);

                // Never apply a loss-making price: compare against the cost
                // after this same bulk operation (cost may be changed above).
                $effectiveCost = (float) ($changes['cost_price'] ?? $service->cost_price);
                if ($new >= $effectiveCost) {
                    $changes['selling_price'] = round($new, 2);
                } else {
                    $skippedLoss++;
                }
            }

            if (array_key_exists('bulk_description', $validated) && $validated['bulk_description'] !== null && $validated['bulk_description'] !== '') {
                $changes['description'] = trim($validated['bulk_description']);
            }

            $socialAction = $validated['bulk_social_action'] ?? 'keep';
            if ($socialAction === 'mark_social') {
                $changes['is_social'] = true;
                if (!empty($validated['bulk_social_label'])) {
                    $changes['social_label'] = trim($validated['bulk_social_label']);
                } elseif (empty($service->social_label)) {
                    $changes['social_label'] = 'Social Bundle';
                }
                if (!empty($validated['bulk_social_badge'])) {
                    $changes['social_badge'] = trim($validated['bulk_social_badge']);
                } elseif (empty($service->social_badge)) {
                    $changes['social_badge'] = 'SOCIAL ONLY';
                }
            } elseif ($socialAction === 'unmark_social') {
                $changes['is_social'] = false;
                $changes['social_label'] = null;
                $changes['social_badge'] = null;
                $changes['social_type'] = null;
                $changes['social_description'] = null;
            } else {
                if (!empty($validated['bulk_social_label'])) {
                    $changes['social_label'] = trim($validated['bulk_social_label']);
                }
                if (!empty($validated['bulk_social_badge'])) {
                    $changes['social_badge'] = trim($validated['bulk_social_badge']);
                }
            }

            $statusAction = $validated['bulk_status_action'] ?? 'keep';
            if ($statusAction === 'active') $changes['status'] = 'active';
            elseif ($statusAction === 'inactive') $changes['status'] = 'inactive';

            if ($changes !== []) {
                $service->update($changes);
                $updated++;
            }

            $provAction = $validated['bulk_provider_action'] ?? 'keep';
            $provId = $validated['bulk_provider_id'] ?? null;
            if ($provAction !== 'keep' && $provId) {
                $mapping = \App\Models\ProviderServiceCode::where('service_id', $service->id)
                    ->where('api_provider_id', $provId)->first();
                if ($mapping) {
                    if ($provAction === 'activate' && !$mapping->is_active) {
                        $mapping->update(['is_active' => true]);
                        $updated++;
                    } elseif ($provAction === 'deactivate' && $mapping->is_active) {
                        $mapping->update(['is_active' => false]);
                        $updated++;
                    }
                }
            }
        }

        $msg = 'Bulk updated '.$updated.' field(s) across '.count($services).' services.';
        if ($skippedLoss > 0) {
            $msg .= " {$skippedLoss} selling price(s) skipped: would have been below cost.";
        }

        return back()->with('admin.success', $msg);
    }

    public function bulkDelete(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bulk_ids' => ['required', 'array', 'min:1'],
            'bulk_ids.*' => ['integer', 'exists:services,id'],
            'bulk_provider_id' => ['nullable', 'integer', 'exists:api_providers,id'],
            'delete_mode' => ['required', 'in:service,mapping'],
        ]);

        $ids = $validated['bulk_ids'];
        $providerId = $validated['bulk_provider_id'] ?? null;
        $mode = $validated['delete_mode'];

        $deleted = 0;
        if ($mode === 'mapping' && $providerId) {
            // Delete only provider mappings (remove plan from provider)
            $deleted = \App\Models\ProviderServiceCode::whereIn('service_id', $ids)
                ->where('api_provider_id', $providerId)
                ->delete();
            return back()->with('admin.success', "Bulk deleted {$deleted} provider mappings from provider ID {$providerId} (services remain).");
        } else {
            // Delete services completely
            $services = Service::whereIn('id', $ids)->get();
            foreach ($services as $s) {
                $s->providerCodes()->delete();
                $s->delete();
                $deleted++;
            }
            return back()->with('admin.success', "Bulk deleted {$deleted} services completely (including all provider mappings).");
        }
    }

    public function destroy(Service $service): RedirectResponse
    {
        $name = $service->name;
        $service->providerCodes()->delete();
        $service->delete();
        return back()->with('admin.success', 'Service '.$name.' removed along with its provider mappings.');
    }
}
