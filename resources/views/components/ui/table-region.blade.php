{{--
    Accessible horizontal scroll wrapper for wide data tables.

    role="region" + tabindex="0" makes the scroll container reachable and
    operable by keyboard (WCAG 2.1.1); overflow stays inside this region so
    tables never get clipped by a page-level overflow-x: hidden.
--}}
@props([
    'label' => 'Data table',
])

<div
    role="region"
    tabindex="0"
    aria-label="{{ $label }}"
    {{ $attributes->merge(['class' => 'ss-table-region']) }}
>
    {{ $slot }}
</div>
