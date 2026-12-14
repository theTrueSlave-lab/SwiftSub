@props([
    'label',
    'size' => 'md',
    'type' => 'button',
])

@php
    $classes = trim('ss-icon-btn '.($size === 'sm' ? 'ss-icon-btn-sm' : ''));
@endphp

<button
    {{ $attributes->merge([
        'type' => $type,
        'aria-label' => $label,
        'class' => $classes,
    ]) }}
>
    {{ $slot }}
</button>
