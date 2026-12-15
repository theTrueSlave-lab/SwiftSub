@extends('layouts.app')

@section('title', 'Verify Tier')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="mb-5">
        <h1 class="text-xl font-extrabold text-[var(--ss-ink)]">Verify Your Account</h1>
        <p class="text-xs text-[var(--ss-body)]">Unlock higher limits and refresh your PaymentPoint funding account.</p>
    </div>

    <!-- Current tier -->
    <x-ui.card class="mb-5">
        <div class="flex flex-wrap items-center gap-4">
            <span class="flex h-14 w-14 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-brand)] text-xs font-extrabold text-[var(--ss-on-brand)]">{{ $user->tierLabel() }}</span>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">You're on Tier {{ $user->tier_level }}</p>
                <p class="text-xs text-[var(--ss-body)]">Single purchase limit ₦{{ number_format($user->tier_level === 1 ? 3000 : ($user->tier_level === 2 ? 20000 : 100000)) }} · Daily limit ₦{{ number_format($user->tier_level === 1 ? 10000 : ($user->tier_level === 2 ? 100000 : 1000000)) }}</p>
            </div>
            @if ($user->tier_level < 3)
                <span class="ss-pill ss-pill-warning">Verify your account</span>
            @else
                <span class="ss-pill ss-pill-success">Fully verified</span>
            @endif
        </div>
    </x-ui.card>

    <div class="grid gap-4 sm:grid-cols-3">
        @php
            $tiers = [
                1 => ['name' => 'Basic', 'req' => 'Phone + email', 'limit' => '₦3,000 / txn', 'eta' => 'Automatic on signup'],
                2 => ['name' => 'Silver', 'req' => 'BVN or NIN', 'limit' => '₦20,000 / txn', 'eta' => 'Instant review'],
                3 => ['name' => 'Gold', 'req' => 'BVN + valid ID + utility bill', 'limit' => '₦100,000 / txn', 'eta' => 'Reviewed in 24h'],
            ];
        @endphp
        @foreach ($tiers as $tier => $t)
            @php($achieved = $user->tier_level >= $tier)
            <x-ui.card class="flex flex-col {{ $achieved ? 'border-[var(--ss-primary)]' : '' }}">
                <p class="text-xs font-bold uppercase tracking-[0.08em] text-[var(--ss-body)]">Tier {{ $tier }} · {{ $t['name'] }}</p>
                <ul class="mt-3 flex-1 space-y-2 text-xs text-[var(--ss-body)]">
                    <li class="flex gap-2"><span aria-hidden="true">🔐</span> {{ $t['req'] }}</li>
                    <li class="flex gap-2"><span aria-hidden="true">📈</span> {{ $t['limit'] }}</li>
                    <li class="flex gap-2"><span aria-hidden="true">⚡</span> {{ $t['eta'] }}</li>
                </ul>

                @if ($tier > $user->tier_level)
                    <form method="POST" action="{{ route('verify-tier.upgrade') }}" class="mt-4 space-y-2">
                        @csrf
                        <input type="hidden" name="tier" value="{{ $tier }}">
                        <x-ui.select name="identity_type" aria-label="Identity type">
                            <option value="BVN">Verify with BVN</option>
                            <option value="NIN">Verify with NIN</option>
                        </x-ui.select>
                        <x-ui.input name="identity_number" aria-label="11-digit identity number" placeholder="11-digit number"
                                    inputmode="numeric" maxlength="11" required class="ss-num tracking-widest" />
                        @error('identity_number') <p class="text-[11px] font-semibold text-[var(--ss-danger-ink)]">{{ $message }}</p> @enderror
                        <label class="mt-1 flex min-h-[44px] items-start gap-2 text-[11px] leading-snug text-[var(--ss-body)]">
                            <input type="checkbox" name="kyc_consent" value="1" class="mt-0.5 h-[18px] w-[18px] shrink-0 accent-[var(--ss-primary)]">
                            <span>I consent to SwiftSub verifying my BVN/NIN with its identity-verification partner for identity verification purposes — see the <a href="{{ route('privacy') }}" class="font-bold text-[var(--ss-primary-ink)] underline">Privacy Policy</a>.</span>
                        </label>
                        @error('kyc_consent') <p class="text-[11px] font-semibold text-[var(--ss-danger-ink)]">{{ $message }}</p> @enderror
                        <x-ui.button type="submit" class="w-full">
                            Verify &amp; upgrade to Tier {{ $tier }}
                        </x-ui.button>
                    </form>
                @elseif ($tier === $user->tier_level)
                    <p class="mt-4 rounded-[var(--ss-radius-md)] bg-[var(--ss-primary)] py-2.5 text-center text-xs font-bold text-[var(--ss-on-primary)]">Current tier ✓</p>
                @else
                    <p class="mt-4 rounded-[var(--ss-radius-md)] bg-[var(--ss-surface-2)] py-2.5 text-center text-xs font-bold text-[var(--ss-body)]">Completed ✓</p>
                @endif
            </x-ui.card>
        @endforeach
    </div>

    <p class="mt-4 text-center text-[11px] text-[var(--ss-body)]">
        Tier upgrades verify your BVN/NIN first (identity numbers are checked and immediately discarded — never stored). Sandbox mode validates format only until a live KYC provider is connected.
        @if ($va) Current: <span class="font-bold text-[var(--ss-ink)]">{{ $va->bank_name }} · {{ $va->account_number }}</span> @endif
    </p>
</div>
@endsection
