@extends('layouts.app')

@section('title', 'Transaction History')

@section('content')
<div class="mx-auto max-w-5xl">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-[var(--ss-ink)]">Transaction History</h1>
            <p class="text-xs text-[var(--ss-body)]">Every debit, credit and reversal on your account.</p>
        </div>

        <form method="GET" class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
            <div class="w-full sm:w-40">
                <x-ui.select name="type" aria-label="Filter by service">
                    <option value="">All services</option>
                    @foreach (['deposit', 'data', 'airtime', 'cable', 'electricity', 'education', 'adjustment'] as $t)
                        <option value="{{ $t }}" @selected(request('type') === $t)>{{ ucfirst($t) }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <div class="w-full sm:w-40">
                <x-ui.select name="status" aria-label="Filter by status">
                    <option value="">All statuses</option>
                    @foreach (['pending', 'processing', 'successful', 'failed', 'refunded'] as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </x-ui.select>
            </div>

            <input type="date" name="from" value="{{ request('from') }}" aria-label="From date"
                   class="ss-control w-full sm:w-auto">
            <input type="date" name="to" value="{{ request('to') }}" aria-label="To date"
                   class="ss-control w-full sm:w-auto">

            <x-ui.button type="submit">Filter</x-ui.button>

            <div class="flex gap-1">
                <x-ui.button type="submit" name="export" value="csv" variant="outline">CSV</x-ui.button>
                <x-ui.button type="submit" name="export" value="pdf" variant="outline">PDF</x-ui.button>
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
                   class="flex min-h-[44px] items-center gap-4 rounded-[var(--ss-radius-lg)] bg-[var(--ss-surface)] p-4 shadow-card transition hover:shadow-float">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-surface-2)] text-lg" aria-hidden="true">
                        {{ ['deposit' => '💰', 'data' => '📶', 'airtime' => '📱', 'cable' => '📺', 'electricity' => '⚡', 'education' => '🎓'][$tx->service_type] ?? '🧾' }}
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="truncate text-sm font-extrabold capitalize text-[var(--ss-ink)]">{{ $tx->service_type }}</p>
                            <x-ui.status-pill :status="$tx->status" />
                        </div>
                        <p class="truncate text-[11px] text-[var(--ss-body)]">
                            {{ $tx->recipient_details['bundle'] ?? $tx->recipient_details['type'] ?? $tx->recipient_details['exam'] ?? ($tx->service_type === 'deposit' ? 'PaymentPoint transfer' : '—') }}
                            @if ($tx->recipient_details['phone'] ?? null) · {{ $tx->recipient_details['phone'] }} @endif
                        </p>
                        <p class="ss-num truncate text-[11px] text-[var(--ss-muted)]">{{ $tx->reference }} · {{ $tx->created_at->format('d M Y, H:i') }}</p>
                    </div>

                    <div class="shrink-0 text-right">
                        <p class="text-sm font-extrabold {{ $tx->service_type === 'deposit' ? 'text-[var(--ss-primary-ink)]' : 'text-[var(--ss-ink)]' }}">
                            {{ $tx->service_type === 'deposit' ? '+' : '−' }}
                            <x-ui.money :amount="$tx->service_type === 'deposit' ? $tx->amount : $tx->total_debited" />
                        </p>
                        @if ($tx->status === 'refunded')
                            <p class="text-[11px] font-bold text-[var(--ss-trust-ink)]">Money returned</p>
                        @elseif ($tx->status === 'processing')
                            <p class="text-[11px] font-bold text-[var(--ss-warning-ink)]">Confirming…</p>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-5">
            <x-ui.pagination :paginator="$transactions" label="Transaction history pages" />
        </div>
    @endif
</div>
@endsection
