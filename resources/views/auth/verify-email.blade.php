@extends('layouts.guest')

@section('title', 'Verify your email')
@section('container_class', 'w-full max-w-md')

@section('content')
<div class="overflow-hidden rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] shadow-card">
    <div class="bg-gradient-to-r from-brand-800 to-brand-950 px-6 py-6 text-center">
        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-white/10 text-2xl" aria-hidden="true">📬</span>
        <p class="mt-3 text-lg font-extrabold text-white">Verify your email</p>
        <p class="mt-1 text-xs text-brand-200">One quick step to unlock wallet funding &amp; purchases</p>
    </div>

    <div class="p-6">
        <p class="text-sm leading-relaxed text-[var(--color-body)]">
            We sent a verification link to
            <span class="font-bold text-brand-800 dark:text-brand-300">{{ $user->email }}</span>.
            Click the button inside that email and this page will unlock automatically.
        </p>
        <p class="mt-2 text-xs text-[var(--color-body)]">Didn't get it? Check your spam folder, or resend below — links expire after 60 minutes.</p>

        @if (session('purchase.success'))
            <div class="mt-4 rounded-2xl bg-accent-50 px-4 py-3 text-xs font-bold text-accent-600 dark:bg-accent-500/10">
                {{ session('purchase.success') }}
            </div>
        @endif
        @if (session('purchase.error'))
            <div class="mt-4 rounded-2xl bg-rose-50 px-4 py-3 text-xs font-bold text-rose-500 dark:bg-rose-500/10">
                {{ session('purchase.error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="mt-5">
            @csrf
            <x-ui.button type="submit" class="w-full">✉️ Resend verification email</x-ui.button>
        </form>

        <div class="mt-4 flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="text-xs font-bold text-[var(--color-body)] hover:text-brand-700 dark:hover:text-white">← Back to dashboard</a>
            <form method="POST" action="{{ route('logout') }}" data-clear-caches>
                @csrf
                <button class="text-xs font-bold text-rose-500 hover:text-rose-600">Log out</button>
            </form>
        </div>
    </div>
</div>

<p class="mt-4 text-center text-[11px] text-[var(--color-body)]">
    Wrong address? Log out and register again with the correct email.
</p>
@endsection
