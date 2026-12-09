@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="mx-auto max-w-[640px] space-y-4">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-slate-800 dark:text-white">Notifications</h1>
            <p class="text-xs text-slate-400">
                @if ($unreadCount > 0)
                    <span class="font-bold text-rose-500">{{ $unreadCount }} unread</span> ·
                @endif
                alerts from SwiftSub
            </p>
        </div>
        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button class="rounded-xl bg-brand-800 px-4 py-2.5 text-xs font-bold text-white hover:bg-brand-900">Mark all as read</button>
            </form>
        @endif
    </div>

    <div class="space-y-3">
        @forelse ($notifications as $n)
            @php($isRead = $n->reads->isNotEmpty())
            <div class="rounded-3xl border p-4 shadow-card dark:border-slate-800 dark:bg-slate-900 {{ $isRead ? 'border-slate-200/70 bg-white' : 'border-brand-800/30 bg-white dark:bg-slate-900' }}">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl
                        {{ $n->type === 'urgent' ? 'bg-rose-100 text-rose-600 dark:bg-rose-500/10' : ($n->type === 'warning' ? 'bg-amber-100 text-amber-600 dark:bg-amber-500/10' : ($n->type === 'success' ? 'bg-accent-50 text-accent-500 dark:bg-accent-500/10' : 'bg-sky-100 text-sky-600 dark:bg-sky-500/10')) }}">
                        @if ($n->type === 'success')
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        @elseif ($n->type === 'warning' || $n->type === 'urgent')
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86l-8.15 14.11A1.5 1.5 0 003.44 20h17.12a1.5 1.5 0 001.3-2.03L13.71 3.86a1.5 1.5 0 00-2.42 0z"/></svg>
                        @else
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        @endif
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-extrabold text-slate-800 dark:text-white">{{ $n->title }}</p>
                            @unless ($isRead)
                                <span class="h-2 w-2 shrink-0 rounded-full bg-rose-500"></span>
                            @endunless
                        </div>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ $n->body }}</p>
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[10px] text-slate-400">{{ $n->created_at->diffForHumans() }}</p>
                            @unless ($isRead)
                                <form method="POST" action="{{ route('notifications.read', $n) }}">
                                    @csrf
                                    <button class="rounded-full border border-slate-200 px-3 py-1 text-[10px] font-bold text-slate-500 hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800">Mark as read</button>
                                </form>
                            @endunless
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-3xl border border-slate-200/70 bg-white p-10 text-center shadow-card dark:border-slate-800 dark:bg-slate-900">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-accent-50 dark:bg-accent-500/10">
                    <svg class="h-6 w-6 text-accent-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <p class="mt-3 text-sm font-semibold text-slate-600 dark:text-slate-300">All caught up!</p>
                <p class="mt-1 text-xs text-slate-400">New alerts from SwiftSub will appear here.</p>
            </div>
        @endforelse
    </div>

    {{ $notifications->links() }}
</div>
@endsection
