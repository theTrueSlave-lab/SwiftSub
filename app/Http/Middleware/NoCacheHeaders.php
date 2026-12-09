<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Marks the response uncacheable so the browser's BACK button always
 * refetches a FRESH page (and therefore a fresh CSRF token). Attached to
 * the guest auth pages — prevents the classic "logout → back → login →
 * 419 Page Expired" trap caused by a stale cached form.
 */
class NoCacheHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        return $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Thu, 01 Jan 1970 00:00:00 GMT');
    }
}
