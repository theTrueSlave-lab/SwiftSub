@extends('layouts.app')

@section('title', 'Pricing & API')

@section('content')
<div class="mx-auto max-w-xl">
    <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="bg-gradient-to-br from-brand-800 to-brand-950 px-6 py-8 text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white/10 text-3xl">🔒</span>
            <h1 class="mt-4 text-xl font-extrabold text-white">Pricing &amp; API is a Tier 3 benefit</h1>
            <p class="mx-auto mt-2 max-w-sm text-sm text-brand-200">
                Upgrade your account to Tier 3 to unlock the full tariff sheet, reseller pricing and developer API access.
            </p>
        </div>

        <div class="p-6">
            <div class="space-y-3">
                <div class="flex items-center gap-3 rounded-2xl bg-slate-50 px-4 py-3 dark:bg-slate-800/60">
                    <span class="text-lg">📊</span>
                    <p class="text-sm font-semibold text-slate-600 dark:text-slate-300">Full tariff sheet for all five services</p>
                </div>
                <div class="flex items-center gap-3 rounded-2xl bg-slate-50 px-4 py-3 dark:bg-slate-800/60">
                    <span class="text-lg">🤝</span>
                    <p class="text-sm font-semibold text-slate-600 dark:text-slate-300">Reseller &amp; agent pricing tiers</p>
                </div>
                <div class="flex items-center gap-3 rounded-2xl bg-slate-50 px-4 py-3 dark:bg-slate-800/60">
                    <span class="text-lg">⚙️</span>
                    <p class="text-sm font-semibold text-slate-600 dark:text-slate-300">Developer API keys &amp; webhooks</p>
                </div>
            </div>

            <div class="mt-6">
                <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-400">Your progress</p>
                <div class="flex items-center gap-1.5">
                    @for ($i = 1; $i <= 3; $i++)
                        <div class="h-2 flex-1 rounded-full {{ $user->tier_level >= $i ? 'bg-accent-500' : 'bg-slate-200 dark:bg-slate-700' }}"></div>
                    @endfor
                </div>
                <p class="mt-2 text-xs text-slate-400">You are <span class="font-bold text-accent-500">TIER {{ $user->tier_level }}</span> — {{ 3 - $user->tier_level }} upgrade{{ $user->tier_level === 2 ? '' : 's' }} to go.</p>
            </div>

            <a href="{{ route('verify-tier') }}"
               class="mt-6 block w-full rounded-xl bg-accent-500 py-3.5 text-center text-sm font-bold text-white transition hover:bg-accent-600 active:scale-[.98]">
                Verify &amp; upgrade to Tier 3 →
            </a>
        </div>
    </div>
</div>
@endsection
