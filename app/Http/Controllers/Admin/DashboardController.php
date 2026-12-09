<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiProvider;
use App\Models\PaymentGateway;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $stats = [
            'users'          => User::count(),
            'active_users'   => User::where('is_active', true)->count(),
            'wallet_float'   => (float) \App\Models\Wallet::sum('main_balance'),
            'earning_float'  => (float) \App\Models\Wallet::sum('earning_balance'),
            'transactions'   => Transaction::count(),
            'successful'     => Transaction::successful()->count(),
            'failed'         => Transaction::where('status', 'failed')->count(),
            'volume'         => (float) Transaction::successful()->where('service_type', '!=', 'deposit')->sum('total_debited'),
            'deposits'       => (float) Transaction::successful()->where('service_type', 'deposit')->sum('amount'),
            'services'       => Service::active()->count(),
            'providers'      => ApiProvider::count(),
            'live_providers' => ApiProvider::where('is_active', true)->where('is_sandbox', false)->count(),
        ];

        // Volume per service type (last 30 days, successful only).
        $byService = Transaction::successful()
            ->where('created_at', '>=', now()->subDays(30))
            ->where('service_type', '!=', 'deposit')
            ->selectRaw('service_type, COUNT(*) as cnt, SUM(total_debited) as volume')
            ->groupBy('service_type')
            ->get();

        // Last 7 days activity.
        $daily = Transaction::where('created_at', '>=', now()->subDays(7))
            ->selectRaw('DATE(created_at) as day, COUNT(*) as cnt, SUM(CASE WHEN status = "successful" THEN total_debited ELSE 0 END) as volume')
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        return view('admin.dashboard', [
            'stats'          => $stats,
            'byService'      => $byService,
            'daily'          => $daily,
            'recent'         => Transaction::with('user')->latest()->limit(8)->get(),
            'gateway'        => PaymentGateway::where('slug', 'paymentpoint')->first(),
            'successRate'    => $stats['transactions'] > 0
                ? round($stats['successful'] / max(1, $stats['successful'] + $stats['failed']) * 100, 1)
                : 100.0,
        ]);
    }
}
