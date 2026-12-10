@props([
    'name',
    'label' => null,
    'type' => 'text',
    'id' => null,
    'value' => null,
    'prefix' => null,
    'suffix' => null,
    'error' => null,
    'hint' => null,
])

@php
    $inputId = $id ?? 'field-'.$name;
    $error = $error ?? ($errors->has($name) ? $errors->first($name) : null);
@endphp

<div class="w-full">
    @if ($label)
        <label for="{{ $inputId }}" class="mb-1.5 block text-xs font-bold text-[var(--color-ink)]">{{ $label }}</label>
    @endif

    <div class="relative flex items-center">
        @if ($prefix)
            <span class="pointer-events-none absolute left-3 text-sm text-[var(--color-body)]">{{ $prefix }}</span>
        @endif

        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            @if ($error) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif
            {{ $attributes->except('class')->merge(['class' => 'w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 text-base text-[var(--color-ink)] placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/30 '.($prefix ? 'pl-10 ' : '').($suffix ? 'pr-12 ' : '').($error ? 'border-[var(--color-danger)] ' : '')]) }}
        >

        @if ($suffix)
            <span class="pointer-events-none absolute right-3 text-sm text-[var(--color-body)]">{{ $suffix }}</span>
        @endif
    </div>

    @if ($error)
        <p id="{{ $inputId }}-error" class="mt-1 text-xs font-semibold text-[var(--color-danger)]">{{ $error }}</p>
    @elseif ($hint)
        <p class="mt-1 text-xs text-[var(--color-body)]">{{ $hint }}</p>
    @endif
</div>
