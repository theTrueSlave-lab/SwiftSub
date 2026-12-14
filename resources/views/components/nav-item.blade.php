@props([
    'href',
    'pattern' => null,
    'icon' => null,
    'badge' => null,
    'badgeTone' => null,
])

@php
    $active = $pattern ? request()->routeIs($pattern) : url()->current() === url($href);
    // Numeric badges are counts → danger-strong fill with white text (5.07:1).
    $tone = $badgeTone ?? (is_numeric($badge) ? 'danger' : 'primary');
@endphp

<a href="{{ $href }}" {{ $attributes->class(['ss-nav-item', 'ss-nav-item-active' => $active]) }}>
    @if ($icon)
        <svg class="ss-nav-icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
        </svg>
    @endif

    <span class="flex-1 truncate">{{ $slot }}</span>

    @if ($badge)
        <span class="ss-nav-badge {{ $tone === 'danger' ? 'ss-nav-badge-danger' : '' }}">
            {{ $badge }}
        </span>
    @endif
</a>
