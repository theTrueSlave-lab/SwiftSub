@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

@if (! auth()->user()->hasVerifiedEmail())
    <div class="mb-5 flex flex-wrap items-center gap-3 rounded-3xl border border-amber-300/60 bg-amber-50 px-5 py-4 dark:border-amber-500/30 dark:bg-amber-500/10">
        <span class="text-xl">📬</span>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-extrabold text-amber-700 dark:text-amber-400">Verify your email to unlock funding &amp; purchases</p>
            <p class="text-xs text-amber-600/80 dark:text-amber-400/70">You can browse prices freely — click the link we emailed you, or resend it now.</p>
        </div>
        <a href="{{ route('verification.notice') }}" class="rounded-xl bg-amber-500 px-4 py-2.5 text-xs font-bold text-white hover:bg-amber-600">Verify now →</a>
    </div>
@endif

<!-- ══ Financial summary cards ══ -->
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">

    <!-- Main wallet -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-800 via-brand-900 to-brand-950 p-5 text-white shadow-float sm:col-span-2 xl:col-span-1">
        <div class="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-accent-500/20 blur-2xl"></div>
        <div class="flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-200">Main Wallet Balance</p>
            <svg class="h-5 w-5 text-accent-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
        </div>
        <p class="ss-num mt-3 text-4xl font-extrabold tracking-tight">₦{{ number_format((float) $wallet->main_balance, 2) }}</p>

        <div class="mt-5 flex gap-3">
            <a href="{{ route('wallet.fund') }}"
               class="flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-accent-500 px-4 py-3 text-sm font-bold text-white transition hover:bg-accent-600 active:scale-95">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 6v12m6-6H6"/></svg>
                Add Money
            </a>
        </div>
    </div>

    <!-- Earning balance -->
    <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-body)]">Earning Balance</p>
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-accent-50 dark:bg-accent-500/10">
                <svg class="h-5 w-5 text-accent-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V6m0 12v-2m9-4a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
        <p class="ss-num mt-3 text-3xl font-extrabold tracking-tight text-slate-800 dark:text-white">₦{{ number_format((float) $wallet->earning_balance, 2) }}</p>
        <p class="mt-2 text-xs text-[var(--color-body)]">Referral commissions &amp; cashbacks land here.</p>
        <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
            <div class="ss-meter-fill h-full" style="width: {{ min(100, (float) $wallet->earning_balance > 0 ? 45 : 8) }}%"></div>
        </div>
    </div>

    <!-- Daily usage meter -->
    <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-body)]">Daily Usage</p>
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 dark:bg-brand-500/10">
                <svg class="h-5 w-5 text-brand-600 dark:text-brand-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            </span>
        </div>
        <p class="mt-3 text-3xl font-extrabold tracking-tight text-slate-800 dark:text-white">
            {{ rtrim(rtrim(number_format($dataTodayGb, 1, '.', ''), '0'), '.') }}<span class="text-lg font-bold text-[var(--color-body)]">GB</span>
        </p>
        <p class="mt-2 text-xs text-[var(--color-body)]">Data purchased today: {{ $dataTodayGb }}GB</p>
        <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
            <div class="ss-meter-fill h-full" style="width: {{ min(100, $dataTodayGb * 10) }}%"></div>
        </div>
    </div>
</div>

<!-- ══ PaymentPoint Dedicated Virtual Account funding box ══ -->
<div class="mt-4 overflow-hidden rounded-3xl border border-accent-500/30 bg-gradient-to-br from-accent-50 to-white shadow-card dark:from-accent-500/10 dark:to-slate-900 dark:border-accent-500/20">
    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
        <div class="flex items-center gap-3 sm:w-64">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-brand-800 text-white shadow-float">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
            </span>
            <div class="leading-tight">
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">Automatic Wallet Funding</p>
                <p class="text-[11px] font-semibold text-accent-600 dark:text-accent-400">PaymentPoint Dedicated Virtual Account</p>
            </div>
        </div>

        @if ($virtualAccount)
            <div class="grid flex-1 gap-3 sm:grid-cols-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">Bank Name</p>
                    <p class="mt-1 text-sm font-bold text-slate-800 dark:text-white">{{ $virtualAccount->bank_name }}</p>
                </div>
                <div x-data="copier" class="relative">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">Account Number</p>
                    <p class="ss-num mt-1 text-lg font-extrabold tracking-wide text-brand-800 dark:text-brand-300">{{ $virtualAccount->account_number }}</p>
                    <button type="button" @click="copy('{{ $virtualAccount->account_number }}')"
                            class="absolute -top-1 right-0 rounded-lg px-1.5 py-0.5 text-[11px] font-bold text-[var(--color-body)] hover:text-accent-500"
                            :class="copied ? 'text-accent-500' : ''">
                        <span x-text="copied ? 'Copied ✓' : 'Copy'"></span>
                    </button>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">Account Name</p>
                    <p class="mt-1 truncate text-sm font-bold text-slate-800 dark:text-white">{{ $virtualAccount->account_name }}</p>
                </div>
            </div>
            <p class="text-[11px] leading-snug text-[var(--color-body)] sm:max-w-[150px]">Transfer from any bank — your wallet is credited instantly via webhook.</p>
        @else
            <div class="flex-1">
                <p class="text-sm font-semibold text-slate-500 dark:text-slate-300">Your dedicated account is being generated…</p>
                @if(auth()->user()->tier_level < 2)
                    <p class="mt-1 text-xs text-amber-600">PalmPay now requires BVN/NIN verification. Please complete KYC to get your account instantly.</p>
                    <a href="{{ route('verify-tier') }}" class="mt-2 inline-block rounded-xl bg-amber-500 px-4 py-2 text-xs font-bold text-white hover:bg-amber-600">Complete KYC (BVN/NIN) →</a>
                @else
                    <a href="{{ route('wallet.fund') }}" class="mt-2 inline-block text-xs font-bold text-accent-500 hover:underline">Check funding options →</a>
                @endif
            </div>
        @endif
    </div>
</div>

<!-- ══ Recent transactions ══ -->
<div class="mt-4 rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
    <div class="mb-2 flex items-center justify-between">
        <p class="text-sm font-extrabold text-[var(--color-ink)]">Recent Activity</p>
        <a href="{{ route('transactions.index') }}" class="text-xs font-bold text-[var(--color-primary)] hover:underline">View all →</a>
    </div>
    @forelse ($recentTransactions ?? [] as $tx)
        <a href="{{ route('transactions.show', $tx) }}"
           class="flex items-center justify-between gap-3 border-b border-slate-100 py-3 last:border-0 dark:border-slate-800">
            <div class="min-w-0">
                <p class="truncate text-sm font-bold capitalize text-[var(--color-ink)]">{{ $tx->service_type }}</p>
                <p class="ss-num text-[11px] text-[var(--color-body)]">{{ $tx->reference }} · {{ $tx->created_at->diffForHumans() }}</p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <x-ui.money :amount="$tx->service_type === 'deposit' ? $tx->amount : $tx->total_debited" class="text-sm font-extrabold" />
                <x-ui.status-pill :status="$tx->status" />
            </div>
        </a>
    @empty
        <p class="py-4 text-center text-xs text-[var(--color-body)]">No transactions yet.</p>
    @endforelse
</div>

<!-- ══ Referral CTA ══ -->
<div class="mt-4 rounded-3xl border border-amber-500/30 bg-gradient-to-br from-amber-50 to-white p-5 shadow-card dark:from-amber-500/10 dark:to-slate-900">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-amber-500 text-white">₦</span>
            <div>
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">Refer & Earn ₦90 + 5%</p>
                <p class="text-[11px] text-[var(--color-body)]">Share your link, earn when friends fund wallet</p>
            </div>
        </div>
        <a href="{{ route('referral') }}" class="rounded-xl bg-brand-800 px-4 py-2 text-xs font-bold text-white hover:bg-brand-900">Invite →</a>
    </div>
</div>

<!-- ══ WhatsApp quick-purchase banner ══ -->
@if ($whatsapp['banner'] ?? true)
<a href="{{ $whatsapp['link'] }}" target="_blank" rel="noopener"
   class="mb-5 flex items-center gap-3 overflow-hidden rounded-2xl bg-gradient-to-r from-[#1fa55a] to-[#128c7b] px-4 py-3 text-white shadow-card transition hover:brightness-105">
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15">
        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.52.15-.174.199-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
    </span>
    <div class="min-w-0 flex-1 leading-tight">
        <p class="text-sm font-bold">Join our WhatsApp Channel</p>
        <p class="truncate text-xs text-white/85">Follow SwiftSub for updates, offers &amp; new services.</p>
    </div>
    <span class="shrink-0 rounded-full bg-white/20 px-3 py-1.5 text-[11px] font-bold">Join now</span>
</a>
@endif

<!-- ══ Install App - seamless native card ══ -->
<div class="mt-6">
    <div x-data="pwaInstall" x-show="!installed" id="app-install-card" class="group relative overflow-hidden rounded-3xl border border-slate-200/70 bg-white p-4 shadow-card transition hover:border-brand-800/20 hover:shadow-float dark:border-slate-800 dark:bg-slate-900 sm:p-5">
        <div class="pointer-events-none absolute -right-12 -top-12 h-32 w-32 rounded-full bg-brand-800/5 blur-2xl"></div>
        <div class="flex items-center gap-3 sm:gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-slate-900 text-white shadow-float dark:bg-white dark:text-slate-900">
                <!-- Android robot icon - clean centered -->
                <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24"><path d="M6 18c0 .55.45 1 1 1h1v3.5c0 .83.67 1.5 1.5 1.5s1.5-.67 1.5-1.5V19h2v3.5c0 .83.67 1.5 1.5 1.5s1.5-.67 1.5-1.5V19h1c.55 0 1-.45 1-1V8H6v10zM3.5 8C2.67 8 2 8.67 2 9.5S2.67 11 3.5 11 5 10.33 5 9.5 4.33 8 3.5 8zm17 0c-.83 0-1.5.67-1.5 1.5S19.67 11 20.5 11 22 10.33 22 9.5 21.33 8 20.5 8zm-4.5-6l1.1-1.1c.2-.2.2-.5 0-.7s-.5-.2-.7 0L15 1.6V1c0-.55-.45-1-1-1s-1 .45-1 1v.6L11.6.2c-.2-.2-.5-.2-.7 0s-.2.5 0 .7L12 2l1.1-1.1z"/></svg>
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2">
                    <p class="text-sm font-extrabold text-slate-800 dark:text-white">SwiftSub App</p>
                    <span class="rounded-full bg-accent-50 px-2 py-0.5 text-[11px] font-bold text-accent-600 dark:bg-accent-500/10">NEW</span>
                    <span class="hidden sm:inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-500 dark:bg-slate-800 dark:text-[var(--color-body)]">Android • 3.2 MB</span>
                </div>
                <p class="mt-0.5 text-[11px] leading-snug text-[var(--color-body)] sm:text-xs">Faster, fingerprint login, works offline. <span class="font-bold text-slate-600 dark:text-slate-300">1-tap access</span> — no Play Store needed.</p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <button x-show="canInstall" x-cloak @click="install()" class="tap-target rounded-xl bg-accent-500 px-4 py-2.5 text-xs font-bold text-white shadow-float hover:bg-accent-600 active:scale-95">Install</button>
                <a href="/download/SwiftSub.apk" download class="rounded-xl bg-brand-800 px-4 py-2.5 text-xs font-bold text-white shadow-float hover:bg-brand-900 active:scale-95">Download</a>
            </div>
        </div>
        <div x-show="canInstall" x-cloak class="mt-3 text-[11px] text-[var(--color-body)]">Tap Install to add to home screen, or Download APK for direct install.</div>
    </div>
</div>


<!-- ══ Services grid (exactly 5) ══ -->
<div class="mt-6">
    <div class="mb-3 flex items-end justify-between">
        <h2 class="text-base font-extrabold text-slate-800 dark:text-white">Services</h2>
        <a href="{{ route('pricing') }}" class="text-xs font-bold text-accent-500 hover:underline">View pricing →</a>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <!-- 1. Buy Data -->
        <a href="{{ route('services.data.index') }}" class="ss-tile group rounded-3xl border border-slate-200/70 bg-white p-4 shadow-card hover:border-brand-700/40 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-brand-500/40">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#ffcc00]/15">
                <svg class="h-5 w-5 text-[#e6b800] dark:text-[#ffcc00]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M5 12a7 7 0 017-7m-7 7a7 7 0 017 7m-7-7h14m-7-7a7 7 0 017 7m-7-7a7 7 0 017 7"/></svg>
            </span>
            <p class="mt-3 text-sm font-extrabold text-slate-800 dark:text-white">Buy Data</p>
            <div class="mt-1 flex items-center gap-1">
                <x-logo brand="MTN" class="h-5 w-5"/><x-logo brand="GLO" class="h-5 w-5"/>
                <x-logo brand="AIRTEL" class="h-5 w-5"/><x-logo brand="9MOBILE" class="h-5 w-5"/>
            </div>
            <p class="mt-2 text-[11px] font-bold text-accent-500 group-hover:underline">From ₦{{ number_format($dataFrom ?? 270, 0) }} →</p>
        </a>

        <!-- 2. Buy Airtime -->
        <a href="{{ route('services.airtime.index') }}" class="ss-tile group rounded-3xl border border-slate-200/70 bg-white p-4 shadow-card hover:border-brand-700/40 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-brand-500/40">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#00e856]/10">
                <svg class="h-5 w-5 text-[#00b347]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            </span>
            <p class="mt-3 text-sm font-extrabold text-slate-800 dark:text-white">Buy Airtime</p>
            <div class="mt-1 flex items-center gap-1">
                <x-logo brand="MTN" class="h-5 w-5"/><x-logo brand="GLO" class="h-5 w-5"/>
                <x-logo brand="AIRTEL" class="h-5 w-5"/><x-logo brand="9MOBILE" class="h-5 w-5"/>
            </div>
            <p class="mt-2 text-[11px] font-bold text-accent-500 group-hover:underline">Instant top-up →</p>
        </a>

        <!-- 3. Electricity -->
        <a href="{{ route('services.electricity.index') }}" class="ss-tile group rounded-3xl border border-slate-200/70 bg-white p-4 shadow-card hover:border-brand-700/40 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-brand-500/40">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-500/10">
                <svg class="h-5 w-5 text-amber-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            </span>
            <p class="mt-3 text-sm font-extrabold text-slate-800 dark:text-white">Electricity</p>
            <p class="mt-0.5 text-[11px] text-[var(--color-body)]">Prepaid &amp; Postpaid</p>
            <p class="mt-2 text-[11px] font-bold text-accent-500 group-hover:underline">Pay bills →</p>
        </a>

        <!-- 4. Cable TV -->
        <a href="{{ route('services.cable.index') }}" class="ss-tile group rounded-3xl border border-slate-200/70 bg-white p-4 shadow-card hover:border-brand-700/40 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-brand-500/40">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-sky-500/10">
                <svg class="h-5 w-5 text-sky-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            </span>
            <p class="mt-3 text-sm font-extrabold text-slate-800 dark:text-white">Cable TV</p>
            <div class="mt-1 flex items-center gap-1.5">
                <x-logo brand="DSTV" class="h-5 w-5"/><x-logo brand="GOTV" class="h-5 w-5"/><x-logo brand="STARTIMES" class="h-5 w-5"/>
            </div>
            <p class="mt-2 text-[11px] font-bold text-accent-500 group-hover:underline">Renew now →</p>
        </a>

        <!-- 5. Education -->
        <a href="{{ route('services.education.index') }}" class="ss-tile group rounded-3xl border border-slate-200/70 bg-white p-4 shadow-card hover:border-brand-700/40 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-brand-500/40">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-rose-500/10">
                <svg class="h-5 w-5 text-rose-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42A12 12 0 0112 21a12 12 0 01-6.16-10.42L12 14z"/></svg>
            </span>
            <p class="mt-3 text-sm font-extrabold text-slate-800 dark:text-white">Education</p>
            <div class="mt-1 flex items-center gap-1.5">
                <x-logo brand="WAEC" class="h-5 w-5"/><x-logo brand="NECO" class="h-5 w-5"/><x-logo brand="NABTEB" class="h-5 w-5"/>
            </div>
            <p class="mt-2 text-[11px] font-bold text-accent-500 group-hover:underline">Buy pins →</p>
        </a>
    </div>
</div>

@endsection
