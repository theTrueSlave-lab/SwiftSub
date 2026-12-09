<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Wallet;
use App\Services\PaymentPointService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly PaymentPointService $paymentPoint,
        private readonly \App\Services\ReferralService $referrals
    ) {
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid email or password.']);
        }

        $request->session()->regenerate();

        if (! $request->user()->is_active) {
            Auth::logout();

            return redirect()->route('login')->withErrors([
                'email' => 'This account has been deactivated. Contact support.',
            ]);
        }

        // Login alert email — EVERY successful login (owner decision). A mail
        // failure must never block sign-in, hence try/catch + log.
        try {
            \Illuminate\Support\Facades\Mail::to($request->user()->email)
                ->send(new \App\Mail\LoginAlertMail(
                    $request->user(),
                    (string) $request->ip(),
                    (string) $request->userAgent(),
                ));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Login alert mail failed: '.$e->getMessage(), [
                'user_id' => $request->user()->id,
            ]);
        }

        // Role-aware destination: admins land on the admin console,
        // everyone else on the user dashboard.
        $destination = $request->user()->is_admin
            ? route('admin.dashboard')
            : route('dashboard');

        return redirect()->intended($destination);
    }

    public function showRegister(Request $request): View
    {
        $ref = $request->query('ref') ?? old('referral_code');
        return view('auth.register', ['referral_code' => $ref]);
    }

    /**
     * Registration: create user + wallet + trigger automated PaymentPoint
     * dedicated virtual account provisioning — all atomically.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'            => ['required', 'string', 'max:120'],
            'email'           => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone'           => ['required', 'digits:11', 'unique:users,phone'],
            'password'        => ['required', 'string', 'min:8', 'confirmed'],
            'transaction_pin' => ['required', 'digits:4', 'confirmed'],
            'referral_code'   => ['nullable', 'string', 'max:20'],
            'terms'           => ['accepted'],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name'            => $validated['name'],
                'email'           => $validated['email'],
                'phone'           => $validated['phone'],
                'password'        => $validated['password'],
                'transaction_pin' => $validated['transaction_pin'],
                'tier_level'      => 1,
                'is_active'       => true,
            ]);

            // Generate referral code for new user
            try {
                app(\App\Services\ReferralService::class)->generateCode($user);
            } catch (\Throwable $e) {
                Log::warning('Referral code generation failed: '.$e->getMessage());
            }

            // Handle referral if code provided
            if (!empty($validated['referral_code'])) {
                try {
                    app(\App\Services\ReferralService::class)->handleReferralRegistration($user, $validated['referral_code']);
                } catch (\Throwable $e) {
                    Log::warning('Referral registration failed: '.$e->getMessage());
                }
            }

            return $user;
        });

        // Automated DVA provisioning on registration (KYC tier 1) - try PaymentPoint + Monnify
        try {
            $this->paymentPoint->ensureVirtualAccount($user);
        } catch (\Throwable $e) {
            Log::warning('PaymentPoint DVA provisioning deferred: '.$e->getMessage(), ['user_id' => $user->id, 'trace' => $e->getTraceAsString()]);
        }
        // Also provision Monnify as secondary rail (if active)
        try {
            app(\App\Services\MonnifyService::class)->ensureVirtualAccount($user);
        } catch (\Throwable $e) {
            Log::warning('Monnify DVA provisioning deferred: '.$e->getMessage(), ['user_id' => $user->id]);
        }

        // Send the verification email — never block registration on mail
        // failures (mirrors the DVA provisioning guard above).
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            Log::warning('Verification email deferred: '.$e->getMessage());
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('welcome', 'Welcome to SwiftSub, '.$user->name.'! Your dedicated funding account is ready.')
            ->with('purchase.success', 'One more step: check your inbox to verify your email and unlock funding & purchases.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
