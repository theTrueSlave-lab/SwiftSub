@props([
    'name',
    'label' => null,
    'id' => null,
    'error' => null,
])

@php
    $selectId = $id ?? 'field-'.$name;
    $error = $error ?? ($errors->has($name) ? $errors->first($name) : null);
@endphp

<div class="w-full">
    @if ($label)
        <label for="{{ $selectId }}" class="mb-1.5 block text-xs font-bold text-[var(--color-ink)]">{{ $label }}</label>
    @endif

    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        @if ($error) aria-invalid="true" aria-describedby="{{ $selectId }}-error" @endif
        {{ $attributes->merge(['class' => 'w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 text-base text-[var(--color-ink)] focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/30 '.($error ? 'border-[var(--color-danger)]' : '')]) }}
    >
        {{ $slot }}
    </select>

    @if ($error)
        <p id="{{ $selectId }}-error" class="mt-1 text-xs font-semibold text-[var(--color-danger)]">{{ $error }}</p>
    @endif
</div>
