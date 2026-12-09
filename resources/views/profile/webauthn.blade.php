@extends('layouts.app')

@section('title', 'Fingerprint Login')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <h1 class="text-xl font-extrabold text-slate-800 dark:text-white">Fingerprint Login</h1>
        <p class="text-xs text-slate-400">Use Face ID, Touch ID or fingerprint to login securely - no password needed.</p>
    </div>

    <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900 relative z-10">
        <div class="flex items-start gap-4">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-800 text-white dark:bg-brand-500/20">
                <svg viewBox="0 0 100 100" width="32" height="32" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-7 w-7" aria-hidden="true">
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
            <div class="flex-1">
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">Enable Fingerprint on this device</p>
                <p class="mt-1 text-xs text-slate-400">Works on Android Chrome (fingerprint), iPhone Safari (Face ID). Biometric never leaves device.</p>
                
                <div class="mt-4 flex flex-wrap gap-3">
                    <button type="button" id="webauthn-register-btn" 
                            style="pointer-events:auto !important; position:relative; z-index:50;"
                            class="rounded-xl bg-brand-800 px-6 py-3 text-sm font-bold text-white hover:bg-brand-900 active:scale-95 cursor-pointer touch-manipulation">
                        Enable Fingerprint
                    </button>
                    <a href="{{ route('profile') }}" class="rounded-xl bg-slate-100 px-6 py-3 text-sm font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Back</a>
                </div>
                <p id="webauthn-status" class="mt-3 text-xs font-bold text-slate-500 min-h-[20px]"></p>
            </div>
        </div>
    </div>

    <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <p class="text-sm font-extrabold text-slate-800 dark:text-white">Registered Devices ({{ $credentials->count() }})</p>
        <div class="mt-4 space-y-3">
            @forelse($credentials as $cred)
                <div class="flex items-center justify-between rounded-2xl bg-slate-50 p-4 dark:bg-slate-800/60">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-lg shadow-sm dark:bg-slate-900">📱</span>
                        <div>
                            <p class="text-sm font-bold text-slate-800 dark:text-white">{{ Str::limit($cred->device_name, 40) }}</p>
                            <p class="text-[11px] text-slate-400">Added {{ $cred->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                    <button type="button" onclick="deleteCredential({{ $cred->id }})" class="rounded-xl bg-rose-50 px-3 py-2 text-xs font-bold text-rose-600 cursor-pointer">Remove</button>
                </div>
            @empty
                <p class="rounded-2xl bg-amber-50 p-4 text-xs text-amber-700 dark:bg-amber-500/10">No fingerprint yet. Click Enable above. Must use Android Chrome or iPhone Safari.</p>
            @endforelse
        </div>
    </div>

    <div class="rounded-2xl bg-blue-50 p-4 dark:bg-blue-500/10 border border-blue-200">
        <p class="text-xs font-bold text-blue-800">Debug Info:</p>
        <p id="debug-info" class="text-[11px] text-blue-700 font-mono mt-1">Loading...</p>
        <button type="button" onclick="testClick()" class="mt-2 rounded bg-blue-600 px-3 py-1 text-xs text-white">Test if buttons work</button>
    </div>
</div>

<script>
// Inline WebAuthn - no external file needed (fixes 404 on cPanel)
function base64UrlEncode(buffer) {
    const bytes = new Uint8Array(buffer);
    let str = '';
    for (const byte of bytes) str += String.fromCharCode(byte);
    return btoa(str).replace(/\+/g, '-').replace(/\//g, '_').replace(/=/g, '');
}
function base64UrlDecode(str) {
    str = str.replace(/-/g, '+').replace(/_/g, '/');
    const pad = str.length % 4;
    if (pad) str += '='.repeat(4 - pad);
    const binary = atob(str);
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
    return bytes.buffer;
}
function isWebAuthnSupported() {
    return window.PublicKeyCredential && typeof window.PublicKeyCredential === 'function';
}
function testClick() {
    alert('Button works! WebAuthn supported: ' + isWebAuthnSupported() + ', Secure: ' + window.isSecureContext);
}
async function registerFingerprint() {
    console.log('registerFingerprint clicked');
    const btn = document.getElementById('webauthn-register-btn');
    const status = document.getElementById('webauthn-status');
    if (!isWebAuthnSupported()) {
        alert('Fingerprint not supported. Use Chrome on Android with fingerprint enabled, or Safari on iPhone.');
        return;
    }
    if (!window.isSecureContext) {
        alert('Requires HTTPS - you are on ' + location.protocol);
        return;
    }
    try {
        if (btn) { btn.disabled = true; btn.textContent = 'Waiting...'; }
        if (status) { status.textContent = 'Getting options...'; status.style.color='blue'; }
        const csrf = document.querySelector('meta[name="csrf-token"]');
        if (!csrf) throw new Error('CSRF not found');
        const optionsRes = await fetch('/webauthn/register/options', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf.content, 'Accept': 'application/json' },
        });
        const optionsText = await optionsRes.text();
        console.log('Options', optionsRes.status, optionsText);
        if (!optionsRes.ok) throw new Error('Server error: ' + optionsText.substring(0,300));
        const options = JSON.parse(optionsText);
        if (status) status.textContent = 'Touch fingerprint sensor now...';
        options.challenge = base64UrlDecode(options.challenge);
        options.user.id = base64UrlDecode(options.user.id);
        if (options.excludeCredentials) {
            options.excludeCredentials = options.excludeCredentials.map(c => ({...c, id: base64UrlDecode(c.id)}));
        }
        const credential = await navigator.credentials.create({ publicKey: options });
        const data = {
            id: credential.id,
            rawId: base64UrlEncode(credential.rawId),
            type: credential.type,
            response: {
                attestationObject: base64UrlEncode(credential.response.attestationObject),
                clientDataJSON: base64UrlEncode(credential.response.clientDataJSON),
            },
            deviceName: navigator.userAgent.substring(0,100),
        };
        if (status) status.textContent = 'Verifying...';
        const verifyRes = await fetch('/webauthn/register/verify', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf.content, 'Accept': 'application/json' },
            body: JSON.stringify(data),
        });
        const verifyText = await verifyRes.text();
        console.log('Verify', verifyRes.status, verifyText);
        const result = JSON.parse(verifyText);
        if (result.success) {
            if (status) { status.textContent = 'Fingerprint registered! ✅'; status.style.color='green'; }
            alert('Fingerprint enabled!');
            location.reload();
        } else throw new Error(result.message);
    } catch (e) {
        console.error(e);
        let msg = e.message || 'Failed';
        if (e.name === 'NotAllowedError') msg = 'Cancelled or timed out - touch quickly';
        if (e.name === 'InvalidStateError') msg = 'Already registered';
        if (e.name === 'NotSupportedError') msg = 'Not supported - use Android Chrome / iPhone Safari';
        if (status) { status.textContent = 'Failed: ' + msg; status.style.color='red'; }
        alert('Failed: ' + msg);
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = 'Enable Fingerprint'; }
    }
}
function deleteCredential(id) {
    if (!confirm('Remove this device?')) return;
    fetch(`/webauthn/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
    }).then(r=>r.json()).then(data=>{
        if (data.success) { alert('Removed!'); location.reload(); }
        else alert('Failed: ' + data.message);
    }).catch(e=>alert('Failed: '+e.message));
}
document.addEventListener('DOMContentLoaded', function() {
    const debug = document.getElementById('debug-info');
    let info = 'UA: ' + navigator.userAgent.substring(0,80) + '\n';
    info += 'Secure: ' + window.isSecureContext + ' Protocol: ' + location.protocol + '\n';
    info += 'WebAuthn: ' + (window.PublicKeyCredential ? 'YES' : 'NO') + '\n';
    info += 'CSRF: ' + (document.querySelector('meta[name="csrf-token"]') ? 'found' : 'NOT FOUND') + '\n';
    if (debug) debug.innerText = info;
    const btn = document.getElementById('webauthn-register-btn');
    if (btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault(); e.stopPropagation();
            registerFingerprint();
        }, {capture:true});
        console.log('Click handler attached inline');
    }
    // Close sidebar that blocks clicks
    try { if (window.Alpine && Alpine.store) Alpine.store('ui').drawer = false; } catch {}
});
</script>
@endsection
