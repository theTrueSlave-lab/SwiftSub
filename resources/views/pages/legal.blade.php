@extends('layouts.guest')

@section('title', 'Legal')
@section('main_class', 'mx-auto w-full max-w-3xl flex-1 px-4 py-8')
@section('container_class', 'w-full')

@section('header')
    <div class="mx-auto flex w-full max-w-3xl items-center justify-between px-4 pt-6">
        <a href="{{ route('login') }}" class="flex items-center gap-2.5" aria-label="SwiftSub home">
            <img src="{{ asset('images/logo.jpeg') }}" alt="SwiftSub" width="36" height="36" class="h-9 w-9 rounded-xl object-cover">
            <span class="text-lg font-extrabold tracking-tight text-brand-800 dark:text-white">SwiftSub</span>
        </a>
        @auth
            <a href="{{ route('dashboard') }}" class="tap-target inline-flex items-center rounded-xl bg-brand-800 px-4 py-2 text-xs font-bold text-white hover:bg-brand-900">← Dashboard</a>
        @endauth
    </div>
@endsection

@section('content')
    <div class="rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6 shadow-card sm:p-8">
        <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--color-primary)]">SwiftSub · Last updated {{ $updated ?? 'August 2026' }}</p>
        <h1 class="mt-1 text-2xl font-extrabold text-brand-800 dark:text-white">@yield('legal_title', 'Legal')</h1>

        <div class="mt-6 space-y-6 text-sm leading-relaxed text-[var(--color-body)]">
            @yield('legal_body')
        </div>
    </div>

    <p class="mt-4 text-center text-[11px] text-[var(--color-body)]">
        <a href="{{ route('terms') }}" class="font-bold hover:underline">Terms of Service</a> ·
        <a href="{{ route('privacy') }}" class="font-bold hover:underline">Privacy Policy</a>
        @auth
            · <a href="{{ route('tickets.index') }}" class="font-bold hover:underline">Support</a>
        @endauth
    </p>
@endsection
