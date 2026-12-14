@extends('layouts.guest')

@section('title', 'Offline')
@section('container_class', 'w-full max-w-[420px]')

@section('content')
<div class="ss-card p-8 text-center sm:p-10">
    <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" width="72" height="72"
         class="mx-auto mb-5 block h-[72px] w-[72px] rounded-[var(--ss-radius-lg)] object-cover">

    <span class="ss-pill ss-pill-warning mb-3">No connection</span>
    <h1 class="text-xl font-extrabold tracking-tight text-[var(--ss-ink)]">You're offline</h1>
    <p class="mt-2.5 text-sm leading-relaxed text-[var(--ss-body)]">SwiftSub can't reach the network right now, so pages can't be loaded and purchases can't be made.</p>

    <ul class="mx-auto mt-4 max-w-[300px] list-none text-left text-[13px] text-[var(--ss-body)]">
        <li class="border-b border-dashed border-[var(--ss-border)] py-1.5"><b class="text-[var(--ss-ink)]">Check</b> your data / Wi-Fi connection</li>
        <li class="border-b border-dashed border-[var(--ss-border)] py-1.5"><b class="text-[var(--ss-ink)]">Reconnect</b>, then retry below</li>
        <li class="py-1.5">Your <b class="text-[var(--ss-ink)]">wallet &amp; balance are safe</b> — nothing is lost while offline</li>
    </ul>

    <x-ui.button class="mt-6 w-full" onclick="location.reload()">↻ &nbsp;Try again</x-ui.button>

    <p class="mt-3 text-[11px] text-[var(--ss-muted)]">SwiftSub · swiftsubvtu.com.ng</p>
</div>

<script>
    // If connectivity returns while this page is open, auto-retry once.
    if ('online' in navigator && navigator.onLine) {
        setTimeout(function () { location.reload(); }, 1500);
    }
    window.addEventListener('online', function () { location.reload(); });
</script>
@endsection
