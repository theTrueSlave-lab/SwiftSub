@extends('layouts.guest')

@section('title', 'Reset password')

@section('content')
<x-ui.card padding="p-6">
    <p class="text-sm font-extrabold text-[var(--ss-ink)]">Forgot your password? 🔑</p>
    <p class="mt-0.5 text-xs text-[var(--ss-body)]">Enter your email and we'll send you a reset link.</p>

    @if (session('status'))
        <div class="mt-4 rounded-[var(--ss-radius-md)] bg-[var(--ss-primary-soft)] px-4 py-3 text-xs font-bold text-[var(--ss-primary-ink)]" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-5 space-y-4">
        @csrf
        <x-ui.input name="email" type="email" label="Email" required autofocus autocomplete="email" />
        <x-ui.button type="submit" class="w-full">Send reset link</x-ui.button>
    </form>

    <p class="mt-4 text-center text-xs text-[var(--ss-body)]">
        <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center font-bold text-[var(--ss-primary-ink)] hover:underline">← Back to login</a>
    </p>
</x-ui.card>
@endsection
