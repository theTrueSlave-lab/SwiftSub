@extends('layouts.app')

@section('title', 'Profile & Settings')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">

    <div>
        <h1 class="text-xl font-extrabold text-[var(--ss-ink)]">Profile &amp; Settings</h1>
        <p class="text-xs text-[var(--ss-body)]">Account details, security and appearance.</p>
    </div>

    <!-- Profile card -->
    <x-ui.card>
        <div class="flex flex-wrap items-center gap-4">
            <span class="flex h-16 w-16 items-center justify-center rounded-full bg-[var(--ss-brand)] text-2xl font-extrabold text-[var(--ss-on-brand)]">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-base font-extrabold text-[var(--ss-ink)]">{{ $user->name }}</p>
                <p class="truncate text-xs text-[var(--ss-body)]">{{ $user->email }} · {{ $user->phone }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <span class="rounded bg-[var(--ss-brand)] px-1.5 py-px text-[11px] font-extrabold tracking-wider text-[var(--ss-on-brand)]">{{ $user->tierLabel() }}</span>
                    <span class="ss-pill {{ $user->is_active ? 'ss-pill-success' : 'ss-pill-danger' }}">
                        {{ $user->is_active ? 'Active' : 'Deactivated' }}
                    </span>
                </div>
            </div>
            <x-ui.button :href="route('verify-tier')" variant="secondary" class="shrink-0">Verify Tier</x-ui.button>
        </div>
    </x-ui.card>

    <div class="grid gap-5 sm:grid-cols-2">
        <!-- Appearance -->
        <x-ui.card @click="$store.theme.toggle()">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-extrabold text-[var(--ss-ink)]">Appearance</p>
                    <p class="text-xs text-[var(--ss-body)]">Dark Mode / Light Mode</p>
                </div>
                {{-- switch: 44px hit area; the card itself stays clickable --}}
                <button type="button" role="switch" :aria-checked="$store.theme.dark ? 'true' : 'false'"
                        aria-label="Toggle dark mode" @click.stop="$store.theme.toggle()"
                        class="flex min-h-[44px] min-w-[44px] items-center justify-center">
                    <span class="relative block h-7 w-12 rounded-full transition"
                          :class="$store.theme.dark ? 'bg-[var(--ss-primary)]' : 'bg-[var(--ss-border-control)]'">
                        <span class="absolute top-0.5 h-6 w-6 rounded-full bg-[var(--ss-surface)] shadow transition-all"
                              :class="$store.theme.dark ? 'left-[22px]' : 'left-0.5'"></span>
                    </span>
                </button>
            </div>
            <p class="mt-3 text-[11px] text-[var(--ss-body)]">Tap the switch (or the moon/sun in the header) to toggle. Your choice is remembered on this device.</p>
        </x-ui.card>

        <!-- PaymentPoint VA -->
        <x-ui.card>
            <p class="text-sm font-extrabold text-[var(--ss-ink)]">PaymentPoint Funding Account</p>
            @if ($va)
                <p class="ss-num mt-2 break-all text-xl font-extrabold tracking-wide text-[var(--ss-ink)]">{{ $va->account_number }}</p>
                <p class="break-words text-xs text-[var(--ss-body)]">{{ $va->bank_name }} · {{ $va->account_name }}</p>
            @else
                <p class="mt-2 text-xs text-[var(--ss-body)]">Not provisioned yet.</p>
            @endif
        </x-ui.card>
    </div>

    <!-- Identity: name / phone -->
    <x-ui.card>
        <p class="text-sm font-extrabold text-[var(--ss-ink)]">Name &amp; phone</p>
        <form method="POST" action="{{ route('profile.update') }}" class="mt-3 grid gap-3 sm:grid-cols-3">
            @csrf
            <div class="sm:col-span-2">
                <x-ui.input name="name" label="Full name" required maxlength="120" :value="$user->name" />
            </div>
            <x-ui.input name="phone" label="Phone" required inputmode="numeric" maxlength="11"
                        :value="$user->phone" class="ss-num" />
            <div class="sm:col-span-3">
                <x-ui.button type="submit" variant="secondary">Save changes</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <!-- Email change (re-verifies) -->
    <x-ui.card>
        <p class="text-sm font-extrabold text-[var(--ss-ink)]">Email address</p>
        <p class="mt-0.5 text-xs text-[var(--ss-body)]">Changing your email signs the new address in immediately but <b>locks funding &amp; purchases</b> until you verify it (we'll email a link).</p>
        <form method="POST" action="{{ route('profile.email') }}" class="mt-3 grid gap-3 sm:grid-cols-3">
            @csrf
            <div class="sm:col-span-2">
                <x-ui.input name="email" type="email" label="New email" required :value="$user->email" />
            </div>
            <x-ui.input name="password" type="password" label="Current password" required autocomplete="current-password" />
            <div class="sm:col-span-3">
                <x-ui.button type="submit" variant="secondary">Change email</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <!-- Password change -->
    <x-ui.card>
        <p class="text-sm font-extrabold text-[var(--ss-ink)]">Password</p>
        <form method="POST" action="{{ route('profile.password') }}" class="mt-3 grid gap-3 sm:grid-cols-3">
            @csrf
            <x-ui.input name="current_password" type="password" label="Current password" required autocomplete="current-password" />
            <x-ui.input name="password" type="password" label="New password" required autocomplete="new-password" />
            <x-ui.input name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
            <div class="sm:col-span-3">
                <x-ui.button type="submit" variant="secondary">Update password</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <!-- Fingerprint Login -->
    <x-ui.card>
        <div class="flex flex-wrap items-center gap-4">
            <span class="flex h-11 w-11 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-primary-soft)] text-lg" aria-hidden="true">🔐</span>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">Fingerprint Login</p>
                <p class="text-xs text-[var(--ss-body)]">{{ $user->hasWebAuthn() ? $user->webauthnCredentials()->count().' device(s) registered' : 'Secure login with Face ID / Touch ID / Fingerprint' }}</p>
            </div>
            <x-ui.button :href="route('profile.webauthn')" :variant="$user->hasWebAuthn() ? 'primary' : 'secondary'">{{ $user->hasWebAuthn() ? 'Manage' : 'Enable' }} →</x-ui.button>
        </div>
    </x-ui.card>

    <!-- Saved beneficiaries -->
    <x-ui.card>
        <div class="flex flex-wrap items-center gap-4">
            <span class="flex h-11 w-11 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-trust-soft)] text-lg" aria-hidden="true">👥</span>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">Saved beneficiaries</p>
                <p class="text-xs text-[var(--ss-body)]">{{ $beneficiaryCount }} saved quick-select numbers.</p>
            </div>
            <x-ui.button :href="route('beneficiaries.index')" variant="secondary">Manage →</x-ui.button>
        </div>
    </x-ui.card>

    <!-- Change PIN -->
    <x-ui.card>
        <p class="text-sm font-extrabold text-[var(--ss-ink)]">Change Transaction PIN</p>
        <p class="text-xs text-[var(--ss-body)]">Used to authorise every purchase.</p>

        {{-- Security explainer: why password + current PIN --}}
        <div class="mt-3 rounded-[var(--ss-radius-md)] bg-[var(--ss-trust-soft)] p-4 text-xs leading-relaxed text-[var(--ss-trust-ink)]" role="note">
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
                <x-ui.input name="current_password" type="password" label="Account Password"
                            autocomplete="current-password" required />
            </div>
            <x-ui.input name="current_pin" type="password" label="Current PIN" maxlength="4" inputmode="numeric"
                        autocomplete="current-password" required class="ss-num tracking-[0.5em]"
                        oninput="this.value=this.value.replace(/\D/g,'').slice(0,4); if(this.value.length===4) this.form.elements['transaction_pin'].focus()" />
            <x-ui.input name="transaction_pin" type="password" label="New PIN" maxlength="4" inputmode="numeric"
                        autocomplete="new-password" required class="ss-num tracking-[0.5em]"
                        oninput="this.value=this.value.replace(/\D/g,'').slice(0,4); if(this.value.length===4) this.form.elements['transaction_pin_confirmation'].focus()" />
            <x-ui.input name="transaction_pin_confirmation" type="password" label="Confirm new PIN" maxlength="4"
                        inputmode="numeric" autocomplete="new-password" required class="ss-num tracking-[0.5em]"
                        oninput="this.value=this.value.replace(/\D/g,'').slice(0,4)" />
            <div class="sm:col-span-3">
                <x-ui.button type="submit" variant="secondary">Update PIN</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
