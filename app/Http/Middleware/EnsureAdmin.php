<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gates the /admin console to AUTHORIZED PERSONNEL only.
 *
 * A request is admitted when ALL of the following hold:
 *   1. The user is authenticated and `users.is_admin` is true.
 *   2. The user's email appears in the `admin_emails` allowlist
 *      (Admin → Settings → Authorized personnel). If the allowlist
 *      is empty, any is_admin user may enter (lockout protection).
 *
 * Everyone else — including logged-in regular users and guests —
 * receives a 404 so the console's existence is never revealed.
 */
class EnsureAdmin
{
    public function __construct(private readonly SettingsService $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_admin) {
            abort(404);
        }

        $allowlist = array_map(
            fn (string $email): string => strtolower(trim($email)),
            (array) $this->settings->get('admin_emails', []),
        );

        if ($allowlist !== [] && ! in_array(strtolower($user->email), $allowlist, true)) {
            abort(404);
        }

        return $next($request);
    }
}
