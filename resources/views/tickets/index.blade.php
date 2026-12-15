@extends('layouts.app')

@section('title', 'Support & Disputes')

@section('content')
<div class="mx-auto max-w-3xl space-y-4">
    <div>
        <h1 class="text-xl font-extrabold text-[var(--ss-ink)]">Support &amp; Disputes</h1>
        <p class="text-xs text-[var(--ss-body)]">Every ticket you've raised, with our replies. Raise new ones from a transaction's detail page.</p>
    </div>

    @if (session('purchase.success'))
        <div class="rounded-[var(--ss-radius-md)] bg-[var(--ss-primary-soft)] px-4 py-3 text-xs font-bold text-[var(--ss-primary-ink)]">{{ session('purchase.success') }}</div>
    @endif

    @if ($tickets->isEmpty())
        <x-ui.empty-state title="No tickets yet"
                          description='Open a transaction from your history and hit "Raise dispute" if anything goes wrong.'>
            <x-slot:icon><span class="text-3xl" aria-hidden="true">🎫</span></x-slot:icon>
            <x-ui.button :href="route('transactions.index')" variant="secondary">Transaction history →</x-ui.button>
        </x-ui.empty-state>
    @else
        <div class="space-y-3">
            @foreach ($tickets as $t)
                @php($pill = match ($t->status) {
                    'open' => 'ss-pill-warning',
                    'answered' => 'ss-pill-success',
                    default => 'ss-pill-neutral',
                })
                <x-ui.card>
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="min-w-0 break-words text-sm font-extrabold text-[var(--ss-ink)]">{{ $t->subject }}</p>
                        <span class="ss-pill {{ $pill }}">{{ $t->status }}</span>
                        <span class="ml-auto text-[11px] text-[var(--ss-muted)]">#{{ $t->id }} · {{ $t->created_at->format('d M Y, H:i') }}</span>
                    </div>

                    <p class="mt-2 break-words text-xs text-[var(--ss-body)]">{{ $t->message }}</p>

                    @if ($t->transaction)
                        <a href="{{ route('transactions.show', $t->transaction) }}" class="ss-num mt-1 inline-flex min-h-[44px] items-center break-all text-[11px] font-bold text-[var(--ss-primary-ink)] hover:underline">
                            → {{ $t->transaction->reference }} (<x-ui.money :amount="$t->transaction->total_debited" />)
                        </a>
                    @endif

                    @if ($t->admin_reply)
                        <div class="mt-3 rounded-[var(--ss-radius-md)] bg-[var(--ss-surface-2)] px-4 py-3 text-xs">
                            <p class="font-bold text-[var(--ss-ink)]">SwiftSub support replied:</p>
                            <p class="mt-1 break-words text-[var(--ss-body)]">{{ $t->admin_reply }}</p>
                            <p class="mt-1 text-[11px] text-[var(--ss-muted)]">{{ $t->replied_at?->format('d M Y, H:i') }}</p>
                        </div>
                    @elseif ($t->status === 'open')
                        <p class="mt-3 text-[11px] font-semibold text-[var(--ss-warning-ink)]">⏳ Awaiting our reply…</p>
                    @endif
                </x-ui.card>
            @endforeach
        </div>

        <x-ui.pagination :paginator="$tickets" label="Support ticket pages" />
    @endif
</div>
@endsection
