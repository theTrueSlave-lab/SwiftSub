<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in · SwiftSub</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    @include('partials.pwa')
    <script>
        (function () {
            try {
                var t = window.localStorage.getItem('swiftsub-theme');
                if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans antialiased dark:bg-slate-950">
    <div class="flex min-h-screen items-center justify-center p-4">
        <div class="w-full max-w-sm">
            <div class="mb-6 flex flex-col items-center gap-3">
                <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" width="64" height="64" class="h-16 w-16 rounded-2xl object-cover shadow-float">
                <div class="text-center">
                    <p class="text-2xl font-extrabold tracking-tight text-brand-800 dark:text-white">SwiftSub</p>
                    <p class="text-xs font-semibold text-accent-500">Data · Airtime · Bills · Pins</p>
                </div>
            </div>

            @if (session('status'))
                <div class="mb-4 rounded-2xl bg-accent-50 px-4 py-3 text-xs font-bold text-accent-600 dark:bg-accent-500/10">
                    {{ session('status') }}
                </div>
            @endif
            <div class="rounded-3xl border border-slate-200/70 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">Welcome back</p>
                <p class="mt-0.5 text-xs text-slate-400">Log in to continue to your wallet.</p>

                <form method="POST" action="{{ route('login.attempt') }}" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Email</label>
                        <input type="email" id="email-input" name="email" value="{{ old('email') }}" required autofocus
                               class="mt-1.5 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                        @error('email') <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Password</label>
                        <input type="password" name="password" required
                               class="mt-1.5 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                        @error('password') <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p> @enderror
                        <div class="text-right">
                            <a href="{{ route('password.request') }}" class="text-[11px] font-bold text-accent-500 hover:underline">Forgot password?</a>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-300">
                        <input type="checkbox" name="remember" class="h-4 w-4 rounded accent-[#1fa55a]"> Remember me
                    </label>

                    <button type="submit"
                            class="w-full rounded-xl bg-brand-800 py-3.5 text-sm font-bold text-white transition hover:bg-brand-900 active:scale-[.98]">
                        Log in
                    </button>
                </form>

                <!-- Fingerprint Login - TRUE passwordless, no email required -->
                <div class="mt-5">
                    <div class="relative">
                        <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-200 dark:border-slate-700"></div></div>
                        <div class="relative flex justify-center text-[10px] uppercase"><span class="bg-white px-2 text-slate-400 dark:bg-slate-900">Or quick login</span></div>
                    </div>
                    
                    <button type="button" id="webauthn-login-btn"
                            class="mt-4 w-full rounded-2xl border-2 border-brand-800/20 bg-gradient-to-br from-slate-50 to-white py-4 text-sm font-bold text-slate-700 hover:from-brand-50 hover:to-white hover:border-brand-800/40 dark:from-slate-800 dark:to-slate-900 dark:text-slate-200 dark:border-slate-700 flex flex-col items-center justify-center gap-2 cursor-pointer shadow-sm active:scale-[0.98] transition-all">
                        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-brand-800 text-white shadow-float">
                            <!-- Neat fingerprint icon — clean evenly spaced version (replaces crooked old icon) -->
                            <svg viewBox="0 0 100 100" width="36" height="36" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="mx-auto" aria-hidden="true">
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
                        <span>Login with Fingerprint</span>
                        <span class="text-[10px] font-normal text-slate-400">No email needed - just tap</span>
                    </button>
                    
                    <p id="webauthn-login-status" class="mt-3 text-center text-[11px] font-bold min-h-[18px]"></p>
                    <p id="webauthn-hint" class="text-center text-[10px] text-slate-400"></p>
                </div>

                <p class="mt-4 text-center text-xs text-slate-400">
                    New to SwiftSub?
                    <a href="{{ route('register') }}" class="font-bold text-accent-500 hover:underline">Create an account</a>
                </p>
            </div>

        </div>
    </div>

<script>
function base64UrlEncode(buffer) {
    const bytes = new Uint8Array(buffer);
    let str = '';
    for (const byte of bytes) str += String.fromCharCode(byte);
    return btoa(str).replace(/\+/g, '-').replace(/\//g, '_').replace(/=/g, '');
}
function base64UrlDecode(str) {
    str = str.replace(/-/g, '+').replace(/_/g, '/');
    const pad = str.length % 4;
    if (pad) str += '='.repeat(4 - pad);
    const binary = atob(str);
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
    return bytes.buffer;
}
function isWebAuthnSupported() {
    return window.PublicKeyCredential && typeof window.PublicKeyCredential === 'function';
}
async function loginWithFingerprint() {
    const btn = document.getElementById('webauthn-login-btn');
    const status = document.getElementById('webauthn-login-status');
    const emailInput = document.getElementById('email-input');
    const email = emailInput ? emailInput.value.trim() : '';
    
    if (!isWebAuthnSupported()) {
        alert('Fingerprint not supported. Use Chrome on Android or Safari on iPhone with biometrics enabled.');
        return;
    }
    if (!window.isSecureContext) {
        alert('Requires HTTPS');
        return;
    }
    try {
        if (btn) { btn.disabled = true; btn.innerHTML = '<span class="flex h-14 w-14 items-center justify-center rounded-full bg-brand-800 text-white text-xl animate-pulse">●</span><span>Waiting...</span><span class="text-[10px]">Touch sensor now</span>'; }
        if (status) { status.textContent = email ? 'Getting options for ' + email + '...' : 'Getting fingerprint options...'; status.style.color='blue'; }
        const csrf = document.querySelector('meta[name="csrf-token"]');
        const optionsRes = await fetch('/webauthn/login/options', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf ? csrf.content : '', 'Accept': 'application/json' },
            body: JSON.stringify({ email: email }),
        });
        const optionsText = await optionsRes.text();
        console.log('Options', optionsText);
        if (!optionsRes.ok) throw new Error('Server error: ' + optionsText.substring(0,300));
        const options = JSON.parse(optionsText);
        
        // If no credentials and no email, browser will show resident credentials (passwordless)
        // If email provided, it will filter to that user
        options.challenge = base64UrlDecode(options.challenge);
        if (options.allowCredentials && options.allowCredentials.length > 0) {
            options.allowCredentials = options.allowCredentials.map(c => ({...c, id: base64UrlDecode(c.id)}));
        }
        
        if (status) { status.textContent = 'Touch your fingerprint sensor now...'; status.style.color='green'; }
        const credential = await navigator.credentials.get({ publicKey: options });
        const data = {
            id: credential.id,
            rawId: base64UrlEncode(credential.rawId),
            type: credential.type,
            response: {
                authenticatorData: base64UrlEncode(credential.response.authenticatorData),
                clientDataJSON: base64UrlEncode(credential.response.clientDataJSON),
                signature: base64UrlEncode(credential.response.signature),
                userHandle: credential.response.userHandle ? base64UrlEncode(credential.response.userHandle) : null,
            },
            email: email,
            remember: true,
        };
        if (status) { status.textContent = 'Verifying...'; status.style.color='blue'; }
        const verifyRes = await fetch('/webauthn/login/verify', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf ? csrf.content : '', 'Accept': 'application/json' },
            body: JSON.stringify(data),
        });
        const verifyText = await verifyRes.text();
        console.log('Verify', verifyText);
        const result = JSON.parse(verifyText);
        if (result.success) {
            if (status) { status.textContent = 'Verified! Redirecting...'; status.style.color='green'; }
            window.location.href = result.redirect || '/dashboard';
        } else throw new Error(result.message);
    } catch (e) {
        console.error(e);
        let msg = e.message || 'Failed';
        if (e.name === 'NotAllowedError') msg = 'Cancelled or timed out';
        if (status) { status.textContent = 'Failed: ' + msg; status.style.color='red'; }
        alert('Fingerprint login failed: ' + msg);
    } finally {
        if (btn) { 
            btn.disabled = false; 
            btn.innerHTML = `<span class="flex h-14 w-14 items-center justify-center rounded-full bg-brand-800 text-white shadow-float">
                <svg viewBox="0 0 100 100" width="36" height="36" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="mx-auto" aria-hidden="true">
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
            </span><span>Login with Fingerprint</span><span class="text-[10px] font-normal text-slate-400">No email needed - just tap</span>`; 
        }
    }
}
document.addEventListener('DOMContentLoaded', function() {
    const btn = document.getElementById('webauthn-login-btn');
    if (btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            loginWithFingerprint();
        });
    }
    const emailInput = document.getElementById('email-input');
    if (emailInput) {
        const savedEmail = localStorage.getItem('swiftsub_last_email');
        if (savedEmail && !emailInput.value) emailInput.value = savedEmail;
        emailInput.addEventListener('change', function() {
            localStorage.setItem('swiftsub_last_email', this.value);
        });
    }
    if (isWebAuthnSupported() && document.getElementById('webauthn-hint')) {
        if (PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable) {
            PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable().then(available => {
                const hint = document.getElementById('webauthn-hint');
                if (hint) hint.textContent = available ? 'Fingerprint available ✅ - tap to login without password' : 'Not available - use Android Chrome / iPhone Safari';
            });
        }
    }
});
</script>
</body>
</html>
