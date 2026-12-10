@extends('layouts.app')

@section('title', 'Referral Program')

@section('content')
<div class="mx-auto max-w-4xl">
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-slate-800 dark:text-white">Refer & Earn</h1>
        <p class="text-sm text-[var(--color-body)]">Invite friends, earn ₦90 instantly + 5% of their funding for 30 days</p>
    </div>

    <!-- Referral Link Card -->
    <div class="rounded-3xl border border-amber-500/30 bg-gradient-to-br from-amber-50 to-white p-6 shadow-card dark:from-amber-500/10 dark:to-slate-900">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-amber-600">Your Referral Code</p>
                <p class="mt-1 text-2xl font-extrabold tracking-wider text-slate-800 dark:text-white">{{ $stats['referral_code'] }}</p>
                <p class="mt-2 text-xs text-[var(--color-body)]">Share this link:</p>
                <p class="mt-1 break-all rounded-xl bg-white px-3 py-2 text-xs font-bold text-brand-800 dark:bg-slate-800 dark:text-white border border-slate-200 dark:border-slate-700">{{ $stats['referral_link'] }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button x-data="copier" @click="copy('{{ $stats['referral_link'] }}')" class="rounded-xl bg-brand-800 px-5 py-3 text-xs font-bold text-white hover:bg-brand-900 shadow-float" x-text="copied ? 'Copied ✓' : 'Copy Link'">Copy Link</button>
                <a href="https://wa.me/?text={{ urlencode('Join SwiftSub and get cheap data! Use my referral link: '.$stats['referral_link']) }}" target="_blank" class="rounded-xl bg-accent-500 px-5 py-3 text-xs font-bold text-white hover:bg-accent-600 shadow-float">Share on WhatsApp</a>
            </div>
        </div>
        <div class="mt-4 grid grid-cols-3 gap-3">
            <div class="rounded-2xl bg-white p-4 text-center dark:bg-slate-800">
                <p class="text-[11px] font-bold uppercase text-[var(--color-body)]">Total Referred</p>
                <p class="mt-1 text-xl font-extrabold text-slate-800 dark:text-white">{{ $stats['total_referred'] }}</p>
            </div>
            <div class="rounded-2xl bg-white p-4 text-center dark:bg-slate-800">
                <p class="text-[11px] font-bold uppercase text-[var(--color-body)]">Total Earned</p>
                <p class="mt-1 text-xl font-extrabold text-green-600">₦{{ number_format($stats['total_earnings'], 2) }}</p>
            </div>
            <div class="rounded-2xl bg-white p-4 text-center dark:bg-slate-800">
                <p class="text-[11px] font-bold uppercase text-[var(--color-body)]">Pending 5% Bonus</p>
                <p class="mt-1 text-xl font-extrabold text-amber-600">{{ $stats['pending_monthly'] }}</p>
            </div>
        </div>
    </div>

    <!-- How it works -->
    <div class="mt-6 rounded-3xl border border-slate-200/70 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <h2 class="text-sm font-extrabold text-slate-800 dark:text-white">How it works</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <div class="flex gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-800 text-xs font-bold text-white">1</span>
                <div>
                    <p class="text-xs font-bold text-slate-800 dark:text-white">Share your link</p>
                    <p class="text-[11px] text-[var(--color-body)]">Your friend registers using your referral code/link</p>
                </div>
            </div>
            <div class="flex gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-green-500 text-xs font-bold text-white">2</span>
                <div>
                    <p class="text-xs font-bold text-slate-800 dark:text-white">They fund wallet</p>
                    <p class="text-[11px] text-[var(--color-body)]">When they fund min ₦100, you get <span class="font-bold text-green-600">₦90 instantly</span></p>
                </div>
            </div>
            <div class="flex gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-500 text-xs font-bold text-white">3</span>
                <div>
                    <p class="text-xs font-bold text-slate-800 dark:text-white">Earn 5% monthly</p>
                    <p class="text-[11px] text-[var(--color-body)]">After 30 days, you get <span class="font-bold text-amber-600">5% of their total funding</span> in first 30 days</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Earnings history -->
    <div class="mt-6 rounded-3xl border border-slate-200/70 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <h2 class="text-sm font-extrabold text-slate-800 dark:text-white">Recent Earnings</h2>
        @if($stats['earnings']->isEmpty())
            <p class="mt-4 text-center text-xs text-[var(--color-body)]">No earnings yet — share your link to start earning!</p>
        @else
            <div class="mt-4 space-y-2">
                @foreach($stats['earnings'] as $earn)
                    <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 dark:bg-slate-800/60">
                        <div>
                            <p class="text-xs font-bold text-slate-800 dark:text-white">
                                @if($earn->type === 'signup_bonus') 🎉 ₦90 Signup Bonus @else 💰 5% Monthly Bonus @endif
                            </p>
                            <p class="text-[11px] text-[var(--color-body)]">{{ $earn->description }} • {{ $earn->created_at->diffForHumans() }}</p>
                        </div>
                        <p class="text-sm font-extrabold text-green-600">+₦{{ number_format($earn->amount, 2) }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Referred users -->
    <div class="mt-6 rounded-3xl border border-slate-200/70 bg-white p-6 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <h2 class="text-sm font-extrabold text-slate-800 dark:text-white">People You Referred ({{ $stats['total_referred'] }})</h2>
        @if($stats['referrals']->isEmpty())
            <p class="mt-4 text-center text-xs text-[var(--color-body)]">You haven't referred anyone yet</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-100 text-[11px] uppercase text-[var(--color-body)] dark:border-slate-800">
                            <th class="pb-2">User</th>
                            <th class="pb-2">Joined</th>
                            <th class="pb-2">₦90 Bonus</th>
                            <th class="pb-2">5% Bonus</th>
                            <th class="pb-2">Total Funded (30d)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stats['referrals'] as $ref)
                            <tr class="border-b border-slate-50 dark:border-slate-800/50">
                                <td class="py-3 font-bold text-slate-700 dark:text-slate-200">{{ $ref->referred->name ?? 'User #'.$ref->referred_id }}<br><span class="text-[11px] font-normal text-[var(--color-body)]">{{ $ref->referred->email ?? '' }}</span></td>
                                <td class="py-3 text-slate-500">{{ $ref->created_at->format('M d, Y') }}</td>
                                <td class="py-3">
                                    @if($ref->signup_bonus_credited) <span class="rounded-full bg-green-100 px-2 py-0.5 text-[11px] font-bold text-green-600">Paid</span> @else <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-600">Pending funding</span> @endif
                                </td>
                                <td class="py-3">
                                    @if($ref->monthly_bonus_credited) <span class="rounded-full bg-green-100 px-2 py-0.5 text-[11px] font-bold text-green-600">₦{{ number_format($ref->monthly_bonus_amount, 0) }}</span> @else <span class="text-[11px] text-[var(--color-body)]">Due {{ $ref->eligible_for_monthly_at?->diffForHumans() }}</span> @endif
                                </td>
                                <td class="py-3 font-bold">₦{{ number_format($ref->total_funded_first_30_days, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
