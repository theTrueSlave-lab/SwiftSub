@extends('admin.layouts.admin')

@section('title', 'Expenses')

@section('content')
<div class="space-y-5">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-lg font-extrabold">Expenses</h1>
            <p class="text-xs text-slate-400">Track gateway fees, hosting, SMS, other costs — total ₦{{ number_format($total,2) }}</p>
        </div>
    </div>

    <div class="rounded-3xl border bg-white p-5 dark:bg-slate-900 dark:border-slate-800">
        <form method="POST" action="{{ route('admin.expenses.store') }}" class="grid gap-3 sm:grid-cols-5">
            @csrf
            <select name="category" required class="rounded-xl bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                @foreach($categories as $k=>$label)
                    <option value="{{ $k }}">{{ $label }}</option>
                @endforeach
            </select>
            <input name="amount" type="number" step="0.01" required placeholder="Amount" class="rounded-xl bg-slate-100 px-3 py-2.5 text-xs dark:bg-slate-800">
            <input name="provider" placeholder="Provider (e.g. paymentpoint, hosting)" class="rounded-xl bg-slate-100 px-3 py-2.5 text-xs dark:bg-slate-800">
            <input name="expense_date" type="date" required value="{{ now()->format('Y-m-d') }}" class="rounded-xl bg-slate-100 px-3 py-2.5 text-xs dark:bg-slate-800">
            <input name="note" placeholder="Note" class="rounded-xl bg-slate-100 px-3 py-2.5 text-xs dark:bg-slate-800">
            <div class="sm:col-span-5"><button class="rounded-xl bg-brand-800 px-6 py-2.5 text-xs font-bold text-white">Add Expense</button></div>
        </form>
    </div>

    <form method="GET" class="flex gap-2">
        <select name="category" class="rounded-xl bg-white px-3 py-2 text-xs dark:bg-slate-900"><option value="">All categories</option>@foreach($categories as $k=>$l)<option value="{{ $k }}" {{ request('category')===$k?'selected':'' }}>{{ $l }}</option>@endforeach</select>
        <input type="date" name="from" value="{{ request('from') }}" class="rounded-xl bg-white px-3 py-2 text-xs dark:bg-slate-900">
        <input type="date" name="to" value="{{ request('to') }}" class="rounded-xl bg-white px-3 py-2 text-xs dark:bg-slate-900">
        <button class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-bold text-white">Filter</button>
    </form>

    <div class="overflow-hidden rounded-3xl border bg-white dark:bg-slate-900 dark:border-slate-800">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-[10px] uppercase text-slate-400 dark:bg-slate-800"><tr><th class="px-4 py-2">Date</th><th class="px-4 py-2">Category</th><th class="px-4 py-2">Provider</th><th class="px-4 py-2 text-right">Amount</th><th class="px-4 py-2">Note</th><th class="px-4 py-2">Ref</th><th></th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($expenses as $exp)
                    <tr>
                        <td class="px-4 py-2">{{ $exp->expense_date->format('Y-m-d') }}</td>
                        <td class="px-4 py-2"><span class="rounded-full bg-slate-100 px-2 py-px text-[9px] font-bold uppercase dark:bg-slate-800">{{ $exp->category }}</span></td>
                        <td class="px-4 py-2">{{ $exp->provider ?? '—' }}</td>
                        <td class="px-4 py-2 text-right font-extrabold">₦{{ number_format($exp->amount,2) }}</td>
                        <td class="px-4 py-2 text-[11px]">{{ $exp->note ?? '—' }}</td>
                        <td class="px-4 py-2 text-[10px] text-slate-400">{{ $exp->reference ?? '—' }}</td>
                        <td class="px-4 py-2 text-right">
                            <form method="POST" action="{{ route('admin.expenses.destroy', $exp) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="text-rose-500 font-bold">Delete</button></form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">{{ $expenses->links() }}</div>
    </div>
</div>
@endsection
