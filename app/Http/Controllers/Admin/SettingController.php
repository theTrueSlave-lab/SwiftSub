<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(private readonly SettingsService $settings) {}

    public function index(): View
    {
        return view('admin.settings.index', [
            'whatsappNumbers' => $this->settings->whatsappNumbers(),
            'whatsappAgent'   => $this->settings->whatsappAgent(),
            'whatsappBanner'  => $this->settings->whatsappBannerEnabled(),
            'whatsappFloating' => $this->settings->whatsappFloatingEnabled(),
            'whatsappFloatingMessage' => $this->settings->whatsappFloatingMessage(),
            'whatsappChannel' => $this->settings->whatsappChannel(),
            'adminEmails'     => (array) $this->settings->get('admin_emails', []),
            'manualFunding'   => [
                'bank'           => (string) $this->settings->get('manual_funding_bank', ''),
                'account_number' => (string) $this->settings->get('manual_funding_account_number', ''),
                'account_name'   => (string) $this->settings->get('manual_funding_account_name', ''),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'whatsapp_numbers' => ['required', 'string', 'max:2000'],
            'whatsapp_agent'   => ['required', 'string', 'max:60'],
            'whatsapp_banner'  => ['nullable', 'boolean'],
            'whatsapp_floating' => ['nullable', 'boolean'],
            'whatsapp_floating_message' => ['nullable', 'string', 'max:300'],
            'whatsapp_channel' => ['nullable', 'url', 'max:300'],
            'admin_emails'     => ['nullable', 'string', 'max:4000'],
            'manual_funding_bank' => ['nullable', 'string', 'max:120'],
            'manual_funding_account_number' => ['nullable', 'string', 'max:20'],
            'manual_funding_account_name' => ['nullable', 'string', 'max:120'],
        ]);

        // One number per line (also tolerates comma-separated).
        $numbers = array_values(array_filter(array_map(
            fn ($n) => trim(preg_replace('/[^\d+]/', '', $n)),
            preg_split('/\r\n|\r|\n|,/', $validated['whatsapp_numbers']) ?: [],
        )));

        if ($numbers === []) {
            return back()->withErrors(['whatsapp_numbers' => 'At least one WhatsApp number is required.']);
        }

        $this->settings->set('whatsapp_numbers', $numbers);
        $this->settings->set('whatsapp_agent', $validated['whatsapp_agent']);
        $this->settings->set('whatsapp_banner', (bool) ($validated['whatsapp_banner'] ?? false));
        $this->settings->set('whatsapp_floating', (bool) ($validated['whatsapp_floating'] ?? false));
        $this->settings->set('whatsapp_floating_message', $validated['whatsapp_floating_message'] ?? $this->settings->whatsappFloatingMessage());
        $this->settings->set('whatsapp_channel',
            $validated['whatsapp_channel'] ?? $this->settings->whatsappChannel());

        // Authorized personnel for the admin console (one email per line).
        // ⚠️ Must include your own email or you will lock yourself out
        //    (an empty list falls back to any is_admin user).
        $adminEmails = array_values(array_filter(array_map(
            fn ($e) => strtolower(trim((string) $e)),
            preg_split('/\r\n|\r|\n|,/', (string) ($validated['admin_emails'] ?? '')) ?: [],
        )));

        // Safety: never save an allowlist that excludes the acting admin.
        if (! in_array(strtolower($request->user()->email), $adminEmails, true)) {
            $adminEmails[] = strtolower($request->user()->email);
        }

        $this->settings->set('admin_emails', $adminEmails);

        // Manual transfer account (hidden on the fund page when unset).
        $this->settings->set('manual_funding_bank', trim((string) ($validated['manual_funding_bank'] ?? '')));
        $this->settings->set('manual_funding_account_number', trim((string) ($validated['manual_funding_account_number'] ?? '')));
        $this->settings->set('manual_funding_account_name', trim((string) ($validated['manual_funding_account_name'] ?? '')));

        return back()->with('admin.success', 'Settings saved — WhatsApp numbers, authorized personnel & manual funding account updated.');
    }
}
