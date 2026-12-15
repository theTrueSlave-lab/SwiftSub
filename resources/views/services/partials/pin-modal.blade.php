{{--
    Accessible Transaction PIN confirmation dialog.

    Lives INSIDE the page's x-data scope: `confirmOpen` and `payLabel`
    resolve from the parent component through Alpine's scope chain.
    Props: $formId — id of the POST form to submit.

    A11y contract: role=dialog, aria-modal, aria-labelledby, Escape close,
    backdrop click close, immediate (< 50ms) focus on the first PIN box,
    keyboard focus trap (pinPad.trapTab) and focus restore to the trigger.
    The submit button stays locked ("Processing purchase…") until the
    browser navigates; it is never re-enabled by a timer.
--}}
{{-- Visibility uses class bindings (synchronous Alpine effects), not
     x-show: after its first toggle x-show defers showing to setTimeout,
     which is what made the old focus handling lag behind the dialog. --}}
<div x-data="pinPad" x-cloak
     :class="{ 'hidden': ! confirmOpen }"
     x-effect="document.body.style.overflow = confirmOpen ? 'hidden' : ''"
     @keydown.escape.window="if (confirmOpen && !submitting) { reset(); confirmOpen = false }"
     @click.self="if (!submitting) { reset(); confirmOpen = false }"
     class="ss-modal-backdrop"
     role="dialog" aria-modal="true" aria-labelledby="pin-dialog-title">
    <div :class="{ 'hidden': ! confirmOpen }"
         x-effect="syncOpen(confirmOpen)"
         x-ref="panel"
         @keydown.tab="trapTab($event)"
         class="ss-modal-panel ss-modal-in">

        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-[var(--ss-radius-md)] bg-[var(--ss-brand)] text-[var(--ss-on-brand)]" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </span>
                <div>
                    <h2 id="pin-dialog-title" class="text-sm font-extrabold text-[var(--ss-ink)]">Enter Transaction PIN</h2>
                    <p class="text-xs text-[var(--ss-body)]">Confirm your purchase of <span class="font-bold text-[var(--ss-primary-ink)]" x-text="payLabel"></span></p>
                </div>
            </div>
            <button type="button" @click="if (!submitting) { reset(); confirmOpen = false }"
                    class="ss-icon-btn -mr-2 -mt-2" aria-label="Close PIN dialog">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- live lockout state, polled from /pin-status -->
        <div x-show="lockState.locked" x-cloak role="alert"
             class="mt-4 rounded-[var(--ss-radius-md)] bg-[var(--ss-danger-soft)] px-4 py-3 text-[var(--ss-danger-ink)]">
            <p class="text-xs font-extrabold">🔒 PIN temporarily locked</p>
            <p class="mt-1 text-[11px]">
                Too many incorrect attempts. You can try again in
                <span class="font-extrabold" x-text="Math.ceil(lockState.seconds / 60) + ' min'"></span>
                — or contact support to unlock instantly.
            </p>
        </div>

        <div class="mt-6 flex justify-center gap-3" x-ref="boxes"
             @keydown.enter="if (complete && !lockState.locked && !submitting) submitViaForm('{{ $formId }}')">
            <template x-for="(d, i) in digits" :key="i">
                <input type="tel" inputmode="numeric" autocomplete="one-time-code"
                       autocapitalize="off" autocorrect="off" spellcheck="false"
                       :aria-label="'PIN digit ' + (i + 1)"
                       class="ss-pin-box" :value="d"
                       @input="onInput($event, i)"
                       @keydown="onKey($event, i)" @paste="onPaste($event)">
            </template>
        </div>

        <p class="mt-3 text-center text-[11px]" role="status" aria-live="polite"
           :class="(lockState.attemptsLeft < 3) ? 'font-bold text-[var(--ss-warning-ink)]' : 'text-[var(--ss-body)]'"
           x-text="lockState.attemptsLeft < 3
               ? ('⚠ ' + lockState.attemptsLeft + ' attempt' + (lockState.attemptsLeft === 1 ? '' : 's') + ' remaining before a 15-minute lock')
               : '3 wrong attempts lock your PIN for 15 minutes.'">3 wrong attempts lock your PIN for 15 minutes.</p>

        <div class="mt-6 flex gap-3">
            <button type="button" x-show="!submitting" @click="reset(); confirmOpen = false"
                    class="ss-btn ss-btn-outline flex-1">
                Cancel
            </button>
            <button type="button" :disabled="!complete || lockState.locked || submitting" @click="submitViaForm('{{ $formId }}')"
                    class="ss-btn ss-btn-primary flex-[2]">
                <span x-show="!submitting">Pay now</span>
                <span x-show="submitting" class="flex items-center justify-center gap-2">
                    <svg class="ss-spinner" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                    Processing purchase…
                </span>
            </button>
        </div>
    </div>
</div>
