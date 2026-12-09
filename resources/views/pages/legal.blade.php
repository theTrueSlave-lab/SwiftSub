<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Legal') · SwiftSub</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    @include('../partials.pwa')
    <script>(function(){try{var t=localStorage.getItem('swiftsub-theme');if(t==='dark'||(!t&&window.matchMedia('(prefers-color-scheme: dark)').matches)){document.documentElement.classList.add('dark');}}catch(e){}})();</script>
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-slate-100 font-sans antialiased dark:bg-slate-950">
    <div class="mx-auto max-w-3xl px-4 py-8">
        <div class="mb-6 flex items-center justify-between">
            <a href="{{ route('login') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" class="h-9 w-9 rounded-xl object-cover">
                <span class="text-lg font-extrabold tracking-tight text-brand-800 dark:text-white">SwiftSub</span>
            </a>
            @auth
                <a href="{{ route('dashboard') }}" class="rounded-xl bg-brand-800 px-4 py-2 text-xs font-bold text-white hover:bg-brand-900">← Dashboard</a>
            @endauth
        </div>

        <div class="rounded-3xl border border-slate-200/70 bg-white p-6 shadow-card sm:p-8 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[10px] font-bold uppercase tracking-widest text-accent-500">SwiftSub · Last updated {{ $updated ?? 'August 2026' }}</p>
            <h1 class="mt-1 text-2xl font-extrabold text-brand-800 dark:text-white">@yield('legal_title', 'Legal')</h1>

            <div class="mt-6 space-y-6 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                @yield('legal_body')
            </div>
        </div>

        <p class="mt-4 text-center text-[11px] text-slate-400">
            <a href="{{ route('terms') }}" class="font-bold hover:underline">Terms of Service</a> ·
            <a href="{{ route('privacy') }}" class="font-bold hover:underline">Privacy Policy</a>@auth ·
            <a href="{{ route('tickets.index') }}" class="font-bold hover:underline">Support</a>@endauth
        </p>
    </div>
</body>
</html>
