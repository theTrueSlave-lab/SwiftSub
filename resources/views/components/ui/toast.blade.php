@props([
    'tone' => 'info',
    'dismissible' => true,
])

@php
    // Warning is amber fill with DARK on-warning ink; white would be 2.04:1.
    $tones = [
        'success' => 'ss-toast-success',
        'error'   => 'ss-toast-error',
        'warning' => 'ss-toast-warning',
        'info'    => 'ss-toast-info',
    ];
@endphp

<div
    role="status"
    aria-live="polite"
    x-data="{ show: true }"
    x-show="show"
    x-cloak
    class="pointer-events-auto ss-toast {{ $tones[$tone] ?? $tones['info'] }}"
>
    <div class="flex-1">{{ $slot }}</div>

    @if ($dismissible)
        <button type="button" @click="show = false" class="ss-toast-dismiss" aria-label="Dismiss notification">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    @endif
</div>
