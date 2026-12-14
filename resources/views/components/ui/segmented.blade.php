{{--
    Segmented control / tabs.

    $items: [['label' => 'All', 'value' => 'all', 'href' => '…', 'count' => 3], …]
    Renders links when `href` is present, buttons otherwise. Arrow-key
    navigation comes from the `segmented` Alpine component (app.js).
--}}
@props([
    'label' => 'Sections',
    'items' => [],
    'current' => null,
])

<nav
    class="ss-segmented"
    role="tablist"
    aria-label="{{ $label }}"
    x-data="segmented"
    @keydown.right.prevent="move(1)"
    @keydown.left.prevent="move(-1)"
    @keydown.home.prevent="moveTo(0)"
    @keydown.end.prevent="moveTo(-1)"
>
    @foreach ($items as $item)
        @php($selected = (string) ($current ?? $item['value'] ?? '') === (string) ($item['value'] ?? ''))
        @if (! empty($item['href']))
            <a
                href="{{ $item['href'] }}"
                role="tab"
                aria-selected="{{ $selected ? 'true' : 'false' }}"
                class="ss-segment"
            >
                {{ $item['label'] }}
                @isset($item['count'])
                    <span class="ss-num text-[11px] font-bold opacity-70">{{ $item['count'] }}</span>
                @endisset
            </a>
        @else
            <button
                type="button"
                role="tab"
                aria-selected="{{ $selected ? 'true' : 'false' }}"
                class="ss-segment"
            >
                {{ $item['label'] }}
                @isset($item['count'])
                    <span class="ss-num text-[11px] font-bold opacity-70">{{ $item['count'] }}</span>
                @endisset
            </button>
        @endif
    @endforeach
</nav>
