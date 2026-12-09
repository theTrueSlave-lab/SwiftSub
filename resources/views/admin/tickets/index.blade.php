@extends('admin.layouts.admin')

@section('title', 'Support Tickets')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-slate-800 dark:text-white">Support Tickets</h1>
            <p class="text-xs text-slate-400">Disputes &amp; enquiries — reply, then close when resolved.</p>
        </div>
        <form method="GET" class="flex gap-2">
            <select name="status" class="rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold shadow-card dark:bg-slate-900">
                <option value="">All ({{ array_sum($counts) }})</option>
                <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open ({{ $counts['open'] }})</option>
                <option value="answered" {{ request('status') === 'answered' ? 'selected' : '' }}>Answered ({{ $counts['answered'] }})</option>
                <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed ({{ $counts['closed'] }})</option>
            </select>
            <button class="rounded-xl bg-brand-800 px-4 py-2.5 text-xs font-bold text-white">Filter</button>
        </form>
    </div>

    @if ($tickets->isEmpty())
        <div class="rounded-3xl border border-dashed border-slate-300 p-10 text-center dark:border-slate-700">
            <p class="text-sm font-bold text-slate-600 dark:text-slate-300">No tickets 🎉</p>
        </div>
    @endif

    @foreach ($tickets as $t)
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full px-2 py-px text-[9px] font-extrabold uppercase
                    {{ $t->status === 'open' ? 'bg-amber-100 text-amber-600' : ($t->status === 'answered' ? 'bg-accent-50 text-accent-600' : 'bg-slate-200 text-slate-500') }}">
                    {{ $t->status }}
                </span>
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">{{ $t->subject }}</p>
                <span class="ml-auto text-[10px] text-slate-400">#{{ $t->id }} · {{ $t->created_at->format('d M Y, H:i') }}</span>
            </div>

            <div class="mt-2 grid gap-2 text-xs sm:grid-cols-3">
                <p class="text-slate-500 dark:text-slate-300"><span class="font-bold">From:</span> {{ $t->user?->name }} · {{ $t->user?->email }}</p>
                @if ($t->transaction)
                    <a href="{{ route('admin.transactions.show', $t->transaction) }}" class="ss-num font-bold text-brand-700 hover:underline dark:text-brand-300">
                        TX: {{ $t->transaction->reference }} ({{ $t->transaction->status }})
                    </a>
                @endif
            </div>

            <p class="mt-3 rounded-2xl bg-slate-50 px-4 py-3 text-xs text-slate-600 dark:bg-slate-800/60 dark:text-slate-300">{{ $t->message }}</p>

            @if ($t->admin_reply)
                <p class="mt-2 rounded-2xl bg-brand-50 px-4 py-3 text-xs text-slate-600 dark:bg-brand-500/10 dark:text-slate-300">
                    <span class="font-bold text-brand-700 dark:text-brand-300">Last reply:</span> {{ $t->admin_reply }}
                </p>
            @endif

            <form method="POST" action="{{ route('admin.tickets.reply', $t) }}" class="mt-3 space-y-2">
                @csrf
                <textarea name="admin_reply" rows="2" required maxlength="4000" placeholder="Write a reply the user will see on their ticket page…"
                          class="w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-xs outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800"></textarea>
                @error('admin_reply') <p class="text-[11px] font-semibold text-rose-500">{{ $message }}</p> @enderror
                <div class="flex gap-2">
                    <button class="rounded-xl bg-brand-800 px-5 py-2.5 text-xs font-bold text-white hover:bg-brand-900">Send reply</button>
                    <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-500 dark:text-slate-300">
                        <input type="checkbox" name="close" value="1" class="accent-[#1fa55a]"> &amp; close ticket
                    </label>
                    @if ($t->status !== 'closed')
                        <button type="submit" formaction="{{ route('admin.tickets.close', $t) }}" formmethod="POST"
                                class="ml-auto rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-500 dark:bg-slate-800">Close only</button>
                    @endif
                </div>
            </form>
        </div>
    @endforeach

    <div>{{ $tickets->links() }}</div>
</div>
@endsection
