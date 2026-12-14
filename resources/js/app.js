/**
 * SwiftSub front-end runtime (Vite entry).
 *
 * Alpine is imported and started ONCE from this bundle (no vendored copy,
 * no duplicate instances). All interactive widgets are Alpine components
 * registered before Alpine.start().
 */
import Alpine from 'alpinejs';
import * as WebAuthn from './webauthn';

// Inline page scripts may reference window.Alpine.
window.Alpine = Alpine;

// Shared WebAuthn ceremonies (login + passkey management pages).
window.SwiftSubWebAuthn = WebAuthn;

const safeStore = {
  get(key) { try { return window.localStorage.getItem(key); } catch { return null; } },
  set(key, value) { try { window.localStorage.setItem(key, value); } catch { /* blocked — session-only */ } },
};

window.SwiftSub = (() => {
  const fmt = (n, dp = 2) =>
    '₦' + Number(n || 0).toLocaleString('en-NG', { minimumFractionDigits: dp, maximumFractionDigits: dp });

  // Nigerian GSM prefix table — MIRRORS App\Support\NetworkPrefixes (PHP).
  // Keep both in sync. 5-digit (07025/07026 ex-Visafone) matched before 4-digit.
  const NG_NETWORK_PREFIXES = {
    MTN: ['07025', '07026', '0703', '0704', '0706', '0803', '0806', '0810', '0813', '0814', '0816', '0903', '0906', '0913', '0916'],
    GLO: ['0705', '0805', '0807', '0811', '0815', '0905', '0915'],
    AIRTEL: ['0701', '0708', '0802', '0808', '0812', '0901', '0902', '0904', '0907', '0911', '0912'],
    '9MOBILE': ['0809', '0817', '0818', '0908', '0909'],
  };

  return {
    fmt,

    /**
     * Detect a Nigerian network from a (possibly partial) phone number.
     * @returns {'MTN'|'GLO'|'AIRTEL'|'9MOBILE'|null} null = too short or
     *          unknown prefix (CDMA/Ntel/typo). Works from 4 typed digits so
     *          the wizard can badge the network live while the user types.
     */
    detectNetwork(phone) {
      const p = String(phone || '').replace(/\D/g, '');
      if (p.length < 4) return null;
      const five = p.slice(0, 5), four = p.slice(0, 4);
      for (const [net, list] of Object.entries(NG_NETWORK_PREFIXES)) {
        if (list.includes(five)) return net;
      }
      for (const [net, list] of Object.entries(NG_NETWORK_PREFIXES)) {
        if (list.includes(four)) return net;
      }
      return null;
    },

    /** Inline identity verification (meter / IUC). */
    async verify(url, params) {
      const qs = new URLSearchParams(params).toString();
      const res = await fetch(`${url}?${qs}`, { headers: { 'Accept': 'application/json' } });
      const body = await res.json().catch(() => ({}));
      if (!res.ok) throw new Error(body.message || 'Verification failed');
      return body;
    },

    /** POST a form with the collected transaction PIN. */
    submitWithPin(form, pin) {
      if (! form) return;
      const input = form.querySelector('input[name="transaction_pin"]');
      if (! input) { form.submit(); return; } // no PIN field? just submit as-is
      input.value = pin;
      form.submit();
    },

    /** Shortfall/remaining for a wallet balance vs an amount (Naira). */
    affordability(balance, amount) {
      const b = Number(balance) || 0;
      const a = Number(amount) || 0;
      return {
        affordable: a > 0 && b >= a,
        shortfall: Math.max(0, a - b),
        remaining: Math.max(0, b - a),
      };
    },

    /** Quick-fill a saved beneficiary into a wizard's state. */
    fillBeneficiary(state, field, value, providerField, provider) {
      if (!state || !field || value === undefined || value === null) return;
      state[field] = String(value);
      if (providerField && provider) state[providerField] = provider;
    },

    /** Data-plan filtering shared by the Data page. */
    filterDataPlans(plans, network, validity, search) {
      const q = String(search || '').trim().toLowerCase();
      return (plans || [])
        .filter((p) => p.network === network && p.validity_group === validity)
        .filter((p) => !q || String(p.afrisub_name || '').toLowerCase().includes(q))
        .sort((a, b) => {
          const mbA = a.unit === 'GB' ? a.size * 1000 : a.size;
          const mbB = b.unit === 'GB' ? b.size * 1000 : b.size;
          if (mbA !== mbB) return mbA - mbB;
          return a.price - b.price;
        });
    },

    /** Per-group counts (e.g. plans per validity tab). */
    countBy(items, key) {
      return (items || []).reduce((acc, item) => {
        const k = typeof key === 'function' ? key(item) : item[key];
        acc[k] = (acc[k] || 0) + 1;
        return acc;
      }, {});
    },

    /** Copy text with a legacy fallback. Resolves to true on success. */
    async copy(text) {
      try {
        await navigator.clipboard.writeText(text);
        return true;
      } catch {
        const el = document.createElement('textarea');
        el.value = text;
        el.setAttribute('readonly', '');
        el.style.position = 'fixed';
        el.style.opacity = '0';
        document.body.appendChild(el);
        el.select();
        let ok = false;
        try { ok = document.execCommand('copy'); } catch { ok = false; }
        el.remove();
        return ok;
      }
    },

    /** Native share sheet with clipboard fallback ('shared'|'copied'|'cancelled'|'failed'). */
    async share({ title = 'SwiftSub receipt', text = '', url = '' } = {}) {
      if (navigator.share) {
        try {
          await navigator.share({ title, text, url });
          return 'shared';
        } catch {
          return 'cancelled';
        }
      }

      return (await this.copy([text, url].filter(Boolean).join('\n'))) ? 'copied' : 'failed';
    },

    /** RFC4122 v4 UUID (crypto when available). */
    uuid() {
      try { if (window.crypto?.randomUUID) return window.crypto.randomUUID(); } catch { /* fall through */ }
      return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
        const r = (Math.random() * 16) | 0;
        const v = c === 'x' ? r : (r & 0x3) | 0x8;
        return v.toString(16);
      });
    },
  };
})();

// ── ORDER-PROOF BOOT ────────────────────────────────────────────────────────
// Alpine's CDN build self-starts via queueMicrotask the instant ITS script
// executes. If app.js were to load after that (wrong script order, injected
// variants), the alpine:init event has ALREADY fired and a listener would
// never run — every store/component silently unregistered. So: if Alpine is
// already on the window, register immediately; otherwise wait for the event.
const __registerSwiftSub = () => {

  /* ── Theme toggle (persisted) ─────────────────────────────────── */
  Alpine.store('theme', {
    dark: safeStore.get('swiftsub-theme') === 'dark'
      || (safeStore.get('swiftsub-theme') === null && !!(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)),
    toggle() {
      this.dark = !this.dark;
      safeStore.set('swiftsub-theme', this.dark ? 'dark' : 'light');
      document.documentElement.classList.toggle('dark', this.dark);
    },
    init() { document.documentElement.classList.toggle('dark', this.dark); },
  });

  /* ── Sidebar drawer ───────────────────────────────────────────── */
  Alpine.store('ui', { drawer: false, chat: false, notifications: false });

  /* ── 4-digit transaction PIN input ──────────────────────────────
   * Contract (pin-modal.blade.php):
   *   digits[4], complete, submitting, lockState{locked,seconds,attemptsLeft},
   *   onKey(e,i) [desktop: real keydown keys], onInput(e,i) [mobile fallback —
   *   Android keyboards often send keydown 'Unidentified'; the character only
   *   arrives via the input event], onPaste(e), reset(), submitViaForm(formId).
   *   Auto-advance: after each digit focus jumps to the next box (Enter pays
   *   when complete; backspace steps back over empty boxes).
   * The modal root is the x-data root and is shown/hidden by the PARENT
   * wizard's `confirmOpen` via x-show — polling checks this.$root's
   * computed display so /pin-status is only fetched while the modal is
   * actually open (zero requests while hidden).
   *────────────────────────────────────────────────────────────────*/
  Alpine.data('pinPad', () => ({
    digits: ['', '', '', ''],
    submitting: false,
    lockState: { locked: false, seconds: 0, attemptsLeft: 3 },
    _timer: null,

    get complete() {
      return this.digits.length === 4 && this.digits.every((d) => /^\d$/.test(d));
    },

    async init() {
      await this.refreshLockState();

      // Poll lockout state ONLY while the dialog is visible. Focus is handled
      // by syncOpen() the moment confirmOpen flips — never by this timer.
      this._timer = setInterval(() => {
        if (this.isVisible()) this.refreshLockState();
      }, 1000);
    },

    destroy() {
      if (this._timer) clearInterval(this._timer);
    },

    /**
     * Called from x-effect="syncOpen(confirmOpen)" on the dialog panel
     * whenever the dialog opens or closes. Visibility is a synchronous class
     * binding, so the first PIN box is focusable in the microtask after the
     * flush: focus lands in < 50ms instead of waiting for the 1s polling
     * interval (the old ~1.3s lag). The trigger gets focus back on close.
     */
    syncOpen(open) {
      const root = this.$root;

      if (open && !root._pinTrigger) {
        root._pinTrigger = document.activeElement;
        // Run after Alpine's current flush (a microtask), so the panel's
        // x-show has made the boxes focusable. No setTimeout clamp.
        queueMicrotask(() => this.focusBox(0));
      } else if (!open && root._pinTrigger) {
        const trigger = root._pinTrigger;
        root._pinTrigger = null;
        try { trigger?.focus?.(); } catch { /* trigger detached */ }
      }
    },

    /** The modal root carries `hidden` (display:none) while closed. */
    isVisible() {
      try {
        return !!this.$root && getComputedStyle(this.$root).display !== 'none';
      } catch {
        return false;
      }
    },

    /** Live lockout state from GET /pin-status. */
    async refreshLockState() {
      try {
        const res = await fetch('/pin-status', { headers: { Accept: 'application/json' } });
        if (!res.ok) return;
        const s = await res.json();
        this.lockState = {
          locked: !!s.locked,
          seconds: s.seconds_remaining || 0,
          attemptsLeft: s.attempts_left ?? 3,
        };
        if (this.lockState.locked) this.reset(); // wipe any half-typed PIN
      } catch { /* offline — keep last known state */ }
    },

    focusBox(i) {
      // querySelectorAll('input') — NOT .children[i]: Alpine's x-for keeps a
      // <template> node in the parent, so children[i] indexing can be off by
      // one and silently focus the wrong box (or nothing at all).
      const boxes = this.$refs?.boxes?.querySelectorAll?.('input') ?? [];
      const box = boxes[i];
      if (box) {
        box.focus();
        // Select any existing digit so the next keystroke REPLACES it
        // (standard OTP-box behaviour) instead of being blocked by it.
        try { box.select(); } catch { /* ignore non-input edges */ }
      }
    },

    /**
     * INPUT-event path — the mobile lifeline. Android virtual keyboards
     * (GBoard etc.) frequently deliver keydown with key:'Unidentified'
     * (keyCode 229); the real character only surfaces via the input event.
     * onKey() deliberately lets those fall through (no preventDefault) so
     * this handler picks them up. On desktop, onKey's preventDefault
     * suppresses the input event — exactly ONE path runs per keystroke.
     */
    onInput(event, i) {
      const el = event.target;
      const clean = String(el.value || '').replace(/\D/g, '');

      if (! clean) { // box cleared (mobile backspace on a filled box)
        this.digits[i] = '';
        el.value = '';
        return;
      }

      // Distribute from position i — covers one digit, very fast typing and
      // OS-assisted multi-char inserts (e.g. paste on some keyboards).
      const end = Math.min(i + clean.length, 4);
      for (let k = i; k < end; k++) this.digits[k] = clean[k - i];

      // Re-sync this box (no maxlength — value may carry extra characters).
      el.value = this.digits[i];

      // ── AUTO-ADVANCE: jump to the first box after the run just entered.
      this.focusBox(Math.min(end, 3));
    },

    onKey(event, i) {
      if (event.metaKey || event.ctrlKey || event.altKey) return; // browser shortcuts

      switch (event.key) {
        case 'Backspace':
          event.preventDefault();
          if (this.digits[i]) {
            // Box has a digit: clear it, keep focus here.
            this.digits[i] = '';
            return;
          }
          // Empty box: step back AND clear the previous box.
          if (i > 0) {
            this.digits[i - 1] = '';
            this.focusBox(i - 1);
          }
          return;

        case 'Delete':
          event.preventDefault();
          this.digits[i] = '';
          return;

        case 'ArrowLeft':
          event.preventDefault();
          if (i > 0) this.focusBox(i - 1);
          return;

        case 'ArrowRight':
          event.preventDefault();
          if (i < 3) this.focusBox(i + 1);
          return;

        default:
          break;
      }

      // Single characters only; Tab/Enter/arrows etc. fall through untouched.
      if (event.key.length !== 1) return;
      if (!/^\d$/.test(event.key)) { event.preventDefault(); return; }

      event.preventDefault();
      this.digits[i] = event.key;
      if (i < 3) this.focusBox(i + 1);
    },

    onPaste(event) {
      const text = (event.clipboardData?.getData?.('text') || '').replace(/\D/g, '');
      if (text.length === 4) {
        event.preventDefault();
        this.digits = text.split('');
        this.focusBox(3);
      }
    },

    reset() {
      this.digits = ['', '', '', ''];
      this.submitting = false;
    },

    /**
     * Standard Blade form POST (full page navigation) — matches the hidden
     * purchase forms (e.g. data.blade.php): fill transaction_pin, submit().
     *
     * Once submitted the button stays LOCKED until the browser navigates.
     * It is never auto-re-enabled by a timer (that allowed double charges
     * on slow networks); a network error requires a reload.
     */
    submitViaForm(formId) {
      if (!this.complete || this.submitting || this.lockState.locked) return;

      const form = document.getElementById(formId);
      if (!form) { this.submitting = false; return; }

      // Per-checkout idempotency key: a duplicate POST (double tap, retry)
      // can never debit twice.
      if (!form.querySelector('input[name="idempotency_key"]')) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'idempotency_key';
        input.value = window.SwiftSub.uuid();
        form.appendChild(input);
      }

      this.submitting = true;
      window.SwiftSub.submitWithPin(form, this.digits.join(''));
    },

    /** Keep Tab / Shift+Tab focus inside the PIN dialog. */
    trapTab(event) {
      const items = Array.from(
        this.$refs.panel?.querySelectorAll('button:not([disabled]), input, a[href], [tabindex]:not([tabindex="-1"])') || []
      ).filter((el) => el.offsetParent !== null);

      if (!items.length) { event.preventDefault(); return; }

      const first = items[0], last = items[items.length - 1];
      const current = document.activeElement;

      if (event.shiftKey && (current === first || current === this.$refs.panel)) {
        event.preventDefault(); last.focus();
      } else if (!event.shiftKey && current === last) {
        event.preventDefault(); first.focus();
      }
    },
  }));

  /* ── Generic copy-to-clipboard helper ─────────────────────────── */
  Alpine.data('copier', (text = '') => ({
    copied: false,
    async copy(value) {
      const target = value || text;
      try {
        await navigator.clipboard.writeText(target);
      } catch {
        const el = document.createElement('textarea');
        el.value = target; document.body.appendChild(el);
        el.select(); document.execCommand('copy'); el.remove();
      }
      this.copied = true;
      setTimeout(() => (this.copied = false), 1600);
    },
  }));

  /* ── PWA install prompt (dashboard card) ─────────────────────── */
  Alpine.data('pwaInstall', () => ({
    canInstall: false,
    installed: false,
    promptEvent: null,
    init() {
      this.installed = !!(window.matchMedia && window.matchMedia('(display-mode: standalone)').matches);
      window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        this.promptEvent = event;
        this.canInstall = true;
      });
      window.addEventListener('appinstalled', () => {
        this.installed = true;
        this.canInstall = false;
      });
    },
    async install() {
      if (!this.promptEvent) return;
      this.promptEvent.prompt();
      try { await this.promptEvent.userChoice; } catch { /* dismissed */ }
      this.promptEvent = null;
      this.canInstall = false;
    },
  }));

  /* ── Accessible modal (role=dialog + focus trap) ─────────────── */
  Alpine.data('uiModal', () => ({
    open: false,
    lastFocused: null,
    previousOverflow: '',
    show() {
      this.lastFocused = document.activeElement;
      this.previousOverflow = document.body.style.overflow;
      document.body.style.overflow = 'hidden';
      this.open = true;
      // $nextTick is released when the enter transition finishes, which
      // guarantees the panel is visible before focus moves.
      this.$nextTick(() => this.focusFirst());
    },
    close() {
      this.open = false;
      document.body.style.overflow = this.previousOverflow || '';
      try { this.lastFocused?.focus?.(); } catch { /* ignore */ }
    },
    focusables() {
      const root = this.$refs.panel;
      if (!root) return [];
      return Array.from(root.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'))
        .filter((el) => el.offsetParent !== null);
    },
    focusFirst() {
      const items = this.focusables();
      (items[0] || this.$refs.panel)?.focus?.();
    },
    trapTab(event) {
      const items = this.focusables();
      if (!items.length) { event.preventDefault(); return; }
      const first = items[0], last = items[items.length - 1];
      if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    },
  }));

  /* ── Segmented control / tabs (arrow-key navigation) ─────────── */
  Alpine.data('segmented', () => ({
    tabs() {
      return Array.from(this.$el.querySelectorAll('[role="tab"]'));
    },
    move(delta) {
      const tabs = this.tabs();
      const i = tabs.indexOf(document.activeElement);
      if (i === -1) return;
      tabs[(i + delta + tabs.length) % tabs.length]?.focus();
    },
    moveTo(index) {
      const tabs = this.tabs();
      (index < 0 ? tabs[tabs.length - 1] : tabs[index])?.focus();
    },
  }));
};

// Register everything BEFORE start(): no event-order races.
__registerSwiftSub();
Alpine.start();

// ── Logout privacy hook: purge service-worker + CacheStorage pages ──
// Any logout form marked [data-clear-caches] clears cached HTML before the
// navigation, so a shared device keeps nothing from the previous session.
document.addEventListener('submit', (event) => {
  const form = event.target;
  if (!form || !form.matches || !form.matches('form[data-clear-caches]')) return;

  try {
    if (navigator.serviceWorker?.controller) {
      navigator.serviceWorker.controller.postMessage('clear-caches');
    }
    if (window.caches?.keys) {
      caches.keys()
        .then((keys) => keys.filter((k) => k.startsWith('swiftsub-')).forEach((k) => caches.delete(k)))
        .catch(() => {});
    }
  } catch { /* never block logout */ }
}, true);
