@extends('admin.layouts.admin')

@section('title', 'Transaction '.$transaction->reference)

@section('content')
<div class="space-y-5">
    <a href="{{ route('admin.transactions.index') }}" class="text-xs font-bold text-slate-400 hover:text-brand-700 dark:hover:text-white">← All transactions</a>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card lg:col-span-2 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="ss-num text-lg font-extrabold text-slate-800 dark:text-white">{{ $transaction->reference }}</p>
                    <p class="text-xs text-slate-400">{{ $transaction->created_at->format('d M Y, H:i:s') }} · IP {{ $transaction->ip_address ?? '—' }}</p>
                </div>
                <span class="rounded-full px-3 py-1 text-[10px] font-extrabold uppercase
                    {{ $transaction->status === 'successful' ? 'bg-accent-50 text-accent-600' : ($transaction->status === 'pending' ? 'bg-amber-100 text-amber-600' : 'bg-rose-100 text-rose-500') }}">
                    {{ $transaction->status }}
                </span>
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                <div><dt class="text-[10px] font-bold uppercase text-slate-400">User</dt>
                    <dd class="mt-0.5 font-bold text-slate-700 dark:text-slate-200">{{ $transaction->user?->name }}<br><span class="text-xs font-normal text-slate-400">{{ $transaction->user?->email }}</span></dd></div>
                <div><dt class="text-[10px] font-bold uppercase text-slate-400">Service</dt>
                    <dd class="mt-0.5 font-bold capitalize text-slate-700 dark:text-slate-200">{{ $transaction->service_type }}</dd></div>
                <div><dt class="text-[10px] font-bold uppercase text-slate-400">External ref</dt>
                    <dd class="ss-num mt-0.5 text-xs text-slate-500">{{ $transaction->external_reference ?? '—' }}</dd></div>
                <div><dt class="text-[10px] font-bold uppercase text-slate-400">Amount</dt>
                    <dd class="ss-num mt-0.5 font-extrabold text-slate-700 dark:text-slate-200">₦{{ number_format((float) $transaction->amount, 2) }}</dd></div>
                <div><dt class="text-[10px] font-bold uppercase text-slate-400">Fee / Discount</dt>
                    <dd class="ss-num mt-0.5 text-slate-500">₦{{ number_format((float) $transaction->fee, 2) }} / ₦{{ number_format((float) $transaction->discount, 2) }}</dd></div>
                <div><dt class="text-[10px] font-bold uppercase text-slate-400">Total debited</dt>
                    <dd class="ss-num mt-0.5 font-extrabold text-accent-500">₦{{ number_format((float) $transaction->total_debited, 2) }}</dd></div>
            </dl>

            <div class="mt-4 rounded-2xl bg-slate-50 p-4 dark:bg-slate-800/60">
                <p class="text-[10px] font-bold uppercase text-slate-400">Recipient details</p>
                <pre class="ss-scroll mt-2 overflow-x-auto text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">{{ json_encode($transaction->recipient_details, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </div>
        </div>

        <div class="space-y-4">
            <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">Vendor response payload</p>
                <div class="ss-scroll mt-2 max-h-72 overflow-auto rounded-2xl bg-slate-900 p-4">
                    <pre class="text-[10px] leading-relaxed text-accent-300">{{ json_encode($transaction->vendor_response_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>
                @if ($transaction->vendor_response_payload['auto_reversed'] ?? false)
                    <p class="mt-3 rounded-xl bg-accent-50 px-3 py-2 text-[11px] font-bold text-accent-600 dark:bg-accent-500/10">
                        ↩︎ This failure was auto-reversed — wallet refunded in full.
                    </p>
                @endif
            </div>

            <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">Linked ledger entries</p>
                <div class="mt-2 space-y-2">
                    @forelse ($ledger as $e)
                        <div class="rounded-xl bg-slate-50 px-3 py-2.5 text-[11px] dark:bg-slate-800/60">
                            <p class="ss-num font-extrabold {{ $e->type === 'credit' ? 'text-accent-500' : 'text-rose-500' }}">{{ strtoupper($e->type) }} ₦{{ number_format((float) $e->amount, 2) }}</p>
                            <p class="text-slate-400">{{ $e->description }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">No ledger entries (deposit-adjustment records live in the user ledger).</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
