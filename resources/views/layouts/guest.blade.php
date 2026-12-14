<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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
<body class="min-h-screen bg-[var(--ss-canvas)] font-sans text-[var(--ss-ink)] antialiased">
<div class="flex min-h-screen flex-col">

    @hasSection('header')
        @yield('header')
    @else
        <header class="border-b border-[var(--ss-border)] bg-[var(--ss-surface)]" x-data>
            <div class="mx-auto flex min-h-16 w-full max-w-6xl items-center justify-between gap-3 px-4">
                <a href="{{ route('landing') }}" class="flex min-h-[44px] items-center gap-2.5" aria-label="SwiftSub home">
                    <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" width="36" height="36"
                         class="h-9 w-9 rounded-[var(--ss-radius-md)] object-cover">
                    <span class="text-lg font-extrabold tracking-tight text-[var(--ss-ink)]">SwiftSub</span>
                </a>
                <x-ui.icon-button label="Toggle dark mode" @click="$store.theme.toggle()">
                    <svg x-show="!$store.theme.dark" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                    <svg x-show="$store.theme.dark" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707"/></svg>
                </x-ui.icon-button>
            </div>
        </header>

        @hasSection('subtitle')
            <p class="px-4 pt-6 text-center text-sm font-semibold text-[var(--ss-primary-ink)]">@yield('subtitle')</p>
        @endif
    @endif

    <main class="@yield('main_class', 'flex flex-1 items-center justify-center p-4')">
        <div class="@yield('container_class', 'w-full max-w-sm')">
            @yield('content')
        </div>
    </main>

    @sectionMissing('header')
        <footer class="px-4 pb-[max(1rem,env(safe-area-inset-bottom))] pt-4 text-center text-[11px] text-[var(--ss-muted)]">
            © 2026 SwiftSub Technologies ·
            <a href="{{ route('terms') }}" class="inline-flex min-h-[44px] items-center px-2 text-[var(--ss-body)] hover:underline">Terms</a> ·
            <a href="{{ route('privacy') }}" class="inline-flex min-h-[44px] items-center px-2 text-[var(--ss-body)] hover:underline">Privacy</a>
        </footer>
    @endif
</div>

@stack('scripts')
</body>
</html>
