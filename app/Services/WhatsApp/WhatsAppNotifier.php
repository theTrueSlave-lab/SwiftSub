<?php

namespace App\Services\WhatsApp;

use App\Mail\AdminAlertMail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * WhatsApp Cloud API wrapper (Meta).
 * 
 * Two paths:
 *   - sendToCustomer($phone, $message) : queued via SendCustomerWhatsAppJob (cron every minute)
 *   - sendToAdmin($message)            : SYNCHRONOUS immediate alert (no queue)
 * 
 * Config in config/swiftsub.php / .env:
 *   WHATSAPP_CLOUD_TOKEN, WHATSAPP_PHONE_NUMBER_ID, WHATSAPP_ADMIN_NUMBER
 * 
 * Never throws to break transaction flow — logs on failure.
 */
class WhatsAppNotifier
{
    protected string $token;
    protected string $phoneNumberId;
    protected string $apiVersion;
    protected string $adminNumber;
    protected string $adminEmail;
    protected bool $enabled;

    public function __construct()
    {
        $this->token = (string) config('swiftsub.whatsapp.token');
        $this->phoneNumberId = (string) config('swiftsub.whatsapp.phone_number_id');
        $this->apiVersion = (string) config('swiftsub.whatsapp.api_version', 'v20.0');
        $this->adminNumber = (string) config('swiftsub.whatsapp.admin_number');
        // Admin email fallback chain: config -> env -> hardcoded admin
        $this->adminEmail = (string) (
            config('swiftsub.admin_email') 
            ?: config('mail.from.address') 
            ?: env('ADMIN_EMAIL') 
            ?: 'abdullahimuhideen66@gmail.com'
        );
        $this->enabled = (bool) config('swiftsub.whatsapp.enabled', false);
    }

    public function isEnabled(): bool
    {
        return $this->enabled && $this->token !== '' && $this->phoneNumberId !== '';
    }

    /**
     * Send to customer — called from queued job, but method itself is synchronous HTTP.
     * Returns bool success.
     */
    public function sendToCustomer(string $phone, string $message): bool
    {
        if (!$this->isEnabled()) {
            Log::info('WhatsApp disabled — skipping customer message', ['phone' => $this->maskPhone($phone)]);
            return false;
        }

        $to = $this->normalizePhone($phone);
        if ($to === '') {
            Log::warning('WhatsApp: invalid customer phone', ['raw' => $phone]);
            return false;
        }

        return $this->send($to, $message, 'customer');
    }

    /**
     * Send to admin — SYNCHRONOUS, immediate, never queued.
     * Use for sensitive alerts: insufficient provider balance, webhook unreachable, etc.
     * Falls back to admin email if WhatsApp disabled or fails.
     */
    public function sendToAdmin(string $message): bool
    {
        $whatsappSent = false;

        if (!$this->isEnabled()) {
            Log::warning('ADMIN ALERT (WhatsApp disabled): '.$message);
        } else {
            $to = $this->normalizePhone($this->adminNumber);
            if ($to === '') {
                Log::warning('WhatsApp: admin number not configured', ['raw' => $this->adminNumber]);
                Log::warning('ADMIN ALERT: '.$message);
            } else {
                $whatsappSent = $this->send($to, $message, 'admin');
            }
        }

        // Email fallback — always try if admin email configured
        $this->sendAdminEmailFallback($message, $whatsappSent);

        return $whatsappSent;
    }

    /** Alias for backward compat - VendorAutoFundService uses this name */
    public function sendSensitiveAlert(string $message): bool
    {
        return $this->sendToAdmin($message);
    }

    protected function sendAdminEmailFallback(string $message, bool $whatsappSent): void
    {
        try {
            $adminEmail = $this->adminEmail;
            if ($adminEmail === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                Log::info('Admin email fallback skipped — no valid ADMIN_EMAIL configured');
                return;
            }

            $subject = $whatsappSent 
                ? '🚨 SwiftSub Admin Alert (also sent via WhatsApp)'
                : '🚨 SwiftSub Admin Alert — WhatsApp not configured, email fallback';

            // Extract first line as subject if message starts with emoji/title
            $firstLine = explode("\n", $message)[0] ?? '';
            if (strlen($firstLine) < 80 && strlen($firstLine) > 5) {
                $subject = $firstLine;
            }

            Mail::to($adminEmail)->send(new AdminAlertMail(
                subjectLine: $subject,
                alertMessage: $message,
                context: [
                    'whatsapp_sent' => $whatsappSent ? 'yes' : 'no',
                    'whatsapp_enabled' => $this->enabled ? 'yes' : 'no',
                    'admin_email' => $adminEmail,
                ]
            ));

            Log::info('Admin alert email sent', ['to' => $adminEmail, 'subject' => $subject]);

        } catch (\Throwable $e) {
            Log::error('Admin email fallback failed: '.$e->getMessage());
        }
    }

    /**
     * Core send — posts to Meta Cloud API.
     */
    protected function send(string $to, string $message, string $context = 'customer'): bool
    {
        $url = "https://graph.facebook.com/{$this->apiVersion}/{$this->phoneNumberId}/messages";

        try {
            $response = Http::timeout(15)
                ->withToken($this->token)
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'text',
                    'text' => ['body' => mb_substr($message, 0, 4096)],
                ]);

            if ($response->successful()) {
                Log::info("WhatsApp sent to {$context}", [
                    'to' => $this->maskPhone($to),
                    'message_id' => $response->json('messages.0.id'),
                ]);
                return true;
            }

            Log::error("WhatsApp failed to {$context}", [
                'to' => $this->maskPhone($to),
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return false;
        } catch (\Throwable $e) {
            Log::error("WhatsApp exception to {$context}: ".$e->getMessage(), [
                'to' => $this->maskPhone($to),
            ]);
            return false;
        }
    }

    /**
     * Normalize Nigerian numbers to E.164 without +.
     * Accepts: 0803..., 234803..., +234803..., 803...
     * Returns: 234803... or empty if invalid.
     */
    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        // 11 digits starting with 0 → 234
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return '234'.substr($digits, 1);
        }

        // 10 digits (without leading 0) → 234
        if (strlen($digits) === 10) {
            return '234'.$digits;
        }

        // Already 13 digits starting with 234
        if (strlen($digits) === 13 && str_starts_with($digits, '234')) {
            return $digits;
        }

        // 14 with +234 stripped to 234 already handled, but 14 starting with 2340?
        // Allow any 12-15 digit international as-is
        if (strlen($digits) >= 12 && strlen($digits) <= 15) {
            return $digits;
        }

        return '';
    }

    protected function maskPhone(string $phone): string
    {
        if (strlen($phone) < 6) return '***';
        return substr($phone, 0, 3).'***'.substr($phone, -3);
    }
}
