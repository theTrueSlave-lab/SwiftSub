@props([
    'amount' => 0,
    'decimals' => 2,
    'prefix' => '₦',
])

@php
    $value = is_numeric($amount) ? (float) $amount : 0.0;
    $negative = $value < 0;
    $formatted = number_format(abs($value), (int) $decimals, '.', ',');
@endphp

<span {{ $attributes->merge(['class' => 'ss-money ss-num tabular-nums whitespace-nowrap '.($negative ? 'ss-money-negative' : '')]) }} data-money>{{ $negative ? '-' : '' }}{{ $prefix }}{{ $formatted }}</span>
