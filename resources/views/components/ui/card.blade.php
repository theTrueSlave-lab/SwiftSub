@props([
    'padding' => 'p-5',
])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] shadow-card '.$padding]) }}>
    @isset($header)
        <div class="mb-4 flex items-center justify-between gap-3">
            {{ $header }}
        </div>
    @endisset

    {{ $slot }}

    @isset($footer)
        <div class="mt-4">
            {{ $footer }}
        </div>
    @endisset
</div>
