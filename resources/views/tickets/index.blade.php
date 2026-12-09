@extends('layouts.app')

@section('title', 'Support & Disputes')

@section('content')
<div class="mx-auto max-w-3xl space-y-4">
    <div>
        <h1 class="text-xl font-extrabold text-slate-800 dark:text-white">Support &amp; Disputes</h1>
        <p class="text-xs text-slate-400">Every ticket you've raised, with our replies. Raise new ones from a transaction's detail page.</p>
    </div>

    @if (session('purchase.success'))
        <div class="rounded-2xl bg-accent-50 px-4 py-3 text-xs font-bold text-accent-600 dark:bg-accent-500/10">{{ session('purchase.success') }}</div>
    @endif

    @if ($tickets->isEmpty())
        <div class="rounded-3xl border border-dashed border-slate-300 bg-white/50 p-10 text-center dark:border-slate-700 dark:bg-slate-900/50">
            <span class="text-3xl">🎫</span>
            <p class="mt-3 text-sm font-bold text-slate-600 dark:text-slate-300">No tickets yet</p>
            <p class="mt-1 text-xs text-slate-400">Open a transaction from your history and hit "Raise dispute" if anything goes wrong.</p>
            <a href="{{ route('transactions.index') }}" class="mt-4 inline-block rounded-xl bg-brand-800 px-5 py-2.5 text-xs font-bold text-white">Transaction history →</a>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($tickets as $t)
                <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-sm font-extrabold text-slate-800 dark:text-white">{{ $t->subject }}</p>
                        <span class="rounded-full px-2 py-px text-[9px] font-extrabold uppercase
                            {{ $t->status === 'open' ? 'bg-amber-100 text-amber-600' : ($t->status === 'answered' ? 'bg-accent-50 text-accent-600' : 'bg-slate-200 text-slate-500') }}">
                            {{ $t->status }}
                        </span>
                        <span class="ml-auto text-[10px] text-slate-400">#{{ $t->id }} · {{ $t->created_at->format('d M Y, H:i') }}</span>
                    </div>

                    <p class="mt-2 text-xs text-slate-500 dark:text-slate-300">{{ $t->message }}</p>

                    @if ($t->transaction)
                        <a href="{{ route('transactions.show', $t->transaction) }}" class="ss-num mt-2 inline-block text-[11px] font-bold text-brand-700 hover:underline dark:text-brand-300">
                            → {{ $t->transaction->reference }} (₦{{ number_format((float) $t->transaction->total_debited, 2) }})
                        </a>
                    @endif

                    @if ($t->admin_reply)
                        <div class="mt-3 rounded-2xl bg-brand-50 px-4 py-3 text-xs dark:bg-brand-500/10">
                            <p class="font-bold text-brand-700 dark:text-brand-300">SwiftSub support replied:</p>
                            <p class="mt-1 text-slate-600 dark:text-slate-300">{{ $t->admin_reply }}</p>
                            <p class="mt-1 text-[10px] text-slate-400">{{ $t->replied_at?->format('d M Y, H:i') }}</p>
                        </div>
                    @elseif ($t->status === 'open')
                        <p class="mt-3 text-[11px] font-semibold text-amber-500">⏳ Awaiting our reply…</p>
                    @endif
                </div>
            @endforeach
        </div>

        <div>{{ $tickets->links() }}</div>
    @endif
</div>
@endsection
