@extends('layouts.app')

@section('title', 'Verify Tier')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="mb-5">
        <h1 class="text-xl font-extrabold text-slate-800 dark:text-white">Verify Your Account</h1>
        <p class="text-xs text-[var(--color-body)]">Unlock higher limits and refresh your PaymentPoint funding account.</p>
    </div>

    <!-- Current tier -->
    <div class="mb-5 flex items-center gap-4 rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-800 text-xs font-extrabold text-white">{{ $user->tierLabel() }}</span>
        <div class="flex-1">
            <p class="text-sm font-extrabold text-slate-800 dark:text-white">You're on Tier {{ $user->tier_level }}</p>
            <p class="text-xs text-[var(--color-body)]">Single purchase limit ₦{{ number_format($user->tier_level === 1 ? 3000 : ($user->tier_level === 2 ? 20000 : 100000)) }} · Daily limit ₦{{ number_format($user->tier_level === 1 ? 10000 : ($user->tier_level === 2 ? 100000 : 1000000)) }}</p>
        </div>
        @if ($user->tier_level < 3)
            <span class="rounded-full bg-amber-100 px-3 py-1 text-[11px] font-extrabold uppercase text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">Verify your account</span>
        @else
            <span class="rounded-full bg-accent-50 px-3 py-1 text-[11px] font-extrabold uppercase text-accent-600 dark:bg-accent-500/15 dark:text-accent-300">Fully verified</span>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        @php
            $tiers = [
                1 => ['name' => 'Basic', 'req' => 'Phone + email', 'limit' => '₦3,000 / txn', 'eta' => 'Automatic on signup'],
                2 => ['name' => 'Silver', 'req' => 'BVN or NIN', 'limit' => '₦20,000 / txn', 'eta' => 'Instant review'],
                3 => ['name' => 'Gold', 'req' => 'BVN + valid ID + utility bill', 'limit' => '₦100,000 / txn', 'eta' => 'Reviewed in 24h'],
            ];
        @endphp
        @foreach ($tiers as $tier => $t)
            <div class="flex flex-col rounded-3xl border-2 p-5 shadow-card {{ $user->tier_level >= $tier ? 'border-accent-500 bg-accent-50/50 dark:bg-accent-500/5' : 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900' }}">
                <p class="text-xs font-bold uppercase tracking-wider text-[var(--color-body)]">Tier {{ $tier }} · {{ $t['name'] }}</p>
                <ul class="mt-3 flex-1 space-y-2 text-xs text-slate-500 dark:text-slate-300">
                    <li class="flex gap-2"><span>🔐</span> {{ $t['req'] }}</li>
                    <li class="flex gap-2"><span>📈</span> {{ $t['limit'] }}</li>
                    <li class="flex gap-2"><span>⚡</span> {{ $t['eta'] }}</li>
                </ul>

                @if ($tier > $user->tier_level)
                    <form method="POST" action="{{ route('verify-tier.upgrade') }}" class="mt-4 space-y-2">
                        @csrf
                        <input type="hidden" name="tier" value="{{ $tier }}">
                        <select name="identity_type" class="w-full rounded-xl border-0 bg-slate-100 px-3 py-2 text-xs font-bold outline-none dark:bg-slate-800">
                            <option value="BVN">Verify with BVN</option>
                            <option value="NIN">Verify with NIN</option>
                        </select>
                        <input name="identity_number" required inputmode="numeric" maxlength="11" placeholder="11-digit number"
                               class="ss-num w-full rounded-xl border-0 bg-slate-100 px-3 py-2 text-xs tracking-widest outline-none dark:bg-slate-800">
                        @error('identity_number') <p class="text-[11px] font-semibold text-rose-500 dark:text-rose-300">{{ $message }}</p> @enderror
                        <label class="mt-1 flex items-start gap-2 text-[11px] leading-snug text-slate-500 dark:text-slate-300">
                            <input type="checkbox" name="kyc_consent" value="1" class="mt-0.5 accent-[#1fa55a]">
                            <span>I consent to SwiftSub verifying my {{ '' }}BVN/NIN with its identity-verification partner for identity verification purposes — see the <a href="{{ route('privacy') }}" class="font-bold text-accent-500 underline dark:text-accent-300">Privacy Policy</a>.</span>
                        </label>
                        @error('kyc_consent') <p class="text-[11px] font-semibold text-rose-500 dark:text-rose-300">{{ $message }}</p> @enderror
                        <button class="w-full rounded-xl bg-brand-800 py-2.5 text-xs font-bold text-white hover:bg-brand-900">
                            Verify &amp; upgrade to Tier {{ $tier }}
                        </button>
                    </form>
                @elseif ($tier === $user->tier_level)
                    <p class="mt-4 rounded-xl bg-accent-500 py-2.5 text-center text-xs font-bold text-white">Current tier ✓</p>
                @else
                    <p class="mt-4 rounded-xl bg-slate-100 py-2.5 text-center text-xs font-bold text-[var(--color-body)] dark:bg-slate-800">Completed ✓</p>
                @endif
            </div>
        @endforeach
    </div>

    <p class="mt-4 text-center text-[11px] text-[var(--color-body)]">
        Tier upgrades verify your BVN/NIN first (identity numbers are checked and immediately discarded — never stored). Sandbox mode validates format only until a live KYC provider is connected.
        @if ($va) Current: <span class="font-bold">{{ $va->bank_name }} · {{ $va->account_number }}</span> @endif
    </p>
</div>
@endsection
