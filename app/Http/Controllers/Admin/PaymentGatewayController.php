<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentGateway;
use App\Services\PaymentPointService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manage payment gateways. PaymentPoint and Monnify have REAL drivers
 * (DVA provisioning, card checkout, webhook verification, disbursements);
 * PaymentPoint = PRIMARY collection, Monnify = secondary collection + disbursement for vendor auto-funding.
 */
class PaymentGatewayController extends Controller
{
    public function __construct(private readonly PaymentPointService $paymentPoint) {}

    public function index(): View
    {
        return view('admin.gateways.index', [
            'gateways'     => PaymentGateway::orderByDesc('priority')->get(),
            'vaCoverage'   => \App\Models\User::count() - \App\Models\User::has('virtualAccounts')->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['base_url' => $this->normalizeUrl((string) $request->input('base_url'))]);

        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:120'],
            'slug'           => ['required', 'string', 'max:60', 'alpha_dash', 'unique:payment_gateways,slug'],
            'base_url'       => ['required', 'url', 'max:190', 'starts_with:https://'],
            'api_key'        => ['nullable', 'string', 'max:500'],
            'secret_key'     => ['nullable', 'string', 'max:500'],
            'webhook_secret' => ['nullable', 'string', 'max:500'],
            'business_id'    => ['nullable', 'string', 'max:120'],
            'bank_codes'     => ['nullable', 'string', 'max:190'],
            'priority'       => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_sandbox'     => ['nullable', 'boolean'],
        ]);

        PaymentGateway::create($validated + ['is_active' => true, 'is_sandbox' => (bool) ($validated['is_sandbox'] ?? true)]);

        return back()->with('admin.success', "Gateway “{$validated['name']}” added.");
    }

    public function update(Request $request, PaymentGateway $gateway): RedirectResponse
    {
        $request->merge(['base_url' => $this->normalizeUrl((string) $request->input('base_url'))]);

        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:120'],
            'base_url'       => ['required', 'url', 'max:190', 'starts_with:https://'],
            'api_key'        => ['nullable', 'string', 'max:500'],
            'secret_key'     => ['nullable', 'string', 'max:500'],
            'webhook_secret' => ['nullable', 'string', 'max:500'],
            'business_id'    => ['nullable', 'string', 'max:120'],
            'bank_codes'     => ['nullable', 'string', 'max:190'],
            'priority'       => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_sandbox'     => ['nullable', 'boolean'],
        ]);

        $gateway->update([
            'name'           => $validated['name'],
            'base_url'       => rtrim($validated['base_url'], '/'),
            'api_key'        => ($validated['api_key'] ?? '') !== '' ? $validated['api_key'] : $gateway->api_key,
            'secret_key'     => ($validated['secret_key'] ?? '') !== '' ? $validated['secret_key'] : $gateway->secret_key,
            'webhook_secret' => ($validated['webhook_secret'] ?? '') !== '' ? $validated['webhook_secret'] : $gateway->webhook_secret,
            'business_id'    => ($validated['business_id'] ?? '') !== '' ? $validated['business_id'] : $gateway->business_id,
            'bank_codes'     => array_key_exists('bank_codes', $validated) ? ($validated['bank_codes'] ?? '') : $gateway->bank_codes,
            'priority'       => (int) ($validated['priority'] ?? $gateway->priority),
            'is_sandbox'     => (bool) ($validated['is_sandbox'] ?? false),
        ]);

        return back()->with('admin.success',
            "Gateway “{$gateway->name}” saved in ".($gateway->isLive() ? 'LIVE' : 'sandbox')." mode.");
    }

    private function normalizeUrl(string $url): string
    {
        $url = trim($url);
        return preg_match('#^https?://#i', $url) ? $url : 'https://'.$url;
    }

    public function toggle(PaymentGateway $gateway): RedirectResponse
    {
        $gateway->update(['is_active' => ! $gateway->is_active]);
        return back()->with('admin.success', "Gateway “{$gateway->name}” ".($gateway->is_active ? 'enabled' : 'disabled').'.');
    }

    public function test(PaymentGateway $gateway): RedirectResponse
    {
        // Dispatch to the gateway's OWN driver — never assume PaymentPoint
        $result = match ($gateway->slug) {
            'monnify' => app(\App\Services\MonnifyService::class)->testConnection($gateway),
            default   => $this->paymentPoint->testConnection(),   // paymentpoint + driver-less rows
        };

        return back()->with($result['ok'] ? 'admin.success' : 'admin.error',
            "{$gateway->name} test: {$result['message']}");
    }

    /** Provision dedicated virtual accounts for EVERY active driver (PaymentPoint + Monnify) */
    public function provision(): RedirectResponse
    {
        $ppResult = $this->paymentPoint->provisionMissingVirtualAccounts();
        $monnifyResult = app(\App\Services\MonnifyService::class)->provisionMissingVirtualAccounts();

        $totalCreated = $ppResult['created'] + $monnifyResult['created'];
        $totalFailed = $ppResult['failed'] + $monnifyResult['failed'];
        $errors = array_merge($ppResult['errors'], $monnifyResult['errors']);

        $message = "Provisioning finished — PP: {$ppResult['created']} created/{$ppResult['failed']} failed | Monnify: {$monnifyResult['created']} created/{$monnifyResult['failed']} failed | Total: {$totalCreated} created.";
        if ($errors !== []) {
            $message .= ' First error: '.$errors[0];
        }

        return back()->with($totalFailed === 0 ? 'admin.success' : 'admin.error', $message);
    }

    public function destroy(PaymentGateway $gateway): RedirectResponse
    {
        $name = $gateway->name;
        $gateway->delete();
        return back()->with('admin.success', "Gateway “{$name}” removed (existing virtual accounts keep working).");
    }
}
