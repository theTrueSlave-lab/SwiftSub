<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiProvider;
use App\Services\ProviderLiveBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Live Provider Balances (replaces Vendor Auto-Funding)
 *
 * - No auto-funding, no ProviderFundingAccount, no Monnify disbursement
 * - Shows live wallet balance extracted from vendor API response after each purchase
 * - Balance is stored in api_providers.wallet_balance + cache provider_live_balance_{id}
 * - Manual Refresh probes /user/ endpoint (Token-VTU) or generic /balance
 *
 * Route name kept as providers.funding.index for backward compat with nav,
 * but page title is "Live Balances".
 */
class ProviderFundingController extends Controller
{
    public function index(ProviderLiveBalanceService $liveBalance): View
    {
        $providers = ApiProvider::orderByDesc('priority')->get();

        $balances = $liveBalance->getAllLiveBalances($providers);

        // Also fetch last updated times
        $updatedAt = [];
        foreach ($providers as $p) {
            $updatedAt[$p->id] = $p->wallet_balance_updated_at
                ?? (isset($p->meta['wallet_balance_updated_at']) ? \Carbon\Carbon::parse($p->meta['wallet_balance_updated_at']) : null);
        }

        return view('admin.providers.funding', [
            'providers' => $providers,
            'balances' => $balances,
            'updatedAt' => $updatedAt,
        ]);
    }

    /**
     * JSON endpoint for live auto-refresh polling (no page reload).
     * Returns current wallet_balance per provider.
     */
    public function data(ProviderLiveBalanceService $liveBalance): \Illuminate\Http\JsonResponse
    {
        $providers = ApiProvider::orderByDesc('priority')->get();
        $balances = $liveBalance->getAllLiveBalances($providers);

        $out = [];
        foreach ($providers as $p) {
            $out[] = [
                'id' => $p->id,
                'slug' => $p->slug,
                'name' => $p->name,
                'balance' => $balances[$p->id] ?? null,
                'balance_formatted' => $balances[$p->id] !== null ? '₦'.number_format($balances[$p->id], 2) : null,
                'updated_at' => $p->wallet_balance_updated_at ? $p->wallet_balance_updated_at->toIso8601String() : null,
                'updated_human' => $p->wallet_balance_updated_at ? $p->wallet_balance_updated_at->diffForHumans() : null,
                'is_low' => $balances[$p->id] !== null && $balances[$p->id] < 2000,
            ];
        }

        return response()->json(['providers' => $out, 'timestamp' => now()->toIso8601String()]);
    }

    /**
     * Refresh single provider balance from remote API.
     */
    public function refresh(ApiProvider $provider, ProviderLiveBalanceService $liveBalance): RedirectResponse
    {
        $result = $liveBalance->fetchRemoteBalance($provider);

        if ($result['ok'] && $result['balance'] !== null) {
            return back()->with('admin.success', "✅ {$provider->name} live balance: ₦".number_format($result['balance'], 2));
        }

        return back()->with('admin.error', "Could not fetch {$provider->name}: ".$result['message']);
    }

    // ── Deprecated auto-funding actions — kept as stubs to avoid 404 if old forms posted ──
    public function store(Request $request): RedirectResponse
    {
        return back()->with('admin.error', 'Auto-funding has been removed. Balances are now live from vendor API responses after each purchase.');
    }

    public function update(Request $request, $account): RedirectResponse
    {
        return back()->with('admin.error', 'Auto-funding removed — use Live Balances page.');
    }

    public function fund(Request $request, $account, $service = null): RedirectResponse
    {
        return back()->with('admin.error', 'Auto-funding removed. Please fund vendor wallet manually on their website.');
    }

    public function checkBalances($service = null): RedirectResponse
    {
        return redirect()->route('admin.providers.funding.index')->with('admin.success', 'Auto-funding removed. Live balances are captured automatically after each VTU purchase.');
    }

    public function destroy($account): RedirectResponse
    {
        return back()->with('admin.error', 'Funding accounts removed — live balance mode.');
    }
}
