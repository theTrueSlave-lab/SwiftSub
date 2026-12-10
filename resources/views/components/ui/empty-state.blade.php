@props([
    'title' => 'Nothing here yet',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-3xl border border-dashed border-[var(--color-border)] bg-[var(--color-surface)] p-10 text-center']) }}>
    @isset($icon)
        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center text-slate-400">
            {{ $icon }}
        </div>
    @endisset

    <p class="text-sm font-bold text-[var(--color-ink)]">{{ $title }}</p>

    @if ($description)
        <p class="mx-auto mt-1 max-w-sm text-xs text-[var(--color-body)]">{{ $description }}</p>
    @endif

    @if (! $slot->isEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
