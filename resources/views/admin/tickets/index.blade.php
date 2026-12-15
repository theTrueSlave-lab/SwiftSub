@extends('admin.layouts.admin')

@section('title', 'Support Tickets')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-[var(--ss-ink)]">Support Tickets</h1>
            <p class="text-xs text-[var(--ss-body)]">Disputes &amp; enquiries — reply, then close when resolved.</p>
        </div>
        <form method="GET" class="flex gap-2">
            <select name="status" class="rounded-xl border-0 bg-[var(--ss-surface)] px-3 py-2.5 text-xs font-bold shadow-card">
                <option value="">All ({{ array_sum($counts) }})</option>
                <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open ({{ $counts['open'] }})</option>
                <option value="answered" {{ request('status') === 'answered' ? 'selected' : '' }}>Answered ({{ $counts['answered'] }})</option>
                <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed ({{ $counts['closed'] }})</option>
            </select>
            <button class="rounded-xl bg-[var(--ss-brand)] px-4 py-2.5 text-xs font-bold text-[var(--ss-on-brand)] min-h-11">Filter</button>
        </form>
    </div>

    @if ($tickets->isEmpty())
        <div class="rounded-3xl border border-dashed border-[var(--ss-border-strong)] p-10 text-center">
            <p class="text-sm font-bold text-[var(--ss-body)]">No tickets 🎉</p>
        </div>
    @endif

    @foreach ($tickets as $t)
        <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.status-pill :status="$t->status === 'answered' ? 'successful' : ($t->status === 'closed' ? 'refunded' : 'pending')" />
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">{{ $t->subject }}</p>
                <span class="ml-auto text-[11px] text-[var(--ss-body)]">#{{ $t->id }} · {{ $t->created_at->format('d M Y, H:i') }}</span>
            </div>

            <div class="mt-2 grid gap-2 text-xs sm:grid-cols-3">
                <p class="text-[var(--ss-muted)]"><span class="font-bold">From:</span> {{ $t->user?->name }} · {{ $t->user?->email }}</p>
                @if ($t->transaction)
                    <a href="{{ route('admin.transactions.show', $t->transaction) }}" class="ss-num inline-flex min-h-11 items-center font-bold text-[var(--ss-primary-ink)] hover:underline">
                        TX: {{ $t->transaction->reference }} ({{ $t->transaction->status }})
                    </a>
                @endif
            </div>

            <p class="mt-3 rounded-2xl bg-[var(--ss-surface-2)] px-4 py-3 text-xs text-[var(--ss-body)]">{{ $t->message }}</p>

            @if ($t->admin_reply)
                <p class="mt-2 rounded-2xl bg-[var(--ss-surface-2)] px-4 py-3 text-xs text-[var(--ss-body)]">
                    <span class="font-bold text-[var(--ss-primary-ink)]">Last reply:</span> {{ $t->admin_reply }}
                </p>
            @endif

            <form method="POST" action="{{ route('admin.tickets.reply', $t) }}" class="mt-3 space-y-2">
                @csrf
                <textarea name="admin_reply" rows="2" required maxlength="4000" placeholder="Write a reply the user will see on their ticket page…"
                          class="w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-4 py-3 text-xs outline-none focus:ring-2 focus:ring-[var(--ss-primary)]"></textarea>
                @error('admin_reply') <p class="text-[11px] font-semibold text-[var(--ss-danger-ink)]">{{ $message }}</p> @enderror
                <div class="flex gap-2">
                    <button class="min-h-11 rounded-xl bg-[var(--ss-brand)] px-5 py-2.5 text-xs font-bold text-[var(--ss-on-brand)] hover:bg-[var(--ss-brand-hover)]">Send reply</button>
                    <label class="flex min-h-11 items-center gap-1.5 text-xs font-semibold text-[var(--ss-muted)]">
                        <input type="checkbox" name="close" value="1" class="accent-[var(--ss-primary)]"> &amp; close ticket
                    </label>
                    @if ($t->status !== 'closed')
                        <button type="submit" formaction="{{ route('admin.tickets.close', $t) }}" formmethod="POST"
                                class="ml-auto min-h-11 rounded-xl bg-[var(--ss-surface-2)] px-4 py-2.5 text-xs font-bold text-[var(--ss-muted)]">Close only</button>
                    @endif
                </div>
            </form>
        </div>
    @endforeach

    <div><x-ui.pagination :paginator="$tickets" /></div>
</div>
@endsection
