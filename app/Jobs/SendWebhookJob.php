<?php

namespace App\Jobs;

use App\Models\WebhookDelivery;
use App\Services\ApiV2\WebhookDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends a single webhook delivery with retry backoff.
 * 
 * Reliability:
 *   - Timeout 10s
 *   - Retry with backoff: 60s, 300s, 900s (matches cPanel 1-min cron)
 *   - Logs failures
 *   - If endpoint fails 3+ consecutive times, alerts admin via WhatsApp (sync)
 */
class SendWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4; // initial + 3 retries
    public int $timeout = 20;

    public function __construct(
        public readonly int $deliveryId,
    ) {}

    public function handle(WebhookDispatcher $dispatcher): void
    {
        $delivery = WebhookDelivery::with('endpoint')->find($this->deliveryId);
        if (!$delivery) {
            Log::warning('SendWebhookJob: delivery not found', ['id' => $this->deliveryId]);
            return;
        }

        $endpoint = $delivery->endpoint;
        if (!$endpoint || !$endpoint->is_active) {
            $delivery->forceFill(['status' => WebhookDelivery::STATUS_FAILED])->save();
            return;
        }

        // Re-validate immediately before dispatch (DNS may have changed since
        // registration - rebinding to an internal address must be blocked).
        if (! \App\Support\OutboundUrlGuard::isSafe((string) $endpoint->url, failClosedOnDnsError: true)) {
            $delivery->forceFill([
                'status' => WebhookDelivery::STATUS_FAILED,
                'response_body' => 'Blocked by SSRF guard: webhook URL is not a safe public HTTPS endpoint.',
            ])->save();
            $endpoint->markFailure();

            Log::warning('SendWebhookJob blocked an unsafe webhook URL', [
                'endpoint' => $endpoint->id,
                'delivery' => $delivery->id,
            ]);

            return;
        }

        $payload = $delivery->payload;
        $secret = $endpoint->secret;
        $signature = WebhookDispatcher::signPayload($payload, $secret);

        $timeout = config('swiftsub.webhooks.timeout_seconds', 10);

        try {
            $delivery->forceFill([
                'attempts' => $delivery->attempts + 1,
                'status' => WebhookDelivery::STATUS_RETRYING,
            ])->save();

            $response = Http::timeout($timeout)
                ->connectTimeout(5)
                ->withoutRedirecting()
                ->withHeaders([
                    'X-SwiftSub-Signature' => $signature,
                    'X-SwiftSub-Event' => $delivery->event,
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'SwiftSub-Webhooks/2.0',
                ])
                ->post($endpoint->url, $payload);

            $delivery->forceFill([
                'response_status' => $response->status(),
                'response_body' => mb_substr($response->body(), 0, 2000),
            ])->save();

            if ($response->successful()) {
                $delivery->forceFill(['status' => WebhookDelivery::STATUS_DELIVERED])->save();
                $endpoint->markSuccess();

                Log::info('Webhook delivered', [
                    'delivery' => $delivery->id,
                    'endpoint' => $endpoint->id,
                    'status' => $response->status(),
                ]);
                return;
            }

            // Non-2xx → failure, will retry if attempts remain
            $this->handleFailure($delivery, $endpoint, $dispatcher, "HTTP {$response->status()}");

        } catch (\Throwable $e) {
            $delivery->forceFill([
                'response_body' => mb_substr($e->getMessage(), 0, 2000),
            ])->save();

            $this->handleFailure($delivery, $endpoint, $dispatcher, $e->getMessage());
        }
    }

    protected function handleFailure(WebhookDelivery $delivery, $endpoint, WebhookDispatcher $dispatcher, string $reason): void
    {
        $attempts = $delivery->attempts;
        $maxAttempts = config('swiftsub.webhooks.retry_attempts', 3) + 1; // initial + retries
        $backoff = config('swiftsub.webhooks.retry_backoff', [60, 300, 900]);

        Log::warning('Webhook delivery failed', [
            'delivery' => $delivery->id,
            'endpoint' => $endpoint->id,
            'attempt' => $attempts,
            'reason' => $reason,
        ]);

        if ($attempts < $maxAttempts) {
            $delay = $backoff[$attempts - 1] ?? 900;
            $delivery->forceFill(['status' => WebhookDelivery::STATUS_RETRYING])->save();
            $endpoint->markFailure();

            // Release job with backoff delay — cron will pick it up
            $this->release($delay);

            Log::info("Webhook retry scheduled in {$delay}s", ['delivery' => $delivery->id]);
        } else {
            $delivery->forceFill(['status' => WebhookDelivery::STATUS_FAILED])->save();
            $endpoint->markFailure();

            Log::error('Webhook permanently failed', [
                'delivery' => $delivery->id,
                'endpoint' => $endpoint->id,
                'attempts' => $attempts,
            ]);

            // Alert admin if failing repeatedly — synchronous
            $dispatcher->checkAndAlertFailingEndpoint($endpoint);
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('SendWebhookJob failed permanently', [
            'delivery' => $this->deliveryId,
            'error' => $exception->getMessage(),
        ]);

        $delivery = WebhookDelivery::find($this->deliveryId);
        if ($delivery) {
            $delivery->forceFill(['status' => WebhookDelivery::STATUS_FAILED])->save();
        }
    }
}
