@props([
    'title' => 'Nothing here yet',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'ss-empty']) }}>
    @isset($icon)
        <div class="ss-empty-icon" aria-hidden="true">
            {{ $icon }}
        </div>
    @endisset

    <h3 class="ss-empty-title">{{ $title }}</h3>

    @if ($description)
        <p class="ss-empty-desc">{{ $description }}</p>
    @endif

    @if (! $slot->isEmpty())
        <div class="mt-4 flex justify-center">{{ $slot }}</div>
    @endif
</div>
