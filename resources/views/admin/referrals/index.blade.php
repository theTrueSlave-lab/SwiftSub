@extends('admin.layouts.admin')

@section('title', 'Referrals')

@section('content')
<div class="space-y-4">
    <h1 class="text-lg font-extrabold">Referral Program</h1>
    
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-2xl bg-[var(--ss-surface)] p-4 shadow-card">
            <p class="text-[11px] uppercase text-[var(--ss-muted)]">Total Referrals</p>
            <p class="text-xl font-extrabold">{{ $stats['total_referrals'] }}</p>
        </div>
        <div class="rounded-2xl bg-[var(--ss-surface)] p-4 shadow-card">
            <p class="text-[11px] uppercase text-[var(--ss-muted)]">Total Earnings Paid</p>
            <p class="text-xl font-extrabold text-[var(--ss-primary-ink)]">₦{{ number_format($stats['total_earnings'], 2) }}</p>
        </div>
        <div class="rounded-2xl bg-[var(--ss-surface)] p-4 shadow-card">
            <p class="text-[11px] uppercase text-[var(--ss-muted)]">Pending Signup Bonus</p>
            <p class="text-xl font-extrabold text-[var(--ss-warning-ink)]">{{ $stats['pending_signup'] }}</p>
        </div>
        <div class="rounded-2xl bg-[var(--ss-surface)] p-4 shadow-card">
            <p class="text-[11px] uppercase text-[var(--ss-muted)]">Pending Monthly 5%</p>
            <p class="text-xl font-extrabold text-[var(--ss-trust-ink)]">{{ $stats['pending_monthly'] }}</p>
        </div>
    </div>

    <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
        <x-ui.table-region label="Referrals">
            <table class="w-full text-left text-xs">
            <thead>
                <tr class="border-b text-[11px] uppercase text-[var(--ss-muted)]">
                    <th class="pb-2">Referrer</th>
                    <th class="pb-2">Referred</th>
                    <th class="pb-2">Code</th>
                    <th class="pb-2">Joined</th>
                    <th class="pb-2">₦90 Bonus</th>
                    <th class="pb-2">5% Bonus</th>
                    <th class="pb-2">Eligible At</th>
                </tr>
            </thead>
            <tbody>
                @foreach($referrals as $ref)
                <tr class="border-b border-[var(--ss-border)]">
                    <td class="py-3 font-bold">{{ $ref->referrer->name ?? 'N/A' }}<br><span class="text-[11px] text-[var(--ss-muted)]">{{ $ref->referrer->email ?? '' }}</span></td>
                    <td class="py-3">{{ $ref->referred->name ?? 'User #'.$ref->referred_id }}<br><span class="text-[11px] text-[var(--ss-muted)]">{{ $ref->referred->email ?? '' }}</span></td>
                    <td class="py-3 font-mono font-bold">{{ $ref->referral_code }}</td>
                    <td class="py-3">{{ $ref->created_at->format('M d, Y') }}</td>
                    <td class="py-3">@if($ref->signup_bonus_credited)<x-ui.status-pill status="successful" />@else<x-ui.status-pill status="pending" />@endif</td>
                    <td class="py-3">@if($ref->monthly_bonus_credited)₦{{ number_format($ref->monthly_bonus_amount, 2) }}@else<span class="text-[var(--ss-muted)]">{{ $ref->eligible_for_monthly_at?->diffForHumans() }}</span>@endif</td>
                    <td class="py-3 text-[11px]">{{ $ref->eligible_for_monthly_at?->format('M d, Y') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </x-ui.table-region>
        <div class="mt-4"><x-ui.pagination :paginator="$referrals" /></div>
    </div>
</div>
@endsection
