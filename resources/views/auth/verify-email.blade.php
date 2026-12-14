@extends('layouts.guest')

@section('title', 'Verify your email')
@section('container_class', 'w-full max-w-md')

@section('content')
<div class="ss-card overflow-hidden">
    <div class="bg-[var(--ss-brand)] px-6 py-6 text-center">
        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-[var(--ss-radius-lg)] bg-white/10 text-2xl" aria-hidden="true">📬</span>
        <p class="mt-3 text-lg font-extrabold text-[var(--ss-on-brand)]">Verify your email</p>
        <p class="mt-1 text-xs text-[var(--ss-on-brand)]/80">One quick step to unlock wallet funding &amp; purchases</p>
    </div>

    <div class="p-6">
        <p class="text-sm leading-relaxed text-[var(--ss-body)]">
            We sent a verification link to
            <span class="font-bold text-[var(--ss-ink)]">{{ $user->email }}</span>.
            Click the button inside that email and this page will unlock automatically.
        </p>
        <p class="mt-2 text-xs text-[var(--ss-muted)]">Didn't get it? Check your spam folder, or resend below — links expire after 60 minutes.</p>

        @if (session('purchase.success'))
            <div class="mt-4 rounded-[var(--ss-radius-md)] bg-[var(--ss-primary-soft)] px-4 py-3 text-xs font-bold text-[var(--ss-primary-ink)]" role="status">
                {{ session('purchase.success') }}
            </div>
        @endif
        @if (session('purchase.error'))
            <div class="mt-4 rounded-[var(--ss-radius-md)] bg-[var(--ss-danger-soft)] px-4 py-3 text-xs font-bold text-[var(--ss-danger-ink)]" role="alert">
                {{ session('purchase.error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="mt-5">
            @csrf
            <x-ui.button type="submit" class="w-full">✉️ Resend verification email</x-ui.button>
        </form>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('dashboard') }}" class="inline-flex min-h-[44px] items-center text-xs font-bold text-[var(--ss-body)] hover:text-[var(--ss-ink)]">← Back to dashboard</a>
            <form method="POST" action="{{ route('logout') }}" data-clear-caches>
                @csrf
                <button type="submit" class="inline-flex min-h-[44px] items-center text-xs font-bold text-[var(--ss-danger-ink)] hover:underline">Log out</button>
            </form>
        </div>
    </div>
</div>

<p class="mt-4 text-center text-[11px] text-[var(--ss-muted)]">
    Wrong address? Log out and register again with the correct email.
</p>
@endsection
