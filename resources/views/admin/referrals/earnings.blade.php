@extends('admin.layouts.admin')

@section('title', 'Referral Earnings')

@section('content')
<div class="space-y-4">
    <h1 class="text-lg font-extrabold">Referral Earnings</h1>
    
    <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
        <x-ui.table-region label="Referral earnings">
            <table class="w-full text-left text-xs">
            <thead>
                <tr class="border-b text-[11px] uppercase text-[var(--ss-muted)]">
                    <th class="pb-2">Referrer</th>
                    <th class="pb-2">Referred</th>
                    <th class="pb-2">Type</th>
                    <th class="pb-2">Amount</th>
                    <th class="pb-2">Reference</th>
                    <th class="pb-2">Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach($earnings as $earn)
                <tr class="border-b border-[var(--ss-border)]">
                    <td class="py-3 font-bold">{{ $earn->user->name ?? 'N/A' }}</td>
                    <td class="py-3">{{ $earn->referred->name ?? 'User #'.$earn->referred_id }}</td>
                    <td class="py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $earn->type === 'signup_bonus' ? 'bg-[var(--ss-primary-soft)] text-[var(--ss-primary-ink)]' : 'bg-[var(--ss-surface-2)] text-[var(--ss-muted)]' }}">{{ $earn->type }}</span></td>
                    <td class="py-3 font-bold text-[var(--ss-primary-ink)]">₦{{ number_format($earn->amount, 2) }}</td>
                    <td class="py-3 font-mono text-[11px]">{{ $earn->reference }}</td>
                    <td class="py-3">{{ $earn->created_at->format('M d, Y H:i') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </x-ui.table-region>
        <div class="mt-4"><x-ui.pagination :paginator="$earnings" /></div>
    </div>
</div>
@endsection
