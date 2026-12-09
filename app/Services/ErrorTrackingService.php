<?php

namespace App\Services;

use App\Mail\AdminAlertMail;
use App\Services\WhatsApp\WhatsAppNotifier;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Central error tracking — no external SaaS needed.
 * - Throttled exception reports (5 min per fingerprint)
 * - Queue stall / vendor-down / payment-webhook alerts
 * All alerts go to admin email + synchronous WhatsApp if configured.
 */
final class ErrorTrackingService
{
    private const THROTTLE_SECONDS = 300; // 5 min per fingerprint
    private const MAX_MESSAGE_LEN = 4000;

    public function __construct(
        private readonly WhatsAppNotifier $whatsapp,
    ) {}

    /**
     * Report an exception — throttled, admin email + WhatsApp.
     * Called from bootstrap/app.php report() hook.
     */
    public function reportException(Throwable $e, array $context = []): void
    {
        // Don't spam for expected HTTP errors
        if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException) {
            $code = $e->getStatusCode();
            if (in_array($code, [400, 401, 403, 404, 419, 422, 429], true)) {
                return;
            }
        }
        if ($e instanceof \Illuminate\Validation\ValidationException) {
            return;
        }
        if ($e instanceof \Illuminate\Auth\AuthenticationException) {
            return;
        }

        $fingerprint = $this->fingerprint($e);
        $cacheKey = "err:throttle:{$fingerprint}";

        if (Cache::has($cacheKey)) {
            Log::debug("ErrorTracking throttled: {$fingerprint}");
            return;
        }
        Cache::put($cacheKey, 1, self::THROTTLE_SECONDS);

        $subject = "[SwiftSub] ".class_basename($e)." — ".substr($e->getMessage(), 0, 80);
        $message = $this->formatException($e, $context);

        $this->sendAdminAlert($subject, $message, [
            'exception' => get_class($e),
            'file' => $e->getFile().':'.$e->getLine(),
            'url' => request()?->fullUrl(),
            'user_id' => auth()->id(),
            'ip' => request()?->ip(),
        ] + $context);
    }

    public function reportQueueStall(int $pending, int $failed, ?string $oldestAt): void
    {
        $subject = "[SwiftSub] Queue Stall — {$pending} pending, {$failed} failed";
        $message = "Queue worker may be down.\n".
            "Pending jobs: {$pending}\n".
            "Failed jobs: {$failed}\n".
            "Oldest pending: ".($oldestAt ?? 'none')."\n".
            "Check cPanel cron: * * * * * php artisan queue:work --stop-when-empty\n".
            "Run: php artisan queue:work --stop-when-empty  (or schedule:run every minute)";

        $this->sendAdminAlert($subject, $message, [
            'pending' => $pending,
            'failed' => $failed,
            'oldest' => $oldestAt,
        ]);
    }

    public function reportVendorDown(string $providerSlug, int $failures, int $minutes = 15): void
    {
        $subject = "[SwiftSub] Vendor Down — {$providerSlug} ({$failures} fails / {$minutes}m)";
        $message = "Vendor {$providerSlug} failed {$failures} times in last {$minutes} minutes.\n".
            "Action: Check provider balance/API status. Router is failing over, but margin is at risk.\n".
            "Provider: {$providerSlug}\nFailures: {$failures}\nWindow: {$minutes}m";

        $this->sendAdminAlert($subject, $message, [
            'provider' => $providerSlug,
            'failures' => $failures,
            'window_minutes' => $minutes,
        ]);
    }

    public function reportPaymentWebhookFailure(string $gateway, int $count, string $detail = ''): void
    {
        $subject = "[SwiftSub] Payment Webhook Failures — {$gateway} ({$count})";
        $message = "Payment gateway {$gateway} webhook failures detected.\n".
            "Count: {$count}\n".
            "Detail: {$detail}\n".
            "Action: Verify gateway secret / IP whitelist. Deposits may not be crediting.";

        $this->sendAdminAlert($subject, $message, [
            'gateway' => $gateway,
            'count' => $count,
            'detail' => $detail,
        ]);
    }

    public function reportWebhookEndpointFailing(int $userId, string $url, int $failures): void
    {
        $subject = "[SwiftSub] Reseller Webhook Unreachable — User {$userId}";
        $message = "Reseller webhook endpoint failing.\nUser: {$userId}\nURL: {$url}\nFailures: {$failures} consecutive\nAction: Endpoint may be down — reseller will miss transaction updates.";

        $this->sendAdminAlert($subject, $message, [
            'user_id' => $userId,
            'url' => $url,
            'failures' => $failures,
        ]);
    }

    private function fingerprint(Throwable $e): string
    {
        // Class + file + line — same bug = same fingerprint
        return md5(get_class($e).'|'.$e->getFile().'|'.$e->getLine().'|'.substr($e->getMessage(), 0, 100));
    }

    private function formatException(Throwable $e, array $context): string
    {
        $msg = $e->getMessage();
        $trace = $e->getTraceAsString();
        // Truncate trace to avoid huge emails
        $trace = substr($trace, 0, 2000);

        $ctx = '';
        if ($context) {
            $ctx = "\nContext: ".json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }

        $body = "Exception: ".get_class($e)."\n".
            "Message: {$msg}\n".
            "File: {$e->getFile()}:{$e->getLine()}\n".
            "URL: ".(request()?->fullUrl() ?? 'cli')."\n".
            "User: ".(auth()->id() ?? 'guest')." IP: ".(request()?->ip() ?? 'cli')."\n".
            $ctx."\n\n".
            "Trace (first 2k):\n{$trace}\n";

        return substr($body, 0, self::MAX_MESSAGE_LEN);
    }

    private function sendAdminAlert(string $subject, string $message, array $context = []): void
    {
        try {
            Log::error($subject, $context + ['alert' => substr($message, 0, 500)]);

            // Email — always
            $adminEmail = config('swiftsub.admin_email') ?? config('mail.from.address');
            if ($adminEmail) {
                Mail::to($adminEmail)->send(new AdminAlertMail($subject, $message, $context));
            }

            // WhatsApp — synchronous, best-effort
            try {
                $this->whatsapp->sendToAdmin($message);
            } catch (Throwable $e) {
                Log::warning("ErrorTracking WhatsApp failed: ".$e->getMessage());
            }
        } catch (Throwable $e) {
            Log::critical("ErrorTracking sendAdminAlert failed: ".$e->getMessage(), ['orig_subject' => $subject]);
        }
    }
}
