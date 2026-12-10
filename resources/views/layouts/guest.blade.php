<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'Welcome') · SwiftSub</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    @include('partials.pwa')

    {{-- Apply the persisted theme before first paint (html.dark). --}}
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
    @stack('styles')
</head>
<body class="min-h-screen bg-[var(--color-surface-muted)] font-sans text-[var(--color-ink)] antialiased">
<div class="flex min-h-screen flex-col">

    @hasSection('header')
        @yield('header')
    @else
        <div class="flex flex-col items-center gap-3 px-4 pt-8">
            <a href="{{ route('landing') }}" class="flex flex-col items-center gap-2" aria-label="SwiftSub home">
                <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" width="64" height="64"
                     class="h-16 w-16 rounded-2xl object-cover shadow-float">
                <span class="text-2xl font-extrabold tracking-tight text-brand-800 dark:text-white">SwiftSub</span>
            </a>
            @hasSection('subtitle')
                <p class="text-center text-xs font-semibold text-[var(--color-primary)]">@yield('subtitle')</p>
            @endif
        </div>
    @endif

    <main class="@yield('main_class', 'flex flex-1 items-center justify-center p-4')">
        <div class="@yield('container_class', 'w-full max-w-sm')">
            @yield('content')
        </div>
    </main>
</div>

@stack('scripts')
</body>
</html>
