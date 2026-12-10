{{--
    Accessible modal/dialog.

    Open it from anywhere with:
        <button @click="$dispatch('ui-modal-open', 'confirm-pin')">Open</button>

    Provides: role="dialog", aria-modal, aria-labelledby, Escape close,
    backdrop click close, initial focus and a keyboard focus trap.
    Requires the `uiModal` Alpine component (resources/js/app.js).
--}}
@props([
    'name' => 'modal',
    'title' => null,
    'maxWidth' => 'max-w-md',
])

<div
    x-data="uiModal"
    x-show="open"
    x-cloak
    @keydown.escape.window="close()"
    @ui-modal-open.window="if ($event.detail === '{{ $name }}') show()"
    class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/60 p-4 backdrop-blur-sm sm:items-center"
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
        class="w-full {{ $maxWidth }} rounded-3xl bg-[var(--color-surface)] p-6 shadow-float outline-none"
    >
        @if ($title)
            <h2 id="{{ $name }}-title" class="text-base font-extrabold text-[var(--color-ink)]">{{ $title }}</h2>
        @endif

        {{ $slot }}
    </div>
</div>
