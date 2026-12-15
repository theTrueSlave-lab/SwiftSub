@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="mx-auto max-w-[640px] space-y-4">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-[var(--ss-ink)]">Notifications</h1>
            <p class="text-xs text-[var(--ss-body)]">
                @if ($unreadCount > 0)
                    <span class="font-bold text-[var(--ss-danger-ink)]">{{ $unreadCount }} unread</span> ·
                @endif
                alerts from SwiftSub
            </p>
        </div>
        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <x-ui.button type="submit" variant="secondary">Mark all as read</x-ui.button>
            </form>
        @endif
    </div>

    <div class="space-y-3">
        @forelse ($notifications as $n)
            @php($isRead = $n->reads->isNotEmpty())
            @php($tone = match ($n->type) {
                'urgent' => 'bg-[var(--ss-danger-soft)] text-[var(--ss-danger-ink)]',
                'warning' => 'bg-[var(--ss-warning-soft)] text-[var(--ss-warning-ink)]',
                'success' => 'bg-[var(--ss-primary-soft)] text-[var(--ss-primary-ink)]',
                default => 'bg-[var(--ss-trust-soft)] text-[var(--ss-trust-ink)]',
            })
            <x-ui.card padding="p-4" :class="$isRead ? '' : 'border-[var(--ss-primary)]'">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-[var(--ss-radius-sm)] {{ $tone }}">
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
                            <p class="min-w-0 break-words text-sm font-extrabold text-[var(--ss-ink)]">{{ $n->title }}</p>
                            @unless ($isRead)
                                <span class="h-2 w-2 shrink-0 rounded-full bg-[var(--ss-danger)]" aria-label="Unread"></span>
                            @endunless
                        </div>
                        <p class="mt-1 break-words text-xs leading-relaxed text-[var(--ss-body)]">{{ $n->body }}</p>
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[11px] text-[var(--ss-muted)]">{{ $n->created_at->diffForHumans() }}</p>
                            @unless ($isRead)
                                <form method="POST" action="{{ route('notifications.read', $n) }}">
                                    @csrf
                                    <x-ui.button type="submit" variant="outline">Mark as read</x-ui.button>
                                </form>
                            @endunless
                        </div>
                    </div>
                </div>
            </x-ui.card>
        @empty
            <x-ui.empty-state title="All caught up!" description="New alerts from SwiftSub will appear here.">
                <x-slot:icon>
                    <svg class="h-6 w-6 text-[var(--ss-primary-ink)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </x-slot:icon>
            </x-ui.empty-state>
        @endforelse
    </div>

    <x-ui.pagination :paginator="$notifications" label="Notification pages" />
</div>
@endsection
