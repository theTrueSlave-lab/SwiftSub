<?php

namespace App\Services\ApiV2;

use App\Jobs\SendWebhookJob;
use App\Models\Transaction;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Dispatches outgoing webhooks to reseller endpoints.
 * 
 * Every transaction result fires an outgoing webhook using the same
 * classification as NotificationBotService, with documented JSON payload.
 * 
 * Delivery reliability:
 *   - Retry failed deliveries with backoff (60s, 300s, 900s)
 *   - Log failures
 *   - If 3+ consecutive failures, alert admin via WhatsApp (synchronous)
 */
class WebhookDispatcher
{
    public function __construct(
        protected readonly \App\Services\WhatsApp\WhatsAppNotifier $whatsapp,
    ) {}

    /**
     * Dispatch webhooks for a transaction.
     * 
     * @param Transaction $transaction
     * @param string $outcome Classification from NotificationBotService
     * @param array $vendorPayload Raw vendor response
     */
    public function dispatch(Transaction $transaction, string $outcome, array $vendorPayload = []): void
    {
        if (!config('swiftsub.webhooks.enabled', true)) {
            return;
        }

        $user = $transaction->user;
        if (!$user) {
            Log::warning('Webhook dispatch: transaction has no user', ['ref' => $transaction->reference]);
            return;
        }

        $endpoints = WebhookEndpoint::where('user_id', $user->id)
            ->where('is_active', true)
            ->get();

        if ($endpoints->isEmpty()) {
            Log::info('Webhook dispatch: no endpoints for user', ['user' => $user->id, 'ref' => $transaction->reference]);
            return;
        }

        $event = $this->mapOutcomeToEvent($outcome);
        $payload = $this->buildPayload($transaction, $outcome, $vendorPayload, $event);

        foreach ($endpoints as $endpoint) {
            // Event filtering — if endpoint has specific events list, check
            if ($endpoint->events && !in_array($event, $endpoint->events, true) && !in_array('*', $endpoint->events, true)) {
                continue;
            }

            $delivery = WebhookDelivery::create([
                'webhook_endpoint_id' => $endpoint->id,
                'transaction_id' => $transaction->id,
                'event' => $event,
                'payload' => $payload,
                'attempts' => 0,
                'status' => WebhookDelivery::STATUS_PENDING,
            ]);

            // Dispatch job with delay 0 (cron will pick it up every minute)
            dispatch(new SendWebhookJob($delivery->id));

            Log::info('Webhook queued', [
                'endpoint' => $endpoint->id,
                'delivery' => $delivery->id,
                'ref' => $transaction->reference,
                'event' => $event,
            ]);
        }
    }

    /**
     * Map NotificationBotService outcome to webhook event name.
     */
    protected function mapOutcomeToEvent(string $outcome): string
    {
        return match ($outcome) {
            'successful' => 'transaction.successful',
            'ineligible_line' => 'transaction.ineligible',
            'insufficient_provider_balance' => 'transaction.provider_balance_low',
            default => 'transaction.failed',
        };
    }

    /**
     * Build documented JSON payload shape.
     * 
     * @return array{event: string, reference: string, status: string, amount: float, provider: string, timestamp: string, error_code: string|null, ...}
     */
    public function buildPayload(Transaction $transaction, string $outcome, array $vendorPayload, ?string $event = null): array
    {
        $event = $event ?? $this->mapOutcomeToEvent($outcome);

        $provider = $vendorPayload['driver'] 
            ?? $vendorPayload['provider'] 
            ?? $vendorPayload['routing']['provider'] 
            ?? $transaction->recipient_details['network'] 
            ?? $transaction->recipient_details['provider'] 
            ?? $transaction->recipient_details['disco'] 
            ?? 'unknown';

        $errorCode = match ($outcome) {
            'ineligible_line' => 'INELIGIBLE_LINE',
            'insufficient_provider_balance' => 'INSUFFICIENT_PROVIDER_BALANCE',
            'failed' => $this->extractErrorCode($vendorPayload),
            default => null,
        };

        return [
            'event' => $event,
            'status' => $outcome, // successful, ineligible_line, insufficient_provider_balance, failed
            'reference' => $transaction->reference,
            'external_reference' => $transaction->external_reference,
            'service_type' => $transaction->service_type,
            'amount' => (float) $transaction->amount,
            'total_debited' => (float) $transaction->total_debited,
            'provider' => strtolower((string) $provider),
            'recipient' => $transaction->recipient_details,
            'timestamp' => $transaction->updated_at?->toIso8601String() ?? now()->toIso8601String(),
            'error_code' => $errorCode,
            'is_sandbox' => (bool) ($vendorPayload['sandbox'] ?? false),
            // Signature will be added by SendWebhookJob as header, not in body
            'idempotency_key' => $transaction->reference . '-' . $event,
        ];
    }

    protected function extractErrorCode(array $payload): ?string
    {
        $msg = strtolower(json_encode($payload));

        if (str_contains($msg, 'timeout') || str_contains($msg, 'timed out')) {
            return 'PROVIDER_TIMEOUT';
        }
        if (str_contains($msg, 'invalid') || str_contains($msg, 'validation')) {
            return 'VALIDATION_ERROR';
        }
        if (str_contains($msg, 'not found') || str_contains($msg, 'no active')) {
            return 'PROVIDER_NOT_FOUND';
        }

        return 'VENDOR_DECLINED';
    }

    /**
     * Generate HMAC signature for webhook payload.
     */
    public static function signPayload(array $payload, string $secret): string
    {
        return hash_hmac('sha256', json_encode($payload), $secret);
    }

    /**
     * Check if endpoint is failing repeatedly and alert admin.
     */
    public function checkAndAlertFailingEndpoint(WebhookEndpoint $endpoint): void
    {
        $max = config('swiftsub.webhooks.max_consecutive_failures', 3);

        if ($endpoint->consecutive_failures >= $max) {
            $message = "🚨 ADMIN ALERT — Reseller Webhook Unreachable\n".
                "User: {$endpoint->user_id}\n".
                "Endpoint: {$endpoint->url}\n".
                "Failures: {$endpoint->consecutive_failures} consecutive\n".
                "Last failure: {$endpoint->last_failure_at}\n".
                "Action: Check reseller endpoint — may need investigation before support complaints.";

            // Synchronous immediate alert
            $this->whatsapp->sendToAdmin($message);

            Log::critical('Webhook endpoint failing repeatedly', [
                'endpoint' => $endpoint->id,
                'user' => $endpoint->user_id,
                'url' => $endpoint->url,
                'failures' => $endpoint->consecutive_failures,
            ]);
        }
    }
}
