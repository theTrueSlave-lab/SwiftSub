@extends('admin.layouts.admin')

@section('title', 'Reconciliation')

@section('content')
<div class="space-y-4">
    <div class="flex justify-between items-center">
        <div><h1 class="text-lg font-extrabold">Reconciliation Issues</h1><p class="text-xs text-[var(--color-body)]">Flagged by finance:reconcile daily</p></div>
        <form method="POST" action="{{ route('admin.reconciliation.run') }}">@csrf<button class="rounded-xl bg-brand-800 px-4 py-2 text-xs font-bold text-white">Run Reconcile Now</button></form>
    </div>

    @if(session('admin.success'))<div class="rounded-2xl bg-emerald-50 p-3 text-xs font-bold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">{{ session('admin.success') }}</div>@endif

    <div class="overflow-hidden rounded-3xl border bg-white dark:bg-slate-900 dark:border-slate-800">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-[11px] uppercase text-[var(--color-body)] dark:bg-slate-800"><tr><th class="px-4 py-2">Type</th><th class="px-4 py-2">Ref</th><th class="px-4 py-2">User</th><th class="px-4 py-2 text-right">Amount</th><th class="px-4 py-2">Provider</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Date</th><th></th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($issues as $issue)
                    <tr class="{{ $issue->status==='open' ? 'bg-amber-50/50 dark:bg-amber-500/5' : '' }}">
                        <td class="px-4 py-2"><span class="rounded-full px-2 py-px text-[11px] font-bold uppercase {{ $issue->type==='paid_not_credited' ? 'bg-rose-100 text-rose-600' : 'bg-amber-100 text-amber-700' }} dark:bg-rose-500/15 dark:text-rose-300 dark:text-amber-300">{{ $issue->type }}</span></td>
                        <td class="px-4 py-2 font-mono text-[11px]">{{ $issue->reference }}</td>
                        <td class="px-4 py-2">{{ $issue->user?->email ?? $issue->user_id ?? '—' }}</td>
                        <td class="px-4 py-2 text-right font-bold">₦{{ number_format($issue->amount ?? 0,2) }}</td>
                        <td class="px-4 py-2">{{ $issue->provider ?? '—' }}</td>
                        <td class="px-4 py-2"><span class="text-[11px] font-bold uppercase {{ $issue->status==='open' ? 'text-amber-600' : 'text-emerald-600' }} dark:text-amber-300 dark:text-emerald-300">{{ $issue->status }}</span></td>
                        <td class="px-4 py-2 text-[11px] text-[var(--color-body)]">{{ $issue->created_at->format('d M H:i') }}</td>
                        <td class="px-4 py-2 text-right">
                            @if($issue->status==='open')
                                <form method="POST" action="{{ route('admin.reconciliation.resolve', $issue) }}" class="inline">@csrf<button class="rounded-lg bg-emerald-500 px-3 py-1 text-[11px] font-bold text-white">Resolve</button></form>
                                <form method="POST" action="{{ route('admin.reconciliation.ignore', $issue) }}" class="inline">@csrf<button class="rounded-lg bg-slate-200 px-3 py-1 text-[11px] font-bold">Ignore</button></form>
                            @endif
                        </td>
                    </tr>
                    <tr><td colspan="8" class="px-4 pb-3 text-[11px] text-slate-500">{{ $issue->description }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">{{ $issues->links() }}</div>
    </div>
</div>
@endsection
