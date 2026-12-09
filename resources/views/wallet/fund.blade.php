@extends('layouts.app')

@section('title', 'Fund Wallet')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="mb-5">
        <h1 class="text-xl font-extrabold text-slate-800 dark:text-white">Fund Wallet</h1>
        <p class="text-xs text-slate-400">Automated funding — every active gateway below credits your wallet instantly via webhook.</p>
    </div>

    @if (session('deposit.pending'))
        <div class="mb-5 rounded-2xl bg-brand-50 px-4 py-3 text-xs font-bold text-brand-700 dark:bg-brand-500/10 dark:text-brand-300">
            {{ session('deposit.pending') }}
        </div>
    @endif

    {{-- Single gateway → straight to its flow (no picker) --}}
    @php
        $single = count($options) === 1 ? $options[0] : null;
    @endphp

    @foreach ($options as $option)
        @php
            $g = $option['gateway'];
            $isPP = $g->slug === 'paymentpoint';
        @endphp

        {{-- Gateway header: only rendered as a "choice" when >1 gateway --}}
        @if (! $single)
            <div class="mb-2 mt-4 flex items-center gap-2 first:mt-0">
                <span class="flex h-8 w-8 items-center justify-center rounded-xl {{ $isPP ? 'bg-brand-800 text-white' : 'bg-[#2196F3] text-white' }} text-xs font-extrabold">
                    {{ $isPP ? 'PP' : 'M' }}
                </span>
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">Fund via {{ $g->name }}</p>
                <span class="rounded-full {{ $g->isLive() ? 'bg-accent-50 text-accent-600' : 'bg-amber-100 text-amber-600' }} px-2 py-px text-[9px] font-extrabold uppercase">
                    {{ $g->isLive() ? 'live' : 'sandbox' }}
                </span>
            </div>
        @endif

        {{-- ══ Option A: Bank transfer to dedicated virtual account ══ --}}
        <div class="mb-4 overflow-hidden rounded-3xl border {{ $isPP ? 'border-accent-500/30' : 'border-[#2196F3]/30' }} bg-white shadow-card dark:bg-slate-900">
            <div class="border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">🏦 Bank Transfer {{ $single ? "— via {$g->name}" : '' }}</p>
                <p class="text-[11px] text-slate-400">Transfer to your dedicated account — credited automatically within seconds.</p>
            </div>

            @if ($option['va'])
                <div class="grid gap-4 p-5 sm:grid-cols-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Bank Name</p>
                        <p class="mt-1 text-base font-extrabold text-slate-800 dark:text-white">{{ $option['va']->bank_name }}</p>
                    </div>
                    <div x-data="copier">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Account Number</p>
                        <p class="ss-num mt-1 text-2xl font-extrabold tracking-wider text-brand-800 dark:text-brand-300">{{ $option['va']->account_number }}</p>
                        <button type="button" @click="copy('{{ $option['va']->account_number }}')"
                                class="mt-1 rounded-lg bg-brand-800 px-3 py-1 text-[11px] font-bold text-white"
                                x-text="copied ? 'Copied ✓' : 'Tap to copy'"></button>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Account Name</p>
                        <p class="mt-1 text-base font-extrabold text-slate-800 dark:text-white">{{ $option['va']->account_name }}</p>
                    </div>
                </div>
                <p class="border-t border-slate-100 px-5 py-3 text-[11px] text-slate-400 dark:border-slate-800">
                    ⚡ Powered by {{ $g->name }} dedicated virtual accounts — no manual proof uploads.
                </p>
            @else
                <div class="p-5">
                    <p class="text-sm font-semibold text-slate-500 dark:text-slate-300">Your {{ $g->name }} account is being generated… refresh shortly.</p>
                    @if(auth()->user()->tier_level < 2)
                        <p class="mt-2 text-xs text-amber-600">PalmPay requires BVN/NIN verification for new accounts (CBN regulation). Complete KYC to get your account instantly.</p>
                        <a href="{{ route('verify-tier') }}" class="mt-3 inline-block rounded-xl bg-amber-500 px-4 py-2 text-xs font-bold text-white hover:bg-amber-600">Verify with BVN/NIN →</a>
                    @else
                        <p class="mt-2 text-xs text-slate-400">If you already completed KYC, try again in 1 minute or contact support. Error details logged.</p>
                    @endif
                </div>
            @endif
        </div>
    @endforeach

    @if ($options->isEmpty())
        <div class="rounded-3xl border border-dashed border-slate-300 p-8 text-center dark:border-slate-700">
            <p class="text-sm font-bold text-slate-600 dark:text-slate-300">No payment gateway is active yet.</p>
        </div>
    @endif

    {{-- Manual funding option --}}
    <div class="mt-6 overflow-hidden rounded-3xl border border-amber-200 bg-white shadow-card dark:border-amber-500/20 dark:bg-slate-900">
        <div class="border-b border-amber-100 bg-amber-50/50 px-5 py-3.5 dark:border-amber-900/20 dark:bg-amber-500/10">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-extrabold text-slate-800 dark:text-white">💳 Manual Funding</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Transfer to this account and send proof — credited manually by admin</p>
                </div>
                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[9px] font-extrabold uppercase text-amber-700 dark:bg-amber-500/20">Manual</span>
            </div>
        </div>

        <div class="grid gap-4 p-5 sm:grid-cols-3">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Bank Name</p>
                <p class="mt-1 text-base font-extrabold text-slate-800 dark:text-white">Smartcash PSB</p>
            </div>
            <div x-data="copier">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Account Number</p>
                <p class="ss-num mt-1 text-2xl font-extrabold tracking-wider text-brand-800 dark:text-brand-300">9026391374</p>
                <button type="button" @click="copy('9026391374')"
                        class="mt-1 rounded-lg bg-amber-600 px-3 py-1 text-[11px] font-bold text-white"
                        x-text="copied ? 'Copied ✓' : 'Tap to copy'"></button>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Account Name</p>
                <p class="mt-1 text-base font-extrabold text-slate-800 dark:text-white">Abdullahi Muhideen</p>
            </div>
        </div>

        <div class="border-t border-amber-100 bg-amber-50/30 px-5 py-3 dark:border-amber-900/20 dark:bg-amber-900/10">
            <div class="flex gap-2">
                <span class="text-amber-600">⚠️</span>
                <div class="text-[11px] leading-relaxed">
                    <p class="font-bold text-amber-800 dark:text-amber-200">Automatic funding is recommended</p>
                    <p class="mt-0.5 text-amber-700/80 dark:text-amber-300/70">Manual funding might be late — admin needs to confirm your transfer before crediting. For instant funding, use the automatic bank transfer above. If you use manual, please send proof to support via WhatsApp after transfer.</p>
                    @php
                        $waNumbers = app(\App\Services\SettingsService::class)->whatsappNumbers();
                        $waFirst = $waNumbers[0] ?? '2348012345678';
                        $waDigits = preg_replace('/\D/', '', $waFirst);
                        if (!str_starts_with($waDigits, '234')) { $waDigits = '234' . ltrim($waDigits, '0'); }
                    @endphp
                    <a href="https://wa.me/{{ $waDigits }}?text=Manual%20Funding%20Proof%20-%20UserID:%20{{ auth()->id() }}%20-%20Name:%20{{ auth()->user()->name }}%20-%20Amount:%20" target="_blank" class="mt-2 inline-flex items-center gap-1 rounded-lg bg-green-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-green-700">
                        <span>Send Proof on WhatsApp</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if ($pendingDeposits->isNotEmpty())
        <div class="mt-6 rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <p class="mb-3 text-sm font-extrabold text-slate-800 dark:text-white">Recent deposits</p>
            <div class="space-y-2">
                @foreach ($pendingDeposits as $d)
                    <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm dark:bg-slate-800/60">
                        <span class="ss-num font-bold">{{ $d->reference }}</span>
                        <span class="ss-num font-bold text-slate-500">₦{{ number_format((float) $d->expected_amount, 2) }}</span>
                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold uppercase
                            {{ $d->status === 'completed' ? 'bg-accent-50 text-accent-600' : ($d->status === 'pending' ? 'bg-amber-100 text-amber-600' : 'bg-slate-200 text-slate-500') }}">
                            {{ $d->status }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
