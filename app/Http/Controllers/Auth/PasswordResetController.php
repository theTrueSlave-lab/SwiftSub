<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * Standard Laravel password reset flow (Laravel 13: manual routes, no
 * Auth::routes()). Endpoints throttled like verification.send.
 *
 *   GET  /forgot-password        → password.request
 *   POST /forgot-password        → password.email     (throttle:6,1)
 *   GET  /reset-password/{token} → password.reset
 *   POST /reset-password         → password.update    (throttle:6,1)
 */
class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
    }

    public function reset(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /**
     * Security hygiene shared by password reset AND profile password
     * change (same trust boundary): drop any PIN lockout + attempt
     * counters tied to the old credentials era.
     */
    public static function clearPinLockout(User $user): void
    {
        try {
            \Illuminate\Support\Facades\Cache::forget("pin.attempts.{$user->id}");
            \Illuminate\Support\Facades\Cache::forget("pin.locked.{$user->id}");
        } catch (\Throwable $e) {
            Log::warning('PIN cache clear failed: '.$e->getMessage());
        }
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => \Illuminate\Support\Str::random(60),
                ])->save();

                static::clearPinLockout($user);
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
    }
}
