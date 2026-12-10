<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Static-ish app pages: Verify Tier, Profile & Settings, Pricing & API.
 */
class PagesController extends Controller
{
    public function __construct(
        private readonly \App\Services\PaymentPointService $paymentPoint,
        private readonly \App\Services\KycService $kyc,
    ) {
    }

    public function verifyTier(Request $request): View
    {
        return view('pages.verify-tier', [
            'user'   => $request->user(),
            'va'     => $request->user()->primaryVirtualAccount()->first(),
        ]);
    }

    /**
     * KYC tier upgrade — BVN/NIN must verify through KycService BEFORE the
     * tier is granted (no more self-select). Re-triggers PaymentPoint DVA
     * provisioning on success (per gateway requirement on tier updates).
     */
    public function upgradeTier(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tier'           => ['required', 'integer', 'between:1,3'],
            'identity_type'  => ['required', 'in:BVN,NIN'],
            'identity_number' => ['required', 'digits:11'],
            // NDPR: explicit, unchecked-by-default consent before any KYC lookup.
            'kyc_consent'    => ['accepted'],
        ]);

        $user = $request->user();
        $tier = (int) $validated['tier'];

        if ($tier <= $user->tier_level) {
            return redirect()->route('verify-tier')->withErrors(['tier' => 'Select a higher tier than your current one.']);
        }

        $kyc = $this->kyc->verify($user, $validated['identity_type'], $validated['identity_number'], $tier);

        if (! $kyc['verified']) {
            return redirect()->route('verify-tier')
                ->withInput($request->except('identity_number'))
                ->withErrors(['identity_number' => $kyc['message']]);
        }

        // ⚠️ SECURITY CHANGE (2026-09-04): tier upgrades are NEVER granted at
        // submission time — the request enters an admin-review queue. The
        // tier is only set when an admin approves (KycRequestController).
        // Prevents self-service Tier-3 (reseller API access) via any
        // format-valid BVN/NIN.
        if (\App\Models\KycRequest::where('user_id', $user->id)->where('status', \App\Models\KycRequest::STATUS_PENDING)->exists()) {
            return redirect()->route('verify-tier')
                ->with('purchase.error', 'You already have a tier upgrade under review — we will notify you once an admin reviews it.');
        }

        \App\Models\KycRequest::create([
            'user_id'            => $user->id,
            'requested_tier'     => $tier,
            'identity_type'      => $validated['identity_type'],
            'provider'           => $kyc['provider'],
            'provider_reference' => $kyc['reference'] ?: null,
            'status'             => \App\Models\KycRequest::STATUS_PENDING,
        ]);

        return redirect()->route('dashboard')
            ->with('purchase.success', "Your Tier {$tier} verification was submitted — an admin will review it shortly. Funding & purchases keep working at your current tier meanwhile.");
    }

    public function profile(Request $request): View
    {
        return view('pages.profile', [
            'user' => $request->user(),
            'va'   => $request->user()->primaryVirtualAccount()->first(),
            'beneficiaryCount' => \App\Models\Beneficiary::where('user_id', $request->user()->id)->count(),
        ]);
    }

    /** Name + phone self-edit (same rules as registration). */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name'  => ['required', 'string', 'max:120'],
            'phone' => ['required', 'digits:11', \Illuminate\Validation\Rule::unique('users', 'phone')->ignore($user->id)],
        ]);

        $user->forceFill($validated)->save();

        return back()->with('purchase.success', 'Profile updated.');
    }

    /**
     * Email change: new email takes effect immediately as the login
     * identity, email_verified_at is reset to null and the verification
     * mail is re-sent — the `verified` gate on wallet funding + all
     * purchases stays LOCKED until the new email is verified, so an
     * unverified email can never sit silently on the account.
     */
    public function updateEmail(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'email'         => ['required', 'email', 'max:190', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($user->id)],
            'password'      => ['required', 'current_password:web'],
        ]);

        $user->forceFill([
            'email'              => $validated['email'],
            'email_verified_at'  => null,
        ])->save();

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Verification email (email change) deferred: '.$e->getMessage());
        }

        return back()->with('purchase.success',
            'Email updated to '.$validated['email'].'. Check your inbox to verify it — funding & purchases stay locked until then.');
    }

    /**
     * Password change: current password required (same trust boundary as a
     * reset) + PIN lockout counters cleared, mirroring PasswordResetController.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->forceFill([
            'password'       => \Illuminate\Support\Facades\Hash::make($validated['password']),
            'remember_token' => \Illuminate\Support\Str::random(60),
        ])->save();

        // Same hygiene as a password reset: drop stale PIN lockout state.
        \App\Http\Controllers\Auth\PasswordResetController::clearPinLockout($request->user());

        return back()->with('purchase.success', 'Password updated successfully.');
    }

    public function updatePin(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            // Account password required too: a hijacked session alone must
            // not be able to rotate the transaction PIN.
            'current_password' => ['required', 'current_password:web'],
            'current_pin'      => ['required', 'digits:4'],
            'transaction_pin'  => ['required', 'digits:4', 'confirmed'],
        ]);

        // Same lockout keys as ProtectPinAttempts, so admin unlock covers
        // this path too and a 4-digit PIN cannot be brute-forced here.
        $lockKey = "pin.locked.{$user->id}";
        $attemptKey = "pin.attempts.{$user->id}";

        if (Cache::has($lockKey)) {
            $seconds = (int) Cache::get($lockKey) - now()->timestamp;

            return back()->withErrors(['current_pin' => sprintf(
                'Too many incorrect PIN attempts. Try again in %d minute(s).',
                max(1, (int) ceil($seconds / 60))
            )]);
        }

        if (! Hash::check((string) $request->input('current_pin'), (string) $user->transaction_pin)) {
            $attempts = (int) Cache::get($attemptKey, 0) + 1;

            if ($attempts >= 3) {
                Cache::put($lockKey, now()->addMinutes(15)->timestamp, now()->addMinutes(15));
                Cache::forget($attemptKey);

                return back()->withErrors(['current_pin' => 'Too many incorrect PIN attempts. PIN changes are locked for 15 minutes.']);
            }

            Cache::put($attemptKey, $attempts, now()->addMinutes(15));

            return back()->withErrors(['current_pin' => 'Current PIN is incorrect. '.(3 - $attempts).' attempt(s) remaining.']);
        }

        Cache::forget($attemptKey);
        Cache::forget($lockKey);

        $user->forceFill(['transaction_pin' => $validated['transaction_pin']])->save();

        return back()->with('purchase.success', 'Transaction PIN updated successfully.');
    }

    /**
     * GET /pin-status — live PIN lockout state for the signed-in user,
     * polled by the PIN modal so lockouts are visible BEFORE typing
     * (never a surprise "3 wrong attempts" after clicking Pay).
     */
    public function pinStatus(Request $request): \Illuminate\Http\JsonResponse
    {
        $user = $request->user();

        $lockedUntil = \Illuminate\Support\Facades\Cache::get("pin.locked.{$user->id}");
        $attempts    = (int) \Illuminate\Support\Facades\Cache::get("pin.attempts.{$user->id}", 0);

        return response()->json([
            'locked'            => (bool) $lockedUntil,
            'seconds_remaining' => $lockedUntil ? max(0, (int) $lockedUntil - now()->timestamp) : 0,
            'attempts_used'     => $attempts,
            'attempts_left'     => max(0, 3 - $attempts),
        ]);
    }


    /**
     * Pricing & API — EXCLUSIVE to Tier 3 users (post-upgrade).
     * Lower tiers see a locked teaser with an upgrade CTA.
     */
    public function pricing(Request $request): View
    {
        // 2026-09-13: unlocked for ALL authenticated users (owner decision) —
        // it lives in the dashboard nav. Tier 2/3 users see their discounted
        // data prices inline.
        $tierPricing = app(\App\Services\TierPricing::class);

        $services = Service::active()
            ->orderBy('category')
            ->orderBy('network_or_provider')
            ->orderBy('selling_price')
            ->get()
            ->groupBy('category');

        return view('pages.pricing', [
            'catalogue'   => $services,
            'tierPricing' => $tierPricing,
            'apiKeys'     => \App\Models\ApiKey::where('user_id', $request->user()->id)
                ->orderByDesc('created_at')->get(),
        ]);
    }
}
