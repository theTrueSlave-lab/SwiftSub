@extends('admin.layouts.admin')

@section('title', 'All Transactions')

@section('content')
<div class="space-y-4">
    <div>
        <h1 class="text-lg font-extrabold text-slate-800 dark:text-white">All Transactions</h1>
        <p class="text-xs text-[var(--color-body)]">Every transaction on the platform, with full vendor payloads.</p>
    </div>

    <form method="GET" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search reference or user email…"
               class="flex-1 rounded-xl border-0 bg-white px-4 py-2.5 text-xs shadow-card outline-none min-w-[180px] dark:bg-slate-900">
        <select name="type" class="rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold shadow-card dark:bg-slate-900">
            <option value="">All services</option>
            @foreach (['deposit', 'data', 'airtime', 'cable', 'electricity', 'education', 'adjustment'] as $t)
                <option value="{{ $t }}" {{ request('type') === $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold shadow-card dark:bg-slate-900">
            <option value="">All statuses</option>
            @foreach (['pending', 'successful', 'failed', 'refunded'] as $st)
                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        <button class="rounded-xl bg-brand-800 px-4 py-2.5 text-xs font-bold text-white">Filter</button>
    </form>

    <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="ss-scroll overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)] dark:bg-slate-800/80">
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
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($transactions as $tx)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                            <td class="px-5 py-3">
                                <p class="ss-num text-xs font-bold text-slate-700 dark:text-slate-200">{{ $tx->reference }}</p>
                                @if ($tx->external_reference)<p class="ss-num text-[11px] text-[var(--color-body)]">{{ $tx->external_reference }}</p>@endif
                            </td>
                            <td class="px-5 py-3">
                                <p class="text-xs font-bold text-slate-700 dark:text-slate-200">{{ $tx->user?->name }}</p>
                                <p class="text-[11px] text-[var(--color-body)]">{{ $tx->user?->email }}</p>
                            </td>
                            <td class="px-5 py-3"><span class="rounded-full bg-slate-100 px-2 py-px text-[11px] font-extrabold uppercase text-slate-500 dark:bg-slate-800">{{ $tx->service_type }}</span></td>
                            <td class="px-5 py-3 text-right text-xs font-extrabold text-slate-700 dark:text-slate-200"><x-ui.money :amount="$tx->service_type === 'deposit' ? $tx->amount : $tx->total_debited" /></td>
                            <td class="px-5 py-3"><x-ui.status-pill :status="$tx->status" /></td>
                            <td class="px-5 py-3 text-[11px] text-[var(--color-body)]">{{ $tx->created_at->format('d M Y, H:i') }}</td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('admin.transactions.show', $tx) }}" class="rounded-lg bg-slate-100 px-3 py-1.5 text-[11px] font-bold text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300">View</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{ $transactions->links() }}
</div>
@endsection
