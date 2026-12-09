<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify your email · SwiftSub</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    @include('partials.pwa')
    <script>
        (function () {
            try {
                var t = localStorage.getItem('swiftsub-theme');
                if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) { /* storage blocked (sandboxed preview) — light mode */ }
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="min-h-screen bg-slate-100 font-sans antialiased dark:bg-slate-950">
    <div class="flex min-h-screen items-center justify-center p-4">
        <div class="w-full max-w-md">
            <div class="mb-6 flex flex-col items-center gap-3">
                <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" class="h-16 w-16 rounded-2xl object-cover shadow-float">
                <p class="text-xl font-extrabold tracking-tight text-brand-800 dark:text-white">SwiftSub</p>
            </div>

            <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="bg-gradient-to-r from-brand-800 to-brand-950 px-6 py-6 text-center">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-white/10 text-2xl">📬</span>
                    <p class="mt-3 text-lg font-extrabold text-white">Verify your email</p>
                    <p class="mt-1 text-xs text-brand-200">One quick step to unlock wallet funding &amp; purchases</p>
                </div>

                <div class="p-6">
                    <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                        We sent a verification link to
                        <span class="font-bold text-brand-800 dark:text-brand-300">{{ $user->email }}</span>.
                        Click the button inside that email and this page will unlock automatically.
                    </p>
                    <p class="mt-2 text-xs text-slate-400">Didn't get it? Check your spam folder, or resend below — links expire after 60 minutes.</p>

                    @if (session('purchase.success'))
                        <div class="mt-4 rounded-2xl bg-accent-50 px-4 py-3 text-xs font-bold text-accent-600 dark:bg-accent-500/10">
                            {{ session('purchase.success') }}
                        </div>
                    @endif
                    @if (session('purchase.error'))
                        <div class="mt-4 rounded-2xl bg-rose-50 px-4 py-3 text-xs font-bold text-rose-500 dark:bg-rose-500/10">
                            {{ session('purchase.error') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('verification.send') }}" class="mt-5">
                        @csrf
                        <button class="w-full rounded-xl bg-accent-500 py-3.5 text-sm font-bold text-white transition hover:bg-accent-600 active:scale-[.98]">
                            ✉️ Resend verification email
                        </button>
                    </form>

                    <div class="mt-4 flex items-center justify-between">
                        <a href="{{ route('dashboard') }}" class="text-xs font-bold text-slate-400 hover:text-brand-700 dark:hover:text-white">← Back to dashboard</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="text-xs font-bold text-rose-400 hover:text-rose-500">Log out</button>
                        </form>
                    </div>
                </div>
            </div>

            <p class="mt-4 text-center text-[11px] text-slate-400">
                Wrong address? Log out and register again with the correct email.
            </p>
        </div>
    </div>
</body>
</html>
