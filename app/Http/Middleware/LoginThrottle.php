<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rate limits POST /login to 5 attempts per minute, keyed by IP + email.
 *
 * Every POST through this middleware counts against the limiter; a
 * successful login immediately clears the counter.
 */
class LoginThrottle
{
    private const MAX_ATTEMPTS   = 5;
    private const DECAY_SECONDS  = 60;

    public function handle(Request $request, Response|Closure $next): Response
    {
        $key = $this->key($request);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            return $request->expectsJson()
                ? response()->json([
                    'status'  => 'error',
                    'message' => "Too many login attempts. Try again in {$seconds} seconds.",
                ], 429)
                : redirect()->route('login')
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => "Too many login attempts. Try again in {$seconds} seconds."]);
        }

        // Count this attempt up-front (cleared again on success).
        RateLimiter::hit($key, self::DECAY_SECONDS);

        /** @var Response $response */
        $response = $next($request);

        // Success = redirect that is NOT back to the login page.
        $backToLogin = $response->isRedirection()
            && rtrim($response->getTargetUrl(), '/') === rtrim(route('login'), '/');

        if (! $backToLogin) {
            RateLimiter::clear($key);
        }

        return $response;
    }

    private function key(Request $request): string
    {
        return 'login:'.sha1($request->ip().'|'.strtolower((string) $request->input('email')));
    }
}
