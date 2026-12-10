@extends('layouts.app')

@section('title', 'Profile & Settings')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">

    <div>
        <h1 class="text-xl font-extrabold text-slate-800 dark:text-white">Profile &amp; Settings</h1>
        <p class="text-xs text-[var(--color-body)]">Account details, security and appearance.</p>
    </div>

    <!-- Profile card -->
    <div class="flex items-center gap-4 rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <span class="flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-brand-600 to-brand-900 text-2xl font-extrabold text-white">
            {{ strtoupper(substr($user->name, 0, 1)) }}
        </span>
        <div class="min-w-0 flex-1">
            <p class="truncate text-base font-extrabold text-slate-800 dark:text-white">{{ $user->name }}</p>
            <p class="truncate text-xs text-[var(--color-body)]">{{ $user->email }} · {{ $user->phone }}</p>
            <div class="mt-1 flex items-center gap-2">
                <span class="rounded bg-brand-800 px-1.5 py-px text-[11px] font-extrabold tracking-wider text-white">{{ $user->tierLabel() }}</span>
                <span class="rounded-full px-2 py-px text-[11px] font-extrabold uppercase {{ $user->is_active ? 'bg-accent-50 text-accent-600' : 'bg-rose-100 text-rose-500' }} dark:bg-accent-500/15 dark:text-accent-300 dark:text-rose-300">
                    {{ $user->is_active ? 'Active' : 'Deactivated' }}
                </span>
            </div>
        </div>
        <a href="{{ route('verify-tier') }}" class="shrink-0 rounded-xl bg-brand-800 px-4 py-2.5 text-xs font-bold text-white hover:bg-brand-900">Verify Tier</a>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <!-- Appearance -->
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900"
             x-data @click="$store.theme.toggle()">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-extrabold text-slate-800 dark:text-white">Appearance</p>
                    <p class="text-xs text-[var(--color-body)]">Dark Mode / Light Mode</p>
                </div>
                <!-- switch -->
                <div class="relative h-7 w-12 cursor-pointer rounded-full transition"
                     :class="$store.theme.dark ? 'bg-accent-500' : 'bg-slate-300'">
                    <div class="absolute top-0.5 h-6 w-6 rounded-full bg-white shadow transition-all"
                         :class="$store.theme.dark ? 'left-[22px]' : 'left-0.5'"></div>
                </div>
            </div>
            <p class="mt-3 text-[11px] text-[var(--color-body)]">Tap the switch (or the moon/sun in the header) to toggle. Your choice is remembered on this device.</p>
        </div>

        <!-- PaymentPoint VA -->
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm font-extrabold text-slate-800 dark:text-white">PaymentPoint Funding Account</p>
            @if ($va)
                <p class="ss-num mt-2 text-xl font-extrabold tracking-wide text-brand-800 dark:text-brand-300">{{ $va->account_number }}</p>
                <p class="text-xs text-[var(--color-body)]">{{ $va->bank_name }} · {{ $va->account_name }}</p>
            @else
                <p class="mt-2 text-xs text-[var(--color-body)]">Not provisioned yet.</p>
            @endif
        </div>
    </div>

    <!-- Identity: name / phone -->
    <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <p class="text-sm font-extrabold text-slate-800 dark:text-white">Name &amp; phone</p>
        <form method="POST" action="{{ route('profile.update') }}" class="mt-3 grid gap-3 sm:grid-cols-3">
            @csrf
            <div class="sm:col-span-2">
                <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Full name</label>
                <input name="name" required maxlength="120" value="{{ $user->name }}"
                       class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                @error('name') <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-300">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Phone</label>
                <input name="phone" required inputmode="numeric" maxlength="11" value="{{ $user->phone }}"
                       class="ss-num mt-1 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                @error('phone') <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-300">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-3">
                <button class="rounded-xl bg-brand-800 px-6 py-3 text-sm font-bold text-white hover:bg-brand-900">Save changes</button>
            </div>
        </form>
    </div>

    <!-- Email change (re-verifies) -->
    <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <p class="text-sm font-extrabold text-slate-800 dark:text-white">Email address</p>
        <p class="mt-0.5 text-xs text-[var(--color-body)]">Changing your email signs the new address in immediately but <b>locks funding &amp; purchases</b> until you verify it (we'll email a link).</p>
        <form method="POST" action="{{ route('profile.email') }}" class="mt-3 grid gap-3 sm:grid-cols-3">
            @csrf
            <div class="sm:col-span-2">
                <label class="text-xs font-bold text-slate-500 dark:text-slate-300">New email</label>
                <input type="email" name="email" required value="{{ $user->email }}"
                       class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                @error('email') <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-300">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Current password</label>
                <input type="password" name="password" required
                       class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                @error('password') <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-300">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-3">
                <button class="rounded-xl bg-brand-800 px-6 py-3 text-sm font-bold text-white hover:bg-brand-900">Change email</button>
            </div>
        </form>
    </div>

    <!-- Password change -->
    <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <p class="text-sm font-extrabold text-slate-800 dark:text-white">Password</p>
        <form method="POST" action="{{ route('profile.password') }}" class="mt-3 grid gap-3 sm:grid-cols-3">
            @csrf
            <div>
                <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Current password</label>
                <input type="password" name="current_password" required
                       class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                @error('current_password') <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-300">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-xs font-bold text-slate-500 dark:text-slate-300">New password</label>
                <input type="password" name="password" required
                       class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                @error('password') <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-300">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Confirm new password</label>
                <input type="password" name="password_confirmation" required
                       class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
            </div>
            <div class="sm:col-span-3">
                <button class="rounded-xl bg-brand-800 px-6 py-3 text-sm font-bold text-white hover:bg-brand-900">Update password</button>
            </div>
        </form>
    </div>

    <!-- Fingerprint Login -->
    <div class="flex items-center gap-4 rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-green-50 text-lg dark:bg-green-500/10">🔐</span>
        <div class="flex-1">
            <p class="text-sm font-extrabold text-slate-800 dark:text-white">Fingerprint Login</p>
            <p class="text-xs text-[var(--color-body)]">{{ $user->hasWebAuthn() ? $user->webauthnCredentials()->count().' device(s) registered' : 'Secure login with Face ID / Touch ID / Fingerprint' }}</p>
        </div>
        <a href="{{ route('profile.webauthn') }}" class="rounded-xl {{ $user->hasWebAuthn() ? 'bg-green-600' : 'bg-brand-800' }} px-4 py-2.5 text-xs font-bold text-white hover:opacity-90">{{ $user->hasWebAuthn() ? 'Manage' : 'Enable' }} →</a>
    </div>

    <!-- Saved beneficiaries -->
    <div class="flex items-center gap-4 rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-50 text-lg dark:bg-brand-500/10">👥</span>
        <div class="flex-1">
            <p class="text-sm font-extrabold text-slate-800 dark:text-white">Saved beneficiaries</p>
            <p class="text-xs text-[var(--color-body)]">{{ $beneficiaryCount }} saved quick-select numbers.</p>
        </div>
        <a href="{{ route('beneficiaries.index') }}" class="rounded-xl bg-brand-800 px-4 py-2.5 text-xs font-bold text-white hover:bg-brand-900">Manage →</a>
    </div>

    <!-- Change PIN -->
    <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <p class="text-sm font-extrabold text-slate-800 dark:text-white">Change Transaction PIN</p>
        <p class="text-xs text-[var(--color-body)]">Used to authorise every purchase.</p>

        {{-- Security explainer: why password + current PIN --}}
        <div class="mt-3 rounded-2xl border border-blue-200 bg-blue-50 p-4 text-xs leading-relaxed text-blue-800 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-200" role="note">
            <p class="font-extrabold">Why we ask for your password AND your current PIN</p>
            <p class="mt-1">
                Your 4-digit PIN alone could be changed by anyone holding your unlocked phone.
                Requiring your <b>account password</b> as well keeps your wallet safe even then.
            </p>
            <p class="mt-1">
                <b>Lockout:</b> 3 wrong PIN attempts lock PIN changes for 15 minutes
                (the same lock that protects purchases). Support can unlock you instantly.
            </p>
        </div>

        <form method="POST" action="{{ route('profile.pin') }}" class="mt-4 grid gap-4 sm:grid-cols-3">
            @csrf
            <div class="sm:col-span-3">
                <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Account Password</label>
                <input type="password" name="current_password" autocomplete="current-password" required
                       class="mt-1.5 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                @error('current_password') <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-300">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Current PIN</label>
                <input type="password" name="current_pin" maxlength="4" inputmode="numeric" autocomplete="current-password" required
                       oninput="this.value=this.value.replace(/\D/g,'').slice(0,4); if(this.value.length===4) this.form.elements['transaction_pin'].focus()"
                       class="ss-num mt-1.5 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm tracking-[0.5em] outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                @error('current_pin') <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-300">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-xs font-bold text-slate-500 dark:text-slate-300">New PIN</label>
                <input type="password" name="transaction_pin" maxlength="4" inputmode="numeric" autocomplete="new-password" required
                       oninput="this.value=this.value.replace(/\D/g,'').slice(0,4); if(this.value.length===4) this.form.elements['transaction_pin_confirmation'].focus()"
                       class="ss-num mt-1.5 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm tracking-[0.5em] outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                @error('transaction_pin') <p class="mt-1 text-xs font-semibold text-rose-500 dark:text-rose-300">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Confirm new PIN</label>
                <input type="password" name="transaction_pin_confirmation" maxlength="4" inputmode="numeric" autocomplete="new-password" required
                       oninput="this.value=this.value.replace(/\D/g,'').slice(0,4)"
                       class="ss-num mt-1.5 w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm tracking-[0.5em] outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
            </div>
            <div class="sm:col-span-3">
                <button class="rounded-xl bg-brand-800 px-6 py-3 text-sm font-bold text-white hover:bg-brand-900">Update PIN</button>
            </div>
        </form>
    </div>
</div>
@endsection
