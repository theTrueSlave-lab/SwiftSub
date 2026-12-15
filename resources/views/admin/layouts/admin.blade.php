<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · SwiftSub Admin</title>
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
<body class="min-h-screen bg-[var(--ss-canvas)] text-[var(--ss-ink)] antialiased">
<div class="mx-auto flex min-h-screen w-full max-w-[1500px]">

    <!-- ── Admin sidebar (desktop: persistent · mobile: slide-in drawer) ── -->
    <aside
        x-data
        class="fixed inset-y-0 left-0 z-50 w-72 transform transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:shrink-0"
        :class="$store.ui.drawer
            ? 'translate-x-0 shadow-2xl lg:translate-x-0'
            : '-translate-x-full lg:translate-x-0'"
        x-effect="document.body.style.overflow = ($store.ui.drawer && window.innerWidth < 1024) ? 'hidden' : ''"
    >
        <div class="flex h-full flex-col bg-[var(--ss-surface)] lg:border-r lg:border-[var(--ss-border)]">
            <div class="flex h-16 shrink-0 items-center gap-2.5 border-b border-[var(--ss-border)] px-5">
                <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" width="36" height="36" class="h-9 w-9 rounded-xl object-cover">
                <div class="leading-tight">
                    <p class="text-base font-extrabold text-[var(--ss-primary-ink)]">SwiftSub</p>
                    <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--ss-primary-ink)]">Admin Console</p>
                </div>
                <button class="ml-auto inline-flex h-11 w-11 items-center justify-center rounded-lg text-[var(--ss-muted)] hover:bg-[var(--ss-surface-2)] lg:hidden"
                        @click="$store.ui.drawer = false" aria-label="Close menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            @include('admin.partials.nav')

            <div class="shrink-0 border-t border-[var(--ss-border)] p-3">
                <a href="{{ route('dashboard') }}" class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-[var(--ss-body)] hover:bg-[var(--ss-surface-2)]">
                    ← Back to SwiftSub
                </a>
            </div>
        </div>
    </aside>

    <!-- Drawer backdrop (mobile) -->
    <div x-data x-show="$store.ui.drawer" x-transition.opacity
         class="fixed inset-0 z-40 bg-[var(--ss-overlay)] backdrop-blur-sm lg:hidden"
         @click="$store.ui.drawer = false" x-cloak></div>

    <!-- ── Main column ── -->
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-30 border-b border-[var(--ss-border)] bg-[var(--ss-surface)] backdrop-blur-xl">
            <div class="flex h-16 items-center gap-3 px-4 sm:px-6">
                <!-- Hamburger — opens the admin drawer (mobile only) -->
                <button class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-[var(--ss-muted)] hover:bg-[var(--ss-surface-2)] lg:hidden"
                        x-data @click="$store.ui.drawer = true" aria-label="Open menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <span class="hidden rounded-full bg-[var(--ss-brand)] px-3 py-1 text-[11px] font-extrabold uppercase tracking-widest text-[var(--ss-on-brand)] sm:inline-block">Admin</span>
                <p class="truncate text-sm font-bold text-[var(--ss-ink)]">@yield('title', 'Dashboard')</p>
                <div class="ml-auto flex items-center gap-2">
                    <button x-data @click="$store.theme.toggle()" class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-[var(--ss-muted)] hover:bg-[var(--ss-surface-2)]" aria-label="Toggle theme">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707"/></svg>
                    </button>
                    <span class="hidden text-right text-xs leading-tight sm:block">
                        <span class="block font-bold text-[var(--ss-ink)]">{{ auth()->user()->name }}</span>
                        <span class="block text-[var(--ss-muted)]">{{ auth()->user()->email }}</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}" data-clear-caches>
                        @csrf
                        <button class="min-h-11 rounded-xl px-3 py-2 text-xs font-bold text-[var(--ss-danger-ink)] hover:bg-[var(--ss-danger-soft)]">Log out</button>
                    </form>
                </div>
            </div>
        </header>

        <!-- Flash -->
        <div class="pointer-events-none fixed inset-x-0 top-20 z-50 flex flex-col items-center gap-2 px-4">
            @if (session('admin.success'))
                <div class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-2xl bg-[var(--ss-primary)] px-4 py-3 text-sm font-semibold text-[var(--ss-on-primary)] shadow-float" x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,6000)">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ session('admin.success') }}</span>
                </div>
            @endif
            @if ($errors->any())
                <div class="pointer-events-auto flex w-full max-w-md flex-col gap-1 rounded-2xl bg-[var(--ss-danger)] px-4 py-3 text-sm font-semibold text-[var(--ss-on-danger)] shadow-float" x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,12000)">
                    <span class="font-extrabold">⚠ Please fix the highlighted fields:</span>
                    @foreach ($errors->all() as $error)
                        <span class="text-xs">• {{ $error }}</span>
                    @endforeach
                </div>
            @endif
            @if (session('admin.error'))
                <div class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-2xl bg-[var(--ss-danger)] px-4 py-3 text-sm font-semibold text-[var(--ss-on-danger)] shadow-float" x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,6000)">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('admin.error') }}</span>
                </div>
            @endif
        </div>

        <main class="admin-main flex-1 px-4 py-5 sm:px-6 sm:py-7">
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
