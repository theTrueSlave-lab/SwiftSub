@extends('layouts.app')

@section('title', 'Fund Wallet')

@section('content')
<x-vtu.purchase-shell title="Fund Wallet" subtitle="Instant funding to your dedicated account" :wallet="auth()->user()->wallet">

    @if (session('deposit.pending'))
        <div class="mb-4 rounded-2xl bg-brand-50 px-4 py-3 text-xs font-bold text-brand-700 dark:bg-brand-500/10 dark:text-brand-300">
            {{ session('deposit.pending') }}
        </div>
    @endif

    @forelse ($options as $option)
        @php($va = $option['va'])
        @php($gateway = $option['gateway'])

        <x-ui.card class="mb-4">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-800 text-white" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-extrabold text-[var(--color-ink)]">Bank Transfer</p>
                    <p class="text-[11px] font-semibold text-[var(--color-primary)]">via {{ $gateway->name }} · Dedicated Virtual Account</p>
                </div>
                <span class="rounded-full bg-accent-50 px-2.5 py-1 text-[11px] font-extrabold uppercase text-accent-600 dark:bg-accent-500/10 dark:text-accent-400">
                    Instant
                </span>
            </div>

            @if ($va)
                <div class="mt-5 grid gap-4 sm:grid-cols-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">Bank Name</p>
                        <p class="mt-1 text-base font-extrabold text-[var(--color-ink)]">{{ $va->bank_name }}</p>
                    </div>

                    <div x-data="copier">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">Account Number</p>
                        <p class="ss-num mt-1 text-2xl font-extrabold tracking-wider text-brand-800 dark:text-brand-300">{{ $va->account_number }}</p>
                        <button type="button" @click="copy('{{ $va->account_number }}')"
                                class="tap-target mt-1 rounded-lg bg-brand-800 px-3 py-1 text-[11px] font-bold text-white"
                                x-text="copied ? 'Copied!' : 'Tap to copy'"></button>
                    </div>

                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">Account Name</p>
                        <p class="mt-1 truncate text-base font-extrabold text-[var(--color-ink)]">{{ $va->account_name }}</p>
                    </div>
                </div>

                <p class="mt-4 rounded-xl bg-slate-100 px-3 py-2 text-[11px] font-semibold text-[var(--color-body)] dark:bg-slate-800">
                    Transfers reflect automatically within 1–3 minutes. Use this account only for your own wallet.
                </p>
            @else
                <div class="mt-4">
                    <p class="text-sm font-semibold text-[var(--color-body)]">Your dedicated account is being generated…</p>
                    @if (auth()->user()->tier_level < 2)
                        <p class="mt-1 text-xs text-amber-600">PalmPay now requires BVN/NIN verification. Complete KYC to get your account instantly.</p>
                        <a href="{{ route('verify-tier') }}" class="mt-2 inline-block rounded-xl bg-amber-500 px-4 py-2 text-xs font-bold text-white hover:bg-amber-600">Complete KYC (BVN/NIN) →</a>
                    @else
                        <a href="{{ route('wallet.fund') }}" class="mt-2 inline-block text-xs font-bold text-[var(--color-primary)] hover:underline">Retry →</a>
                    @endif
                </div>
            @endif
        </x-ui.card>
    @empty
        <x-ui.empty-state title="No payment gateway is active yet"
                          description="Automatic wallet funding will appear here as soon as an admin enables a gateway." />
    @endforelse

    @if (! empty($manualFunding['bank']) && ! empty($manualFunding['account_number']) && ! empty($manualFunding['account_name']))
        <x-ui.card class="mb-4">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-extrabold text-[var(--color-ink)]">Manual Funding</p>
                    <p class="text-[11px] text-[var(--color-body)]">Transfer, then send proof to support — an admin credits it manually.</p>
                </div>
                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-extrabold uppercase text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">Manual</span>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">Bank Name</p>
                    <p class="mt-1 text-base font-extrabold text-[var(--color-ink)]">{{ $manualFunding['bank'] }}</p>
                </div>
                <div x-data="copier">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">Account Number</p>
                    <p class="ss-num mt-1 text-2xl font-extrabold tracking-wider text-brand-800 dark:text-brand-300">{{ $manualFunding['account_number'] }}</p>
                    <button type="button" @click="copy('{{ $manualFunding['account_number'] }}')"
                            class="tap-target mt-1 rounded-lg bg-amber-600 px-3 py-1 text-[11px] font-bold text-white"
                            x-text="copied ? 'Copied!' : 'Tap to copy'"></button>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">Account Name</p>
                    <p class="mt-1 text-base font-extrabold text-[var(--color-ink)]">{{ $manualFunding['account_name'] }}</p>
                </div>
            </div>

            <div class="mt-4 rounded-xl bg-amber-50 px-3 py-2 text-[11px] leading-relaxed text-amber-800 dark:bg-amber-500/10 dark:text-amber-200">
                Automatic funding is faster. After a manual transfer, send proof to support on WhatsApp so an admin can credit you.
            </div>
        </x-ui.card>
    @endif

    @if ($pendingDeposits->isNotEmpty())
        <x-ui.card>
            <p class="mb-3 text-sm font-extrabold text-[var(--color-ink)]">Recent deposits</p>
            <div class="space-y-2">
                @foreach ($pendingDeposits as $d)
                    @php($pill = $d->status === 'completed' ? 'successful' : ($d->status === 'expired' ? 'failed' : 'pending'))
                    <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm dark:bg-slate-800/60">
                        <span class="ss-num truncate font-bold text-[var(--color-ink)]">{{ $d->reference }}</span>
                        <span class="ss-num shrink-0 font-bold text-[var(--color-body)]">
                            <x-ui.money :amount="$d->expected_amount" />
                        </span>
                        <x-ui.status-pill :status="$pill" />
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

</x-vtu.purchase-shell>
@endsection
