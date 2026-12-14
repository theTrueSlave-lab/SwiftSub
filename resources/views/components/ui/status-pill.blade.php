@props([
    'status' => 'pending',
])

@php
    $status = strtolower((string) $status);

    // Explicit map for ALL five transaction states. `processing` (indeterminate
    // vendor outcome) is warning + pulse and must never fall through to failed.
    // Colours come from semantic tokens only (light/dark resolve in CSS).
    $states = [
        'pending'    => ['label' => 'Pending',    'classes' => 'ss-pill-warning', 'pulse' => false],
        'processing' => ['label' => 'Processing', 'classes' => 'ss-pill-warning', 'pulse' => true],
        'successful' => ['label' => 'Successful', 'classes' => 'ss-pill-success', 'pulse' => false],
        'failed'     => ['label' => 'Failed',     'classes' => 'ss-pill-danger',  'pulse' => false],
        'refunded'   => ['label' => 'Refunded',   'classes' => 'ss-pill-trust',   'pulse' => false],
    ];

    $state = $states[$status] ?? [
        'label' => ucfirst($status !== '' ? $status : 'unknown'),
        'classes' => 'ss-pill-neutral',
        'pulse' => false,
    ];
@endphp

<span {{ $attributes->merge(['class' => 'ss-badge ss-pill '.$state['classes']]) }}>
    @if ($state['pulse'])
        <span class="ss-dot ss-pulse" aria-hidden="true"></span>
    @endif
    {{ $state['label'] }}
</span>
