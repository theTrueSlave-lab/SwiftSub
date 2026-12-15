@extends('admin.layouts.admin')

@section('title', 'Transaction '.$transaction->reference)

@section('content')
<div class="space-y-5">
    <a href="{{ route('admin.transactions.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-[var(--ss-body)] hover:text-[var(--ss-primary-ink)]">← All transactions</a>

    <div class="grid min-w-0 gap-4 lg:grid-cols-3">
        <div class="min-w-0 rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card lg:col-span-2">
            <div class="flex min-w-0 flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="ss-num text-lg font-extrabold text-[var(--ss-ink)]">{{ $transaction->reference }}</p>
                    <p class="text-xs text-[var(--ss-body)]">{{ $transaction->created_at->format('d M Y, H:i:s') }} · IP {{ $transaction->ip_address ?? '—' }}</p>
                </div>
                <x-ui.status-pill :status="$transaction->status" />
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                <div><dt class="text-[11px] font-bold uppercase text-[var(--ss-body)]">User</dt>
                    <dd class="mt-0.5 min-w-0 break-all font-bold text-[var(--ss-ink)]">{{ $transaction->user?->name }}<br><span class="text-xs font-normal text-[var(--ss-body)]">{{ $transaction->user?->email }}</span></dd></div>
                <div><dt class="text-[11px] font-bold uppercase text-[var(--ss-body)]">Service</dt>
                    <dd class="mt-0.5 font-bold capitalize text-[var(--ss-ink)]">{{ $transaction->service_type }}</dd></div>
                <div><dt class="text-[11px] font-bold uppercase text-[var(--ss-body)]">External ref</dt>
                    <dd class="ss-num mt-0.5 text-xs text-[var(--ss-muted)]">{{ $transaction->external_reference ?? '—' }}</dd></div>
                <div><dt class="text-[11px] font-bold uppercase text-[var(--ss-body)]">Amount</dt>
                    <dd class="ss-num mt-0.5 font-extrabold text-[var(--ss-ink)]">₦{{ number_format((float) $transaction->amount, 2) }}</dd></div>
                <div><dt class="text-[11px] font-bold uppercase text-[var(--ss-body)]">Fee / Discount</dt>
                    <dd class="ss-num mt-0.5 text-[var(--ss-muted)]">₦{{ number_format((float) $transaction->fee, 2) }} / ₦{{ number_format((float) $transaction->discount, 2) }}</dd></div>
                <div><dt class="text-[11px] font-bold uppercase text-[var(--ss-body)]">Total debited</dt>
                    <dd class="ss-num mt-0.5 font-extrabold text-[var(--ss-primary-ink)]">₦{{ number_format((float) $transaction->total_debited, 2) }}</dd></div>
            </dl>

            <div class="mt-4 rounded-2xl bg-[var(--ss-surface-2)] p-4">
                <p class="text-[11px] font-bold uppercase text-[var(--ss-body)]">Recipient details</p>
                <pre class="ss-code ss-scroll mt-2 max-h-72">{{ json_encode($transaction->recipient_details, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </div>
        </div>

        <div class="space-y-4">
            <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">Vendor response payload</p>
                <pre class="ss-code ss-scroll mt-2 max-h-72">{{ json_encode($transaction->vendor_response_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                @if ($transaction->vendor_response_payload['auto_reversed'] ?? false)
                    <p class="mt-3 rounded-xl bg-[var(--ss-primary-soft)] px-3 py-2 text-[11px] font-bold text-[var(--ss-primary-ink)]">
                        ↩︎ This failure was auto-reversed — wallet refunded in full.
                    </p>
                @endif
            </div>

            <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">Linked ledger entries</p>
                <div class="mt-2 space-y-2">
                    @forelse ($ledger as $e)
                        <div class="rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-[11px]">
                            <p class="ss-num font-extrabold {{ $e->type === 'credit' ? 'text-[var(--ss-primary-ink)]' : 'text-[var(--ss-danger-ink)]' }}">{{ strtoupper($e->type) }} ₦{{ number_format((float) $e->amount, 2) }}</p>
                            <p class="text-[var(--ss-body)]">{{ $e->description }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-[var(--ss-body)]">No ledger entries (deposit-adjustment records live in the user ledger).</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
