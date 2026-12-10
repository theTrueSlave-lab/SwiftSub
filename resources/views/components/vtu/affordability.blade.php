{{--
    Affordability gate for a purchase wizard.

    Requires the PARENT Alpine scope to expose:
      payAmount    : number  (price of the current selection, 0 = none)
      afford       : {affordable, shortfall, remaining}  (SwiftSub.affordability)
      canPay       : boolean (selection valid AND affordable)

    Renders a blocking shortfall banner (+ Fund Wallet link) or, when the
    purchase is affordable, the balance remaining afterwards.
--}}
<div x-show="payAmount > 0 && ! afford.affordable" x-cloak role="alert"
     class="mb-2 flex flex-wrap items-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
    <span>
        Insufficient balance — you need ₦<span x-text="Number(afford.shortfall).toLocaleString('en-NG', {minimumFractionDigits:2})"></span> more.
    </span>
    <a href="{{ route('wallet.fund') }}"
       class="tap-target ml-auto inline-flex items-center rounded-lg bg-amber-500 px-3 py-1.5 text-white hover:bg-amber-600">
        Fund Wallet
    </a>
</div>

<div x-show="payAmount > 0 && afford.affordable" x-cloak
     class="mb-2 flex items-center justify-between rounded-xl bg-slate-100 px-3 py-2 text-xs font-bold text-[var(--color-body)] dark:bg-slate-800">
    <span>Balance after purchase</span>
    <span class="ss-num">₦<span x-text="Number(afford.remaining).toLocaleString('en-NG', {minimumFractionDigits:2})"></span></span>
</div>
