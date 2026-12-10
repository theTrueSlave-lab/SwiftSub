{{--
    Accessible Transaction PIN confirmation dialog.

    Lives INSIDE the page's x-data scope: `confirmOpen` and `payLabel`
    resolve from the parent component through Alpine's scope chain.
    Props: $formId — id of the POST form to submit.

    A11y contract: role=dialog, aria-modal, aria-labelledby, Escape close,
    backdrop click close, and a keyboard focus trap (pinPad.trapTab).
    The submit button stays locked ("Processing purchase…") until the
    browser navigates; it is never re-enabled by a timer.
--}}
<div x-data="pinPad" x-show="confirmOpen" x-cloak
     x-effect="document.body.style.overflow = confirmOpen ? 'hidden' : ''"
     @keydown.escape.window="if (confirmOpen && !submitting) { reset(); confirmOpen = false }"
     class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/60 p-4 backdrop-blur-sm sm:items-center"
     role="dialog" aria-modal="true" aria-labelledby="pin-dialog-title">
    <div x-show="confirmOpen" x-transition.scale.origin.bottom
         x-ref="panel"
         @keydown.tab="trapTab($event)"
         @click.outside="if (!submitting) { reset(); confirmOpen = false }"
         class="w-full max-w-sm rounded-3xl bg-[var(--color-surface)] p-6 shadow-float">

        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-800 text-white" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </span>
                <div>
                    <h2 id="pin-dialog-title" class="text-sm font-extrabold text-[var(--color-ink)]">Enter Transaction PIN</h2>
                    <p class="text-xs text-[var(--color-body)]">Confirm your purchase of <span class="font-bold text-[var(--color-primary)]" x-text="payLabel"></span></p>
                </div>
            </div>
            <button type="button" @click="if (!submitting) { reset(); confirmOpen = false }"
                    class="tap-target rounded-lg p-1 text-[var(--color-body)] hover:bg-slate-100 dark:hover:bg-slate-800"
                    aria-label="Close PIN dialog">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- live lockout state, polled from /pin-status -->
        <div x-show="lockState.locked" x-cloak class="mt-4 rounded-2xl bg-rose-50 px-4 py-3 dark:bg-rose-500/10">
            <p class="text-xs font-extrabold text-rose-600">🔒 PIN temporarily locked</p>
            <p class="mt-1 text-[11px] text-rose-500">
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

        <p class="mt-3 text-center text-[11px]" :class="(lockState.attemptsLeft < 3) ? 'font-bold text-amber-600' : 'text-[var(--color-body)]'"
           x-text="lockState.attemptsLeft < 3
               ? ('⚠ ' + lockState.attemptsLeft + ' attempt' + (lockState.attemptsLeft === 1 ? '' : 's') + ' remaining before a 15-minute lock')
               : '3 wrong attempts lock your PIN for 15 minutes.'">3 wrong attempts lock your PIN for 15 minutes.</p>

        <div class="mt-6 flex gap-3">
            <button type="button" x-show="!submitting" @click="reset(); confirmOpen = false"
                    class="flex-1 rounded-xl border border-[var(--color-border)] px-4 py-3 text-sm font-bold text-[var(--color-body)] hover:bg-slate-50 dark:hover:bg-slate-800">
                Cancel
            </button>
            <button type="button" :disabled="!complete || lockState.locked || submitting" @click="submitViaForm('{{ $formId }}')"
                    class="flex-[2] rounded-xl bg-[var(--color-primary)] px-6 py-3 text-sm font-bold text-white transition hover:brightness-110 active:scale-95 disabled:cursor-not-allowed disabled:opacity-40">
                <span x-show="!submitting">Pay now</span>
                <span x-show="submitting" class="flex items-center justify-center gap-2">
                    <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                    Processing purchase…
                </span>
            </button>
        </div>
    </div>
</div>
