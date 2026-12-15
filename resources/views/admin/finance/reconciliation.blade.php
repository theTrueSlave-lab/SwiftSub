@extends('admin.layouts.admin')

@section('title', 'Reconciliation')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-[var(--ss-ink)]">Reconciliation Issues</h1>
            <p class="text-xs text-[var(--ss-body)]">Flagged by finance:reconcile daily</p>
        </div>
        <form method="POST" action="{{ route('admin.reconciliation.run') }}">
            @csrf
            <button class="min-h-11 rounded-xl bg-[var(--ss-brand)] px-4 py-2 text-xs font-bold text-[var(--ss-on-brand)]">Run Reconcile Now</button>
        </form>
    </div>

    @if(session('admin.success'))
        <div class="rounded-2xl bg-[var(--ss-primary-soft)] p-3 text-xs font-bold text-[var(--ss-primary-ink)]">{{ session('admin.success') }}</div>
    @endif

    <x-ui.table-region label="Reconciliation issues">
        <table class="w-full min-w-[860px] text-left text-xs">
            <thead class="bg-[var(--ss-surface-2)] text-[11px] uppercase text-[var(--ss-body)]">
                <tr>
                    <th class="px-4 py-2">Type</th>
                    <th class="px-4 py-2">Ref</th>
                    <th class="px-4 py-2">User</th>
                    <th class="px-4 py-2 text-right">Amount</th>
                    <th class="px-4 py-2">Provider</th>
                    <th class="px-4 py-2">Status</th>
                    <th class="px-4 py-2">Date</th>
                    <th class="px-4 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--ss-border)]">
                @foreach($issues as $issue)
                    <tr class="{{ $issue->status==='open' ? 'bg-[var(--ss-warning-soft)]' : '' }}">
                        <td class="px-4 py-2">
                            <span class="rounded-full px-2 py-px text-[11px] font-bold uppercase {{ $issue->type==='paid_not_credited' ? 'bg-[var(--ss-danger-strong)] text-[var(--ss-on-danger-strong)]' : 'bg-[var(--ss-warning-soft)] text-[var(--ss-warning-ink)]' }}">{{ $issue->type }}</span>
                        </td>
                        <td class="px-4 py-2 font-mono text-[11px] text-[var(--ss-body)]">{{ $issue->reference }}</td>
                        <td class="px-4 py-2 text-[var(--ss-body)]">{{ $issue->user?->email ?? $issue->user_id ?? '—' }}</td>
                        <td class="px-4 py-2 text-right font-bold text-[var(--ss-ink)]">₦{{ number_format($issue->amount ?? 0,2) }}</td>
                        <td class="px-4 py-2 text-[var(--ss-body)]">{{ $issue->provider ?? '—' }}</td>
                        <td class="px-4 py-2"><x-ui.status-pill :status="$issue->status==='open' ? 'pending' : 'successful'" /></td>
                        <td class="px-4 py-2 text-[11px] text-[var(--ss-body)]">{{ $issue->created_at->format('d M H:i') }}</td>
                        <td class="px-4 py-2 text-right">
                            @if($issue->status==='open')
                                <form method="POST" action="{{ route('admin.reconciliation.resolve', $issue) }}" class="inline">
                                    @csrf
                                    <button class="ss-table-action bg-[var(--ss-primary)] text-[var(--ss-on-primary)]">Resolve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.reconciliation.ignore', $issue) }}" class="inline">
                                    @csrf
                                    <button class="ss-table-action bg-[var(--ss-surface-3)] text-[var(--ss-ink)]">Ignore</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td colspan="8" class="px-4 pb-3 text-[11px] text-[var(--ss-muted)]">{{ $issue->description }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.table-region>

    <div><x-ui.pagination :paginator="$issues" /></div>
</div>
@endsection
