@props([
    'name',
    'label' => null,
    'id' => null,
    'error' => null,
    'hint' => null,
])

@php
    $selectId = $id ?? 'field-'.$name;
    $errorMessage = $error ?? (isset($errors) && $errors->has($name) ? $errors->first($name) : null);
    $hintMessage = $hint;
    $describedBy = match (true) {
        (string) $errorMessage !== '' => $selectId.'-error',
        (string) $hintMessage !== '' => $selectId.'-hint',
        default => null,
    };
@endphp

<div class="w-full">
    @if ((string) $label !== '')
        <label for="{{ $selectId }}" class="ss-label">{{ $label }}</label>
    @endif

    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ((string) $errorMessage !== '') aria-invalid="true" @endif
        {{ $attributes->merge(['class' => 'ss-control text-base']) }}
    >
        {{ $slot }}
    </select>

    @if ((string) $errorMessage !== '')
        <p id="{{ $selectId }}-error" class="ss-error">{{ $errorMessage }}</p>
    @elseif ((string) $hintMessage !== '')
        <p id="{{ $selectId }}-hint" class="ss-hint">{{ $hintMessage }}</p>
    @endif
</div>
