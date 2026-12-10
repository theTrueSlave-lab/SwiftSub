@extends('layouts.guest')

@section('title', 'Offline')
@section('container_class', 'w-full max-w-[420px]')

@section('content')
<div class="rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] p-8 text-center shadow-card sm:p-10">
    <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" width="72" height="72"
         class="mx-auto mb-5 block h-[72px] w-[72px] rounded-[18px] object-cover">

    <span class="mb-3 inline-block rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-extrabold uppercase tracking-widest text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">No connection</span>
    <h1 class="text-xl font-extrabold tracking-tight text-[var(--color-ink)]">You're offline</h1>
    <p class="mt-2.5 text-sm leading-relaxed text-[var(--color-body)]">SwiftSub can't reach the network right now, so pages can't be loaded and purchases can't be made.</p>

    <ul class="mx-auto mt-4 max-w-[300px] list-none text-left text-[13px] text-[var(--color-body)]">
        <li class="border-b border-dashed border-[var(--color-border)] py-1.5"><b class="text-slate-700 dark:text-slate-200">Check</b> your data / Wi-Fi connection</li>
        <li class="border-b border-dashed border-[var(--color-border)] py-1.5"><b class="text-slate-700 dark:text-slate-200">Reconnect</b>, then retry below</li>
        <li class="py-1.5">Your <b class="text-slate-700 dark:text-slate-200">wallet &amp; balance are safe</b> — nothing is lost while offline</li>
    </ul>

    <button onclick="location.reload()" class="tap-target mt-6 w-full rounded-xl bg-brand-800 px-5 py-3.5 text-sm font-bold text-white hover:bg-brand-900">↻ &nbsp;Try again</button>

    <p class="mt-3 text-[11px] text-[var(--color-body)]">SwiftSub · swiftsubvtu.com.ng</p>
</div>

<script>
    // If connectivity returns while this page is open, auto-retry once.
    if ('online' in navigator && navigator.onLine) {
        setTimeout(function () { location.reload(); }, 1500);
    }
    window.addEventListener('online', function () { location.reload(); });
</script>
@endsection
