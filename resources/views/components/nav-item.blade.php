@props([
    'href',
    'pattern',
    'icon' => null,
    'badge' => null,
])

@php($active = $pattern ? request()->routeIs($pattern) : url()->current() === url($href))

<a href="{{ $href }}" {{ $attributes->class([
        'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition',
        'bg-brand-800 text-white shadow-card' => $active,
        'text-slate-600 hover:bg-slate-100 hover:text-brand-800 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' => ! $active,
    ]) }}>
    @if ($icon)
        <svg class="h-[18px] w-[18px] shrink-0 {{ $active ? 'text-accent-400' : 'text-slate-500 group-hover:text-accent-500' }}"
             fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
        </svg>
    @endif
    <span class="flex-1 truncate">{{ $slot }}</span>
    @if ($badge)
        <span class="rounded-full {{ $active ? 'bg-white/15 text-accent-300' : 'bg-accent-50 text-accent-600 dark:bg-accent-500/10 dark:text-accent-400' }} px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide">
            {{ $badge }}
        </span>
    @endif
</a>
