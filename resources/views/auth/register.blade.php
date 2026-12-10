<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account · SwiftSub</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    @include('partials.pwa')
    <script>
        (function () {
            try {
                var t = window.localStorage.getItem('swiftsub-theme');
                if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) { /* storage blocked (sandboxed preview) — light mode */ }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans antialiased dark:bg-slate-950">
    <div class="flex min-h-screen items-center justify-center p-4">
        <div class="w-full max-w-md">
            <div class="mb-6 flex flex-col items-center gap-3">
                <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" width="64" height="64" class="h-16 w-16 rounded-2xl object-cover shadow-float">
                <div class="text-center">
                    <p class="text-2xl font-extrabold tracking-tight text-brand-800 dark:text-white">SwiftSub</p>
                    <p class="text-xs font-semibold text-accent-500">Create your account in 60 seconds</p>
                </div>
            </div>

            <div class="rounded-3xl border border-slate-200/70 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <form method="POST" action="{{ route('register.attempt') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Full name</label>
                            <input type="text" name="name" value="{{ old('name') }}" required
                                   class="mt-1.5 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                            @error('name') <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Email</label>
                            <input type="email" name="email" value="{{ old('email') }}" required
                                   class="mt-1.5 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                            @error('email') <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Phone (11 digits)</label>
                            <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="11" required
                                   class="ss-num mt-1.5 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                            @error('phone') <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Password</label>
                            <input type="password" name="password" required
                                   class="mt-1.5 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                            @error('password') <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Confirm password</label>
                            <input type="password" name="password_confirmation" required
                                   class="mt-1.5 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Transaction PIN (4 digits)</label>
                            <input type="password" name="transaction_pin" maxlength="4" inputmode="numeric" autocomplete="new-password" required
                                   oninput="this.value=this.value.replace(/\D/g,'').slice(0,4); if(this.value.length===4) this.form.elements['transaction_pin_confirmation'].focus()"
                                   class="ss-num mt-1.5 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm tracking-[0.5em] outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                            @error('transaction_pin') <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Confirm PIN</label>
                            <input type="password" name="transaction_pin_confirmation" maxlength="4" inputmode="numeric" autocomplete="new-password" required
                                   oninput="this.value=this.value.replace(/\D/g,'').slice(0,4)"
                                   class="ss-num mt-1.5 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm tracking-[0.5em] outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                        </div>
                    </div>

                    <div>
                        <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Referral Code (optional)</label>
                        <input type="text" name="referral_code" value="{{ $referral_code ?? old('referral_code') }}" placeholder="Enter referral code if you have one"
                               class="mt-1.5 w-full rounded-xl border-0 bg-amber-50 px-4 py-3 text-sm font-bold uppercase tracking-wider outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                        @error('referral_code') <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p> @enderror
                        @if(!empty($referral_code))
                            <p class="mt-1 text-[11px] font-bold text-green-600">✓ Referral code applied: {{ $referral_code }}</p>
                        @endif
                    </div>

                    <label class="flex items-start gap-2 text-xs text-slate-500 dark:text-slate-300">
                        <input type="checkbox" name="terms" required class="mt-0.5 h-4 w-4 rounded accent-[#1fa55a]">
                        <span>I agree to the <a href="{{ route('terms') }}" class="font-bold text-accent-500 underline">Terms of Service</a> &amp; <a href="{{ route('privacy') }}" class="font-bold text-accent-500 underline">Privacy Policy</a>, and to KYC identity verification.</span>
                    </label>
                    @error('terms') <p class="text-xs font-semibold text-rose-500">{{ $message }}</p> @enderror

                    <button type="submit"
                            class="w-full rounded-xl bg-accent-500 py-3.5 text-sm font-bold text-white transition hover:bg-accent-600 active:scale-[.98]">
                        Create account · get my funding account
                    </button>
                </form>

                <p class="mt-4 text-center text-xs text-slate-400">
                    Already registered?
                    <a href="{{ route('login') }}" class="font-bold text-accent-500 hover:underline">Log in</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
