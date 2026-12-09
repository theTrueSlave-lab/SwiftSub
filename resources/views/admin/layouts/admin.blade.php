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
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-200">
{{-- app.js before alpine.min.js — see note in layouts/app.blade.php --}}
<script defer src="{{ asset('js/app.js').'?v='.filemtime(public_path('js/app.js')) }}"></script>
<script defer src="{{ asset('js/alpine.min.js') }}"></script>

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
        <div class="flex h-full flex-col bg-white dark:bg-slate-900 lg:border-r lg:border-slate-200/70 lg:dark:border-slate-800">
            <div class="flex h-16 shrink-0 items-center gap-2.5 border-b border-slate-100 px-5 dark:border-slate-800">
                <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" class="h-9 w-9 rounded-xl object-cover">
                <div class="leading-tight">
                    <p class="text-base font-extrabold text-brand-800 dark:text-white">SwiftSub</p>
                    <p class="text-[10px] font-bold uppercase tracking-widest text-accent-500">Admin Console</p>
                </div>
                <button class="ml-auto rounded-lg p-2 text-slate-400 hover:bg-slate-100 lg:hidden dark:hover:bg-slate-800"
                        @click="$store.ui.drawer = false" aria-label="Close menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            @include('admin.partials.nav')

            <div class="shrink-0 border-t border-slate-100 p-3 dark:border-slate-800">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                    ← Back to SwiftSub
                </a>
            </div>
        </div>
    </aside>

    <!-- Drawer backdrop (mobile) -->
    <div x-data x-show="$store.ui.drawer" x-transition.opacity
         class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-sm lg:hidden"
         @click="$store.ui.drawer = false" x-cloak></div>

    <!-- ── Main column ── -->
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/85 backdrop-blur-xl dark:border-slate-800 dark:bg-slate-900/85">
            <div class="flex h-16 items-center gap-3 px-4 sm:px-6">
                <!-- Hamburger — opens the admin drawer (mobile only) -->
                <button class="shrink-0 rounded-xl p-2.5 text-slate-500 hover:bg-slate-100 lg:hidden dark:hover:bg-slate-800"
                        x-data @click="$store.ui.drawer = true" aria-label="Open menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <span class="hidden rounded-full bg-brand-800 px-3 py-1 text-[10px] font-extrabold uppercase tracking-widest text-white sm:inline-block">Admin</span>
                <p class="truncate text-sm font-bold text-slate-700 dark:text-slate-200">@yield('title', 'Dashboard')</p>
                <div class="ml-auto flex items-center gap-2">
                    <button x-data @click="$store.theme.toggle()" class="flex h-10 w-10 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 dark:text-amber-300 dark:hover:bg-slate-800" aria-label="Toggle theme">
                        <svg class="h-5 w-5 dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                        <svg class="hidden h-5 w-5 dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707"/></svg>
                    </button>
                    <span class="hidden text-right text-xs leading-tight sm:block">
                        <span class="block font-bold text-slate-700 dark:text-slate-200">{{ auth()->user()->name }}</span>
                        <span class="block text-slate-400">{{ auth()->user()->email }}</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="rounded-xl px-3 py-2 text-xs font-bold text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10">Log out</button>
                    </form>
                </div>
            </div>
        </header>

        <!-- Flash -->
        <div class="pointer-events-none fixed inset-x-0 top-20 z-50 flex flex-col items-center gap-2 px-4">
            @if (session('admin.success'))
                <div class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-2xl bg-accent-500 px-4 py-3 text-sm font-semibold text-white shadow-float" x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,6000)">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ session('admin.success') }}</span>
                </div>
            @endif
            @if ($errors->any())
                <div class="pointer-events-auto flex w-full max-w-md flex-col gap-1 rounded-2xl bg-rose-500 px-4 py-3 text-sm font-semibold text-white shadow-float" x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,12000)">
                    <span class="font-extrabold">⚠ Please fix the highlighted fields:</span>
                    @foreach ($errors->all() as $error)
                        <span class="text-xs">• {{ $error }}</span>
                    @endforeach
                </div>
            @endif
            @if (session('admin.error'))
                <div class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-2xl bg-rose-500 px-4 py-3 text-sm font-semibold text-white shadow-float" x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,6000)">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('admin.error') }}</span>
                </div>
            @endif
        </div>

        <main class="flex-1 px-4 py-5 sm:px-6 sm:py-7">
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
