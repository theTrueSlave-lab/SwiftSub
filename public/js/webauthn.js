/**
 * SwiftSub WebAuthn Fingerprint - Debug Version
 */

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

async function registerFingerprint() {
    console.log('registerFingerprint clicked');
    const btn = document.getElementById('webauthn-register-btn');
    const status = document.getElementById('webauthn-status');
    
    if (!isWebAuthnSupported()) {
        const msg = 'Fingerprint not supported on this device/browser. Use Chrome on Android with fingerprint enabled, or Safari on iPhone with Face ID.';
        console.error(msg);
        if (status) status.textContent = msg;
        alert(msg);
        return;
    }

    if (!window.isSecureContext) {
        const msg = 'Fingerprint requires HTTPS. Your site must be https:// (you have it, but check if you are on https). Current: ' + window.location.protocol;
        if (status) status.textContent = msg;
        alert(msg);
        return;
    }

    try {
        if (btn) { btn.disabled = true; btn.textContent = 'Waiting for fingerprint...'; }
        if (status) { status.textContent = 'Getting options from server...'; status.style.color = 'blue'; }

        const csrf = document.querySelector('meta[name="csrf-token"]');
        if (!csrf) throw new Error('CSRF token not found - refresh page');

        console.log('Fetching register options...');
        const optionsRes = await fetch('/webauthn/register/options', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf.content, 'Accept': 'application/json' },
        });
        
        console.log('Options response', optionsRes.status);
        const optionsText = await optionsRes.text();
        console.log('Options body', optionsText);
        
        if (!optionsRes.ok) {
            throw new Error('Server error ' + optionsRes.status + ': ' + optionsText.substring(0,200));
        }

        const options = JSON.parse(optionsText);

        if (status) status.textContent = 'Touch your fingerprint sensor now... (check phone popup)';

        // Convert
        options.challenge = base64UrlDecode(options.challenge);
        options.user.id = base64UrlDecode(options.user.id);
        if (options.excludeCredentials) {
            options.excludeCredentials = options.excludeCredentials.map(c => ({
                ...c,
                id: base64UrlDecode(c.id),
            }));
        }

        console.log('Calling navigator.credentials.create', options);
        const credential = await navigator.credentials.create({ publicKey: options });
        console.log('Credential created', credential);

        const data = {
            id: credential.id,
            rawId: base64UrlEncode(credential.rawId),
            type: credential.type,
            response: {
                attestationObject: base64UrlEncode(credential.response.attestationObject),
                clientDataJSON: base64UrlEncode(credential.response.clientDataJSON),
            },
            deviceName: navigator.userAgent.substring(0, 100),
        };

        if (status) status.textContent = 'Verifying on server...';

        const verifyRes = await fetch('/webauthn/register/verify', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf.content, 'Accept': 'application/json' },
            body: JSON.stringify(data),
        });

        const verifyText = await verifyRes.text();
        console.log('Verify response', verifyRes.status, verifyText);
        
        let result;
        try { result = JSON.parse(verifyText); } catch { throw new Error('Invalid JSON: ' + verifyText.substring(0,200)); }

        if (result.success) {
            if (status) { status.textContent = 'Fingerprint registered! ✅'; status.style.color = 'green'; }
            alert('Fingerprint enabled! You can now login with fingerprint.');
            window.location.reload();
        } else {
            throw new Error(result.message || 'Registration failed');
        }

    } catch (e) {
        console.error('WebAuthn register failed', e);
        let msg = e.message || 'Failed';
        if (e.name === 'NotAllowedError') msg = 'Fingerprint cancelled or timed out - try again and touch sensor quickly';
        if (e.name === 'InvalidStateError') msg = 'This device already registered - remove old one first';
        if (e.name === 'NotSupportedError') msg = 'This device does not support fingerprint - use Android Chrome or iPhone Safari';
        if (status) { status.textContent = 'Failed: ' + msg; status.style.color = 'red'; }
        alert('Fingerprint failed: ' + msg + '\n\nOpen browser console (F12) for details. Try on Android Chrome.');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = 'Enable Fingerprint'; }
    }
}

async function loginWithFingerprint() {
    console.log('loginWithFingerprint clicked');
    const btn = document.getElementById('webauthn-login-btn');
    const status = document.getElementById('webauthn-login-status');
    const emailInput = document.querySelector('input[name="email"]');
    const email = emailInput ? emailInput.value : '';

    if (!isWebAuthnSupported()) {
        alert('Fingerprint not supported. Use Chrome on Android or Safari on iPhone.');
        return;
    }

    try {
        if (btn) { btn.disabled = true; btn.textContent = 'Waiting...'; }
        if (status) status.textContent = 'Getting options...';

        const csrf = document.querySelector('meta[name="csrf-token"]');
        const optionsRes = await fetch('/webauthn/login/options', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf ? csrf.content : '', 'Accept': 'application/json' },
            body: JSON.stringify({ email: email }),
        });

        const optionsText = await optionsRes.text();
        console.log('Login options', optionsRes.status, optionsText);
        const options = JSON.parse(optionsText);

        if (options.allowCredentials && options.allowCredentials.length === 0 && !email) {
            if (status) status.textContent = 'No fingerprint found. Enter email first.';
            alert('No fingerprint found for this device. Login with password, then enable fingerprint in Profile > Fingerprint Login.');
            return;
        }

        options.challenge = base64UrlDecode(options.challenge);
        if (options.allowCredentials) {
            options.allowCredentials = options.allowCredentials.map(c => ({
                ...c,
                id: base64UrlDecode(c.id),
            }));
        }

        if (status) status.textContent = 'Touch fingerprint sensor...';
        const credential = await navigator.credentials.get({ publicKey: options });
        console.log('Got credential', credential);

        const data = {
            id: credential.id,
            rawId: base64UrlEncode(credential.rawId),
            type: credential.type,
            response: {
                authenticatorData: base64UrlEncode(credential.response.authenticatorData),
                clientDataJSON: base64UrlEncode(credential.response.clientDataJSON),
                signature: base64UrlEncode(credential.response.signature),
                userHandle: credential.response.userHandle ? base64UrlEncode(credential.response.userHandle) : null,
            },
            email: email,
            remember: true,
        };

        if (status) status.textContent = 'Verifying...';
        const verifyRes = await fetch('/webauthn/login/verify', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf ? csrf.content : '', 'Accept': 'application/json' },
            body: JSON.stringify(data),
        });

        const verifyText = await verifyRes.text();
        console.log('Login verify', verifyRes.status, verifyText);
        const result = JSON.parse(verifyText);

        if (result.success) {
            if (status) status.textContent = 'Verified! Redirecting...';
            window.location.href = result.redirect || '/dashboard';
        } else {
            throw new Error(result.message || 'Login failed');
        }

    } catch (e) {
        console.error('Login failed', e);
        let msg = e.message || 'Failed';
        if (e.name === 'NotAllowedError') msg = 'Cancelled';
        if (status) status.textContent = 'Failed: ' + msg;
        alert('Fingerprint login failed: ' + msg);
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = 'Login with Fingerprint'; }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    console.log('WebAuthn JS loaded, supported:', isWebAuthnSupported(), 'secure:', window.isSecureContext);
    if (isWebAuthnSupported() && document.getElementById('webauthn-login-btn')) {
        if (PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable) {
            PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable().then(available => {
                console.log('Platform authenticator available:', available);
                const hint = document.getElementById('webauthn-hint');
                if (hint) {
                    hint.textContent = available ? 'Fingerprint available on this device ✅' : 'Fingerprint not available on this device ❌ - use Android Chrome / iPhone Safari';
                }
            });
        }
    }
    const regBtn = document.getElementById('webauthn-register-btn');
    if (regBtn) {
        console.log('Register button found');
        // Test if click handler works
        regBtn.addEventListener('click', () => console.log('Button click event fired'));
    }
});
