@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

@if (! auth()->user()->hasVerifiedEmail())
    <div class="mb-5 flex flex-wrap items-center gap-3 rounded-[var(--ss-radius-lg)] border border-[var(--ss-warning)] bg-[var(--ss-warning-soft)] px-5 py-4 text-[var(--ss-warning-ink)]">
        <span class="text-xl" aria-hidden="true">📬</span>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-extrabold">Verify your email to unlock funding &amp; purchases</p>
            <p class="text-xs">You can browse prices freely — click the link we emailed you, or resend it now.</p>
        </div>
        <a href="{{ route('verification.notice') }}"
           class="inline-flex min-h-[44px] items-center rounded-[var(--ss-radius-md)] bg-[var(--ss-warning-fill)] px-4 text-xs font-bold text-[var(--ss-on-warning)] hover:brightness-95">
            Verify now →
        </a>
    </div>
@endif

<!-- ══ Financial summary cards ══ -->
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">

    <!-- Main wallet -->
    <div class="relative overflow-hidden rounded-[var(--ss-radius-lg)] bg-[var(--ss-brand)] p-5 text-[var(--ss-on-brand)] shadow-float sm:col-span-2 xl:col-span-1">
        <div class="flex items-center justify-between gap-3">
            <p class="text-[11px] font-bold uppercase tracking-[0.08em]">Main Wallet Balance</p>
            <svg class="h-6 w-6 text-[var(--ss-accent)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
        </div>
        <p class="mt-3 min-w-0">
            <x-ui.money :amount="$wallet->main_balance" class="text-2xl font-extrabold tracking-tight sm:text-4xl" />
        </p>

        <div class="mt-5 flex gap-3">
            <x-ui.button :href="route('wallet.fund')" class="flex-1">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 6v12m6-6H6"/></svg>
                Add Money
            </x-ui.button>
        </div>
    </div>

    <!-- Earning balance -->
    <x-ui.card>
        <div class="flex items-center justify-between gap-3">
            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-body)]">Earning Balance</p>
            <span class="flex h-9 w-9 items-center justify-center rounded-[var(--ss-radius-sm)] bg-[var(--ss-primary-soft)]">
                <svg class="h-5 w-5 text-[var(--ss-primary-ink)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V6m0 12v-2m9-4a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
        <p class="mt-3 min-w-0">
            <x-ui.money :amount="$wallet->earning_balance" class="text-2xl font-extrabold tracking-tight text-[var(--ss-ink)] sm:text-3xl" />
        </p>
        <p class="mt-2 text-xs text-[var(--ss-body)]">Referral commissions &amp; cashbacks land here.</p>
        <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-[var(--ss-surface-3)]">
            <div class="ss-meter-fill h-full" style="width: {{ min(100, (float) $wallet->earning_balance > 0 ? 45 : 8) }}%"></div>
        </div>
    </x-ui.card>

    <!-- Daily usage meter -->
    <x-ui.card>
        <div class="flex items-center justify-between gap-3">
            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-body)]">Daily Usage</p>
            <span class="flex h-9 w-9 items-center justify-center rounded-[var(--ss-radius-sm)] bg-[var(--ss-trust-soft)]">
                <svg class="h-5 w-5 text-[var(--ss-trust-ink)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            </span>
        </div>
        <p class="mt-3 text-2xl font-extrabold tracking-tight text-[var(--ss-ink)] sm:text-3xl">
            {{ rtrim(rtrim(number_format($dataTodayGb, 1, '.', ''), '0'), '.') }}<span class="text-lg font-bold text-[var(--ss-body)]">GB</span>
        </p>
        <p class="mt-2 text-xs text-[var(--ss-body)]">Data purchased today: {{ $dataTodayGb }}GB</p>
        <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-[var(--ss-surface-3)]">
            <div class="ss-meter-fill h-full" style="width: {{ min(100, $dataTodayGb * 10) }}%"></div>
        </div>
    </x-ui.card>
</div>

<!-- ══ PaymentPoint Dedicated Virtual Account funding box ══ -->
<x-ui.card class="mt-4">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
        <div class="flex items-center gap-3 sm:w-64">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-brand)] text-[var(--ss-on-brand)] shadow-float" aria-hidden="true">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
            </span>
            <div class="min-w-0 leading-tight">
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">Automatic Wallet Funding</p>
                <p class="text-[11px] font-semibold text-[var(--ss-primary-ink)]">PaymentPoint Dedicated Virtual Account</p>
            </div>
        </div>

        @if ($virtualAccount)
            <div class="grid min-w-0 flex-1 gap-3 sm:grid-cols-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-muted)]">Bank Name</p>
                    <p class="mt-1 break-words text-sm font-bold text-[var(--ss-ink)]">{{ $virtualAccount->bank_name }}</p>
                </div>
                <div x-data="copier" class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-muted)]">Account Number</p>
                    <p class="ss-num mt-1 break-all text-lg font-extrabold tracking-wide text-[var(--ss-ink)]">{{ $virtualAccount->account_number }}</p>
                    <button type="button" @click="copy('{{ $virtualAccount->account_number }}')"
                            class="tap-target mt-1 inline-flex items-center gap-1.5 rounded-[var(--ss-radius-sm)] border border-[var(--ss-border-control)] bg-[var(--ss-surface)] px-2.5 text-[11px] font-bold text-[var(--ss-ink)] hover:bg-[var(--ss-surface-2)]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M8 7V5a2 2 0 012-2h9a2 2 0 012 2v9a2 2 0 01-2 2h-2M5 9h9a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2v-9a2 2 0 012-2z"/></svg>
                        <span x-text="copied ? 'Copied!' : 'Copy'">Copy</span>
                    </button>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-muted)]">Account Name</p>
                    <p class="mt-1 break-words text-sm font-bold text-[var(--ss-ink)]">{{ $virtualAccount->account_name }}</p>
                </div>
            </div>
            <p class="text-[11px] leading-snug text-[var(--ss-body)] sm:max-w-[150px]">Transfer from any bank — your wallet is credited instantly via webhook.</p>
        @else
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-[var(--ss-body)]">Your dedicated account is being generated…</p>
                @if(auth()->user()->tier_level < 2)
                    <p class="mt-1 text-xs text-[var(--ss-warning-ink)]">PalmPay now requires BVN/NIN verification. Please complete KYC to get your account instantly.</p>
                    <a href="{{ route('verify-tier') }}" class="mt-2 inline-flex min-h-[44px] items-center rounded-[var(--ss-radius-md)] bg-[var(--ss-warning-fill)] px-4 text-xs font-bold text-[var(--ss-on-warning)]">Complete KYC (BVN/NIN) →</a>
                @else
                    <a href="{{ route('wallet.fund') }}" class="mt-2 inline-flex min-h-[44px] items-center text-xs font-bold text-[var(--ss-primary-ink)] hover:underline">Check funding options →</a>
                @endif
            </div>
        @endif
    </div>
</x-ui.card>

<!-- ══ Recent transactions ══ -->
<x-ui.card class="mt-4">
    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm font-extrabold text-[var(--ss-ink)]">Recent Activity</p>
        <a href="{{ route('transactions.index') }}" class="inline-flex min-h-[44px] items-center text-xs font-bold text-[var(--ss-primary-ink)] hover:underline">View all →</a>
    </div>
    @forelse ($recentTransactions ?? [] as $tx)
        <a href="{{ route('transactions.show', $tx) }}"
           class="flex min-h-[44px] items-center gap-3 border-b border-[var(--ss-border)] py-3 last:border-0 hover:bg-[var(--ss-surface-2)]">
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold capitalize text-[var(--ss-ink)]">{{ $tx->service_type }}</p>
                <p class="ss-num truncate text-[11px] text-[var(--ss-muted)]">{{ $tx->reference }} · {{ $tx->created_at->diffForHumans() }}</p>
            </div>
            <div class="flex shrink-0 flex-col items-end gap-1">
                <x-ui.money :amount="$tx->service_type === 'deposit' ? $tx->amount : $tx->total_debited" class="text-sm font-extrabold text-[var(--ss-ink)]" />
                <x-ui.status-pill :status="$tx->status" />
            </div>
        </a>
    @empty
        <x-ui.empty-state title="No transactions yet" description="Your purchases and deposits will appear here with their live status." />
    @endforelse
</x-ui.card>

<!-- ══ Referral CTA ══ -->
<x-ui.card class="mt-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-warning-soft)] text-base font-extrabold text-[var(--ss-warning-ink)]">₦</span>
            <div class="min-w-0">
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">Refer &amp; Earn ₦90 + 5%</p>
                <p class="text-[11px] text-[var(--ss-body)]">Share your link, earn when friends fund wallet</p>
            </div>
        </div>
        <x-ui.button :href="route('referral')" variant="secondary">
            Invite →
        </x-ui.button>
    </div>
</x-ui.card>

<!-- ══ WhatsApp quick-purchase banner ══ -->
@if ($whatsapp['banner'] ?? true)
{{-- Brand exception: WhatsApp green is isolated to this support entry point;
     ui-lint allowlists --ss-whatsapp. --ss-on-whatsapp keeps 9.4:1 in both modes. --}}
<a href="{{ $whatsapp['link'] }}" target="_blank" rel="noopener noreferrer"
   class="mb-5 mt-4 flex min-h-[44px] items-center gap-3 overflow-hidden rounded-[var(--ss-radius-lg)] bg-[var(--ss-whatsapp)] px-4 py-3 text-[var(--ss-on-whatsapp)] shadow-card transition hover:brightness-105">
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-on-whatsapp)]/10">
        <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.52.15-.174.199-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
    </span>
    <div class="min-w-0 flex-1 leading-tight">
        <p class="text-sm font-bold">Join our WhatsApp Channel</p>
        <p class="truncate text-xs">Follow SwiftSub for updates, offers &amp; new services.</p>
    </div>
    <span class="shrink-0 rounded-full border border-[var(--ss-on-whatsapp)] px-3 py-1.5 text-[11px] font-bold">Join now</span>
</a>
@endif

<!-- ══ Install App - seamless native card ══ -->
<div class="mt-6">
    <x-ui.card x-data="pwaInstall" x-show="!installed" id="app-install-card">
        <div class="flex items-center gap-3 sm:gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-brand)] text-[var(--ss-on-brand)] shadow-float">
                <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 18c0 .55.45 1 1 1h1v3.5c0 .83.67 1.5 1.5 1.5s1.5-.67 1.5-1.5V19h2v3.5c0 .83.67 1.5 1.5 1.5s1.5-.67 1.5-1.5V19h1c.55 0 1-.45 1-1V8H6v10zM3.5 8C2.67 8 2 8.67 2 9.5S2.67 11 3.5 11 5 10.33 5 9.5 4.33 8 3.5 8zm17 0c-.83 0-1.5.67-1.5 1.5S19.67 11 20.5 11 22 10.33 22 9.5 21.33 8 20.5 8zm-4.5-6l1.1-1.1c.2-.2.2-.5 0-.7s-.5-.2-.7 0L15 1.6V1c0-.55-.45-1-1-1s-1 .45-1 1v.6L11.6.2c-.2-.2-.5-.2-.7 0s-.2.5 0 .7L12 2l1.1-1.1z"/></svg>
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-sm font-extrabold text-[var(--ss-ink)]">SwiftSub App</p>
                    <span class="rounded-full bg-[var(--ss-primary-soft)] px-2 py-0.5 text-[11px] font-bold text-[var(--ss-primary-ink)]">NEW</span>
                    <span class="hidden rounded-full bg-[var(--ss-surface-2)] px-2 py-0.5 text-[11px] font-bold text-[var(--ss-body)] sm:inline-flex">Android • 3.2 MB</span>
                </div>
                <p class="mt-0.5 text-[11px] leading-snug text-[var(--ss-body)] sm:text-xs">Faster, fingerprint login, works offline. <span class="font-bold text-[var(--ss-ink)]">1-tap access</span> — no Play Store needed.</p>
            </div>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <x-ui.button type="button" x-show="canInstall" x-cloak @click="install()">Install</x-ui.button>
            <x-ui.button href="/download/SwiftSub.apk" variant="secondary" download>Download</x-ui.button>
        </div>
        <p x-show="canInstall" x-cloak class="mt-3 text-[11px] text-[var(--ss-body)]">Tap Install to add to home screen, or Download APK for direct install.</p>
    </x-ui.card>
</div>

<!-- ══ Services grid (exactly 5) ══ -->
<div class="mt-6">
    <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
        <h2 class="text-base font-extrabold text-[var(--ss-ink)]">Services</h2>
        <a href="{{ route('pricing') }}" class="inline-flex min-h-[44px] items-center text-xs font-bold text-[var(--ss-primary-ink)] hover:underline">View pricing →</a>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <!-- 1. Buy Data -->
        <a href="{{ route('services.data.index') }}" class="ss-tile group block rounded-[var(--ss-radius-lg)] border border-[var(--ss-border-control)] bg-[var(--ss-surface)] p-4 shadow-card hover:border-[var(--ss-primary)]">
            <span class="flex h-11 w-11 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-primary-soft)]">
                <svg class="h-6 w-6 text-[var(--ss-primary-ink)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M5 12a7 7 0 017-7m-7 7a7 7 0 017 7m-7-7h14m-7-7a7 7 0 017 7m-7-7a7 7 0 017 7"/></svg>
            </span>
            <p class="mt-3 text-sm font-extrabold text-[var(--ss-ink)]">Buy Data</p>
            <div class="mt-1 flex items-center gap-1">
                <x-logo brand="MTN" class="h-5 w-5"/><x-logo brand="GLO" class="h-5 w-5"/>
                <x-logo brand="AIRTEL" class="h-5 w-5"/><x-logo brand="9MOBILE" class="h-5 w-5"/>
            </div>
            <p class="mt-2 text-[11px] font-bold text-[var(--ss-primary-ink)] group-hover:underline">From ₦{{ number_format($dataFrom ?? 270, 0) }} →</p>
        </a>

        <!-- 2. Buy Airtime -->
        <a href="{{ route('services.airtime.index') }}" class="ss-tile group block rounded-[var(--ss-radius-lg)] border border-[var(--ss-border-control)] bg-[var(--ss-surface)] p-4 shadow-card hover:border-[var(--ss-primary)]">
            <span class="flex h-11 w-11 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-primary-soft)]">
                <svg class="h-6 w-6 text-[var(--ss-primary-ink)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            </span>
            <p class="mt-3 text-sm font-extrabold text-[var(--ss-ink)]">Buy Airtime</p>
            <div class="mt-1 flex items-center gap-1">
                <x-logo brand="MTN" class="h-5 w-5"/><x-logo brand="GLO" class="h-5 w-5"/>
                <x-logo brand="AIRTEL" class="h-5 w-5"/><x-logo brand="9MOBILE" class="h-5 w-5"/>
            </div>
            <p class="mt-2 text-[11px] font-bold text-[var(--ss-primary-ink)] group-hover:underline">Instant top-up →</p>
        </a>

        <!-- 3. Electricity -->
        <a href="{{ route('services.electricity.index') }}" class="ss-tile group block rounded-[var(--ss-radius-lg)] border border-[var(--ss-border-control)] bg-[var(--ss-surface)] p-4 shadow-card hover:border-[var(--ss-primary)]">
            <span class="flex h-11 w-11 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-warning-soft)]">
                <svg class="h-6 w-6 text-[var(--ss-warning-ink)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            </span>
            <p class="mt-3 text-sm font-extrabold text-[var(--ss-ink)]">Electricity</p>
            <p class="mt-0.5 text-[11px] text-[var(--ss-body)]">Prepaid &amp; Postpaid</p>
            <p class="mt-2 text-[11px] font-bold text-[var(--ss-primary-ink)] group-hover:underline">Pay bills →</p>
        </a>

        <!-- 4. Cable TV -->
        <a href="{{ route('services.cable.index') }}" class="ss-tile group block rounded-[var(--ss-radius-lg)] border border-[var(--ss-border-control)] bg-[var(--ss-surface)] p-4 shadow-card hover:border-[var(--ss-primary)]">
            <span class="flex h-11 w-11 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-trust-soft)]">
                <svg class="h-6 w-6 text-[var(--ss-trust-ink)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            </span>
            <p class="mt-3 text-sm font-extrabold text-[var(--ss-ink)]">Cable TV</p>
            <div class="mt-1 flex items-center gap-1.5">
                <x-logo brand="DSTV" class="h-5 w-5"/><x-logo brand="GOTV" class="h-5 w-5"/><x-logo brand="STARTIMES" class="h-5 w-5"/>
            </div>
            <p class="mt-2 text-[11px] font-bold text-[var(--ss-primary-ink)] group-hover:underline">Renew now →</p>
        </a>

        <!-- 5. Education -->
        <a href="{{ route('services.education.index') }}" class="ss-tile group block rounded-[var(--ss-radius-lg)] border border-[var(--ss-border-control)] bg-[var(--ss-surface)] p-4 shadow-card hover:border-[var(--ss-primary)]">
            <span class="flex h-11 w-11 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-trust-soft)]">
                <svg class="h-6 w-6 text-[var(--ss-trust-ink)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42A12 12 0 0112 21a12 12 0 01-6.16-10.42L12 14z"/></svg>
            </span>
            <p class="mt-3 text-sm font-extrabold text-[var(--ss-ink)]">Education</p>
            <div class="mt-1 flex items-center gap-1.5">
                <x-logo brand="WAEC" class="h-5 w-5"/><x-logo brand="NECO" class="h-5 w-5"/><x-logo brand="NABTEB" class="h-5 w-5"/>
            </div>
            <p class="mt-2 text-[11px] font-bold text-[var(--ss-primary-ink)] group-hover:underline">Buy pins →</p>
        </a>
    </div>
</div>

@endsection
