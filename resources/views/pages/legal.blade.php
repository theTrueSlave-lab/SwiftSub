@extends('layouts.guest')

@section('title', 'Legal')
@section('main_class', 'mx-auto w-full max-w-3xl flex-1 px-4 py-8')
@section('container_class', 'w-full')

@section('header')
    <header class="border-b border-[var(--ss-border)] bg-[var(--ss-surface)]">
        <div class="mx-auto flex min-h-16 w-full max-w-3xl items-center justify-between gap-3 px-4">
            <a href="{{ route('login') }}" class="flex min-h-[44px] items-center gap-2.5" aria-label="SwiftSub home">
                <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" width="36" height="36" class="h-9 w-9 rounded-[var(--ss-radius-md)] object-cover">
                <span class="text-lg font-extrabold tracking-tight text-[var(--ss-ink)]">SwiftSub</span>
            </a>
            @auth
                <x-ui.button href="{{ route('dashboard') }}" variant="secondary">← Dashboard</x-ui.button>
            @endauth
        </div>
    </header>
@endsection

@section('content')
    <div class="ss-card p-6 sm:p-8">
        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-primary-ink)]">SwiftSub · Last updated {{ $updated ?? 'August 2026' }}</p>
        <h1 class="mt-1 text-2xl font-extrabold text-[var(--ss-ink)]">@yield('legal_title', 'Legal')</h1>

        <div class="mt-6 space-y-6 text-sm leading-relaxed text-[var(--ss-body)]">
            @yield('legal_body')
        </div>
    </div>

    <p class="mt-4 flex flex-wrap items-center justify-center gap-x-1 text-center text-[11px] text-[var(--ss-muted)]">
        <a href="{{ route('terms') }}" class="inline-flex min-h-[44px] items-center px-1 font-bold text-[var(--ss-body)] hover:underline">Terms of Service</a> ·
        <a href="{{ route('privacy') }}" class="inline-flex min-h-[44px] items-center px-1 font-bold text-[var(--ss-body)] hover:underline">Privacy Policy</a>
        @auth
            · <a href="{{ route('tickets.index') }}" class="inline-flex min-h-[44px] items-center px-1 font-bold text-[var(--ss-body)] hover:underline">Support</a>
        @endauth
    </p>
@endsection
