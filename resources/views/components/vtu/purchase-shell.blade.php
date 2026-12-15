@props([
    'title',
    'subtitle' => null,
    'wallet' => null,
    'width' => 'narrow', // narrow (single column) | wide (summary sidebar)
])

{{--
    Shared VTU purchase page chrome: back link, title, live wallet balance
    and the standard validation/session error banners. Every purchase screen
    (data, airtime, cable, electricity, education) renders inside this shell.
--}}
<div {{ $attributes->merge(['class' => 'mx-auto '.($width === 'wide' ? 'max-w-5xl' : 'max-w-[480px]')]) }}>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <a href="{{ route('dashboard') }}" aria-label="Back to dashboard"
               class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-[var(--ss-border-control)] bg-[var(--ss-surface)] text-[var(--ss-ink)] shadow-card hover:bg-[var(--ss-surface-2)]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div class="min-w-0">
                <h1 class="truncate text-lg font-extrabold text-[var(--ss-ink)]">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="truncate text-xs text-[var(--ss-body)]">{{ $subtitle }}</p>
                @endif
            </div>
        </div>

        @if ($wallet)
            <div class="rounded-[var(--ss-radius-md)] border border-[var(--ss-border)] bg-[var(--ss-surface)] px-4 py-2 text-right shadow-card">
                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-muted)]">Wallet</p>
                <p class="text-sm font-extrabold text-[var(--ss-primary-ink)]">
                    <x-ui.money :amount="$wallet->main_balance" />
                </p>
            </div>
        @endif
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-[var(--ss-radius-md)] border border-[var(--ss-danger)] bg-[var(--ss-danger-soft)] px-4 py-3 text-sm text-[var(--ss-danger-ink)]" role="alert">
            <p class="font-bold">⚠ Purchase failed:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('purchase.error'))
        <div class="mb-4 rounded-[var(--ss-radius-md)] border border-[var(--ss-danger)] bg-[var(--ss-danger-soft)] px-4 py-3 text-sm text-[var(--ss-danger-ink)]" role="alert">
            {{ session('purchase.error') }}
        </div>
    @endif

    {{ $slot }}
</div>
