<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="@theme-class">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#142464">
    <title>@yield('title', 'Dashboard') · SwiftSub</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}">
    @include('partials.pwa')

    <script>
        // Apply persisted theme before first paint (no FOUC).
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

    @stack('styles')
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-200">

<!-- ══ ALPINE (defer, before app.js) ══ -->
{{-- app.js MUST load BEFORE alpine.min.js: Alpine's CDN build self-boots via
     queueMicrotask the moment its own script executes — if it ran first, the
     alpine:init event fires before this app's listener exists, and no stores/
     components ever register (stuck-open sidebar, dead toggles). --}}
{{-- ?v=filemtime — cache-buster: the URL changes whenever app.js is replaced,
     so every visitor (including phones holding a cached copy from before a
     deploy) immediately downloads the new file instead of the stale one. --}}
<script defer src="{{ asset('js/app.js').'?v='.(file_exists(public_path('js/app.js')) ? filemtime(public_path('js/app.js')) : time()) }}"></script>
<script defer src="{{ asset('js/alpine.min.js') }}"></script>

<div class="mx-auto flex min-h-screen w-full max-w-[1400px]">

    <!-- ══════════ SIDEBAR DRAWER ══════════ -->
    <aside
        x-data
        class="fixed inset-y-0 left-0 z-50 w-72 transform transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen"
        :class="$store.ui.drawer
            ? 'translate-x-0 shadow-2xl lg:translate-x-0'
            : '-translate-x-full lg:translate-x-0'"
        x-effect="document.body.style.overflow = ($store.ui.drawer && window.innerWidth < 1024) ? 'hidden' : ''"
    >
        <div class="flex h-full flex-col bg-white dark:bg-slate-900 lg:border-r lg:border-slate-200/70 lg:dark:border-slate-800">

            <!-- Brand -->
            <div class="flex h-16 shrink-0 items-center gap-2.5 border-b border-slate-100 px-5 dark:border-slate-800">
                <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub logo"
                     class="h-9 w-9 rounded-xl object-cover ring-1 ring-brand-800/10">
                <div class="leading-tight">
                    <p class="text-lg font-extrabold tracking-tight text-brand-800 dark:text-white">SwiftSub</p>
                    <p class="text-[10px] font-semibold uppercase tracking-widest text-accent-500">VTU · Bills · Pins</p>
                </div>
                <button class="ml-auto rounded-lg p-2 text-slate-400 hover:bg-slate-100 lg:hidden dark:hover:bg-slate-800"
                        @click="$store.ui.drawer = false" aria-label="Close menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="ss-scroll flex-1 space-y-6 overflow-y-auto px-3 py-5">
                <!-- MAIN -->
                <div>
                    <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.15em] text-slate-400">Main</p>
                    <div class="space-y-1">
                        <x-nav-item href="{{ route('dashboard') }}" pattern="dashboard" icon="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6">
                            Dashboard
                        </x-nav-item>
                        <x-nav-item href="{{ route('referral') }}" pattern="referral" icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1" badge="Earn ₦90">
                            Refer & Earn
                        </x-nav-item>
                        <x-nav-item href="{{ route('wallet.fund') }}" pattern="wallet.fund" icon="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" badge="PaymentPoint">
                            Fund Wallet
                        </x-nav-item>
                    </div>
                </div>

                <!-- PAY & RECHARGE -->
                <div>
                    <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.15em] text-slate-400">Pay &amp; Recharge</p>
                    <div class="space-y-1">
                        <x-nav-item href="{{ route('services.data.index') }}" pattern="services.data.*" icon="M5 12a7 7 0 017-7m-7 7a7 7 0 017 7m-7-7h14m-7-7a7 7 0 017 7m-7-7a7 7 0 017 7">Buy Data</x-nav-item>
                        <x-nav-item href="{{ route('services.airtime.index') }}" pattern="services.airtime.*" icon="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z">Buy Airtime</x-nav-item>
                        <x-nav-item href="{{ route('services.electricity.index') }}" pattern="services.electricity.*" icon="M13 10V3L4 14h7v7l9-11h-7z">Electricity</x-nav-item>
                        <x-nav-item href="{{ route('services.cable.index') }}" pattern="services.cable.*" icon="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z">Cable TV</x-nav-item>
                        <x-nav-item href="{{ route('services.education.index') }}" pattern="services.education.*" icon="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42A12 12 0 0112 21a12 12 0 01-6.16-10.42L12 14z">Education</x-nav-item>
                    </div>
                </div>

                <!-- TRANSACTIONS -->
                <div>
                    <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.15em] text-slate-400">Transactions</p>
                    <div class="space-y-1">
                        <x-nav-item href="{{ route('transactions.index') }}" pattern="transactions.*" icon="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4">
                            Transaction History
                        </x-nav-item>
                        <x-nav-item href="{{ route('tickets.index') }}" pattern="tickets.*" icon="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z">
                            Support &amp; Disputes
                        </x-nav-item>
                    </div>
                </div>

                <!-- ACCOUNT -->
                <div>
                    <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.15em] text-slate-400">Account</p>
                    <div class="space-y-1">
                        <x-nav-item href="{{ route('verify-tier') }}" pattern="verify-tier" icon="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z">Verify Tier</x-nav-item>
                        <x-nav-item href="{{ route('profile') }}" pattern="profile" icon="M16 7a4 4 0 11-8 0 4 4 0 018 0zM5 20a7 7 0 0114 0">Profile &amp; Settings</x-nav-item>
                        <x-nav-item href="{{ route('pricing') }}" pattern="pricing" icon="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"
                                    :badge="auth()->user()->tier_level >= 3 ? null : 'TIER 3'">
                            Pricing &amp; API
                        </x-nav-item>
                    </div>
                </div>
            </nav>

        </div>
    </aside>

    <!-- Drawer backdrop (mobile) -->
    <div x-data x-show="$store.ui.drawer" x-transition.opacity
         class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-sm lg:hidden"
         @click="$store.ui.drawer = false" x-cloak></div>

    <!-- ══════════ MAIN COLUMN ══════════ -->
    <div class="flex min-w-0 flex-1 flex-col">

        <!-- Header -->
        <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/85 backdrop-blur-xl dark:border-slate-800 dark:bg-slate-900/85">
            <div class="flex h-16 items-center gap-3 px-4 sm:px-6">

                <!-- Hamburger -->
                <button class="rounded-xl p-2.5 text-slate-500 hover:bg-slate-100 lg:hidden dark:hover:bg-slate-800"
                        x-data @click="$store.ui.drawer = true" aria-label="Open menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>

                <!-- Greeting (from dashboard spec; shown on every page) -->
                <div class="min-w-0">
                    @php($hour = now()->hour)
                    <p class="truncate text-sm font-bold text-slate-800 dark:text-white">
                        {{ $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening') }}, <span class="text-accent-500">{{ auth()->user()->name }}</span>
                    </p>
                    <div class="flex items-center gap-1.5">
                        <span class="rounded bg-brand-800 px-1.5 py-px text-[9px] font-extrabold tracking-wider text-white">{{ auth()->user()->tierLabel() }}</span>
                        <a href="{{ route('verify-tier') }}" class="text-[10px] font-semibold text-accent-500 hover:underline">Verify your account →</a>
                    </div>
                </div>

                <div class="ml-auto flex items-center gap-1.5 sm:gap-2">

                    <!-- Theme toggle -->
                    <button x-data @click="$store.theme.toggle()"
                            class="flex h-10 w-10 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100 dark:text-amber-300 dark:hover:bg-slate-800"
                            :title="$store.theme.dark ? 'Switch to light mode' : 'Switch to dark mode'"
                            aria-label="Toggle dark mode">
                        <svg class="h-5 w-5 dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                        <svg class="hidden h-5 w-5 dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707"/></svg>
                    </button>

                    <!-- Notification drawer (live in-app notifications) -->
                    @php($bellUser = auth()->user())
                    @php($bellUnread = $bellUser ? app(\App\Services\NotificationService::class)->unreadFor($bellUser, 8) : collect())
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open"
                                class="relative flex h-10 w-10 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                aria-label="Notifications">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.66V5a2 2 0 10-4 0v.34A6 6 0 006 11v3.2c0 .53-.2 1.04-.57 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            @if ($bellUnread->count() > 0)
                                <span class="absolute right-1 top-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-extrabold text-white">{{ $bellUnread->count() }}</span>
                            @else
                                <span class="absolute right-2.5 top-2.5 h-2 w-2 rounded-full bg-accent-400"></span>
                            @endif
                        </button>

                        <div x-show="open" @click.outside="open = false" x-transition
                             class="absolute right-0 mt-2 w-80 origin-top-right rounded-2xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-700 dark:bg-slate-900" x-cloak>
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-bold text-slate-800 dark:text-white">Notifications</p>
                                <a href="{{ route('notifications.index') }}" class="text-[11px] font-bold text-accent-500 hover:underline">View all</a>
                            </div>
                            @forelse ($bellUnread as $bn)
                                <div class="mt-3 rounded-xl border border-slate-100 p-3 dark:border-slate-800">
                                    <div class="flex items-center gap-2">
                                        <span class="h-2 w-2 shrink-0 rounded-full {{ $bn->type === 'urgent' ? 'bg-rose-500' : ($bn->type === 'warning' ? 'bg-amber-400' : 'bg-accent-400') }}"></span>
                                        <p class="truncate text-xs font-extrabold text-slate-800 dark:text-white">{{ $bn->title }}</p>
                                    </div>
                                    <p class="mt-1 text-[11px] leading-snug text-slate-500 dark:text-slate-400">{{ \Illuminate\Support\Str::limit($bn->body, 90) }}</p>
                                    <p class="mt-1 text-[10px] text-slate-400">{{ $bn->created_at->diffForHumans() }}</p>
                                </div>
                            @empty
                                <div class="mt-4 flex flex-col items-center gap-2 py-6 text-center">
                                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-accent-50 dark:bg-accent-500/10">
                                        <svg class="h-6 w-6 text-accent-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </span>
                                    <p class="text-sm font-semibold text-slate-600 dark:text-slate-300">All caught up!</p>
                                    <p class="text-xs text-slate-400">New alerts will appear here.</p>
                                </div>
                            @endforelse
                            @if ($bellUnread->count() > 0)
                                <form method="POST" action="{{ route('notifications.read-all') }}" class="mt-3">
                                    @csrf
                                    <button class="w-full rounded-xl bg-brand-800 py-2.5 text-xs font-bold text-white hover:bg-brand-900">Mark all as read</button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <!-- Avatar menu -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="flex items-center gap-2 rounded-xl p-1 hover:bg-slate-100 dark:hover:bg-slate-800"
                                aria-label="Account menu">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-brand-600 to-brand-900 text-sm font-bold text-white">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </span>
                            <svg class="hidden h-4 w-4 text-slate-400 sm:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="open" @click.outside="open = false" x-transition
                             class="absolute right-0 mt-2 w-56 origin-top-right rounded-2xl border border-slate-200 bg-white p-2 shadow-card dark:border-slate-700 dark:bg-slate-900" x-cloak>
                            <div class="px-3 py-2">
                                <p class="truncate text-sm font-bold text-slate-800 dark:text-white">{{ auth()->user()->name }}</p>
                                <p class="truncate text-xs text-slate-400">{{ auth()->user()->email }}</p>
                            </div>
                            <div class="my-1 h-px bg-slate-100 dark:bg-slate-800"></div>
                            <a href="{{ route('profile') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium hover:bg-slate-100 dark:hover:bg-slate-800">👤 Profile &amp; Settings</a>
                            <a href="{{ route('wallet.fund') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium hover:bg-slate-100 dark:hover:bg-slate-800">💰 Fund Wallet</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10">↩︎ Log out</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Flash toasts -->
        <div class="pointer-events-none fixed inset-x-0 top-20 z-50 flex flex-col items-center gap-2 px-4">
            @foreach ([
                'purchase.success' => 'success',
                'welcome'          => 'brand',
                'deposit.pending'  => 'brand',
                'purchase.error'   => 'error',
                'tx.reference'     => 'muted',
            ] as $key => $tone)
                @if (session($key))
                    <div class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-2xl px-4 py-3 text-sm font-semibold shadow-float
                        {{ $tone === 'success' ? 'bg-accent-500 text-white' : ($tone === 'error' ? 'bg-rose-500 text-white' : ($tone === 'brand' ? 'bg-brand-800 text-white' : 'bg-slate-800 text-white')) }}"
                        x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition>
                        @if ($tone === 'success')
                            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 13l4 4L19 7"/></svg>
                        @elseif ($tone === 'error')
                            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        @endif
                        <span>{{ session($key) }}</span>
                    </div>
                @endif
            @endforeach
        </div>

        <!-- Page content -->
        <main class="flex-1 px-4 py-5 sm:px-6 sm:py-7">
            @yield('content')
        </main>

        <footer class="px-6 py-6 text-center text-[11px] text-slate-400">
            SwiftSub · Powered by <span class="font-semibold text-slate-500">PaymentPoint</span> · Lagos, Nigeria<br>
            <a href="{{ route('terms') }}" class="hover:underline">Terms of Service</a> ·
            <a href="{{ route('privacy') }}" class="hover:underline">Privacy Policy</a>
        </footer>
    </div>
</div>

<!-- ══════════ FLOATING WHATSAPP SUPPORT WIDGET — GLOBAL TOGGLE ══════════ -->
@php($waSettings = app(\App\Services\SettingsService::class))
@php($waNumbers = $waSettings->whatsappNumbers())
@php($waAgent = $waSettings->whatsappAgent())
@php($waFloatingEnabled = $waSettings->whatsappFloatingEnabled())
@php($waFloatingMessage = $waSettings->whatsappFloatingMessage())
@if($waFloatingEnabled)
<div x-data="{ open: false }" class="fixed bottom-5 right-5 z-50 flex flex-col items-end gap-3">
    <div x-show="open" x-transition.opacity.scale.origin.bottom.right class="w-72 max-w-[calc(100vw-2.5rem)] overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-float dark:border-slate-700 dark:bg-slate-900" x-cloak>
        <div class="flex items-center gap-3 bg-gradient-to-r from-[#1fa55a] to-[#128c7b] px-5 py-4">
            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white/15">
                <svg class="h-6 w-6 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.52.15-.174.199-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            </span>
            <div class="leading-tight">
                <p class="text-sm font-bold text-white">Need help? Chat with us</p>
                <p class="text-[11px] text-white/85">Fast replies on WhatsApp</p>
            </div>
        </div>
        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach ($waNumbers as $i => $number)
                <a href="{{ $waSettings->waLink($number) }}" target="_blank" rel="noopener"
                   class="flex items-center gap-3 px-5 py-3.5 transition hover:bg-slate-50 dark:hover:bg-slate-800">
                    <span class="ss-num flex h-9 w-9 items-center justify-center rounded-xl bg-[#25D366]/15 text-xs font-extrabold text-[#128c7b] dark:text-[#25D366]">WA</span>
                    <div class="min-w-0 flex-1">
                        <p class="ss-num truncate text-sm font-bold text-slate-800 dark:text-white">{{ $number }}</p>
                        <p class="text-[11px] text-slate-400">{{ $i === 0 ? $waAgent.' · ' : '' }}Support line {{ $i + 1 }}</p>
                    </div>
                    <svg class="h-4 w-4 shrink-0 text-[#25D366]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </a>
            @endforeach
        </div>
    </div>

    <button @click="open = !open"
            class="flex h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-float transition hover:scale-105 hover:bg-[#1fbe5b]"
            :class="open ? 'rotate-90' : ''"
            aria-label="Chat on WhatsApp">
        <svg x-show="!open" class="h-7 w-7" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.52.15-.174.199-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
        <svg x-show="open" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" x-cloak><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
</div>
@endif

@stack('scripts')
</body>
</html>
