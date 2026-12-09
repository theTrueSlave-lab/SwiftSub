{{--
    Self-contained Transaction PIN confirm modal.
    Lives INSIDE the page's x-data scope: `confirmOpen` and `payLabel`
    resolve from the parent component through Alpine's scope chain.
    Props: $formId — id of the POST form to submit.
--}}
<div x-data="pinPad" x-show="confirmOpen" x-cloak
     class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/60 p-4 backdrop-blur-sm sm:items-center">
    <div x-show="confirmOpen" x-transition.scale.origin.bottom
         class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-float dark:bg-slate-900">

        <!-- live lockout state, polled from /pin-status -->
        <div x-show="lockState.locked" x-cloak class="mb-4 rounded-2xl bg-rose-50 px-4 py-3 dark:bg-rose-500/10">
            <p class="text-xs font-extrabold text-rose-600">🔒 PIN temporarily locked</p>
            <p class="mt-1 text-[11px] text-rose-500">
                Too many incorrect attempts. You can try again in
                <span class="font-extrabold" x-text="Math.ceil(lockState.seconds / 60) + ' min'"></span>
                — or contact support to unlock instantly.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-800 text-white">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            </span>
            <div>
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">Enter Transaction PIN</p>
                <p class="text-xs text-slate-400">Confirm your purchase of <span class="font-bold text-accent-500" x-text="payLabel"></span></p>
            </div>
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

        <p class="mt-3 text-center text-[11px]" :class="(lockState.attemptsLeft < 3) ? 'font-bold text-amber-500' : 'text-slate-400'"
           x-text="lockState.attemptsLeft < 3
               ? ('⚠ ' + lockState.attemptsLeft + ' attempt' + (lockState.attemptsLeft === 1 ? '' : 's') + ' remaining before a 15-minute lock')
               : '3 wrong attempts lock your PIN for 15 minutes.'">3 wrong attempts lock your PIN for 15 minutes.</p>

        <div class="mt-6 flex gap-3">
            <button type="button" x-show="!submitting" @click="reset(); confirmOpen = false"
                    class="flex-1 rounded-xl border border-slate-200 px-4 py-3 text-sm font-bold text-slate-500 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">
                Cancel
            </button>
            <button type="button" :disabled="!complete || lockState.locked" @click="submitViaForm('{{ $formId }}')"
                    class="rounded-xl bg-accent-500 px-6 py-3 text-sm font-bold text-white transition hover:bg-accent-600 active:scale-95 disabled:cursor-not-allowed disabled:opacity-40"
                    :class="submitting ? 'flex-[2]' : 'flex-[2]'">
                <span x-show="!submitting">Pay now</span>
                <span x-show="submitting" class="flex items-center justify-center gap-2">
                    <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                    Processing…
                </span>
            </button>
        </div>
    </div>
</div>
