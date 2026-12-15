@extends('layouts.app')

@section('title', 'Referral Program')

@section('content')
<div class="mx-auto max-w-4xl">
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-[var(--ss-ink)]">Refer &amp; Earn</h1>
        <p class="text-sm text-[var(--ss-body)]">Invite friends, earn ₦90 instantly + 5% of their funding for 30 days</p>
    </div>

    <!-- Referral Link Card -->
    <x-ui.card>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-warning-ink)]">Your Referral Code</p>
                <p class="ss-num mt-1 break-all text-2xl font-extrabold tracking-wider text-[var(--ss-ink)]">{{ $stats['referral_code'] }}</p>
                <p class="mt-2 text-xs text-[var(--ss-body)]">Share this link:</p>
                <p class="mt-1 min-w-0 break-all rounded-[var(--ss-radius-md)] border border-[var(--ss-border)] bg-[var(--ss-surface-2)] px-3 py-2 text-xs font-bold text-[var(--ss-ink)]">{{ $stats['referral_link'] }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button x-data="copier" @click="copy('{{ $stats['referral_link'] }}')"
                        class="ss-btn ss-btn-primary shadow-float" x-text="copied ? 'Copied ✓' : 'Copy Link'">Copy Link</button>
                {{-- Brand exception: WhatsApp green is isolated to this share action; --ss-on-whatsapp keeps AA in both modes. --}}
                <a href="https://wa.me/?text={{ urlencode('Join SwiftSub and get cheap data! Use my referral link: '.$stats['referral_link']) }}" target="_blank" rel="noopener noreferrer"
                   class="ss-btn bg-[var(--ss-whatsapp)] text-[var(--ss-on-whatsapp)] shadow-float hover:brightness-95">
                    Share on WhatsApp
                </a>
            </div>
        </div>
        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="min-w-0 rounded-[var(--ss-radius-md)] bg-[var(--ss-surface-2)] p-4 text-center">
                <p class="text-[11px] font-bold uppercase text-[var(--ss-muted)]">Total Referred</p>
                <p class="mt-1 text-xl font-extrabold text-[var(--ss-ink)]">{{ $stats['total_referred'] }}</p>
            </div>
            <div class="min-w-0 rounded-[var(--ss-radius-md)] bg-[var(--ss-surface-2)] p-4 text-center">
                <p class="text-[11px] font-bold uppercase text-[var(--ss-muted)]">Total Earned</p>
                <p class="mt-1"><x-ui.money :amount="$stats['total_earnings']" class="text-xl font-extrabold text-[var(--ss-primary-ink)]" /></p>
            </div>
            <div class="min-w-0 rounded-[var(--ss-radius-md)] bg-[var(--ss-surface-2)] p-4 text-center">
                <p class="text-[11px] font-bold uppercase text-[var(--ss-muted)]">Pending 5% Bonus</p>
                <p class="mt-1 text-xl font-extrabold text-[var(--ss-warning-ink)]">{{ $stats['pending_monthly'] }}</p>
            </div>
        </div>
    </x-ui.card>

    <!-- How it works -->
    <x-ui.card class="mt-6">
        <h2 class="text-sm font-extrabold text-[var(--ss-ink)]">How it works</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <div class="flex gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[var(--ss-brand)] text-xs font-bold text-[var(--ss-on-brand)]">1</span>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-[var(--ss-ink)]">Share your link</p>
                    <p class="text-[11px] text-[var(--ss-body)]">Your friend registers using your referral code/link</p>
                </div>
            </div>
            <div class="flex gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[var(--ss-primary)] text-xs font-bold text-[var(--ss-on-primary)]">2</span>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-[var(--ss-ink)]">They fund wallet</p>
                    <p class="text-[11px] text-[var(--ss-body)]">When they fund min ₦100, you get <span class="font-bold text-[var(--ss-primary-ink)]">₦90 instantly</span></p>
                </div>
            </div>
            <div class="flex gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[var(--ss-warning-fill)] text-xs font-bold text-[var(--ss-on-warning)]">3</span>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-[var(--ss-ink)]">Earn 5% monthly</p>
                    <p class="text-[11px] text-[var(--ss-body)]">After 30 days, you get <span class="font-bold text-[var(--ss-warning-ink)]">5% of their total funding</span> in first 30 days</p>
                </div>
            </div>
        </div>
    </x-ui.card>

    <!-- Earnings history -->
    <x-ui.card class="mt-6">
        <h2 class="text-sm font-extrabold text-[var(--ss-ink)]">Recent Earnings</h2>
        @if($stats['earnings']->isEmpty())
            <p class="mt-4 text-center text-xs text-[var(--ss-body)]">No earnings yet — share your link to start earning!</p>
        @else
            <div class="mt-4 space-y-2">
                @foreach($stats['earnings'] as $earn)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-[var(--ss-radius-md)] bg-[var(--ss-surface-2)] px-4 py-3">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-[var(--ss-ink)]">
                                @if($earn->type === 'signup_bonus') 🎉 ₦90 Signup Bonus @else 💰 5% Monthly Bonus @endif
                            </p>
                            <p class="break-words text-[11px] text-[var(--ss-body)]">{{ $earn->description }} • {{ $earn->created_at->diffForHumans() }}</p>
                        </div>
                        <p class="shrink-0 text-sm font-extrabold text-[var(--ss-primary-ink)]">+<x-ui.money :amount="$earn->amount" /></p>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>

    <!-- Referred users -->
    <x-ui.card class="mt-6">
        <h2 class="text-sm font-extrabold text-[var(--ss-ink)]">People You Referred ({{ $stats['total_referred'] }})</h2>
        @if($stats['referrals']->isEmpty())
            <p class="mt-4 text-center text-xs text-[var(--ss-body)]">You haven't referred anyone yet</p>
        @else
            <x-ui.table-region label="Referred users" class="mt-4">
                <table class="min-w-[640px] text-left text-xs">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Joined</th>
                            <th>₦90 Bonus</th>
                            <th>5% Bonus</th>
                            <th>Total Funded (30d)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stats['referrals'] as $ref)
                            <tr>
                                <td class="font-bold text-[var(--ss-ink)]">{{ $ref->referred->name ?? 'User #'.$ref->referred_id }}<br><span class="text-[11px] font-normal text-[var(--ss-body)]">{{ $ref->referred->email ?? '' }}</span></td>
                                <td class="whitespace-nowrap text-[var(--ss-body)]">{{ $ref->created_at->format('M d, Y') }}</td>
                                <td>
                                    @if($ref->signup_bonus_credited)
                                        <span class="ss-pill ss-pill-success">Paid</span>
                                    @else
                                        <span class="ss-pill ss-pill-warning">Pending funding</span>
                                    @endif
                                </td>
                                <td>
                                    @if($ref->monthly_bonus_credited)
                                        <span class="ss-pill ss-pill-success">₦{{ number_format($ref->monthly_bonus_amount, 0) }}</span>
                                    @else
                                        <span class="text-[11px] text-[var(--ss-body)]">Due {{ $ref->eligible_for_monthly_at?->diffForHumans() }}</span>
                                    @endif
                                </td>
                                <td class="ss-num whitespace-nowrap font-bold text-[var(--ss-ink)]"><x-ui.money :amount="$ref->total_funded_first_30_days" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-ui.table-region>
        @endif
    </x-ui.card>
</div>
@endsection
