@extends('layouts.guest')

@section('title', 'Create account')
@section('subtitle', 'Create your account in 60 seconds')
@section('container_class', 'w-full max-w-md')

@section('content')
<form method="POST" action="{{ route('register.attempt') }}" class="space-y-5">
    @csrf

    {{-- 1 · Account details --}}
    <section class="rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-card">
        <p class="text-sm font-extrabold text-[var(--color-ink)]">1 · Account Details</p>

        <div class="mt-4 space-y-4">
            <x-ui.input name="name" label="Full name" required autocomplete="name" />
            <x-ui.input name="email" type="email" label="Email" required autocomplete="email" />
            <x-ui.input name="phone" type="tel" label="Phone (11 digits)" maxlength="11" required autocomplete="tel" inputmode="numeric" hint="Used for receipts and support." />
        </div>
    </section>

    {{-- 2 · Security --}}
    <section class="rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-card">
        <p class="text-sm font-extrabold text-[var(--color-ink)]">2 · Security &amp; 4-Digit Transaction PIN</p>
        <p class="mt-1 text-xs text-[var(--color-body)]">The PIN authorises every purchase. Never share it.</p>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-ui.input name="password" type="password" label="Password" required autocomplete="new-password" hint="At least 8 characters." />
            <x-ui.input name="password_confirmation" type="password" label="Confirm password" required autocomplete="new-password" />

            <x-ui.input name="transaction_pin" type="password" label="Transaction PIN (4 digits)"
                        maxlength="4" inputmode="numeric" autocomplete="new-password" required
                        oninput="this.value=this.value.replace(/\D/g,'').slice(0,4); if(this.value.length===4) this.form.elements['transaction_pin_confirmation'].focus()" />

            <x-ui.input name="transaction_pin_confirmation" type="password" label="Confirm PIN"
                        maxlength="4" inputmode="numeric" autocomplete="new-password" required
                        oninput="this.value=this.value.replace(/\D/g,'').slice(0,4)" />
        </div>
    </section>

    {{-- 3 · Referral --}}
    <section class="rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-card">
        <p class="text-sm font-extrabold text-[var(--color-ink)]">3 · Referral Code <span class="font-bold text-[var(--color-body)]">(optional)</span></p>

        <div class="mt-4">
            <x-ui.input name="referral_code" label="Referral code" :value="$referral_code ?? null"
                        placeholder="Enter referral code if you have one" maxlength="20" />
            @if(!empty($referral_code))
                <p class="mt-1 text-[11px] font-bold text-green-600">✓ Referral code applied: {{ $referral_code }}</p>
            @endif
        </div>
    </section>

    <div>
        <label class="flex items-start gap-2 text-xs text-[var(--color-body)]">
            <input type="checkbox" name="terms" required class="mt-0.5 h-4 w-4 rounded accent-[#1fa55a]">
            <span>I agree to the <a href="{{ route('terms') }}" class="font-bold text-[var(--color-primary)] underline">Terms of Service</a> &amp; <a href="{{ route('privacy') }}" class="font-bold text-[var(--color-primary)] underline">Privacy Policy</a>, and to KYC identity verification.</span>
        </label>
        @error('terms') <p class="mt-1 text-xs font-semibold text-rose-500">{{ $message }}</p> @enderror
    </div>

    <x-ui.button type="submit" class="w-full">Create account · get my funding account</x-ui.button>
</form>

<p class="mt-4 text-center text-xs text-[var(--color-body)]">
    Already registered?
    <a href="{{ route('login') }}" class="font-bold text-[var(--color-primary)] hover:underline">Log in</a>
</p>
@endsection
