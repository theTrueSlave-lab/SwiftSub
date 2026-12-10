<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiProvider;
use App\Models\ProviderServiceCode;
use App\Services\ProviderLiveBalanceService;
use App\Services\VendorRouterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApiProviderController extends Controller
{
    public function __construct(
        private readonly VendorRouterService $router,
        private readonly ProviderLiveBalanceService $liveBalance
    ) {}

    public function index(): View
    {
        $providers = ApiProvider::withCount('serviceCodes as mappings')
            ->orderByDesc('priority')
            ->get();
        $balances = $this->liveBalance->getAllLiveBalances($providers);
        return view('admin.providers.index', ['providers' => $providers, 'balances' => $balances]);
    }

    public function balance(ApiProvider $provider): RedirectResponse
    {
        \Illuminate\Support\Facades\Cache::forget('provider_live_balance_'.$provider->id);
        \Illuminate\Support\Facades\Cache::forget('provider_balance_'.$provider->id);
        $result = $this->liveBalance->fetchRemoteBalance($provider);
        if ($result['ok'] && $result['balance'] !== null) {
            return back()->with('admin.success', "Live balance for {$provider->name}: N".number_format($result['balance'], 2)." ({$result['message']})");
        }
        $last = $this->liveBalance->getLiveBalance($provider);
        if ($last !== null) {
            return back()->with('admin.error', $result['message']." - Last known balance: N".number_format($last,2)." (from last purchase).");
        }
        return back()->with('admin.error', "Could not fetch balance for {$provider->name}: ".$result['message']);
    }

    private function allowedCategories(string $driver): array
    {
        return in_array($driver, ApiProvider::TOKEN_VTU_DRIVERS, true)
            ? ['data', 'airtime', 'education']
            : ['data', 'airtime', 'cable', 'electricity', 'education'];
    }

    public function store(Request $request): RedirectResponse
    {
        $driver = (string) $request->input('driver', ApiProvider::DRIVER_GENERIC);
        $request->merge(['base_url' => $this->normalizeUrl((string) $request->input('base_url'))]);
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:120'],
            'slug'       => ['required', 'string', 'max:60', 'alpha_dash', 'unique:api_providers,slug'],
            'driver'     => ['nullable', 'in:'.implode(',', array_keys(ApiProvider::DRIVERS))],
            'base_url'   => ['required', 'url', 'max:190', 'starts_with:https://'],
            'api_key'    => ['required', 'string', 'max:500'],
            'secret_key' => ['nullable', 'string', 'max:500'],
            'priority'   => ['required', 'integer', 'min:0', 'max:999'],
            'is_sandbox' => ['nullable', 'boolean'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['in:'.implode(',', $this->allowedCategories($driver))],
            'network_ids'   => ['nullable', 'array'],
            'network_ids.*' => ['nullable', 'string', 'max:10'],
        ]);

        if (! in_array($driver, ApiProvider::TOKEN_VTU_DRIVERS, true) && empty($validated['secret_key'])) {
            return back()->withInput()->withErrors(['secret_key' => 'A secret key is required for generic providers.']);
        }

        if (empty($validated['api_key'])) {
            return back()->withInput()->withErrors(['api_key' => 'An API key/token is required.']);
        }

        $provider = ApiProvider::create([
            'name'       => $validated['name'],
            'slug'       => $validated['slug'],
            'driver'     => $driver,
            'base_url'   => rtrim($validated['base_url'], '/'),
            'api_key'    => $validated['api_key'],
            'secret_key' => $validated['secret_key'] ?? '',
            'priority'   => $validated['priority'],
            'is_active'  => true,
            'is_sandbox' => (bool) ($validated['is_sandbox'] ?? false),
            'meta'       => $this->providerMeta($request, $driver),
        ]);

        $mapped = $this->router->autoMapCategories($provider, $validated['categories']);
        $topProvider = ApiProvider::orderByDesc('priority')->first();

        return back()->with('admin.success',
            sprintf('Provider %s added (%s driver, %s) and mapped to %d services. Top is %s (priority %d).',
                $provider->name, $provider->driver, $provider->is_sandbox ? 'sandbox' : 'LIVE', $mapped,
                $topProvider->name, $topProvider->priority));
    }

    public function edit(ApiProvider $provider): View
    {
        return view('admin.providers.edit', [
            'provider'         => $provider,
            'allowedCategories'=> $this->allowedCategories($provider->driver),
            'mappedCategories' => $provider->serviceCodes()->join('services', 'services.id', '=', 'provider_service_codes.service_id')
                ->pluck('services.category')->unique()->values()->all(),
        ]);
    }

    public function update(Request $request, ApiProvider $provider): RedirectResponse
    {
        $driver = (string) $request->input('driver', $provider->driver);
        $request->merge(['base_url' => $this->normalizeUrl((string) $request->input('base_url'))]);
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:120'],
            'driver'     => ['nullable', 'in:'.implode(',', array_keys(ApiProvider::DRIVERS))],
            'base_url'   => ['required', 'url', 'max:190', 'starts_with:https://'],
            'api_key'    => ['nullable', 'string', 'max:500'],
            'secret_key' => ['nullable', 'string', 'max:500'],
            'priority'   => ['required', 'integer', 'min:0', 'max:999'],
            'is_sandbox' => ['nullable', 'boolean'],
            'categories.*' => ['in:'.implode(',', $this->allowedCategories($driver))],
            'network_ids'   => ['nullable', 'array'],
            'network_ids.*' => ['nullable', 'string', 'max:10'],
        ]);

        if (! in_array($driver, ApiProvider::TOKEN_VTU_DRIVERS, true) && empty($validated['secret_key'] ?? '') && empty($provider->secret_key)) {
            return back()->withInput()->withErrors(['secret_key' => 'A secret key is required for generic providers.']);
        }

        $goingLive = ! (bool) ($validated['is_sandbox'] ?? false);
        $effectiveKey = ($validated['api_key'] ?? '') !== '' ? $validated['api_key'] : $provider->api_key;
        if ($goingLive && empty($effectiveKey)) {
            return back()->withInput()->withErrors(['api_key' => "Paste your {$provider->name} API token before disabling Sandbox."]);
        }

        $provider->update([
            'name'       => $validated['name'],
            'driver'     => $driver,
            'base_url'   => rtrim($validated['base_url'], '/'),
            'priority'   => (int) ($validated['priority'] ?? $provider->priority),
            'is_sandbox' => (bool) ($validated['is_sandbox'] ?? false),
            'api_key'    => ($validated['api_key'] ?? '') !== '' ? $validated['api_key'] : $provider->api_key,
            'secret_key' => ($validated['secret_key'] ?? '') !== '' ? $validated['secret_key'] : $provider->secret_key,
            'meta'       => $this->providerMeta($request, $driver, $provider),
        ]);

        // FIX: Priority change was re-mapping ALL services in checked categories, undoing manual deletions.
        // Now: only auto-map categories that are NEWLY added (not previously mapped). Existing categories stay untouched.
        $mapped = 0;
        if ($request->filled('categories')) {
            $requestedCategories = (array) $request->input('categories');
            // Previously mapped categories from existing mappings
            $previouslyMapped = $provider->serviceCodes()
                ->join('services', 'services.id', '=', 'provider_service_codes.service_id')
                ->pluck('services.category')->unique()->values()->all();

            $newCategories = array_diff($requestedCategories, $previouslyMapped);
            if (!empty($newCategories)) {
                $mapped = $this->router->autoMapCategories($provider, $newCategories);
            }
            // If user unchecked a category, we do NOT auto-delete — manual delete via mappings page is safer.
        }

        return redirect()->route('admin.providers.edit', $provider)
            ->with('admin.success', "Provider {$provider->name} updated".($mapped ? " - {$mapped} new mappings added for new categories (".implode(', ', $newCategories ?? [])."). Priority change does not remap." : ' — priority saved, no remapping (your deletions kept).'));
    }

    public function mappings(ApiProvider $provider): View
    {
        $codes = ProviderServiceCode::where('api_provider_id', $provider->id)
            ->join('services', 'services.id', '=', 'provider_service_codes.service_id')
            ->orderBy('services.category')
            ->orderBy('services.network_or_provider')
            ->orderBy('services.face_value')
            ->select('provider_service_codes.*', 'services.name as service_name',
                'services.category', 'services.network_or_provider',
                'services.selling_price', 'services.status as service_status', 'services.face_value', 'services.type_or_subcategory',
                'services.description', 'services.is_social', 'services.social_label', 'services.social_badge', 'services.social_type', 'services.social_description')
            ->get();

        $mappedServiceIds = $codes->pluck('service_id')->all();
        $availableServices = \App\Models\Service::whereNotIn('id', $mappedServiceIds)
            ->orderBy('category')->orderBy('network_or_provider')->orderBy('face_value')
            ->get(['id','name','category','network_or_provider','face_value','selling_price','status','is_social','social_label','description']);

        return view('admin.providers.mappings', [
            'provider' => $provider,
            'codes' => $codes,
            'availableServices' => $availableServices,
        ]);
    }

    public function addMapping(Request $request, ApiProvider $provider): RedirectResponse
    {
        $isNewService = $request->input('service_id') === 'new' || $request->boolean('create_new_service');

        if ($isNewService) {
            $validated = $request->validate([
                'provider_plan_code' => ['required', 'string', 'max:60'],
                'vendor_cost' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
                'is_active' => ['nullable', 'boolean'],
                'category' => ['required', 'in:data,airtime,cable,electricity,education'],
                'network_or_provider' => ['required', 'string', 'max:60'],
                'type_or_subcategory' => ['nullable', 'string', 'max:60'],
                'name' => ['required', 'string', 'max:120'],
                'plan_code' => ['nullable', 'string', 'max:80'],
                'face_value' => ['nullable', 'numeric', 'min:0'],
                'face_value_unit' => ['nullable', 'in:GB,MB,NGN,DAY,PIN'],
                'cost_price' => ['required', 'numeric', 'min:0'],
                'selling_price' => ['required', 'numeric', 'min:0'],
                'is_social' => ['sometimes', 'boolean'],
                'description' => ['nullable', 'string', 'max:255'],
                'social_label' => ['nullable', 'string', 'max:80'],
                'social_badge' => ['nullable', 'string', 'max:30'],
            ]);

            if ($provider->isTokenVtuDriver() && !is_numeric($validated['provider_plan_code'])) {
                return back()->withErrors(['provider_plan_code' => 'Plan IDs for this provider must be numeric.'])->withInput();
            }

            $subcategory = isset($validated['type_or_subcategory']) ? strtoupper($validated['type_or_subcategory']) : null;
            if ($validated['category'] === 'airtime') $subcategory = $subcategory ?: 'VTU';
            if ($validated['category'] === 'electricity') $subcategory = $subcategory ?: 'PREPAID';

            $service = \App\Models\Service::firstOrCreate(
                [
                    'category' => $validated['category'],
                    'network_or_provider' => strtoupper($validated['network_or_provider']),
                    'type_or_subcategory' => $subcategory,
                    'name' => $validated['name'],
                ],
                [
                    'plan_code' => $validated['plan_code'] ?? null,
                    'face_value' => $validated['face_value'] ?? null,
                    'face_value_unit' => $validated['face_value_unit'] ?? 'NGN',
                    'cost_price' => $validated['cost_price'],
                    'selling_price' => $validated['selling_price'],
                    'status' => 'active',
                    'is_social' => $request->has('is_social') ? (bool)$request->input('is_social') : false,
                    'description' => $validated['description'] ?? null,
                    'social_label' => $validated['social_label'] ?? null,
                    'social_badge' => $validated['social_badge'] ?? null,
                ]
            );
            $serviceExisted = ! $service->wasRecentlyCreated;
            if ($serviceExisted) {
                // Cheapest-wins: if same plan added under another provider, keep cheapest selling_price for user display
                // Cost_price will be recomputed as cheapest vendor_cost after mapping creation
                $newSelling = (float) $validated['selling_price'];
                $existingSelling = (float) $service->selling_price;
                $cheapestSelling = min($existingSelling, $newSelling);

                $service->update([
                    'cost_price' => $validated['cost_price'], // temporary, will be overwritten by cheapest vendor_cost below
                    'selling_price' => $cheapestSelling,
                    'face_value' => $validated['face_value'] ?? $service->face_value,
                    'face_value_unit' => $validated['face_value_unit'] ?? $service->face_value_unit,
                    'description' => $validated['description'] ?? $service->description,
                ]);
            }

            $planCode = trim($validated['provider_plan_code']);
            $existingSamePlan = ProviderServiceCode::where('api_provider_id', $provider->id)->where('provider_plan_code', $planCode)->count();
            $overwrittenCount = 0;
            if ($existingSamePlan > 0) {
                $overwrittenCount = $existingSamePlan;
                ProviderServiceCode::where('api_provider_id', $provider->id)->where('provider_plan_code', $planCode)->delete();
            }

            $mapping = ProviderServiceCode::create([
                'api_provider_id' => $provider->id,
                'service_id' => $service->id,
                'provider_plan_code' => $planCode,
                'vendor_cost' => isset($validated['vendor_cost']) ? round((float)$validated['vendor_cost'],2) : round((float)$validated['cost_price'],2),
                'is_active' => (bool)($validated['is_active'] ?? true),
            ]);

            // Cheapest vendor_cost → service cost_price (so margin calc uses cheapest provider)
            $cheapestVendor = ProviderServiceCode::where('service_id', $service->id)->where('is_active', true)->whereNotNull('vendor_cost')->min('vendor_cost');
            if ($cheapestVendor !== null) {
                \App\Models\Service::where('id', $service->id)->update(['cost_price' => $cheapestVendor]);
            }

            $msg = ($serviceExisted ? "Service '{$service->name}' (#{$service->id}) already existed - cheapest price kept (#{$service->id})" : "New service '{$service->name}' created")." and mapped to {$provider->name} with plan ID {$mapping->provider_plan_code}";
            if ($overwrittenCount > 0) $msg .= " - overwritten/deleted {$overwrittenCount} existing plan(s) with same ID {$planCode}";
            return back()->with('admin.success', $msg);
        }

        $validated = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'provider_plan_code' => ['required', 'string', 'max:60'],
            'vendor_cost' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $planCode = trim($validated['provider_plan_code']);
        $overwrittenCount = 0;
        $existingSamePlan = ProviderServiceCode::where('api_provider_id', $provider->id)->where('provider_plan_code', $planCode)->count();
        if ($existingSamePlan > 0) {
            $overwrittenCount = $existingSamePlan;
            ProviderServiceCode::where('api_provider_id', $provider->id)->where('provider_plan_code', $planCode)->delete();
        }

        $exists = ProviderServiceCode::where('api_provider_id', $provider->id)->where('service_id', $validated['service_id'])->exists();
        if ($exists) {
            return back()->with('admin.error', 'This service is already mapped to this provider. Edit its plan ID instead.');
        }

        if ($provider->isTokenVtuDriver() && !is_numeric($validated['provider_plan_code'])) {
            return back()->withErrors(['provider_plan_code' => 'Plan IDs for this provider must be numeric.'])->withInput();
        }

        ProviderServiceCode::create([
            'api_provider_id' => $provider->id,
            'service_id' => $validated['service_id'],
            'provider_plan_code' => $planCode,
            'vendor_cost' => isset($validated['vendor_cost']) ? round((float)$validated['vendor_cost'],2) : null,
            'is_active' => (bool)($validated['is_active'] ?? true),
        ]);

        $cheapest = ProviderServiceCode::where('service_id', $validated['service_id'])->where('is_active', true)->whereNotNull('vendor_cost')->min('vendor_cost');
        if ($cheapest !== null) {
            \App\Models\Service::where('id', $validated['service_id'])->update(['cost_price' => $cheapest]);
        }

        $msg = 'Service added to '.$provider->name.' with plan ID '.$planCode;
        if ($overwrittenCount > 0) $msg .= " - overwritten/deleted {$overwrittenCount} existing plan(s) with same ID";
        return back()->with('admin.success', $msg);
    }

    public function destroyMapping(ApiProvider $provider, ProviderServiceCode $code): RedirectResponse
    {
        if ($code->api_provider_id !== $provider->id) abort(404);
        $serviceName = $code->service?->name ?? 'Service #'.$code->service_id;
        $code->delete();
        return back()->with('admin.success', "Removed {$serviceName} (plan {$code->provider_plan_code}) from {$provider->name}");
    }

    public function bulkDeleteMappings(Request $request, ApiProvider $provider): RedirectResponse
    {
        $validated = $request->validate([
            'bulk_ids' => ['required', 'array', 'min:1'],
            'bulk_ids.*' => ['integer', 'exists:provider_service_codes,id'],
        ]);
        $count = ProviderServiceCode::where('api_provider_id', $provider->id)
            ->whereIn('id', $validated['bulk_ids'])
            ->delete();
        return back()->with('admin.success', "Deleted {$count} plan mappings from {$provider->name}");
    }

    public function bulkUpdate(Request $request, ApiProvider $provider): RedirectResponse
    {
        $validated = $request->validate([
            'bulk_ids' => ['required', 'array', 'min:1'],
            'bulk_ids.*' => ['integer', 'exists:provider_service_codes,id'],
            'bulk_description' => ['nullable', 'string', 'max:255'],
            'bulk_social_action' => ['nullable', 'in:mark_social,unmark_social,keep'],
            'bulk_social_label' => ['nullable', 'string', 'max:80'],
            'bulk_social_badge' => ['nullable', 'string', 'max:30'],
            'bulk_pause_action' => ['nullable', 'in:pause,unpause,keep'],
        ]);

        $ids = $validated['bulk_ids'];
        $codes = ProviderServiceCode::where('api_provider_id', $provider->id)->whereIn('id', $ids)->with('service')->get();

        if ($codes->isEmpty()) {
            return back()->with('admin.error', 'No matching plans selected.');
        }

        $updated = 0;

        foreach ($codes as $code) {
            $service = $code->service;
            if (!$service) continue;

            $serviceChanges = [];

            if (array_key_exists('bulk_description', $validated) && $validated['bulk_description'] !== null && $validated['bulk_description'] !== '') {
                $desc = trim($validated['bulk_description']);
                if ($service->description !== $desc) {
                    $serviceChanges['description'] = $desc;
                }
            }

            if (($validated['bulk_social_action'] ?? 'keep') === 'mark_social') {
                $serviceChanges['is_social'] = true;
                if (!empty($validated['bulk_social_label'])) {
                    $serviceChanges['social_label'] = trim($validated['bulk_social_label']);
                } elseif (empty($service->social_label)) {
                    $serviceChanges['social_label'] = 'Social Bundle';
                }
                if (!empty($validated['bulk_social_badge'])) {
                    $serviceChanges['social_badge'] = trim($validated['bulk_social_badge']);
                } elseif (empty($service->social_badge)) {
                    $serviceChanges['social_badge'] = 'SOCIAL ONLY';
                }
            } elseif (($validated['bulk_social_action'] ?? 'keep') === 'unmark_social') {
                $serviceChanges['is_social'] = false;
                $serviceChanges['social_label'] = null;
                $serviceChanges['social_badge'] = null;
                $serviceChanges['social_type'] = null;
                $serviceChanges['social_description'] = null;
            } else {
                // keep, but if label/badge provided, update them
                if (!empty($validated['bulk_social_label'])) {
                    $serviceChanges['social_label'] = trim($validated['bulk_social_label']);
                }
                if (!empty($validated['bulk_social_badge'])) {
                    $serviceChanges['social_badge'] = trim($validated['bulk_social_badge']);
                }
            }

            if ($serviceChanges !== []) {
                $service->update($serviceChanges);
                $updated++;
            }

            // Pause action on mapping
            if (($validated['bulk_pause_action'] ?? 'keep') === 'pause' && $code->is_active) {
                $code->update(['is_active' => false]);
                $updated++;
            } elseif (($validated['bulk_pause_action'] ?? 'keep') === 'unpause' && !$code->is_active) {
                $code->update(['is_active' => true]);
                $updated++;
            }
        }

        return back()->with('admin.success', "Bulk updated {$updated} field(s) for ".count($codes)." selected plan(s) in {$provider->name}");
    }

    public function updateMappings(Request $request, ApiProvider $provider): RedirectResponse
    {
        $validated = $request->validate([
            'codes'     => ['required', 'array'],
            'codes.*'   => ['nullable', 'string', 'max:60'],
            'costs'     => ['nullable', 'array'],
            'costs.*'   => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'sells'     => ['nullable', 'array'],
            'sells.*'   => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'paused'    => ['nullable', 'array'],
            'paused.*'  => ['nullable', 'string'],
            'descriptions' => ['nullable', 'array'],
            'descriptions.*' => ['nullable', 'string', 'max:255'],
            'is_social' => ['nullable', 'array'],
            'is_social.*' => ['nullable', 'string'],
            'social_labels' => ['nullable', 'array'],
            'social_labels.*' => ['nullable', 'string', 'max:80'],
            'social_badges' => ['nullable', 'array'],
            'social_badges.*' => ['nullable', 'string', 'max:30'],
        ]);

        $numeric = $provider->isTokenVtuDriver();
        $updated = $pausedCount = 0;
        $marginWarnings = [];
        $touchedServices = [];

        foreach ($validated['codes'] as $mappingId => $code) {
            $code = trim((string) $code);
            $mapping = ProviderServiceCode::where('api_provider_id', $provider->id)->find($mappingId);
            if (! $mapping) continue;
            if ($code !== '' && $numeric && ! is_numeric($code)) {
                return back()->withErrors(["codes.{$mappingId}" => "Plan ids for this provider must be numeric - got '{$code}'."]);
            }

            $changes = [];
            if ($code !== '' && $mapping->provider_plan_code !== $code) {
                $changes['provider_plan_code'] = $code;
            }

            if (array_key_exists($mappingId, $costs = (array) ($validated['costs'] ?? []))
                && $costs[$mappingId] !== null && $costs[$mappingId] !== '') {
                $cost = round((float) $validated['costs'][$mappingId], 2);
                if ((float) $mapping->vendor_cost !== $cost) {
                    $changes['vendor_cost'] = $cost;
                }
            }

            $shouldBeActive = ! in_array((string) $mappingId, (array) ($validated['paused'] ?? []), true);
            if ($mapping->is_active !== $shouldBeActive) {
                $changes['is_active'] = $shouldBeActive;
                $shouldBeActive ? $pausedCount-- : $pausedCount++;
            }

            if ($changes !== []) {
                $mapping->update($changes);
                $updated++;
                $touchedServices[$mapping->service_id] = true;
            }

            $service = $mapping->service;
            if ($service) {
                $serviceChanges = [];

                if (array_key_exists($mappingId, $sells = (array) ($validated['sells'] ?? []))
                    && $sells[$mappingId] !== null && $sells[$mappingId] !== '') {
                    $sell = round((float) $validated['sells'][$mappingId], 2);
                    if ((float) $service->selling_price !== $sell) {
                        $serviceChanges['selling_price'] = $sell;
                        $cost = (float) ($changes['vendor_cost'] ?? $mapping->vendor_cost ?? 0);
                        if ($cost > 0 && $sell <= $cost) {
                            $marginWarnings[] = "{$service->name} sells at N{$sell} but costs N{$cost} via {$provider->name}";
                        }
                    }
                }

                if (array_key_exists($mappingId, $descs = (array) ($validated['descriptions'] ?? []))) {
                    $desc = trim((string) $descs[$mappingId]);
                    if ($service->description !== ($desc ?: null)) {
                        $serviceChanges['description'] = $desc ?: null;
                    }
                }

                $isSocial = in_array((string)$mappingId, (array)($validated['is_social'] ?? []), true);
                if ((bool)$service->is_social !== $isSocial) {
                    $serviceChanges['is_social'] = $isSocial;
                }

                if (array_key_exists($mappingId, $labels = (array) ($validated['social_labels'] ?? []))) {
                    $label = trim((string) $labels[$mappingId]);
                    if ($service->social_label !== ($label ?: null)) {
                        $serviceChanges['social_label'] = $label ?: null;
                    }
                }

                if (array_key_exists($mappingId, $badges = (array) ($validated['social_badges'] ?? []))) {
                    $badge = trim((string) $badges[$mappingId]);
                    if ($service->social_badge !== ($badge ?: null)) {
                        $serviceChanges['social_badge'] = $badge ?: null;
                    }
                }

                if (($serviceChanges['is_social'] ?? $service->is_social) && empty($serviceChanges['social_label'] ?? $service->social_label)) {
                    if (empty($service->social_label) && empty($serviceChanges['social_label'])) {
                        $serviceChanges['social_label'] = 'Social Bundle';
                        $serviceChanges['social_badge'] = $serviceChanges['social_badge'] ?? $service->social_badge ?? 'SOCIAL ONLY';
                    }
                }

                if (array_key_exists('is_social', $serviceChanges) && !$serviceChanges['is_social']) {
                    $serviceChanges['social_label'] = null;
                    $serviceChanges['social_badge'] = null;
                    $serviceChanges['social_type'] = null;
                    $serviceChanges['social_description'] = null;
                }

                if ($serviceChanges !== []) {
                    $service->update($serviceChanges);
                    $updated++;
                    $touchedServices[$service->id] = true;
                }
            }
        }

        foreach (array_keys($touchedServices) as $serviceId) {
            $cheapest = ProviderServiceCode::where('service_id', $serviceId)->where('is_active', true)->whereNotNull('vendor_cost')->min('vendor_cost');
            if ($cheapest !== null) {
                \App\Models\Service::where('id', $serviceId)->update(['cost_price' => $cheapest]);
            }
        }

        $message = "{$updated} change(s) saved for {$provider->name}";
        if ($pausedCount > 0) $message .= " - {$pausedCount} plan(s) paused for this provider";
        if ($marginWarnings !== []) $message .= '. WARNING MARGIN: '.implode('; ', $marginWarnings);

        return back()->with('admin.success', $message.'.');
    }

    public function toggle(ApiProvider $provider): RedirectResponse
    {
        $provider->update(['is_active' => ! $provider->is_active]);
        return back()->with('admin.success', "Provider {$provider->name} ".($provider->is_active ? 'enabled' : 'disabled').'.');
    }

    public function test(ApiProvider $provider): RedirectResponse
    {
        $result = $this->router->testProvider($provider);
        return back()->with($result['ok'] ? 'admin.success' : 'admin.error', "Provider test: {$result['message']}");
    }

    public function applyPricing(Request $request, ApiProvider $provider): RedirectResponse
    {
        $validated = $request->validate([
            'markup_percent' => ['required', 'numeric', 'min:0', 'max:1000'],
            'markup_base' => ['nullable', 'in:vendor_cost,cost_price'],
            'markup_round' => ['nullable', 'in:none,5,10'],
            'apply_to' => ['nullable', 'in:all,active_only'],
        ]);

        $percent = (float) $validated['markup_percent'];
        $base = $validated['markup_base'] ?? $provider->markupBase() ?? 'vendor_cost';
        $round = $validated['markup_round'] ?? $provider->markupRound() ?? 'none';
        $applyTo = $validated['apply_to'] ?? 'all';

        // Save to provider meta
        $meta = $provider->meta ?? [];
        $meta['markup_percent'] = $percent;
        $meta['markup_base'] = $base;
        $meta['markup_round'] = $round;
        $provider->update(['meta' => $meta]);

        // Get mappings
        $query = \App\Models\ProviderServiceCode::where('api_provider_id', $provider->id);
        if ($applyTo === 'active_only') {
            $query->where('is_active', true);
        }
        $codes = $query->with('service')->get();

        $updated = 0;
        foreach ($codes as $code) {
            $service = $code->service;
            if (!$service) continue;

            // Base cost: vendor_cost if set, else service cost_price
            $baseCost = null;
            if ($base === 'vendor_cost') {
                $baseCost = $code->vendor_cost !== null ? (float) $code->vendor_cost : (float) $service->cost_price;
            } else {
                $baseCost = (float) $service->cost_price;
                if ($baseCost <= 0 && $code->vendor_cost !== null) {
                    $baseCost = (float) $code->vendor_cost;
                }
            }

            if ($baseCost <= 0) continue;

            $newSell = $baseCost * (1 + $percent / 100);

            // Rounding
            if ($round === '5') {
                $newSell = ceil($newSell / 5) * 5;
            } elseif ($round === '10') {
                $newSell = ceil($newSell / 10) * 10;
            } else {
                $newSell = round($newSell, 2);
            }

            if ((float) $service->selling_price !== $newSell) {
                $service->update(['selling_price' => $newSell]);
                $updated++;
            }
        }

        return back()->with('admin.success', sprintf(
            'Pricing applied for %s: %s%% markup on %s (%s rounding) - %d service(s) updated. Base: %s. Future imports will keep this markup in meta.',
            $provider->name,
            $percent,
            $applyTo === 'active_only' ? 'active plans only' : 'all plans',
            $round === 'none' ? 'no' : 'N'.$round,
            $updated,
            $base
        ));
    }

    public function destroy(ApiProvider $provider): RedirectResponse
    {
        $name = $provider->name;
        $provider->delete();
        return back()->with('admin.success', "Provider {$name} and its mappings removed.");
    }

    private function normalizeUrl(string $url): string
    {
        $url = trim($url);
        return preg_match('#^https?://#i', $url) ? $url : 'https://'.$url;
    }

    private function providerMeta(Request $request, string $driver, ?ApiProvider $existing = null): array
    {
        $meta = $existing?->meta ?? [];

        // Preserve markup for all drivers (provider-level pricing)
        if ($request->filled('markup_percent') || $request->filled('auto_update_cost') || $existing) {
            if ($request->filled('markup_percent')) {
                $mp = $request->input('markup_percent');
                if ($mp !== '' && is_numeric($mp)) {
                    $meta['markup_percent'] = (float) $mp;
                }
            }
            if ($request->filled('markup_base')) {
                $meta['markup_base'] = $request->input('markup_base');
            }
            if ($request->filled('markup_round')) {
                $meta['markup_round'] = $request->input('markup_round');
            }
            // Auto-update cost from API response
            if ($request->has('auto_update_cost')) {
                $meta['auto_update_cost'] = (bool) $request->input('auto_update_cost');
            }
            if ($request->has('auto_apply_markup_on_cost_change')) {
                $meta['auto_apply_markup_on_cost_change'] = (bool) $request->input('auto_apply_markup_on_cost_change');
            }
        }

        if (! in_array($driver, ApiProvider::TOKEN_VTU_DRIVERS, true)) {
            return $meta;
        }

        $meta = $existing?->meta ?? [];
        $ids = [];
        foreach (ApiProvider::NETWORKS as $network) {
            $value = trim((string) $request->input("network_ids.{$network}", ''));
            if ($value !== '' && is_numeric($value)) {
                $ids[$network] = $value;
            } elseif ($existing?->networkId($network) && $value === '') {
                $ids[$network] = $existing->networkId($network);
            }
        }
        if ($ids !== []) $meta['network_ids'] = $ids;

        if ($driver === ApiProvider::DRIVER_MASKAWA) {
            $medium = trim((string) $request->input('payment_medium', ''));
            if ($medium !== '') $meta['payment_medium'] = $medium;
            else unset($meta['payment_medium']);
        } else {
            unset($meta['payment_medium']);
        }

        return $meta;
    }
}
