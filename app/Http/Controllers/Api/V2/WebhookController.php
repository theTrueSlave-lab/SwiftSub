<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\WebhookEndpoint;
use App\Models\WebhookDelivery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Webhook management for API v2 resellers.
 * 
 * Register endpoints to receive transaction status pushes.
 * Each endpoint gets HMAC-signed payloads (X-SwiftSub-Signature).
 */
class WebhookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $endpoints = WebhookEndpoint::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($ep) => [
                'id' => $ep->id,
                'url' => $ep->url,
                'is_active' => $ep->is_active,
                'consecutive_failures' => $ep->consecutive_failures,
                'last_success_at' => $ep->last_success_at?->toIso8601String(),
                'last_failure_at' => $ep->last_failure_at?->toIso8601String(),
                'events' => $ep->events,
                'created_at' => $ep->created_at->toIso8601String(),
            ]);

        return response()->json(['status' => 'success', 'data' => $endpoints]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:500', 'starts_with:https://'],
            'events' => ['nullable', 'array'],
            'events.*' => ['string', 'in:transaction.successful,transaction.failed,transaction.ineligible,transaction.provider_balance_low,*'],
        ]);

        // SSRF guard: HTTPS only and must not point at private/loopback/
        // link-local/metadata addresses. Re-checked again at dispatch time.
        if (! \App\Support\OutboundUrlGuard::isSafe($validated['url'], failClosedOnDnsError: false)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Webhook URL must be HTTPS and must not target a private, loopback, link-local or metadata address.',
            ], 422);
        }

        // Limit: max 3 endpoints per user
        $count = WebhookEndpoint::where('user_id', $request->user()->id)->count();
        if ($count >= 3) {
            return response()->json(['status' => 'error', 'message' => 'Maximum 3 webhook endpoints allowed. Delete one first.'], 422);
        }

        // Validate URL is reachable? Basic check — not blocking, but warn
        $endpoint = WebhookEndpoint::create([
            'user_id' => $request->user()->id,
            'url' => $validated['url'],
            'secret' => 'whsec_'.Str::random(32),
            'is_active' => true,
            'events' => $validated['events'] ?? null,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Webhook endpoint registered. Save the secret — shown once.',
            'data' => [
                'id' => $endpoint->id,
                'url' => $endpoint->url,
                'secret' => $endpoint->secret,
                'events' => $endpoint->events,
                'note' => 'Use secret to verify X-SwiftSub-Signature header: HMAC-SHA256(payload, secret)',
            ],
        ], 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $endpoint = WebhookEndpoint::where('user_id', $request->user()->id)->findOrFail($id);
        $endpoint->delete();

        return response()->json(['status' => 'success', 'message' => 'Webhook endpoint deleted.']);
    }

    public function deliveries(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint_id' => ['nullable', 'integer', 'exists:webhook_endpoints,id'],
        ]);

        $query = WebhookDelivery::whereHas('endpoint', fn ($q) => $q->where('user_id', $request->user()->id))
            ->orderByDesc('created_at')
            ->limit(50);

        if (!empty($validated['endpoint_id'])) {
            $query->where('webhook_endpoint_id', $validated['endpoint_id']);
        }

        $deliveries = $query->get()->map(fn ($d) => [
            'id' => $d->id,
            'endpoint_id' => $d->webhook_endpoint_id,
            'event' => $d->event,
            'status' => $d->status,
            'attempts' => $d->attempts,
            'response_status' => $d->response_status,
            'created_at' => $d->created_at->toIso8601String(),
        ]);

        return response()->json(['status' => 'success', 'data' => $deliveries]);
    }

    public function test(Request $request, int $id): JsonResponse
    {
        $endpoint = WebhookEndpoint::where('user_id', $request->user()->id)->findOrFail($id);

        $payload = [
            'event' => 'webhook.test',
            'status' => 'successful',
            'reference' => 'TEST-'.strtoupper(Str::random(8)),
            'message' => 'This is a test webhook from SwiftSub API v2',
            'timestamp' => now()->toIso8601String(),
            'is_sandbox' => true,
        ];

        $delivery = \App\Models\WebhookDelivery::create([
            'webhook_endpoint_id' => $endpoint->id,
            'event' => 'webhook.test',
            'payload' => $payload,
            'attempts' => 0,
            'status' => \App\Models\WebhookDelivery::STATUS_PENDING,
        ]);

        dispatch(new \App\Jobs\SendWebhookJob($delivery->id));

        return response()->json([
            'status' => 'success',
            'message' => 'Test webhook queued. Check your endpoint logs.',
            'delivery_id' => $delivery->id,
        ]);
    }
}
