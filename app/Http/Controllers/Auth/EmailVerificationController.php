<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Email verification endpoints (Laravel 13 has no Auth::routes() — these
 * are the standard three, wired manually in routes/web.php):
 *
 *   GET  /email/verify          → verification.notice   (please-verify page)
 *   GET  /email/verify/{id}/{hash} → verification.verify  (signed)
 *   POST /email/verification-notification → verification.send (resend)
 */
class EmailVerificationController extends Controller
{
    public function notice(Request $request): View
    {
        return view('auth.verify-email', ['user' => $request->user()]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! hash_equals((string) $request->route('id'), (string) $user->getKey())) {
            abort(403, 'Invalid verification link.');
        }

        if (! hash_equals(sha1($user->getEmailForVerification()), (string) $request->route('hash'))) {
            abort(403, 'Invalid verification link.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return redirect()->route('dashboard')
            ->with('purchase.success', 'Email verified — wallet funding and purchases are now unlocked. Welcome aboard!');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        try {
            $user->sendEmailVerificationNotification();

            return back()->with('purchase.success', 'Verification email sent — check your inbox (and spam folder).');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Verification email resend failed: '.$e->getMessage());

            return back()->with('purchase.error', 'Could not send the email right now — please try again in a minute.');
        }
    }
}
