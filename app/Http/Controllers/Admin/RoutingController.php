<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiProvider;
use App\Models\ProviderServiceCode;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Data-routing console: per data plan, every provider's cost side-by-side.
 * POOL model: all profitable mappings stay ACTIVE — the runtime router
 * serves each purchase cheapest-first and fails over automatically when a
 * provider is down. This page pauses/resumes individual providers per plan
 * (rows are never deleted, so rejoining is one click) and re-applies the
 * margin guard across the catalogue.
 */
class RoutingController extends Controller
{
    public function index(): View
    {
        // Data services that have ANY mapping with a vendor cost.
        $services = Service::active()
            ->where('category', 'data')
            ->whereHas('providerCodes', fn ($q) => $q->whereNotNull('vendor_cost'))
            ->orderBy('network_or_provider')->orderBy('face_value')
            ->paginate(25);

        // ALL costed mappings per data service — every provider side-by-side
        // (Alrahuz / Bilaldasub / Afrisub / any future candidate).
        $mappings = ProviderServiceCode::with('apiProvider')
            ->whereIn('service_id', $services->getCollection()->pluck('id'))
            ->whereNotNull('vendor_cost')
            ->get()
            ->groupBy('service_id');

        // Airtime: Afrisub fixed-active, Alrahuz listed as inactive fallback.
        $airtime = Service::active()->where('category', 'airtime')
            ->orderBy('network_or_provider')->orderBy('type_or_subcategory')->get();
        $airtimeMappings = ProviderServiceCode::with('apiProvider')
            ->whereIn('service_id', $airtime->pluck('id'))
            ->get()
            ->groupBy('service_id');

        return view('admin.routing.index', compact('services', 'mappings', 'airtime', 'airtimeMappings'));
    }

    /** Re-run the cheapest-provider comparison across all data plans. */
    public function recompare(Request $request): RedirectResponse
    {
        $switched = app(\App\Console\Commands\ImportBilaldasubPriceList::class)
            ->applyCheapestProviderRouting('data');

        return back()->with('admin.success', "Price comparison re-run — {$switched} data plan(s) switched to a cheaper provider.");
    }

    /**
     * Pause/unpause ONE provider's plan in the routing pool (the pool model:
     * every active mapping competes cheapest-first; pausing removes just this
     * provider — the others keep serving the plan automatically).
     */
    public function toggle(Request $request, ProviderServiceCode $mapping): RedirectResponse
    {
        $mapping->update(['is_active' => ! $mapping->is_active]);

        // Keep the catalogue cost aligned with the cheapest ACTIVE mapping.
        $service = Service::find($mapping->service_id);
        $cheapest = ProviderServiceCode::where('service_id', $mapping->service_id)
            ->where('is_active', true)->whereNotNull('vendor_cost')->min('vendor_cost');
        if ($cheapest !== null) {
            $service?->update(['cost_price' => $cheapest]);
        }

        $verb = $mapping->is_active ? 'rejoined the routing pool for' : 'paused for';

        return back()->with('admin.success',
            sprintf('%s is %s “%s”%s.',
                $mapping->apiProvider->name ?? 'Provider', $verb, $service?->name ?? '?',
                $mapping->is_active ? sprintf(' (₦%s)', number_format((float) $mapping->vendor_cost, 2)) : ' — other providers keep serving it'));
    }
}
