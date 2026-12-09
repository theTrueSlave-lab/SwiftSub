<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, \App\Services\SettingsService $settings, \App\Services\PaymentPointService $paymentPoint): View
    {
        $user   = $request->user();
        $wallet = $user->wallet;

        // If the user has no dedicated virtual account yet (e.g. gateway keys
        // were only just configured by an admin), try provisioning now - both PP and Monnify
        if (! $user->primaryVirtualAccount()->exists()) {
            try { 
                $paymentPoint->ensureVirtualAccount($user); 
            } catch (\Throwable $e) { 
                \Illuminate\Support\Facades\Log::warning('Dashboard PP DVA retry failed: '.$e->getMessage(), ['user_id' => $user->id]);
            }
        }
        // Also ensure Monnify VA exists as fallback
        $hasAnyVA = $user->virtualAccounts()->exists();
        if (!$hasAnyVA) {
            try {
                app(\App\Services\MonnifyService::class)->ensureVirtualAccount($user);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Dashboard Monnify DVA retry failed: '.$e->getMessage(), ['user_id' => $user->id]);
            }
        }

        // Daily usage meter: sum successful data purchases today, in GB.
        $bytesToday = (float) Transaction::query()
            ->where('user_id', $user->id)
            ->where('service_type', Service::CATEGORY_DATA)
            ->where('status', Transaction::STATUS_SUCCESSFUL)
            ->whereDate('created_at', today())
            ->sum(DB::raw('COALESCE(CAST(json_extract(recipient_details, \'$.size_gb\') AS REAL), 0)'));

        return view('dashboard', [
            'wallet'       => $wallet,
            'virtualAccount' => $user->primaryVirtualAccount()->first(),
            'dataTodayGb'  => round($bytesToday, 2),
            'dataFrom'     => (float) Service::active()
                ->category(Service::CATEGORY_DATA)
                ->min('selling_price'),

            'whatsapp'     => [
                'numbers' => $settings->whatsappNumbers(),
                'agent'   => $settings->whatsappAgent(),
                'link'    => $settings->whatsappChannel(),
                'banner'  => $settings->whatsappBannerEnabled(),
            ],
        ]);
    }
}
