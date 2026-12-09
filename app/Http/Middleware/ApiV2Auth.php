<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * API v2 Authentication — supports both live and sandbox keys.
 * 
 * Accepts:
 *   Authorization: Bearer ss_live_… (live)
 *   Authorization: Bearer ss_test_… (sandbox)
 * 
 * Sets request user + adds is_sandbox flag to request attributes.
 * Same Tier-3 gate and rate limiting as v1 (60 req/min per key).
 */
class ApiV2Auth
{
    private const RATE_LIMIT_PER_MIN = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        $key = ApiKey::findActive($token);
        if (! $key) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid or revoked API key. Send as: Authorization: Bearer ss_live_… or ss_test_…',
                'docs' => url('/api-docs'),
            ], 401);
        }

        /** @var User $user */
        $user = $key->user;

        if (! $user->is_active) {
            return response()->json(['status' => 'error', 'message' => 'Account deactivated.'], 403);
        }

        if ($user->tier_level < 3) {
            return response()->json([
                'status'  => 'error',
                'message' => 'API access requires Tier 3 verification. Upgrade under Verify Tier, then retry.',
            ], 403);
        }

        if (RateLimiter::tooManyAttempts("api-v2-key:{$key->id}", self::RATE_LIMIT_PER_MIN)) {
            return response()->json([
                'status'   => 'error',
                'message'  => 'Rate limit exceeded (60 requests/minute per key).',
                'retry_in' => RateLimiter::availableIn("api-v2-key:{$key->id}"),
            ], 429);
        }
        RateLimiter::hit("api-v2-key:{$key->id}", 60);

        $key->forceFill(['last_used_at' => now()])->save();

        $request->setUserResolver(fn () => $user);
        $request->attributes->set('api_key', $key);
        $request->attributes->set('is_sandbox', $key->isSandbox());

        return $next($request);
    }
}
