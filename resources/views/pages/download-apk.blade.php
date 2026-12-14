@extends('layouts.guest')

@section('title', 'Download SwiftSub')
@section('container_class', 'w-full max-w-[420px]')

@section('content')
<div class="ss-card p-7 text-center sm:p-8">
    <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" width="64" height="64"
         class="mx-auto mb-4 block h-16 w-16 rounded-[var(--ss-radius-lg)] object-cover">

    <h1 class="text-2xl font-extrabold text-[var(--ss-ink)] sm:text-3xl">Download SwiftSub</h1>
    <p class="mt-2.5 text-sm leading-relaxed text-[var(--ss-body)]">
        SwiftSub is a PWA — you can install it instantly without Play Store. On Android Chrome, tap
        <b class="text-[var(--ss-ink)]">⋮ Menu → Add to Home screen → Install</b>. iOS Safari: Share → Add to Home Screen.
    </p>

    <x-ui.button href="/" variant="secondary" class="mt-4 w-full">← Back to Home</x-ui.button>
    <x-ui.button href="{{ asset('manifest.webmanifest') }}" class="mt-2 w-full" download>Download Manifest</x-ui.button>

    <p class="mt-4 text-xs leading-relaxed text-[var(--ss-muted)]">
        APK via Trusted Web Activity coming soon. For now, the PWA gives you the full app experience:
        offline support, push notifications, and fast transactions.
        <br><br>© 2026 SwiftSub Technologies
    </p>
</div>
@endsection
