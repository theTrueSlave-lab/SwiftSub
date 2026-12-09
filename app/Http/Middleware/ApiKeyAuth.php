<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Inbound reseller-API authentication.
 *
 *   Authorization: Bearer ss_live_…
 *
 * Admits a request when the key resolves, is not revoked, the owner is
 * active AND Tier 3 (same gate as the Pricing & API page), and the key's
 * rate budget (60 req/min) holds. Updates last_used_at for visibility.
 */
class ApiKeyAuth
{
    private const RATE_LIMIT_PER_MIN = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        $key = ApiKey::findActive($token);
        if (! $key) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid or revoked API key. Send it as: Authorization: Bearer ss_live_…',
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

        if (RateLimiter::tooManyAttempts("api-key:{$key->id}", self::RATE_LIMIT_PER_MIN)) {
            return response()->json([
                'status'   => 'error',
                'message'  => 'Rate limit exceeded (60 requests/minute per key).',
                'retry_in' => RateLimiter::availableIn("api-key:{$key->id}"),
            ], 429);
        }
        RateLimiter::hit("api-key:{$key->id}", 60);

        $key->forceFill(['last_used_at' => now()])->save();

        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
