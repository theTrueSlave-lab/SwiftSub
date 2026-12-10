@extends('layouts.guest')

@section('title', 'Reset password')

@section('content')
<div class="rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] p-6 shadow-card">
    <p class="text-sm font-extrabold text-[var(--color-ink)]">Forgot your password? 🔑</p>
    <p class="mt-0.5 text-xs text-[var(--color-body)]">Enter your email and we'll send you a reset link.</p>

    @if (session('status'))
        <div class="mt-4 rounded-2xl bg-accent-50 px-4 py-3 text-xs font-bold text-accent-600 dark:bg-accent-500/10">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-5 space-y-4">
        @csrf
        <x-ui.input name="email" type="email" label="Email" required autofocus autocomplete="email" />
        <x-ui.button type="submit" class="w-full">Send reset link</x-ui.button>
    </form>

    <p class="mt-4 text-center text-xs text-[var(--color-body)]">
        <a href="{{ route('login') }}" class="font-bold text-[var(--color-primary)] hover:underline">← Back to login</a>
    </p>
</div>
@endsection
