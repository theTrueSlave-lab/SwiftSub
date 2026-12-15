@extends('admin.layouts.admin')

@section('title', 'All Transactions')

@section('content')
<div class="space-y-4">
    <div>
        <h1 class="text-lg font-extrabold text-[var(--ss-ink)]">All Transactions</h1>
        <p class="text-xs text-[var(--ss-body)]">Every transaction on the platform, with full vendor payloads.</p>
    </div>

    <form method="GET" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search reference or user email…"
               class="flex-1 rounded-xl border-0 bg-[var(--ss-surface)] px-4 py-2.5 text-xs shadow-card outline-none min-w-[180px]">
        <select name="type" class="rounded-xl border-0 bg-[var(--ss-surface)] px-3 py-2.5 text-xs font-bold shadow-card">
            <option value="">All services</option>
            @foreach (['deposit', 'data', 'airtime', 'cable', 'electricity', 'education', 'adjustment'] as $t)
                <option value="{{ $t }}" {{ request('type') === $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-xl border-0 bg-[var(--ss-surface)] px-3 py-2.5 text-xs font-bold shadow-card">
            <option value="">All statuses</option>
            @foreach (['pending', 'successful', 'failed', 'refunded'] as $st)
                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        <button class="rounded-xl bg-[var(--ss-brand)] px-4 py-2.5 text-xs font-bold text-[var(--ss-on-brand)] min-h-11">Filter</button>
    </form>

    <x-ui.table-region label="All transactions">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead class="bg-[var(--ss-surface-2)] text-[11px] font-bold uppercase tracking-wider text-[var(--ss-body)]">
                    <tr>
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-5 py-3">User</th>
                        <th class="px-5 py-3">Service</th>
                        <th class="px-5 py-3 text-right">Amount</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--ss-border)]">
                    @foreach ($transactions as $tx)
                        <tr class="hover:bg-[var(--ss-surface-2)]">
                            <td class="px-5 py-3">
                                <p class="ss-num text-xs font-bold text-[var(--ss-ink)]">{{ $tx->reference }}</p>
                                @if ($tx->external_reference)<p class="ss-num text-[11px] text-[var(--ss-body)]">{{ $tx->external_reference }}</p>@endif
                            </td>
                            <td class="px-5 py-3">
                                <p class="text-xs font-bold text-[var(--ss-ink)]">{{ $tx->user?->name }}</p>
                                <p class="text-[11px] text-[var(--ss-body)]">{{ $tx->user?->email }}</p>
                            </td>
                            <td class="px-5 py-3"><span class="rounded-full bg-[var(--ss-surface-2)] px-2 py-px text-[11px] font-extrabold uppercase text-[var(--ss-muted)]">{{ $tx->service_type }}</span></td>
                            <td class="px-5 py-3 text-right text-xs font-extrabold text-[var(--ss-ink)]"><x-ui.money :amount="$tx->service_type === 'deposit' ? $tx->amount : $tx->total_debited" /></td>
                            <td class="px-5 py-3"><x-ui.status-pill :status="$tx->status" /></td>
                            <td class="px-5 py-3 text-[11px] text-[var(--ss-body)]">{{ $tx->created_at->format('d M Y, H:i') }}</td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('admin.transactions.show', $tx) }}" class="ss-table-action bg-[var(--ss-surface-2)] text-[var(--ss-body)] hover:bg-[var(--ss-surface-3)]">View</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
    </x-ui.table-region>

    <x-ui.pagination :paginator="$transactions" />
</div>
@endsection
