@props([
    'status' => 'pending',
])

@php
    $status = strtolower((string) $status);

    // Explicit map for ALL five transaction states. `processing` (indeterminate
    // vendor outcome) is amber + pulse and must never fall through to failed.
    $states = [
        'pending'    => ['label' => 'Pending',    'classes' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300', 'pulse' => false],
        'processing' => ['label' => 'Processing', 'classes' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300', 'pulse' => true],
        'successful' => ['label' => 'Successful', 'classes' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300', 'pulse' => false],
        'failed'     => ['label' => 'Failed',     'classes' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300', 'pulse' => false],
        'refunded'   => ['label' => 'Refunded',   'classes' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300', 'pulse' => false],
    ];

    $state = $states[$status] ?? [
        'label' => ucfirst($status !== '' ? $status : 'unknown'),
        'classes' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
        'pulse' => false,
    ];
@endphp

<span {{ $attributes->merge(['class' => 'ss-badge inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-extrabold uppercase tracking-wide '.$state['classes']]) }}>
    @if ($state['pulse'])
        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-current" aria-hidden="true"></span>
    @endif
    {{ $state['label'] }}
</span>
