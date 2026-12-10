@extends('layouts.guest')

@section('title', 'Log in')
@section('subtitle', 'Data · Airtime · Bills · Pins')

@section('content')
<div class="rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6 shadow-card">
    <p class="text-sm font-extrabold text-[var(--color-ink)]">Welcome back</p>
    <p class="mt-0.5 text-xs text-[var(--color-body)]">Log in to continue to your wallet.</p>

    <form method="POST" action="{{ route('login.attempt') }}" class="mt-5 space-y-4">
        @csrf

        <x-ui.input id="email-input" name="email" type="email" label="Email"
                    required autofocus autocomplete="email" />

        <div>
            <x-ui.input name="password" type="password" label="Password"
                        required autocomplete="current-password" />
            <div class="text-right">
                <a href="{{ route('password.request') }}" class="text-[11px] font-bold text-[var(--color-primary)] hover:underline">Forgot password?</a>
            </div>
        </div>

        <label class="flex min-h-[44px] items-center gap-2 text-xs font-semibold text-[var(--color-body)]">
            <input type="checkbox" name="remember" class="h-4 w-4 rounded accent-[#1fa55a]"> Remember me
        </label>

        <x-ui.button type="submit" class="w-full">Log in</x-ui.button>
    </form>

    <!-- Fingerprint login - passwordless -->
    <div class="mt-5">
        <div class="relative">
            <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-[var(--color-border)]"></div></div>
            <div class="relative flex justify-center text-[11px] uppercase"><span class="bg-[var(--color-surface)] px-2 text-[var(--color-body)]">Or quick login</span></div>
        </div>

        <button type="button" id="webauthn-login-btn"
                class="tap-target mt-4 flex w-full flex-col items-center justify-center gap-2 rounded-2xl border-2 border-brand-800/20 bg-gradient-to-br from-slate-50 to-white py-4 text-sm font-bold text-slate-700 shadow-sm transition-all hover:border-brand-800/40 hover:from-brand-50 hover:to-white active:scale-[0.98] dark:border-slate-700 dark:from-slate-800 dark:to-slate-900 dark:text-slate-200">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-brand-800 text-white shadow-float" aria-hidden="true">
                <svg viewBox="0 0 100 100" width="36" height="36" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M56.00 55.50A3.5 4.5 0 1 1 54.25 56.10"/>
                    <path d="M51.58 69.34A10 11 0 1 1 63.66 53.50"/>
                    <path d="M44.25 73.56A17 19 0 1 1 70.74 61.30"/>
                    <path d="M41.86 79.56A24 26 0 0 1 29.45 47.11"/>
                    <path d="M33.09 39.99A24 26 0 0 1 67.43 36.08"/>
                    <path d="M72.78 43.00A24 26 0 0 1 64.00 78.52"/>
                    <path d="M54.09 81.90A24 26 0 0 1 29.45 64.89"/>
                    <path d="M34.50 82.58A31 33 0 0 1 19.12 56.88"/>
                    <path d="M19.68 47.14A31 33 0 0 1 44.62 21.50"/>
                    <path d="M54.31 21.32A31 33 0 0 1 79.94 45.46"/>
                    <path d="M80.88 56.88A31 33 0 0 1 58.02 85.88"/>
                    <path d="M47.30 86.87A31 33 0 0 1 23.15 70.50"/>
                    <path d="M23.57 82.64A38 40 0 0 1 10.58 58.95"/>
                    <path d="M10.14 48.51A38 40 0 0 1 27.86 18.08"/>
                    <path d="M38.16 13.36A38 40 0 0 1 74.87 23.72"/>
                    <path d="M81.55 33.22A38 40 0 0 1 80.91 72.00"/>
                    <path d="M72.43 82.64A38 40 0 0 1 35.00 89.59"/>
                </svg>
            </span>
            <span id="webauthn-login-label">Login with Fingerprint</span>
            <span class="text-[11px] font-normal text-[var(--color-body)]">No email needed - just tap</span>
        </button>

        <p id="webauthn-login-status" role="status" aria-live="polite"
           class="mt-3 min-h-[18px] text-center text-xs font-bold text-slate-600 dark:text-slate-300"></p>
        <p id="webauthn-hint" class="text-center text-[11px] text-slate-500 dark:text-slate-400"></p>
    </div>

    <p class="mt-4 text-center text-xs text-[var(--color-body)]">
        New to SwiftSub?
        <a href="{{ route('register') }}" class="font-bold text-[var(--color-primary)] hover:underline">Create an account</a>
    </p>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('webauthn-login-btn');
    const status = document.getElementById('webauthn-login-status');
    const label = document.getElementById('webauthn-login-label');
    const emailInput = document.getElementById('email-input');

    const setStatus = (message, tone) => {
        if (!status) return;
        status.textContent = message;
        status.className = 'mt-3 min-h-[18px] text-center text-xs font-bold ' +
            (tone === 'error' ? 'text-rose-600' : tone === 'ok' ? 'text-emerald-600' : 'text-slate-600 dark:text-slate-300');
    };

    if (emailInput) {
        const savedEmail = localStorage.getItem('swiftsub_last_email');
        if (savedEmail && !emailInput.value) emailInput.value = savedEmail;
        emailInput.addEventListener('change', function () {
            localStorage.setItem('swiftsub_last_email', this.value);
        });
    }

    if (btn) {
        btn.addEventListener('click', async function () {
            const email = emailInput ? emailInput.value.trim() : '';
            btn.disabled = true;
            if (label) label.textContent = 'Waiting for fingerprint…';
            try {
                const result = await window.SwiftSubWebAuthn.loginWithPasskey({ email, onStatus: setStatus });
                setStatus('Verified! Redirecting…', 'ok');
                window.location.href = result.redirect || '/dashboard';
            } catch (e) {
                setStatus(window.SwiftSubWebAuthn.friendlyError(e), 'error');
                btn.disabled = false;
                if (label) label.textContent = 'Login with Fingerprint';
            }
        });
    }

    if (window.SwiftSubWebAuthn) {
        window.SwiftSubWebAuthn.isPlatformAuthenticatorAvailable().then((available) => {
            const hint = document.getElementById('webauthn-hint');
            if (hint) hint.textContent = available
                ? 'Fingerprint available on this device'
                : 'Use Android Chrome or iPhone Safari for fingerprint login';
        });
    }
});
</script>
@endsection
