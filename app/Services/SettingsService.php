<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Cached access to admin-editable platform settings with sane defaults.
 * WhatsApp support numbers live here — admins can add more from the
 * admin panel at any time and the site picks them up instantly.
 */
class SettingsService
{
    private const CACHE_KEY = 'swiftsub.settings';

    /** @return array<string, mixed> */
    public function all(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), function (): array {
            return Setting::query()->pluck('value', 'key')->all();
        });
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::CACHE_KEY);
    }

    /* ── WhatsApp support numbers ─────────────────────────────── */

    /** @return string[] normalized numbers, default 07048773865 */
    public function whatsappNumbers(): array
    {
        $numbers = $this->get('whatsapp_numbers', ['07048773865']);

        if (is_string($numbers)) {
            $numbers = preg_split('/\r\n|\r|\n|,/', $numbers) ?: [];
        }

        $normalized = array_values(array_filter(array_map(
            fn ($n) => trim((string) $n),
            (array) $numbers,
        )));

        return $normalized !== [] ? $normalized : ['07048773865'];
    }

    public function whatsappAgent(): string
    {
        return (string) $this->get('whatsapp_agent', 'Bilal');
    }

    public function whatsappBannerEnabled(): bool
    {
        return (bool) $this->get('whatsapp_banner', true);
    }

    public function whatsappFloatingEnabled(): bool
    {
        return (bool) $this->get('whatsapp_floating', true);
    }

    public function whatsappFloatingMessage(): string
    {
        return (string) $this->get('whatsapp_floating_message', 'Hi! I need help with SwiftSub');
    }

    /**
     * WhatsApp channel link for the dashboard banner button
     * (distinct from the per-number wa.me support lines on the floating widget).
     */
    public function whatsappChannel(): string
    {
        return (string) $this->get('whatsapp_channel', 'https://whatsapp.com/channel/0029VbDUfKZHVvTgG7oPyt25');
    }

    /** 07048773865 → https://wa.me/2347048773865?text=… */
    public function waLink(string $number, string $text = 'Hi! I want to buy data, airtime & more on SwiftSub'): string
    {
        $digits = preg_replace('/\D/', '', $number) ?: '';

        // Local 0-prefix → international 234 form.
        if (str_starts_with($digits, '0')) {
            $digits = '234'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '234') && strlen($digits) === 10) {
            $digits = '234'.$digits;
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($text);
    }
}
