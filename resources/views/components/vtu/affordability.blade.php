{{--
    Affordability gate for a purchase wizard.

    Requires the PARENT Alpine scope to expose:
      payAmount    : number  (price of the current selection, 0 = none)
      afford       : {affordable, shortfall, remaining}  (SwiftSub.affordability)
      canPay       : boolean (selection valid AND affordable)

    Renders a blocking shortfall banner (+ Fund Wallet link) or, when the
    purchase is affordable, the balance remaining afterwards. Semantic
    warning tokens only: warning-ink on warning-soft is AA in both modes.
--}}
<div x-show="payAmount > 0 && ! afford.affordable" x-cloak role="alert"
     class="mb-2 flex flex-wrap items-center gap-2 rounded-[var(--ss-radius-md)] border border-[var(--ss-warning)] bg-[var(--ss-warning-soft)] px-3 py-2 text-xs font-bold text-[var(--ss-warning-ink)]">
    <span class="min-w-0">
        Insufficient balance — you need ₦<span x-text="Number(afford.shortfall).toLocaleString('en-NG', {minimumFractionDigits:2})"></span> more.
    </span>
    <a href="{{ route('wallet.fund') }}"
       class="ml-auto inline-flex min-h-[44px] items-center rounded-[var(--ss-radius-sm)] bg-[var(--ss-primary)] px-3 text-[var(--ss-on-primary)] hover:bg-[var(--ss-primary-hover)]">
        Fund Wallet
    </a>
</div>

<div x-show="payAmount > 0 && afford.affordable" x-cloak
     class="mb-2 flex items-center justify-between gap-3 rounded-[var(--ss-radius-md)] bg-[var(--ss-surface-2)] px-3 py-2 text-xs font-bold text-[var(--ss-body)]">
    <span>Balance after purchase</span>
    <span class="ss-num text-[var(--ss-ink)]">₦<span x-text="Number(afford.remaining).toLocaleString('en-NG', {minimumFractionDigits:2})"></span></span>
</div>
