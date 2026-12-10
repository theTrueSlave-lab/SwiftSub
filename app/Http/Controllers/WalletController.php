<?php

namespace App\Http\Controllers;

use App\Models\PendingDeposit;
use App\Services\MonnifyService;
use App\Services\PaymentGatewayResolver;
use App\Services\PaymentPointService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayResolver $gateways,
        private readonly PaymentPointService $paymentPoint,   // kept: sandbox-checkout + PaymentPoint default
        private readonly MonnifyService $monnify,
    ) {}

    /**
     * Fund wallet — every ACTIVE driver-backed gateway as its own option
     * (bank-transfer-DVA and card-checkout kept visually distinct). A single
     * active gateway goes straight to its flow with no picker.
     */
    public function fund(Request $request): View
    {
        $options = $this->gateways->activeFundingOptions($request->user());

        // Make sure the user owns a DVA for each shown gateway (both PP + Monnify, sandbox-safe)
        // PaymentPoint remains PRIMARY - ensure it first, with detailed logging
        foreach ($options as $key => $option) {
            if (! $option['va']) {
                try {
                    $option['service']->ensureVirtualAccount($request->user());
                    // Re-fetch VA for this specific provider
                    $refetched = \App\Models\VirtualAccount::where('user_id', $request->user()->id)
                        ->where('provider', $option['gateway']->slug === 'monnify' ? 'monnify' : 'paymentpoint')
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

        return view('wallet.fund', [
            'options'         => $options,
            'pendingDeposits' => $request->user()->pendingDeposits()
                ->whereIn('gateway_slug', ['paymentpoint', 'monnify'])
                ->latest()->limit(5)->get(),
        ]);
    }

    /**
     * POST — initialise a card deposit via the chosen gateway's driver
     * (slug-keyed resolver; defaults to PaymentPoint for back-compat).
     */
    public function fundWithCard(Request $request, string $gateway = 'paymentpoint'): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:100', 'max:500000'],
        ]);

        $service = $this->gateways->service($gateway);
        $gatewayRow = \App\Models\PaymentGateway::where('slug', $gateway)->where('is_active', true)->first();
        abort_unless($service !== null && $gatewayRow !== null, 404, "Unknown or inactive funding gateway '{$gateway}'.");

        [$checkoutUrl, $deposit] = $service->initializeCardDeposit(
            $request->user(),
            (float) $validated['amount'],
        );

        if ($service instanceof PaymentPointService && $service->isSandbox()) {
            return redirect()->to($checkoutUrl)
                ->with('deposit.pending', 'Sandbox card checkout opened for '.$deposit->reference.'.');
        }
        if ($service instanceof MonnifyService && $service->isSandbox()) {
            return redirect()->to($checkoutUrl)
                ->with('deposit.pending', 'Monnify sandbox checkout opened for '.$deposit->reference.'.');
        }

        return redirect()->away($checkoutUrl);
    }

    /**
     * GET — sandbox-only simulated card checkout confirmation screen
     * (shared by PaymentPoint and Monnify sandbox flows).
     */
    public function sandboxCheckout(Request $request, string $reference): View|RedirectResponse
    {
        $deposit = PendingDeposit::where('reference', $reference)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        return view('wallet.sandbox-checkout', ['deposit' => $deposit]);
    }
}
