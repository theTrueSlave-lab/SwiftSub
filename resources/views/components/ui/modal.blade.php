{{--
    Accessible modal/dialog.

    Open it from anywhere with:
        <button @click="$dispatch('ui-modal-open', 'confirm-pin')">Open</button>

    Provides: role="dialog", aria-modal, aria-labelledby, Escape close,
    backdrop click close, body scroll lock, initial focus ($nextTick) and a
    keyboard focus trap that restores focus to the trigger on close.
    Requires the `uiModal` Alpine component (resources/js/app.js).
--}}
@props([
    'name' => 'modal',
    'title' => null,
    'maxWidth' => null,
])

<div
    x-data="uiModal"
    x-show="open"
    x-cloak
    @keydown.escape.window="close()"
    @ui-modal-open.window="if ($event.detail === '{{ $name }}') show()"
    class="ss-modal-backdrop"
>
    <div
        x-ref="panel"
        x-show="open"
        x-transition
        @keydown.tab="trapTab($event)"
        @click.outside="close()"
        role="dialog"
        aria-modal="true"
        @if ($title) aria-labelledby="{{ $name }}-title" @endif
        tabindex="-1"
        {{ $attributes->merge(['class' => 'ss-modal-panel '.($maxWidth ?? '')]) }}
    >
        @if ($title)
            <h2 id="{{ $name }}-title" class="text-base font-extrabold text-[var(--ss-ink)]">{{ $title }}</h2>
        @endif

        {{ $slot }}
    </div>
</div>
