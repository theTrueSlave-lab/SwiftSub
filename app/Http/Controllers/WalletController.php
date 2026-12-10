<?php

namespace App\Http\Controllers;

use App\Services\PaymentGatewayResolver;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayResolver $gateways,
    ) {}

    /**
     * Fund wallet via the active payment gateway's dedicated virtual account.
     * PaymentPoint is the sole payment gateway.
     */
    public function fund(Request $request): View
    {
        $options = $this->gateways->activeFundingOptions($request->user());

        // Make sure the user owns a DVA for each shown gateway (sandbox-safe).
        foreach ($options as $key => $option) {
            if (! $option['va']) {
                try {
                    $option['service']->ensureVirtualAccount($request->user());
                    $refetched = \App\Models\VirtualAccount::where('user_id', $request->user()->id)
                        ->where('provider', 'paymentpoint')
                        ->latest()
                        ->first();

                    // Replace through Collection::put: indirect modification of
                    // an ArrayAccess element is a no-op / error in PHP 8.
                    $option['va'] = $refetched;
                    $options->put($key, $option);
                    if (!$refetched) {
                        \Illuminate\Support\Facades\Log::warning("VA ensure returned no account for {$option['gateway']->slug} user {$request->user()->id}");
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("VA ensure failed for {$option['gateway']->slug} user {$request->user()->id}: ".$e->getMessage(), ['trace' => $e->getTraceAsString()]);
                    $option['va'] = null;
                    $options->put($key, $option);
                }
            }
        }

        $settings = app(\App\Services\SettingsService::class);

        return view('wallet.fund', [
            'options'         => $options,
            'pendingDeposits' => $request->user()->pendingDeposits()
                ->where('gateway_slug', 'paymentpoint')
                ->latest()->limit(5)->get(),
            // Admin-managed manual-transfer details; the section is hidden
            // entirely in the view when any of these is empty.
            'manualFunding'  => [
                'bank'           => (string) $settings->get('manual_funding_bank', ''),
                'account_number' => (string) $settings->get('manual_funding_account_number', ''),
                'account_name'   => (string) $settings->get('manual_funding_account_name', ''),
            ],
        ]);
    }
}
