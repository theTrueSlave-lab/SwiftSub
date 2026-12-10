@extends('admin.layouts.admin')

@section('title', 'Referrals')

@section('content')
<div class="space-y-4">
    <h1 class="text-lg font-extrabold">Referral Program</h1>
    
    <div class="grid grid-cols-4 gap-3">
        <div class="rounded-2xl bg-white p-4 shadow-card dark:bg-slate-900">
            <p class="text-[10px] uppercase text-slate-400">Total Referrals</p>
            <p class="text-xl font-extrabold">{{ $stats['total_referrals'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-4 shadow-card dark:bg-slate-900">
            <p class="text-[10px] uppercase text-slate-400">Total Earnings Paid</p>
            <p class="text-xl font-extrabold text-green-600">₦{{ number_format($stats['total_earnings'], 2) }}</p>
        </div>
        <div class="rounded-2xl bg-white p-4 shadow-card dark:bg-slate-900">
            <p class="text-[10px] uppercase text-slate-400">Pending Signup Bonus</p>
            <p class="text-xl font-extrabold text-amber-600">{{ $stats['pending_signup'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-4 shadow-card dark:bg-slate-900">
            <p class="text-[10px] uppercase text-slate-400">Pending Monthly 5%</p>
            <p class="text-xl font-extrabold text-blue-600">{{ $stats['pending_monthly'] }}</p>
        </div>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="ss-scroll overflow-x-auto">
            <table class="w-full text-left text-xs">
            <thead>
                <tr class="border-b text-[10px] uppercase text-slate-400">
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
                <tr class="border-b border-slate-50 dark:border-slate-800">
                    <td class="py-3 font-bold">{{ $ref->referrer->name ?? 'N/A' }}<br><span class="text-[10px] text-slate-400">{{ $ref->referrer->email ?? '' }}</span></td>
                    <td class="py-3">{{ $ref->referred->name ?? 'User #'.$ref->referred_id }}<br><span class="text-[10px] text-slate-400">{{ $ref->referred->email ?? '' }}</span></td>
                    <td class="py-3 font-mono font-bold">{{ $ref->referral_code }}</td>
                    <td class="py-3">{{ $ref->created_at->format('M d, Y') }}</td>
                    <td class="py-3">@if($ref->signup_bonus_credited)<span class="rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-bold text-green-600">Paid</span>@else<span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-600">Pending</span>@endif</td>
                    <td class="py-3">@if($ref->monthly_bonus_credited)₦{{ number_format($ref->monthly_bonus_amount, 2) }}@else<span class="text-slate-400">{{ $ref->eligible_for_monthly_at?->diffForHumans() }}</span>@endif</td>
                    <td class="py-3 text-[11px]">{{ $ref->eligible_for_monthly_at?->format('M d, Y') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        <div class="mt-4">{{ $referrals->links() }}</div>
    </div>
</div>
@endsection
