@props([
    'name',
    'label' => null,
    'id' => null,
    'checked' => false,
    'value' => '1',
])

@php
    $checkboxId = $id ?? 'field-'.$name;
@endphp

<label for="{{ $checkboxId }}" class="ss-checkbox">
    <input
        id="{{ $checkboxId }}"
        name="{{ $name }}"
        type="checkbox"
        value="{{ $value }}"
        @checked($checked)
        {{ $attributes->merge(['class' => 'ss-checkbox-input']) }}
    >
    @if ((string) $label !== '')
        <span class="ss-checkbox-label">{{ $label }}</span>
    @endif
</label>
