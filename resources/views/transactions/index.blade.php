@extends('layouts.app')

@section('title', 'Transaction History')

@section('content')
<div class="mx-auto max-w-5xl">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-800 dark:text-white">Transaction History</h1>
            <p class="text-xs text-slate-400">Every debit, credit and reversal on your account.</p>
        </div>

        <form method="GET" class="flex flex-wrap items-center gap-2">
            <select name="type" class="rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold shadow-card outline-none dark:bg-slate-900">
                <option value="">All services</option>
                @foreach (['deposit', 'data', 'airtime', 'cable', 'electricity', 'education', 'adjustment'] as $t)
                    <option value="{{ $t }}" {{ request('type') === $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold shadow-card outline-none dark:bg-slate-900">
                <option value="">All statuses</option>
                @foreach (['pending', 'successful', 'failed', 'refunded'] as $s)
                    <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ request('from') }}" class="rounded-xl border-0 bg-white px-3 py-2.5 text-xs shadow-card dark:bg-slate-900" placeholder="From">
            <input type="date" name="to" value="{{ request('to') }}" class="rounded-xl border-0 bg-white px-3 py-2.5 text-xs shadow-card dark:bg-slate-900" placeholder="To">
            <button class="rounded-xl bg-brand-800 px-4 py-2.5 text-xs font-bold text-white">Filter</button>
            <div class="flex gap-1">
                <button name="export" value="csv" class="rounded-xl bg-slate-800 px-3 py-2.5 text-xs font-bold text-white">CSV</button>
                <button name="export" value="pdf" class="rounded-xl bg-slate-600 px-3 py-2.5 text-xs font-bold text-white">PDF</button>
            </div>
        </form>
    </div>

    @if ($transactions->isEmpty())
        <div class="rounded-3xl border border-dashed border-slate-300 bg-white/50 p-12 text-center dark:border-slate-700 dark:bg-slate-900/50">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800">
                <svg class="h-6 w-6 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </span>
            <p class="mt-4 text-sm font-bold text-slate-600 dark:text-slate-300">No transactions yet</p>
            <p class="mt-1 text-xs text-slate-400">Your purchases and deposits will appear here.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($transactions as $tx)
                <div class="flex items-center gap-4 rounded-3xl border border-slate-200/70 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl text-lg
                        {{ $tx->service_type === 'deposit' ? 'bg-accent-50 dark:bg-accent-500/10' : 'bg-brand-50 dark:bg-brand-500/10' }}">
                        {{ ['deposit' => '💰', 'data' => '📶', 'airtime' => '📱', 'cable' => '📺', 'electricity' => '⚡', 'education' => '🎓'][$tx->service_type] ?? '🧾' }}
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <p class="truncate text-sm font-extrabold capitalize text-slate-800 dark:text-white">{{ $tx->service_type }}</p>
                            <span class="rounded-full px-2 py-px text-[9px] font-extrabold uppercase tracking-wide
                                {{ $tx->status === 'successful' ? 'bg-accent-50 text-accent-600' : ($tx->status === 'pending' ? 'bg-amber-100 text-amber-600' : ($tx->status === 'refunded' ? 'bg-sky-100 text-sky-600' : 'bg-rose-100 text-rose-500')) }}">
                                {{ $tx->status }}
                            </span>
                        </div>
                        <p class="truncate text-[11px] text-slate-400">
                            {{ $tx->recipient_details['bundle'] ?? $tx->recipient_details['type'] ?? $tx->recipient_details['exam'] ?? ($tx->service_type === 'deposit' ? 'PaymentPoint transfer' : '—') }}
                            @if ($tx->recipient_details['phone'] ?? null) · {{ $tx->recipient_details['phone'] }} @endif
                        </p>
                        <a href="{{ route('transactions.show', $tx) }}" class="ss-num text-[10px] text-slate-400 underline-offset-2 hover:text-accent-500 hover:underline">{{ $tx->reference }} · {{ $tx->created_at->format('d M Y, H:i') }} →</a>
                    </div>

                    <div class="shrink-0 text-right">
                        <p class="ss-num text-sm font-extrabold {{ $tx->service_type === 'deposit' ? 'text-accent-500' : 'text-slate-800 dark:text-white' }}">
                            {{ $tx->service_type === 'deposit' ? '+' : '−' }}₦{{ number_format((float) ($tx->service_type === 'deposit' ? $tx->amount : $tx->total_debited), 2) }}
                        </p>
                        @if ($tx->status === 'refunded')
                            <p class="text-[10px] font-bold text-sky-500">refunded ✓ money back</p>
                        @elseif ($tx->status === 'failed' && ($tx->vendor_response_payload['auto_reversed'] ?? false))
                            <p class="text-[10px] font-bold text-accent-500">auto-reversed ✓</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-5">{{ $transactions->links() }}</div>
    @endif
</div>
@endsection
