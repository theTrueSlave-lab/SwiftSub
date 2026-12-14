@extends('layouts.guest')

@section('title', 'Set new password')

@section('content')
<x-ui.card padding="p-6">
    <p class="text-sm font-extrabold text-[var(--ss-ink)]">Set a new password</p>
    <p class="mt-0.5 text-xs text-[var(--ss-body)]">Choose a strong password you don't use anywhere else.</p>

    <form method="POST" action="{{ route('password.update') }}" class="mt-5 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-ui.input name="email" type="email" label="Email" :value="$email" required autocomplete="email" />
        <x-ui.input name="password" type="password" label="New password" required autocomplete="new-password" />
        <x-ui.input name="password_confirmation" type="password" label="Confirm password" required autocomplete="new-password" />

        <x-ui.button type="submit" class="w-full">Reset password</x-ui.button>
    </form>

    <p class="mt-4 text-center text-xs text-[var(--ss-body)]">
        <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center font-bold text-[var(--ss-primary-ink)] hover:underline">← Back to login</a>
    </p>
</x-ui.card>
@endsection
