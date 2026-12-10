@extends('layouts.app')

@section('title', 'Transaction History')

@section('content')
<div class="mx-auto max-w-5xl">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-800 dark:text-white">Transaction History</h1>
            <p class="text-xs text-[var(--color-body)]">Every debit, credit and reversal on your account.</p>
        </div>

        <form method="GET" class="flex flex-wrap items-center gap-2">
            <x-ui.select name="type" aria-label="Filter by service" class="w-auto">
                <option value="">All services</option>
                @foreach (['deposit', 'data', 'airtime', 'cable', 'electricity', 'education', 'adjustment'] as $t)
                    <option value="{{ $t }}" @selected(request('type') === $t)>{{ ucfirst($t) }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.select name="status" aria-label="Filter by status">
                <option value="">All statuses</option>
                @foreach (['pending', 'processing', 'successful', 'failed', 'refunded'] as $s)
                    <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </x-ui.select>

            <input type="date" name="from" value="{{ request('from') }}" aria-label="From date"
                   class="tap-target rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2.5 text-base sm:text-sm">
            <input type="date" name="to" value="{{ request('to') }}" aria-label="To date"
                   class="tap-target rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2.5 text-base sm:text-sm">

            <button type="submit" class="tap-target rounded-xl bg-brand-800 px-4 py-2.5 text-sm font-bold text-white">Filter</button>

            <div class="flex gap-1">
                <button name="export" value="csv" class="tap-target rounded-xl bg-slate-800 px-3 py-2.5 text-sm font-bold text-white">CSV</button>
                <button name="export" value="pdf" class="tap-target rounded-xl bg-slate-600 px-3 py-2.5 text-sm font-bold text-white">PDF</button>
            </div>
        </form>
    </div>

    @if ($transactions->isEmpty())
        <x-ui.empty-state title="No transactions yet"
                          description="Your purchases and deposits will appear here with their live status." />
    @else
        <div class="space-y-3">
            @foreach ($transactions as $tx)
                <a href="{{ route('transactions.show', $tx) }}"
                   class="flex items-center gap-4 rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-card transition hover:border-brand-700/30 dark:hover:border-brand-500/40">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl text-lg
                        {{ $tx->service_type === 'deposit' ? 'bg-accent-50 dark:bg-accent-500/10' : 'bg-brand-50 dark:bg-brand-500/10' }}">
                        {{ ['deposit' => '💰', 'data' => '📶', 'airtime' => '📱', 'cable' => '📺', 'electricity' => '⚡', 'education' => '🎓'][$tx->service_type] ?? '🧾' }}
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="truncate text-sm font-extrabold capitalize text-slate-800 dark:text-white">{{ $tx->service_type }}</p>
                            <x-ui.status-pill :status="$tx->status" />
                        </div>
                        <p class="truncate text-[11px] text-[var(--color-body)]">
                            {{ $tx->recipient_details['bundle'] ?? $tx->recipient_details['type'] ?? $tx->recipient_details['exam'] ?? ($tx->service_type === 'deposit' ? 'PaymentPoint transfer' : '—') }}
                            @if ($tx->recipient_details['phone'] ?? null) · {{ $tx->recipient_details['phone'] }} @endif
                        </p>
                        <p class="ss-num truncate text-[11px] text-[var(--color-body)]">{{ $tx->reference }} · {{ $tx->created_at->format('d M Y, H:i') }}</p>
                    </div>

                    <div class="shrink-0 text-right">
                        <p class="text-sm font-extrabold {{ $tx->service_type === 'deposit' ? 'text-[var(--color-primary)]' : 'text-slate-800 dark:text-white' }}">
                            {{ $tx->service_type === 'deposit' ? '+' : '−' }}
                            <x-ui.money :amount="$tx->service_type === 'deposit' ? $tx->amount : $tx->total_debited" />
                        </p>
                        @if ($tx->status === 'refunded')
                            <p class="text-[11px] font-bold text-sky-600">Money returned</p>
                        @elseif ($tx->status === 'processing')
                            <p class="text-[11px] font-bold text-amber-600">Confirming…</p>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-5">{{ $transactions->links() }}</div>
    @endif
</div>
@endsection
