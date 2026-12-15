@extends('admin.layouts.admin')

@section('title', 'Expenses')

@section('content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-extrabold text-[var(--ss-ink)]">Expenses</h1>
            <p class="text-xs text-[var(--ss-muted)]">Track gateway fees, hosting, SMS, other costs — total ₦{{ number_format($total,2) }}</p>
        </div>
    </div>

    <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5">
        <form method="POST" action="{{ route('admin.expenses.store') }}" class="grid gap-3 sm:grid-cols-5">
            @csrf
            <select name="category" required class="min-h-11 rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold text-[var(--ss-ink)]">
                @foreach($categories as $k=>$label)
                    <option value="{{ $k }}">{{ $label }}</option>
                @endforeach
            </select>
            <input name="amount" type="number" step="0.01" required placeholder="Amount" class="min-h-11 rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs text-[var(--ss-ink)]">
            <input name="provider" placeholder="Provider (e.g. paymentpoint, hosting)" class="min-h-11 rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs text-[var(--ss-ink)]">
            <input name="expense_date" type="date" required value="{{ now()->format('Y-m-d') }}" class="min-h-11 rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs text-[var(--ss-ink)]">
            <input name="note" placeholder="Note" class="min-h-11 rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs text-[var(--ss-ink)]">
            <div class="sm:col-span-5">
                <button class="min-h-11 rounded-xl bg-[var(--ss-brand)] px-6 py-2.5 text-xs font-bold text-[var(--ss-on-brand)]">Add Expense</button>
            </div>
        </form>
    </div>

    <form method="GET" class="flex flex-wrap gap-2">
        <select name="category" class="min-h-11 rounded-xl bg-[var(--ss-surface)] px-3 py-2 text-xs text-[var(--ss-ink)]">
            <option value="">All categories</option>
            @foreach($categories as $k=>$l)
                <option value="{{ $k }}" {{ request('category')===$k?'selected':'' }}>{{ $l }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" class="min-h-11 rounded-xl bg-[var(--ss-surface)] px-3 py-2 text-xs text-[var(--ss-ink)]">
        <input type="date" name="to" value="{{ request('to') }}" class="min-h-11 rounded-xl bg-[var(--ss-surface)] px-3 py-2 text-xs text-[var(--ss-ink)]">
        <button class="min-h-11 rounded-xl bg-[var(--ss-surface-2)] px-4 py-2 text-xs font-bold text-[var(--ss-ink)]">Filter</button>
    </form>

    <x-ui.table-region label="Expenses">
        <table class="w-full min-w-[760px] text-left text-xs">
            <thead class="bg-[var(--ss-surface-2)] text-[11px] uppercase text-[var(--ss-muted)]">
                <tr>
                    <th class="px-4 py-2">Date</th>
                    <th class="px-4 py-2">Category</th>
                    <th class="px-4 py-2">Provider</th>
                    <th class="px-4 py-2 text-right">Amount</th>
                    <th class="px-4 py-2">Note</th>
                    <th class="px-4 py-2">Ref</th>
                    <th class="px-4 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--ss-border)]">
                @foreach($expenses as $exp)
                    <tr>
                        <td class="px-4 py-2 text-[var(--ss-body)]">{{ $exp->expense_date->format('Y-m-d') }}</td>
                        <td class="px-4 py-2"><span class="rounded-full bg-[var(--ss-surface-2)] px-2 py-px text-[11px] font-bold uppercase text-[var(--ss-body)]">{{ $exp->category }}</span></td>
                        <td class="px-4 py-2 text-[var(--ss-body)]">{{ $exp->provider ?? '—' }}</td>
                        <td class="px-4 py-2 text-right font-extrabold text-[var(--ss-ink)]">₦{{ number_format($exp->amount,2) }}</td>
                        <td class="px-4 py-2 text-[11px] text-[var(--ss-body)]">{{ $exp->note ?? '—' }}</td>
                        <td class="px-4 py-2 text-[11px] text-[var(--ss-muted)]">{{ $exp->reference ?? '—' }}</td>
                        <td class="px-4 py-2 text-right">
                            <form method="POST" action="{{ route('admin.expenses.destroy', $exp) }}" onsubmit="return confirm('Delete?')">
                                @csrf @method('DELETE')
                                <button class="ss-table-action text-[var(--ss-danger-ink)]">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ui.table-region>

    <div><x-ui.pagination :paginator="$expenses" /></div>
</div>
@endsection
