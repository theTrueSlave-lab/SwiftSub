@extends('layouts.app')

@section('title', 'Fund Wallet')

@section('content')
<x-vtu.purchase-shell title="Fund Wallet" subtitle="Instant funding to your dedicated account" :wallet="auth()->user()->wallet">

    @if (session('deposit.pending'))
        <div class="mb-4 rounded-[var(--ss-radius-md)] bg-[var(--ss-trust-soft)] px-4 py-3 text-xs font-bold text-[var(--ss-trust-ink)]">
            {{ session('deposit.pending') }}
        </div>
    @endif

    @forelse ($options as $option)
        @php($va = $option['va'])
        @php($gateway = $option['gateway'])

        <x-ui.card class="mb-4">
            <div class="flex flex-wrap items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-brand)] text-[var(--ss-on-brand)]" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-extrabold text-[var(--ss-ink)]">Bank Transfer</p>
                    <p class="text-[11px] font-semibold text-[var(--ss-primary-ink)]">via {{ $gateway->name }} · Dedicated Virtual Account</p>
                </div>
                <span class="ss-pill ss-pill-success">Instant</span>
            </div>

            @if ($va)
                <div class="mt-5 grid gap-4 sm:grid-cols-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-muted)]">Bank Name</p>
                        <p class="mt-1 break-words text-base font-extrabold text-[var(--ss-ink)]">{{ $va->bank_name }}</p>
                    </div>

                    <div x-data="copier" class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-muted)]">Account Number</p>
                        <p class="ss-num mt-1 break-all text-xl font-extrabold tracking-wider text-[var(--ss-ink)] sm:text-2xl">{{ $va->account_number }}</p>
                        <button type="button" @click="copy('{{ $va->account_number }}')"
                                class="tap-target mt-1 inline-flex items-center gap-1.5 rounded-[var(--ss-radius-sm)] bg-[var(--ss-primary)] px-3 text-[11px] font-bold text-[var(--ss-on-primary)] hover:bg-[var(--ss-primary-hover)]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M8 7V5a2 2 0 012-2h9a2 2 0 012 2v9a2 2 0 01-2 2h-2M5 9h9a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2v-9a2 2 0 012-2z"/></svg>
                            <span x-text="copied ? 'Copied!' : 'Tap to copy'">Tap to copy</span>
                        </button>
                    </div>

                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-muted)]">Account Name</p>
                        <p class="mt-1 break-words text-base font-extrabold text-[var(--ss-ink)]">{{ $va->account_name }}</p>
                    </div>
                </div>

                <p class="mt-4 rounded-[var(--ss-radius-md)] bg-[var(--ss-surface-2)] px-3 py-2 text-[11px] font-semibold text-[var(--ss-body)]">
                    Transfers reflect automatically within 1–3 minutes. Use this account only for your own wallet.
                </p>
            @else
                <div class="mt-4">
                    <p class="text-sm font-semibold text-[var(--ss-body)]">Your dedicated account is being generated…</p>
                    @if (auth()->user()->tier_level < 2)
                        <p class="mt-1 text-xs text-[var(--ss-warning-ink)]">PalmPay now requires BVN/NIN verification. Complete KYC to get your account instantly.</p>
                        <a href="{{ route('verify-tier') }}" class="mt-2 inline-flex min-h-[44px] items-center rounded-[var(--ss-radius-md)] bg-[var(--ss-warning-fill)] px-4 text-xs font-bold text-[var(--ss-on-warning)] hover:brightness-95">Complete KYC (BVN/NIN) →</a>
                    @else
                        <a href="{{ route('wallet.fund') }}" class="mt-2 inline-flex min-h-[44px] items-center text-xs font-bold text-[var(--ss-primary-ink)] hover:underline">Retry →</a>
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
            <div class="flex flex-wrap items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-warning-soft)] text-[var(--ss-warning-ink)]" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-extrabold text-[var(--ss-ink)]">Manual Funding</p>
                    <p class="text-[11px] text-[var(--ss-body)]">Transfer, then send proof to support — an admin credits it manually.</p>
                </div>
                <span class="ss-pill ss-pill-warning">Manual</span>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-muted)]">Bank Name</p>
                    <p class="mt-1 break-words text-base font-extrabold text-[var(--ss-ink)]">{{ $manualFunding['bank'] }}</p>
                </div>
                <div x-data="copier" class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-muted)]">Account Number</p>
                    <p class="ss-num mt-1 break-all text-xl font-extrabold tracking-wider text-[var(--ss-ink)] sm:text-2xl">{{ $manualFunding['account_number'] }}</p>
                    <button type="button" @click="copy('{{ $manualFunding['account_number'] }}')"
                            class="tap-target mt-1 inline-flex items-center gap-1.5 rounded-[var(--ss-radius-sm)] bg-[var(--ss-primary)] px-3 text-[11px] font-bold text-[var(--ss-on-primary)] hover:bg-[var(--ss-primary-hover)]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M8 7V5a2 2 0 012-2h9a2 2 0 012 2v9a2 2 0 01-2 2h-2M5 9h9a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2v-9a2 2 0 012-2z"/></svg>
                        <span x-text="copied ? 'Copied!' : 'Tap to copy'">Tap to copy</span>
                    </button>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-muted)]">Account Name</p>
                    <p class="mt-1 break-words text-base font-extrabold text-[var(--ss-ink)]">{{ $manualFunding['account_name'] }}</p>
                </div>
            </div>

            <div class="mt-4 rounded-[var(--ss-radius-md)] bg-[var(--ss-warning-soft)] px-3 py-2 text-[11px] leading-relaxed text-[var(--ss-warning-ink)]">
                Automatic funding is faster. After a manual transfer, send proof to support on WhatsApp so an admin can credit you.
            </div>
        </x-ui.card>
    @endif

    @if ($pendingDeposits->isNotEmpty())
        <x-ui.card>
            <p class="mb-3 text-sm font-extrabold text-[var(--ss-ink)]">Recent deposits</p>
            <div class="space-y-2">
                @foreach ($pendingDeposits as $d)
                    @php($pill = $d->status === 'completed' ? 'successful' : ($d->status === 'expired' ? 'failed' : 'pending'))
                    <div class="flex min-h-[44px] flex-wrap items-center gap-x-3 gap-y-1 rounded-[var(--ss-radius-md)] bg-[var(--ss-surface-2)] px-4 py-2 text-sm">
                        <span class="ss-num min-w-0 flex-1 truncate font-bold text-[var(--ss-ink)]">{{ $d->reference }}</span>
                        <span class="ss-num shrink-0 font-bold text-[var(--ss-body)]">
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
