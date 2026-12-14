@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'loading' => false,
    'disabled' => false,
    'href' => null,
])

@php
    $variants = [
        'primary'   => 'ss-btn-primary',
        'secondary' => 'ss-btn-secondary',
        'outline'   => 'ss-btn-outline',
        'ghost'     => 'ss-btn-ghost',
        'danger'    => 'ss-btn-danger',
    ];
    $sizes = [
        'sm' => 'ss-btn-sm',
        'md' => '',
        'lg' => 'ss-btn-lg',
    ];
    $isDisabled = $disabled || $loading;
    $classes = trim('ss-btn '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? ''));
@endphp

@if ($href && ! $isDisabled)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($loading)
            <svg class="ss-spinner" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
            </svg>
        @endif
        {{ $slot }}
    </a>
@else
    <button
        {{ $attributes->merge([
            'type' => $type,
            'disabled' => $isDisabled,
            'aria-busy' => $loading ? 'true' : 'false',
            'class' => $classes,
        ]) }}
    >
        @if ($loading)
            <svg class="ss-spinner" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
            </svg>
            <span>{{ $slot->isEmpty() ? 'Please wait…' : $slot }}</span>
        @else
            {{ $slot }}
        @endif
    </button>
@endif
