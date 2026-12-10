/**
 * Shared WebAuthn (passkey / fingerprint) ceremony helpers.
 *
 * Used by BOTH the login page and the passkey management page through
 * window.SwiftSubWebAuthn (registered in app.js). No alert(), no console
 * logging: every failure is surfaced by the caller through an aria-live
 * status region using `friendlyError()`.
 */

export function base64UrlEncode(buffer) {
  const bytes = new Uint8Array(buffer);
  let str = '';
  for (const byte of bytes) str += String.fromCharCode(byte);
  return btoa(str).replace(/\+/g, '-').replace(/\//g, '_').replace(/=/g, '');
}

export function base64UrlDecode(str) {
  let s = String(str || '').replace(/-/g, '+').replace(/_/g, '/');
  const pad = s.length % 4;
  if (pad) s += '='.repeat(4 - pad);
  const binary = atob(s);
  const bytes = new Uint8Array(binary.length);
  for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
  return bytes.buffer;
}

export function isSupported() {
  return !!(window.PublicKeyCredential && navigator.credentials);
}

export function isPlatformAuthenticatorAvailable() {
  if (!isSupported() || !PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable) {
    return Promise.resolve(false);
  }
  return PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable().catch(() => false);
}

function csrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

async function postJson(url, body, method = 'POST') {
  const res = await fetch(url, {
    method,
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': csrfToken(),
    },
    body: body === undefined ? undefined : JSON.stringify(body),
  });

  const text = await res.text();
  let parsed = {};
  try { parsed = text ? JSON.parse(text) : {}; } catch { parsed = {}; }

  if (!res.ok) {
    throw new Error(parsed.message || `Request failed (${res.status}). Please try again.`);
  }

  return parsed;
}

/**
 * Fingerprint / Face ID login.
 * @returns {Promise<{success:boolean, redirect?:string}>}
 */
export async function loginWithPasskey({ email = '', onStatus = () => {} } = {}) {
  if (!isSupported()) {
    throw new Error('This browser does not support fingerprint or Face ID login.');
  }
  if (!window.isSecureContext) {
    throw new Error('Fingerprint login requires a secure (HTTPS) connection.');
  }

  onStatus('Preparing fingerprint login…', 'info');
  const options = await postJson('/webauthn/login/options', { email });

  options.challenge = base64UrlDecode(options.challenge);
  if (Array.isArray(options.allowCredentials) && options.allowCredentials.length) {
    options.allowCredentials = options.allowCredentials.map((c) => ({ ...c, id: base64UrlDecode(c.id) }));
  }

  onStatus('Touch the fingerprint sensor now…', 'info');
  const credential = await navigator.credentials.get({ publicKey: options });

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
    email,
    remember: true,
  };

  onStatus('Verifying…', 'info');
  const result = await postJson('/webauthn/login/verify', data);

  if (!result.success) {
    throw new Error(result.message || 'Fingerprint login failed.');
  }

  return result;
}

/**
 * Register this device as a passkey.
 * @returns {Promise<{success:boolean, message?:string}>}
 */
export async function registerPasskey({ deviceName = '', onStatus = () => {} } = {}) {
  if (!isSupported()) {
    throw new Error('This browser does not support passkeys.');
  }
  if (!window.isSecureContext) {
    throw new Error('Passkey registration requires a secure (HTTPS) connection.');
  }

  onStatus('Preparing registration…', 'info');
  const options = await postJson('/webauthn/register/options', {});

  options.challenge = base64UrlDecode(options.challenge);
  options.user.id = base64UrlDecode(options.user.id);
  if (Array.isArray(options.excludeCredentials)) {
    options.excludeCredentials = options.excludeCredentials.map((c) => ({ ...c, id: base64UrlDecode(c.id) }));
  }

  onStatus('Touch the fingerprint sensor now…', 'info');
  const credential = await navigator.credentials.create({ publicKey: options });

  const data = {
    id: credential.id,
    rawId: base64UrlEncode(credential.rawId),
    type: credential.type,
    response: {
      attestationObject: base64UrlEncode(credential.response.attestationObject),
      clientDataJSON: base64UrlEncode(credential.response.clientDataJSON),
    },
    deviceName: (deviceName || navigator.userAgent).substring(0, 100),
  };

  onStatus('Verifying…', 'info');
  const result = await postJson('/webauthn/register/verify', data);

  if (!result.success) {
    throw new Error(result.message || 'Registration failed.');
  }

  return result;
}

/** Remove a registered passkey. */
export async function deletePasskey(id) {
  return postJson(`/webauthn/${id}`, undefined, 'DELETE');
}

/** User-friendly message for a WebAuthn/DOM failure. */
export function friendlyError(error) {
  const name = error?.name || '';
  const message = error?.message || '';

  if (name === 'NotAllowedError') return 'Cancelled or timed out — touch the sensor promptly and try again.';
  if (name === 'InvalidStateError') return 'This device is already registered.';
  if (name === 'NotSupportedError') return 'Not supported here — use Android Chrome or iPhone Safari.';
  if (name === 'SecurityError') return 'Blocked for security reasons. Make sure you are on HTTPS.';
  if (message) return message;

  return 'Something went wrong. Please try again.';
}
