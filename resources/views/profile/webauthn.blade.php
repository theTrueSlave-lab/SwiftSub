@extends('layouts.app')

@section('title', 'Fingerprint Login')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <h1 class="text-xl font-extrabold text-[var(--ss-ink)]">Fingerprint Login</h1>
        <p class="text-xs text-[var(--ss-body)]">Use Face ID, Touch ID or fingerprint to log in securely — no password needed.</p>
    </div>

    <x-ui.card>
        <div class="flex items-start gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-brand)] text-[var(--ss-on-brand)]" aria-hidden="true">
                <svg viewBox="0 0 100 100" width="28" height="28" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M56.00 55.50A3.5 4.5 0 1 1 54.25 56.10"/>
                    <path d="M51.58 69.34A10 11 0 1 1 63.66 53.50"/>
                    <path d="M44.25 73.56A17 19 0 1 1 70.74 61.30"/>
                    <path d="M41.86 79.56A24 26 0 0 1 29.45 47.11"/>
                    <path d="M33.09 39.99A24 26 0 0 1 67.43 36.08"/>
                    <path d="M72.78 43.00A24 26 0 0 1 64.00 78.52"/>
                    <path d="M54.09 81.90A24 26 0 0 1 29.45 64.89"/>
                    <path d="M34.50 82.58A31 33 0 0 1 19.12 56.88"/>
                    <path d="M19.68 47.14A31 33 0 0 1 44.62 21.50"/>
                    <path d="M54.31 21.32A31 33 0 0 1 79.94 45.46"/>
                    <path d="M80.88 56.88A31 33 0 0 1 58.02 85.88"/>
                    <path d="M47.30 86.87A31 33 0 0 1 23.15 70.50"/>
                    <path d="M23.57 82.64A38 40 0 0 1 10.58 58.95"/>
                    <path d="M10.14 48.51A38 40 0 0 1 27.86 18.08"/>
                    <path d="M38.16 13.36A38 40 0 0 1 74.87 23.72"/>
                    <path d="M81.55 33.22A38 40 0 0 1 80.91 72.00"/>
                    <path d="M72.43 82.64A38 40 0 0 1 35.00 89.59"/>
                </svg>
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">Enable fingerprint on this device</p>
                <p class="mt-1 text-xs text-[var(--ss-body)]">Works on Android Chrome (fingerprint) and iPhone Safari (Face ID). Your biometrics never leave the device.</p>

                <div class="mt-4 flex flex-wrap gap-3">
                    <x-ui.button type="button" id="webauthn-register-btn">Enable Fingerprint</x-ui.button>
                    <x-ui.button :href="route('profile')" variant="outline">Back</x-ui.button>
                </div>

                <p id="passkey-status" role="status" aria-live="polite" class="mt-3 min-h-[20px] text-xs font-bold text-[var(--ss-body)]"></p>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card>
        <p class="text-sm font-extrabold text-[var(--ss-ink)]">Registered devices ({{ $credentials->count() }})</p>

        <div class="mt-4 space-y-3">
            @forelse($credentials as $cred)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-[var(--ss-radius-md)] bg-[var(--ss-surface-2)] p-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-[var(--ss-radius-sm)] bg-[var(--ss-surface)] text-lg shadow-sm" aria-hidden="true">📱</span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-[var(--ss-ink)]">{{ Str::limit($cred->device_name, 40) }}</p>
                            <p class="text-[11px] text-[var(--ss-body)]">Added {{ $cred->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                    <button type="button" data-remove-passkey="{{ $cred->id }}"
                            class="min-h-[44px] rounded-[var(--ss-radius-sm)] bg-[var(--ss-danger-soft)] px-3 text-xs font-bold text-[var(--ss-danger-ink)] hover:bg-[var(--ss-danger)] hover:text-[var(--ss-on-danger)]">Remove</button>
                </div>
            @empty
                <p class="rounded-[var(--ss-radius-md)] bg-[var(--ss-warning-soft)] p-4 text-xs text-[var(--ss-warning-ink)]">
                    No fingerprint registered yet. Tap “Enable Fingerprint” above (Android Chrome or iPhone Safari).
                </p>
            @endforelse
        </div>
    </x-ui.card>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const status = document.getElementById('passkey-status');
    const registerBtn = document.getElementById('webauthn-register-btn');

    const setStatus = (message, tone) => {
        if (!status) return;
        status.textContent = message;
        status.className = 'mt-3 min-h-[20px] text-xs font-bold ' +
            (tone === 'error' ? 'text-[var(--ss-danger-ink)]' : tone === 'ok' ? 'text-[var(--ss-primary-ink)]' : 'text-[var(--ss-body)]');
    };

    if (registerBtn) {
        registerBtn.addEventListener('click', async function () {
            registerBtn.disabled = true;
            try {
                const result = await window.SwiftSubWebAuthn.registerPasskey({ onStatus: setStatus });
                setStatus(result.message || 'Fingerprint registered!', 'ok');
                setTimeout(() => window.location.reload(), 800);
            } catch (e) {
                setStatus(window.SwiftSubWebAuthn.friendlyError(e), 'error');
                registerBtn.disabled = false;
            }
        });
    }

    document.querySelectorAll('[data-remove-passkey]').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            if (!window.confirm('Remove this device?')) return;

            btn.disabled = true;
            try {
                await window.SwiftSubWebAuthn.deletePasskey(btn.dataset.removePasskey);
                window.location.reload();
            } catch (e) {
                setStatus(window.SwiftSubWebAuthn.friendlyError(e), 'error');
                btn.disabled = false;
            }
        });
    });
});
</script>
@endpush
