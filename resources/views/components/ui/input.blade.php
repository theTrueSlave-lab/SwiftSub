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
    $errorMessage = $error ?? (isset($errors) && $errors->has($name) ? $errors->first($name) : null);
    $hintMessage = $hint;
    $describedBy = match (true) {
        (string) $errorMessage !== '' => $inputId.'-error',
        (string) $hintMessage !== '' => $inputId.'-hint',
        default => null,
    };
@endphp

<div class="w-full">
    @if ((string) $label !== '')
        <label for="{{ $inputId }}" class="ss-label">{{ $label }}</label>
    @endif

    <div class="relative flex items-center">
        @if ($prefix)
            <span class="pointer-events-none absolute left-3 text-sm text-[var(--ss-muted)]" aria-hidden="true">{{ $prefix }}</span>
        @endif

        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ((string) $errorMessage !== '') aria-invalid="true" @endif
            {{ $attributes->merge([
                'class' => 'ss-control text-base '.
                    ($prefix ? 'pl-10 ' : '').
                    ($suffix ? 'pr-12 ' : ''),
            ]) }}
        >

        @if ($suffix)
            <span class="pointer-events-none absolute right-3 text-sm text-[var(--ss-muted)]" aria-hidden="true">{{ $suffix }}</span>
        @endif
    </div>

    @if ((string) $errorMessage !== '')
        <p id="{{ $inputId }}-error" class="ss-error">{{ $errorMessage }}</p>
    @elseif ((string) $hintMessage !== '')
        <p id="{{ $inputId }}-hint" class="ss-hint">{{ $hintMessage }}</p>
    @endif
</div>
