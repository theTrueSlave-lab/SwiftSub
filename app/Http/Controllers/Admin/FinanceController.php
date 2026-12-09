<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiProvider;
use App\Models\Expense;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\Finance\FinanceService;
use App\Services\ProviderLiveBalanceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(
        private readonly FinanceService $finance,
        private readonly ProviderLiveBalanceService $liveBalance
    ) {}

    public function index(Request $request): View
    {
        $range = $request->input('range', 'today');
        $from = $request->input('from');
        $to = $request->input('to');

        // Determine date range
        $now = now();
        switch ($range) {
            case 'today':
                $fromDate = $now->copy()->startOfDay();
                $toDate = $now->copy()->endOfDay();
                break;
            case 'week':
                $fromDate = $now->copy()->startOfWeek();
                $toDate = $now->copy()->endOfWeek();
                break;
            case 'month':
                $fromDate = $now->copy()->startOfMonth();
                $toDate = $now->copy()->endOfMonth();
                break;
            case 'custom':
                $fromDate = $from ? \Carbon\Carbon::parse($from) : $now->copy()->startOfMonth();
                $toDate = $to ? \Carbon\Carbon::parse($to) : $now->copy()->endOfDay();
                break;
            default:
                $fromDate = $now->copy()->startOfDay();
                $toDate = $now->copy()->endOfDay();
        }

        // Live finance begins at the deployment cutover. Older records remain
        // available in customer transaction history but are archived from this dashboard.
        $cutoverAt = $this->finance->cutoverAt();
        if ($fromDate->lt($cutoverAt)) $fromDate = $cutoverAt->copy();
        $summary = $this->finance->summary($fromDate, $toDate);

        // Wallet liabilities
        $walletLiabilities = (float) Wallet::sum('main_balance');
        $earningPool = (float) Wallet::sum('earning_balance');

        // Vendor balances
        $providers = ApiProvider::where('is_active', true)->orderByDesc('priority')->get();
        $vendorBalances = $this->liveBalance->getAllLiveBalances($providers);
        $totalVendor = collect($vendorBalances)->filter(fn($b) => $b !== null)->sum();

        // Low balance alert threshold from settings or default 2000
        $lowThreshold = (float) (\App\Models\Setting::where('key', 'vendor_low_balance_threshold')->value('value') ?? 2000);

        $lowVendors = $providers->filter(fn($p) => ($vendorBalances[$p->id] ?? null) !== null && $vendorBalances[$p->id] < $lowThreshold);

        // Breakdowns
        $byService = $this->finance->breakdownByService($fromDate, $toDate);
        $byProvider = $this->finance->breakdownByProvider($fromDate, $toDate);
        $topUsers = $this->finance->topUsers($fromDate, $toDate, 10);

        // Daily trend for chart (last 30 days or custom range)
        $days = $request->input('range') === 'custom' ? $fromDate->diffInDays($toDate) + 1 : 30;
        $days = min($days, 90);
        $trend = Transaction::where('status', Transaction::STATUS_SUCCESSFUL)
            ->where('service_type', '!=', Transaction::SERVICE_DEPOSIT)
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->selectRaw('DATE(created_at) as date, SUM(selling_price) as revenue, SUM(vendor_cost) as cost, SUM(profit) as profit, COUNT(*) as cnt')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $expenseTrend = Expense::whereBetween('created_at', [$fromDate, $toDate])
            ->selectRaw('DATE(created_at) as date, SUM(amount) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get()->keyBy('date');

        // Reconciliation issues
        $reconciliationIssues = \App\Models\ReconciliationIssue::where('status', 'open')->latest()->limit(5)->get();

        return view('admin.finance.dashboard', [
            'range' => $range,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'cutoverAt' => $cutoverAt,
            'summary' => $summary,
            'walletLiabilities' => $walletLiabilities,
            'earningPool' => $earningPool,
            'providers' => $providers,
            'vendorBalances' => $vendorBalances,
            'totalVendor' => $totalVendor,
            'lowThreshold' => $lowThreshold,
            'lowVendors' => $lowVendors,
            'byService' => $byService,
            'byProvider' => $byProvider,
            'topUsers' => $topUsers,
            'trend' => $trend,
            'expenseTrend' => $expenseTrend,
            'reconciliationIssues' => $reconciliationIssues,
        ]);
    }
}
