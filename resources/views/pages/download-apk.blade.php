@extends('layouts.guest')

@section('title', 'Download SwiftSub')
@section('container_class', 'w-full max-w-[420px]')

@section('content')
<div class="rounded-[28px] border border-[var(--color-border)] bg-[var(--color-surface)] p-7 text-center shadow-card sm:p-8">
    <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" width="64" height="64"
         class="mx-auto mb-4 block h-16 w-16 rounded-2xl object-cover">

    <h1 class="text-2xl font-extrabold text-[var(--color-ink)] sm:text-3xl">Download SwiftSub</h1>
    <p class="mt-2.5 text-sm leading-relaxed text-[var(--color-body)]">
        SwiftSub is a PWA — you can install it instantly without Play Store. On Android Chrome, tap
        <b class="text-[var(--color-ink)]">⋮ Menu → Add to Home screen → Install</b>. iOS Safari: Share → Add to Home Screen.
    </p>

    <a class="tap-target mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand-800 px-6 py-3.5 text-sm font-bold text-white hover:bg-brand-900"
       href="/">← Back to Home</a>
    <a class="tap-target mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[var(--color-primary)] px-6 py-3.5 text-sm font-bold text-white hover:brightness-110"
       href="{{ asset('manifest.webmanifest') }}" download>Download Manifest</a>

    <p class="mt-4 text-xs leading-relaxed text-[var(--color-body)]">
        APK via Trusted Web Activity coming soon. For now, the PWA gives you the full app experience:
        offline support, push notifications, and fast transactions.
        <br><br>© 2026 SwiftSub Technologies
    </p>
</div>
@endsection
