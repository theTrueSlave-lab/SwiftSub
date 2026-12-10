@props([
    'tone' => 'info',
    'dismissible' => true,
])

@php
    $tones = [
        'success' => 'bg-[var(--color-primary)] text-white',
        'error'   => 'bg-[var(--color-danger)] text-white',
        'warning' => 'bg-[var(--color-warning)] text-white',
        'info'    => 'bg-brand-800 text-white',
    ];
@endphp

<div
    role="status"
    aria-live="polite"
    x-data="{ show: true }"
    x-show="show"
    x-cloak
    class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-2xl px-4 py-3 text-sm font-semibold shadow-float {{ $tones[$tone] ?? $tones['info'] }}"
>
    <div class="flex-1">{{ $slot }}</div>

    @if ($dismissible)
        <button type="button" @click="show = false" class="-m-1 rounded-lg p-1 hover:bg-white/15" aria-label="Dismiss notification">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    @endif
</div>
