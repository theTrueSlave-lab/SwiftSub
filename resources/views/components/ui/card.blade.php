@props([
    'padding' => 'p-5',
    'variant' => 'default',
])

@php
    $variants = [
        'default'     => '',
        'interactive' => 'ss-card-interactive',
        'danger'      => 'ss-card-danger',
        'flat'        => 'ss-card-flat',
    ];
    $variantClass = $variants[$variant] ?? '';
@endphp

<div {{ $attributes->merge(['class' => 'ss-card '.$variantClass]) }}>
    @isset($header)
        <div class="ss-card-header {{ $variant === 'danger' ? 'ss-card-header-danger' : '' }}">
            {{ $header }}
        </div>
    @endisset

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="ss-card-footer">
            {{ $footer }}
        </div>
    @endisset
</div>
