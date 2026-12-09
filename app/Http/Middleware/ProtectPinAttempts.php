<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Intercepts every purchase endpoint. Requires a valid 4-digit
 * transaction PIN; enforces a maximum of 3 failed attempts before
 * locking PIN functionality for 15 minutes (per user).
 */
class ProtectPinAttempts
{
    private const MAX_ATTEMPTS  = 3;
    private const LOCK_MINUTES  = 15;

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated.'], 401);
        }

        $lockKey   = $this->lockKey($user);
        $attemptKey = $this->attemptKey($user);

        if (Cache::has($lockKey)) {
            $seconds = Cache::get($lockKey) - now()->timestamp;

            return $this->deny($request, sprintf(
                'Too many incorrect PIN attempts. Try again in %d minute(s).',
                max(1, (int) ceil($seconds / 60))
            ), 423);
        }

        $pin = (string) ($request->header('X-Transaction-Pin') ?? $request->input('transaction_pin', ''));

        if (! preg_match('/^\d{4}$/', $pin)) {
            return $this->deny($request, 'A valid 4-digit transaction PIN is required.', 422);
        }

        // Legacy accounts without a stored PIN must be told to set one —
        // counting these as "wrong attempts" would lock users out through
        // no action of their own.
        if (empty($user->transaction_pin)) {
            return $this->deny($request, 'No transaction PIN is set on this account. Set one under Profile & Settings.', 422);
        }

        if (! Hash::check($pin, (string) $user->transaction_pin)) {
            // Audit trail: every counted attempt is logged with who/when/from-where.
            Log::channel(config('logging.default'))->warning('PIN attempt failed.', [
                'user_id' => $user->id,
                'email'   => $user->email,
                'ip'      => $request->ip(),
                'attempt' => (int) Cache::get($this->attemptKey($user), 0) + 1,
            ]);
            $attempts = (int) Cache::get($attemptKey, 0) + 1;
            $remaining = self::MAX_ATTEMPTS - $attempts;

            if ($remaining <= 0) {
                Cache::put($lockKey, now()->addMinutes(self::LOCK_MINUTES)->timestamp,
                    now()->addMinutes(self::LOCK_MINUTES));
                Cache::forget($attemptKey);

                Log::warning('PIN LOCKED for 15 minutes.', [
                    'user_id' => $user->id, 'email' => $user->email, 'ip' => $request->ip(),
                ]);

                return $this->deny($request,
                    'Too many incorrect PIN attempts. PIN functionality is locked for 15 minutes.', 423);
            }

            Cache::put($attemptKey, $attempts, now()->addMinutes(self::LOCK_MINUTES));

            return $this->deny($request, "Incorrect transaction PIN. {$remaining} attempt(s) remaining.", 403);
        }

        // Correct PIN — reset the counter.
        Cache::forget($attemptKey);

        return $next($request);
    }

    private function deny(Request $request, string $message, int $code): Response
    {
        if ($request->expectsJson() || $request->isJson()) {
            return response()->json(['status' => 'error', 'message' => $message], $code);
        }

        return redirect()
            ->back()
            ->withInput($request->except(['transaction_pin', 'pin', 'password']))
            ->withErrors(['transaction_pin' => $message]);
    }

    private function attemptKey(User $user): string
    {
        return "pin.attempts.{$user->id}";
    }

    private function lockKey(User $user): string
    {
        return "pin.locked.{$user->id}";
    }
}
