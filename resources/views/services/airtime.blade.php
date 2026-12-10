@extends('layouts.app')

@section('title', 'Airtime TopUp')

@section('content')
<div x-data="airtimeBundle()">
    <x-vtu.purchase-shell title="Airtime TopUp" subtitle="Instant VTU top-up on every network" :wallet="$wallet">

        {{-- Network selector --}}
        <div class="mt-2 flex justify-between gap-2" role="group" aria-label="Network">
            <template x-for="n in networks" :key="n">
                <button type="button" @click="network = n"
                        :aria-pressed="network === n"
                        class="tap-target flex flex-1 items-center justify-center rounded-xl border p-2 transition"
                        :class="network === n ? 'border-[var(--color-primary)] bg-[var(--color-surface)] ring-2 ring-[var(--color-primary)]/20' : 'border-transparent'">
                    <img x-show="logoSrc(n)" :src="logoSrc(n)" :alt="n + ' logo'" width="48" height="48"
                         class="h-12 w-12 rounded-lg object-contain">
                    <span x-show="!logoSrc(n)" class="text-xs font-bold text-[var(--color-ink)]" x-text="n"></span>
                </button>
            </template>
        </div>

        <div class="mt-6 space-y-3">
            <div>
                <label for="airtime-phone" class="mb-1.5 block text-xs font-bold text-[var(--color-ink)]">Mobile Number</label>
                <input id="airtime-phone" type="tel" inputmode="numeric" maxlength="11" x-model="phone" autocomplete="tel"
                       placeholder="0803 000 0000"
                       class="w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 text-base text-[var(--color-ink)] placeholder:text-slate-500 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/30">
                <p x-show="phone && !phoneValid" x-cloak class="mt-1 text-xs font-semibold text-[var(--color-danger)]">Enter valid 11-digit number</p>
            </div>

            <div x-show="networkMismatch && !portedAck" x-cloak
                 class="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-xs">
                <span class="font-semibold text-[var(--color-ink)]" x-text="'Number is ' + detectedNetwork + ', selected ' + network"></span>
                <div class="mt-2 flex gap-2">
                    <button type="button" @click="network = detectedNetwork" class="tap-target rounded-full bg-brand-800 px-3 py-1 text-[11px] font-bold text-white">Switch</button>
                    <button type="button" @click="portedAck = true" class="tap-target rounded-full border border-[var(--color-border)] px-3 py-1 text-[11px] font-bold text-[var(--color-body)]">Ported number</button>
                </div>
            </div>

            @include('services.partials.beneficiaries', ['field' => 'phone', 'providerField' => 'network'])

            <div>
                <label for="airtime-amount" class="mb-1.5 block text-xs font-bold text-[var(--color-ink)]">Amount</label>
                <input id="airtime-amount" type="number" inputmode="numeric" x-model.number="amount" :min="min" :max="max"
                       placeholder="Amount"
                       class="w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 text-base text-[var(--color-ink)] placeholder:text-slate-500 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/30">
                <p class="mt-1 text-[11px] text-[var(--color-body)]">Min ₦50 · Max ₦50,000</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <template x-for="c in chips" :key="c">
                    <button type="button" @click="amount = c"
                            class="tap-target rounded-full border px-4 py-2 text-sm font-bold transition"
                            :class="amount === c
                                ? 'border-[var(--color-primary)] bg-[var(--color-primary)] text-white'
                                : 'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-ink)]'">
                        ₦<span x-text="c.toLocaleString()"></span>
                    </button>
                </template>
            </div>

            {{-- Order summary --}}
            <div class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-card">
                <div class="flex justify-between text-sm"><span class="text-[var(--color-body)]">Network</span><span class="font-bold text-[var(--color-ink)]" x-text="network"></span></div>
                <div class="mt-2 flex justify-between text-sm"><span class="text-[var(--color-body)]">Phone</span><span class="ss-num font-bold text-[var(--color-ink)]" x-text="phone || '—'"></span></div>
                <div class="mt-2 flex justify-between text-sm"><span class="text-[var(--color-body)]">Amount</span><span class="ss-num font-bold text-[var(--color-ink)]" x-text="amountValid ? SwiftSub.fmt(amount) : '—'"></span></div>
            </div>

            <div class="pb-24">
                <x-vtu.affordability />

                <div x-show="!phoneValid || !amountValid" x-cloak class="mb-2 rounded-xl bg-slate-100 px-3 py-2 text-xs font-bold text-[var(--color-danger)] dark:bg-slate-800">Enter mobile number and amount</div>

                <x-ui.button type="button" class="w-full" x-bind:disabled="!canPay" @click="if (canPay) confirmOpen = true">
                    <span x-text="canPay ? 'Purchase · ' + SwiftSub.fmt(amount) : (!afford.affordable && amountValid ? 'Insufficient balance' : 'Enter details')"></span>
                </x-ui.button>
            </div>
        </div>
    </x-vtu.purchase-shell>

    <form id="airtime-purchase-form" method="POST" action="{{ route('services.airtime.purchase') }}" class="hidden">
        @csrf
        <input type="hidden" name="transaction_pin" value="">
        <input type="hidden" name="network" :value="network">
        <input type="hidden" name="type" :value="type">
        <input type="hidden" name="amount" :value="amount">
        <input type="hidden" name="phone" :value="phone">
        <input type="hidden" name="ported_ack" :value="portedAck ? '1' : ''">
        <input type="hidden" name="save_beneficiary" :value="saveBeneficiary ? '1' : ''">
        <input type="hidden" name="beneficiary_label" :value="saveLabel">
    </form>

    @include('services.partials.pin-modal', ['formId' => 'airtime-purchase-form'])
</div>
@endsection

@push('scripts')
<script>
function airtimeBundle(){
    return {
        networks: @js($networks),
        logos: @js($logos),
        types: @js($types),
        chips: @js($chips),
        min: @js($min), max: @js($max),
        walletBalance: @js((float) $wallet->main_balance),
        network: 'MTN',
        type: 'VTU',
        amount: null,
        phone: '',
        confirmOpen: false,
        portedAck: false,
        saveBeneficiary: false,
        saveLabel: '',
        init(){ this.$watch('phone', ()=>{ this.portedAck = false; }); },
        logoSrc(n){ return this.logos?.[n] || ''; },
        get amountValid(){ return typeof this.amount === 'number' && this.amount >= this.min && this.amount <= this.max; },
        get phoneValid(){ return /^0\d{10}$/.test(this.phone); },
        get detectedNetwork(){ return SwiftSub.detectNetwork(this.phone); },
        get networkMismatch(){ return this.phoneValid && this.detectedNetwork && this.detectedNetwork !== this.network; },
        get networkBlocked(){ return this.networkMismatch && !this.portedAck; },
        get payAmount(){ return this.amountValid ? Number(this.amount) : 0; },
        get afford(){ return SwiftSub.affordability(this.walletBalance, this.payAmount); },
        get canPay(){ return this.phoneValid && this.amountValid && !this.networkBlocked && this.afford.affordable; },
        get payLabel(){ return this.amountValid ? SwiftSub.fmt(this.amount) + ' Airtime' : ''; }
    }
}
</script>
@endpush
