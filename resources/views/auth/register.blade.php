@extends('layouts.guest')

@section('title', 'Create account')
@section('subtitle', 'Create your account in 60 seconds')
@section('container_class', 'w-full max-w-md')

@section('content')
<form method="POST" action="{{ route('register.attempt') }}" class="space-y-5">
    @csrf

    {{-- 1 · Account details --}}
    <section class="ss-card p-5">
        <p class="text-sm font-extrabold text-[var(--ss-ink)]">1 · Account Details</p>

        <div class="mt-4 space-y-4">
            <x-ui.input name="name" label="Full name" required autocomplete="name" />
            <x-ui.input name="email" type="email" label="Email" required autocomplete="email" />
            <x-ui.input name="phone" type="tel" label="Phone (11 digits)" maxlength="11" required autocomplete="tel" inputmode="numeric" hint="Used for receipts and support." />
        </div>
    </section>

    {{-- 2 · Security --}}
    <section class="ss-card p-5">
        <p class="text-sm font-extrabold text-[var(--ss-ink)]">2 · Security &amp; 4-Digit Transaction PIN</p>
        <p class="mt-1 text-xs text-[var(--ss-body)]">The PIN authorises every purchase. Never share it.</p>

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
    <section class="ss-card p-5">
        <p class="text-sm font-extrabold text-[var(--ss-ink)]">3 · Referral Code <span class="font-bold text-[var(--ss-muted)]">(optional)</span></p>

        <div class="mt-4">
            <x-ui.input name="referral_code" label="Referral code" :value="$referral_code ?? null"
                        placeholder="Enter referral code if you have one" maxlength="20" />
            @if(!empty($referral_code))
                <p class="mt-1 text-[11px] font-bold text-[var(--ss-primary-ink)]">✓ Referral code applied: {{ $referral_code }}</p>
            @endif
        </div>
    </section>

    <div>
        <x-ui.checkbox name="terms" required>
            <span>I agree to the <a href="{{ route('terms') }}" class="font-bold text-[var(--ss-primary-ink)] underline">Terms of Service</a> &amp; <a href="{{ route('privacy') }}" class="font-bold text-[var(--ss-primary-ink)] underline">Privacy Policy</a>, and to KYC identity verification.</span>
        </x-ui.checkbox>
        @error('terms')
            <p class="ss-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <x-ui.button type="submit" class="w-full">Create account · get my funding account</x-ui.button>
</form>

<p class="mt-4 text-center text-xs text-[var(--ss-body)]">
    Already registered?
    <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center font-bold text-[var(--ss-primary-ink)] hover:underline">Log in</a>
</p>
@endsection
