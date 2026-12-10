@props([
    'variant' => 'primary',
    'type' => 'button',
    'loading' => false,
    'disabled' => false,
])

@php
    $variants = [
        'primary'   => 'bg-[var(--color-primary)] text-white hover:brightness-110 focus-visible:ring-[var(--color-primary)]',
        'secondary' => 'bg-brand-800 text-white hover:bg-brand-900 focus-visible:ring-brand-800',
        'outline'   => 'border border-[var(--color-border)] bg-transparent text-[var(--color-ink)] hover:bg-slate-50 dark:hover:bg-slate-800 focus-visible:ring-slate-400',
        'danger'    => 'bg-[var(--color-danger)] text-white hover:brightness-110 focus-visible:ring-[var(--color-danger)]',
        'ghost'     => 'bg-transparent text-[var(--color-body)] hover:bg-slate-100 dark:hover:bg-slate-800 focus-visible:ring-slate-400',
    ];
    $isDisabled = $disabled || $loading;
@endphp

<button
    {{ $attributes->merge([
        'type' => $type,
        'disabled' => $isDisabled,
        'aria-busy' => $loading ? 'true' : 'false',
        'class' => 'inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 '.($variants[$variant] ?? $variants['primary']),
    ]) }}
>
    @if ($loading)
        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
        </svg>
        <span>{{ $slot->isEmpty() ? 'Please wait…' : $slot }}</span>
    @else
        {{ $slot }}
    @endif
</button>
