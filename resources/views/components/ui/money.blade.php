@props([
    'amount' => 0,
    'decimals' => 2,
    'prefix' => '₦',
])

@php
    $value = is_numeric($amount) ? (float) $amount : 0.0;
    $formatted = number_format($value, (int) $decimals, '.', ',');
@endphp

<span {{ $attributes->merge(['class' => 'ss-num whitespace-nowrap tabular-nums']) }} data-money>{{ $value < 0 ? '-' : '' }}{{ $prefix }}{{ ltrim($formatted, '-') }}</span>
