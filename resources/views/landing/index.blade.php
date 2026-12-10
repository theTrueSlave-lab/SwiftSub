<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
@include('partials.pwa')
<title>SwiftSub — Cheap Data, Airtime, Electricity & Cable TV</title>
<meta name="description" content="SwiftSub is a trusted platform for cheap and affordable data subscriptions, airtime recharge, electricity payment, cable TV subscriptions, exam PINs and bulk SMS.">
<link rel="icon" href="{{ asset('images/favicon-64.png') }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[var(--color-surface-muted)] text-[var(--color-ink)]">

{{-- ═══ Navigation ═══ --}}
<header class="sticky top-0 z-40 border-b border-[var(--color-border)] bg-[var(--color-surface)]/90 backdrop-blur"
        x-data="{ open: false }" @keydown.escape.window="open = false">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4">
        <a class="flex items-center gap-2.5" href="/" aria-label="SwiftSub home">
            <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub logo icon" width="40" height="40" class="h-10 w-10 rounded-xl object-cover">
            <span class="hidden leading-none sm:block">
                <span class="text-xl font-extrabold tracking-tight text-brand-800 dark:text-white">Swift<span class="text-[var(--color-primary)]">Sub</span></span>
                <span class="mt-1 block text-[11px] font-semibold tracking-widest text-[var(--color-body)]">FAST · SIMPLE · TRUSTED</span>
            </span>
        </a>

        <div class="flex items-center gap-2">
            <button @click="open = !open" :aria-expanded="open.toString()" aria-controls="landing-menu" aria-label="Open menu"
                    class="tap-target flex items-center justify-center rounded-xl p-2 text-[var(--color-ink)] hover:bg-slate-100 dark:hover:bg-slate-800 md:hidden">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <a class="tap-target inline-flex items-center justify-center rounded-xl border-2 border-brand-800 px-4 py-2.5 text-sm font-bold text-brand-800 hover:bg-brand-800 hover:text-white dark:border-brand-400 dark:text-brand-300" href="/login">Log In</a>
            <a class="tap-target inline-flex items-center justify-center rounded-xl bg-brand-800 px-4 py-2.5 text-sm font-bold text-white hover:bg-brand-900" href="/register">Create Account</a>
        </div>
    </div>

    <nav id="landing-menu" x-show="open" x-cloak class="border-t border-[var(--color-border)] bg-[var(--color-surface)] md:hidden" aria-label="Main">
        @foreach ([['#services', 'Services'], ['#why', 'Why SwiftSub'], ['/api-docs', 'Developers'], ['/download/SwiftSub.apk', 'Download App'], ['#contact', 'Contact']] as [$href, $label])
            <a href="{{ $href }}" @click="open = false"
               class="block border-b border-[var(--color-border)] px-5 py-4 text-sm font-semibold text-[var(--color-ink)] hover:bg-slate-50 dark:hover:bg-slate-800">{{ $label }}</a>
        @endforeach
    </nav>
</header>

<main id="top">
    {{-- ═══ Hero ═══ --}}
    <section class="overflow-hidden bg-gradient-to-b from-white to-[var(--color-surface-muted)] dark:from-slate-900 dark:to-slate-950">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 lg:grid-cols-2 lg:items-center lg:py-20">
            <div>
                <h1 class="text-3xl font-extrabold leading-tight tracking-tight sm:text-4xl lg:text-5xl">
                    Cheap Data Bundle, Affordable Airtime, Electricity Payments, Cable TV subscriptions
                </h1>
                <p class="mt-5 max-w-prose text-base leading-relaxed text-[var(--color-body)] sm:text-lg">
                    A trusted platform for cheap and affordable data subscriptions, Airtime recharge, Electricity payment, Cable TV subscriptions, Exam PINs, Bulk SMS, recharge card and other services
                </p>

                <div class="mt-7 flex flex-wrap gap-3">
                    <a class="tap-target inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white hover:bg-slate-800"
                       href="/download/SwiftSub.apk" aria-label="Download the SwiftSub app">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"/></svg>
                        Download the App
                    </a>
                    <a class="tap-target inline-flex items-center gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-5 py-3 text-sm font-bold text-[var(--color-ink)] hover:bg-slate-50 dark:hover:bg-slate-800"
                       href="/register">
                        Create free account
                    </a>
                </div>

                <p class="mt-5 flex items-center gap-2 text-sm font-semibold text-[var(--color-body)]">
                    <span class="h-2 w-2 rounded-full bg-[var(--color-primary)]" aria-hidden="true"></span>
                    New to SwiftSub? <a href="#services" class="font-bold text-[var(--color-primary)] hover:underline">How it works</a>
                </p>
            </div>

            {{-- App preview --}}
            <div class="mx-auto w-full max-w-[320px]">
                <div class="rounded-[2rem] border border-slate-200 bg-white p-3 shadow-float dark:border-slate-700 dark:bg-slate-900"
                     role="img" aria-label="SwiftSub app showing a wallet balance of ₦200,400 and recent transactions">
                    <div class="rounded-[1.5rem] bg-slate-50 p-4 dark:bg-slate-950">
                        <div class="flex items-center gap-2 text-sm font-bold text-slate-700 dark:text-slate-200">
                            <img src="{{ asset('images/logo.jpeg') }}" alt="" width="28" height="28" class="h-7 w-7 rounded-full object-cover">
                            Hi, there
                            <svg class="ml-auto h-5 w-5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        </div>

                        <div class="mt-4 rounded-2xl bg-gradient-to-br from-brand-800 to-brand-950 p-4 text-white shadow-card">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-200">Wallet Balance</p>
                            <p class="ss-num mt-1 text-2xl font-extrabold">₦200,400</p>
                            <span class="mt-2 inline-block rounded-lg bg-white/15 px-3 py-1 text-xs font-bold">+ Fund</span>
                            <div class="mt-3 flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[var(--color-primary)]" aria-hidden="true">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                </span>
                                <div class="leading-tight">
                                    <p class="text-[11px] font-bold">Transaction Successful</p>
                                    <p class="text-[11px] text-white/80">Wallet funded with ₦200,400</p>
                                </div>
                            </div>
                        </div>

                        <p class="mt-4 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Quick Actions</p>
                        <div class="mt-2 grid grid-cols-4 gap-2 text-center text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            @foreach ([['Airtime', 'M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6'], ['Data', 'M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M12 20h.01'], ['Bills', 'M4 5h16v11H4zM2 20h20'], ['More', 'M12 8v8m-4-4h8']] as [$label, $path])
                                <div class="rounded-xl bg-white p-2 shadow-sm dark:bg-slate-800">
                                    <svg class="mx-auto h-5 w-5 text-brand-700 dark:text-brand-300" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $path }}"/></svg>
                                    <span class="mt-1 block">{{ $label }}</span>
                                </div>
                            @endforeach
                        </div>

                        <p class="mt-4 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Transactions</p>
                        <div class="mt-1 divide-y divide-slate-200 text-xs dark:divide-slate-800">
                            @foreach ([['Airtime purchase', '₦5,000'], ['Data purchase', '₦2,480'], ['Electricity', '₦10,000']] as [$label, $amount])
                                <div class="flex justify-between py-2 text-slate-600 dark:text-slate-300"><span>{{ $label }}</span><b class="ss-num">{{ $amount }}</b></div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══ Services ═══ --}}
    <section class="border-y border-[var(--color-border)] bg-[var(--color-surface)] py-14" id="services">
        <div class="mx-auto max-w-6xl px-4">
            <h2 class="text-center text-2xl font-extrabold sm:text-3xl">What you can do with SwiftSub</h2>
            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['Airtime Topup', 'Top up all major networks instantly at the best rates.', '#EAF2FF', '#2F6BFF', 'M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6'],
                    ['Data Purchase', 'Buy affordable data bundles for all networks.', '#E8F7EE', '#16A34A', 'M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M12 20h.01M2 9a15 15 0 0 1 20 0'],
                    ['Cable TV', 'Pay for DSTv, GOtv, StarTimes and more in seconds.', '#F3EBFF', '#9333EA', 'M3 4h18v12H3zM8 20h8M12 16v4'],
                    ['Electricity', 'Buy prepaid tokens and pay postpaid bills easily.', '#FFF3E0', '#EA8A0C', 'M13 2 4 14h7l-1 8 9-12h-7z'],
                    ['Exam PINs', 'Get WAEC, NECO, JAMB and NABTEB PINs instantly.', '#FFE9F0', '#E11D48', 'M22 10 12 5 2 10l10 5 10-5zM6 12v5c3 2.5 9 2.5 12 0v-5'],
                    ['Bulk SMS', 'Send bulk SMS to your customers at low rates.', '#E3F4FD', '#0E8FBF', 'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z'],
                ] as [$title, $copy, $bg, $stroke, $path])
                    <article class="flex items-start gap-4 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-card">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl" style="background: {{ $bg }}">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="{{ $stroke }}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
                        </span>
                        <div>
                            <h3 class="text-base font-extrabold">{{ $title }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-[var(--color-body)]">{{ $copy }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-8 text-center">
                <a class="tap-target inline-flex items-center gap-2 rounded-xl bg-brand-800 px-6 py-3 text-sm font-bold text-white hover:bg-brand-900" href="/register">
                    View all services <span aria-hidden="true">→</span>
                </a>
            </div>
        </div>
    </section>

    {{-- ═══ Why SwiftSub ═══ --}}
    <section class="py-14" id="why">
        <div class="mx-auto max-w-6xl px-4">
            <h2 class="text-center text-2xl font-extrabold sm:text-3xl">Why Choose SwiftSub?</h2>
            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Secure & Trusted', 'Your transactions are protected with top security standards.', 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10zM9 12l2 2 4-4'],
                    ['24/7 Support', 'Our support team is always available to assist you anytime.', 'M3 14v-2a9 9 0 0 1 18 0v2M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z'],
                    ['Super Fast', 'Enjoy lightning fast transactions in just a few seconds.', 'M10 2h4M12 14l3-3M12 22a8 8 0 1 0 0-16 8 8 0 0 0 0 16z'],
                    ['Best Rates', 'We offer the most competitive prices every day.', 'M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4zM7.5 8.5h.01'],
                ] as [$title, $copy, $path])
                    <article class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6 text-center shadow-card">
                        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-accent-50 text-[var(--color-primary)] dark:bg-accent-500/10">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
                        </span>
                        <h3 class="mt-4 text-base font-extrabold">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-[var(--color-body)]">{{ $copy }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ═══ API ═══ --}}
    <section class="bg-brand-950 py-14 text-white" id="api">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 lg:grid-cols-2 lg:items-center">
            <div>
                <h2 class="text-2xl font-extrabold sm:text-3xl">Want to use our API?</h2>
                <p class="mt-4 max-w-prose text-base leading-relaxed text-brand-200">
                    Integrate airtime, data, bills and more into your own product with simple REST endpoints, API keys and webhooks.
                </p>
                <a class="tap-target mt-6 inline-flex items-center rounded-xl bg-white px-6 py-3 text-sm font-bold text-brand-900 hover:bg-brand-50" href="/api-docs">Get API access</a>
            </div>
            <pre class="ss-scroll overflow-x-auto rounded-2xl bg-black/40 p-5 text-xs leading-relaxed text-brand-100" tabindex="0" aria-label="Example API request"><span class="text-emerald-300">POST</span> /v1/transactions/data
<span class="text-sky-300">Authorization</span>: Bearer <span class="text-sky-300">pk_live_…</span>
{
  <span class="text-amber-300">"network"</span>: <span class="text-emerald-200">"mtn"</span>,
  <span class="text-amber-300">"serviceItemId"</span>: <span class="text-emerald-200">1</span>,
  <span class="text-amber-300">"phone"</span>: <span class="text-emerald-200">"0803…"</span>
}</pre>
        </div>
    </section>

    {{-- ═══ Download + newsletter ═══ --}}
    <section class="border-t border-[var(--color-border)] bg-[var(--color-surface)] py-14" id="download">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 lg:grid-cols-2 lg:items-center">
            <div>
                <h2 class="text-2xl font-extrabold sm:text-3xl">Download the SwiftSub App</h2>
                <p class="mt-3 text-base text-[var(--color-body)]">Join thousands of users enjoying seamless transactions on the go.</p>

                <div class="mt-5 flex items-center gap-4">
                    <svg class="h-24 w-24 text-slate-900 dark:text-white" viewBox="0 0 29 29" role="img" aria-label="QR code placeholder" shape-rendering="crispEdges">
                        <rect x="0" y="0" width="7" height="7" fill="currentColor"/><rect x="1" y="1" width="5" height="5" fill="#fff"/><rect x="2" y="2" width="3" height="3" fill="currentColor"/>
                        <rect x="22" y="0" width="7" height="7" fill="currentColor"/><rect x="23" y="1" width="5" height="5" fill="#fff"/><rect x="24" y="2" width="3" height="3" fill="currentColor"/>
                        <rect x="0" y="22" width="7" height="7" fill="currentColor"/><rect x="1" y="23" width="5" height="5" fill="#fff"/><rect x="2" y="24" width="3" height="3" fill="currentColor"/>
                        <path d="M10 1h1v1h-1zM13 2h1v1h-1zM11 4h1v1h-1zM15 0h1v1h-1zM17 3h1v1h-1zM10 7h1v1h-1zM14 6h1v1h-1zM18 8h1v1h-1zM1 10h1v1H1zM4 12h1v1H4zM7 10h1v1H7zM0 14h1v1H0zM2 17h1v1H2zM6 16h1v1H6zM10 10h2v2h-2zM14 11h1v1h-1zM17 10h1v1h-1zM11 14h1v1h-1zM15 14h2v2h-2zM19 13h1v1h-1zM10 18h1v1h-1zM13 17h1v1h-1zM17 18h1v1h-1zM20 17h1v1h-1zM11 21h1v1h-1zM14 22h1v1h-1zM18 21h1v1h-1zM21 19h1v1h-1zM10 25h1v1h-1zM13 26h1v1h-1zM17 25h1v1h-1zM20 27h1v1h-1zM24 10h1v1h-1zM27 12h1v1h-1zM25 15h1v1h-1zM23 18h2v2h-2zM26 21h1v1h-1zM24 24h1v1h-1zM27 26h1v1h-1z"/>
                    </svg>
                    <p class="text-sm font-semibold text-[var(--color-body)]">Scan QR code to download</p>
                </div>

                <div class="mt-5 flex flex-wrap gap-3">
                    <a class="tap-target inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white hover:bg-slate-800"
                       href="/download/SwiftSub.apk" aria-label="Download the SwiftSub APK">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"/></svg>
                        Download for Android
                    </a>
                </div>
            </div>

            <div class="rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface-muted)] p-6">
                <div class="flex items-start gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-800 text-white" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                    </span>
                    <div>
                        <h3 class="text-base font-extrabold">Stay updated with SwiftSub</h3>
                        <p class="mt-1 text-sm text-[var(--color-body)]">Subscribe to get updates on new features and offers.</p>
                    </div>
                </div>

                <form class="mt-5 space-y-3" x-data="{ email: '', msg: '' }"
                      @submit.prevent="if (/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email.trim())) { msg = 'Subscribed. Thanks for joining SwiftSub.'; email = ''; } else { msg = 'Enter a valid email address.'; }">
                    <label for="news-email" class="sr-only">Email address</label>
                    <input id="news-email" type="email" x-model="email" placeholder="Enter your email" autocomplete="email" required
                           class="w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 text-base text-[var(--color-ink)] focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/30">
                    <button class="tap-target w-full rounded-xl bg-[var(--color-primary)] px-4 py-3 text-sm font-bold text-white hover:brightness-110" type="submit">Subscribe</button>
                    <div class="text-sm font-semibold text-[var(--color-body)]" role="status" aria-live="polite" x-text="msg"></div>
                </form>
            </div>
        </div>
    </section>
</main>

{{-- ═══ Footer ═══ --}}
<footer id="contact" class="bg-brand-950 pt-12 text-brand-200">
    <div class="mx-auto max-w-6xl px-4">
        <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <a class="flex items-center gap-2.5" href="/" aria-label="SwiftSub home">
                    <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub logo icon" width="40" height="40" class="h-10 w-10 rounded-xl object-cover">
                    <span class="leading-none">
                        <span class="text-xl font-extrabold text-white">Swift<span class="text-[var(--color-primary)]">Sub</span></span>
                        <span class="mt-1 block text-[11px] font-semibold tracking-widest text-brand-300">FAST · SIMPLE · TRUSTED</span>
                    </span>
                </a>
                <p class="mt-4 text-sm leading-relaxed text-brand-200">SwiftSub — payments made easy.</p>
            </div>

            <div>
                <h4 class="mb-4 text-sm font-bold text-white">Products</h4>
                <ul class="space-y-3 text-sm">
                    <li><a class="hover:text-white hover:underline" href="#services">Airtime &amp; Data</a></li>
                    <li><a class="hover:text-white hover:underline" href="#services">Cable &amp; Electricity</a></li>
                    <li><a class="hover:text-white hover:underline" href="#services">Exam PINs</a></li>
                    <li><a class="hover:text-white hover:underline" href="#services">Bulk SMS</a></li>
                </ul>
            </div>

            <div>
                <h4 class="mb-4 text-sm font-bold text-white">Company</h4>
                <ul class="space-y-3 text-sm">
                    <li><a class="hover:text-white hover:underline" href="#top">About</a></li>
                    <li><a class="hover:text-white hover:underline" href="#contact">Contact</a></li>
                    <li><a class="hover:text-white hover:underline" href="{{ route('privacy') }}">Privacy Policy</a></li>
                    <li><a class="hover:text-white hover:underline" href="{{ route('terms') }}">Terms of Service</a></li>
                </ul>
            </div>

            <div>
                <h4 class="mb-4 text-sm font-bold text-white">Developers</h4>
                <ul class="space-y-3 text-sm">
                    <li><a class="hover:text-white hover:underline" href="/api-docs">API Reference</a></li>
                    <li><a class="hover:text-white hover:underline" href="/api-docs">Documentation</a></li>
                    <li><a class="hover:text-white hover:underline" href="/api-docs">Libraries</a></li>
                </ul>
            </div>

            <div>
                <h4 class="mb-4 text-sm font-bold text-white">Contact</h4>
                <ul class="space-y-3 text-sm">
                    <li><a class="hover:text-white hover:underline" href="mailto:swiftsubvtu@gmail.com">swiftsubvtu@gmail.com</a></li>
                    <li><a class="hover:text-white hover:underline" href="tel:+2347048773865">07048773865</a></li>
                    <li class="leading-relaxed">No. 5 Ifesowapo Dada's Quarter, Paara, New Airport Road, Ibadan</li>
                </ul>
            </div>
        </div>

        <div class="mt-10 flex flex-wrap justify-between gap-3 border-t border-white/10 py-6 text-xs text-brand-300">
            <span>© 2026 SwiftSub Technologies</span>
            <span>Built by <strong class="text-white">SwiftSub Technologies</strong></span>
        </div>
    </div>
</footer>

@php
    $waSettings = app(\App\Services\SettingsService::class);
    $waNumbers = $waSettings->whatsappNumbers();
    $waFloatingEnabled = $waSettings->whatsappFloatingEnabled();
    $waFloatingMessage = $waSettings->whatsappFloatingMessage();
@endphp
@if($waFloatingEnabled && count($waNumbers) > 0)
<div x-data="{ open: false }" class="fixed bottom-5 right-5 z-50 flex flex-col items-end gap-3" @keydown.escape.window="open = false">
    <div x-show="open" x-transition.opacity.scale.origin.bottom.right x-cloak class="w-72 max-w-[calc(100vw-2.5rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-float dark:border-slate-700 dark:bg-slate-900">
        <div class="flex items-center gap-3 bg-brand-800 px-5 py-4">
            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-white" aria-hidden="true">💬</span>
            <div>
                <p class="text-sm font-bold text-white">Chat with us</p>
                <p class="text-[11px] text-white/80">Fast replies</p>
            </div>
        </div>
        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach($waNumbers as $number)
                <a href="{{ $waSettings->waLink($number, $waFloatingMessage) }}" target="_blank" rel="noopener"
                   class="flex min-h-[44px] items-center gap-3 px-5 py-3.5 hover:bg-slate-50 dark:hover:bg-slate-800">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#25D366]/15 text-xs font-bold text-[#128c7b]">WA</span>
                    <div class="min-w-0 flex-1">
                        <p class="ss-num truncate text-sm font-bold text-brand-800 dark:text-white">{{ $number }}</p>
                        <p class="text-[11px] text-[var(--color-body)]">Support</p>
                    </div>
                    <svg class="h-4 w-4 shrink-0 text-[#25D366]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </a>
            @endforeach
        </div>
    </div>
    <button @click="open = !open" class="flex h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-float transition hover:scale-105" :class="open ? 'rotate-90' : ''" aria-label="Chat on WhatsApp">
        <svg x-show="!open" class="h-7 w-7" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.52.15-.174.199-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
        <svg x-show="open" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
</div>
@endif

</body>
</html>
