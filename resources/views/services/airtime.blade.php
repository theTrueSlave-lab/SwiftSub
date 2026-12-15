@extends('layouts.app')

@section('title', 'Airtime TopUp')

@section('content')
<div x-data="airtimeBundle()">
    <x-vtu.purchase-shell title="Airtime TopUp" subtitle="Instant VTU top-up on every network" :wallet="$wallet">

        {{-- Network selector --}}
        <div class="mt-2 grid grid-cols-4 gap-2" role="group" aria-label="Network">
            <template x-for="n in networks" :key="n">
                <button type="button" @click="network = n"
                        :aria-pressed="network === n"
                        class="tap-target flex min-h-[72px] flex-1 items-center justify-center rounded-[var(--ss-radius-md)] border p-2 transition"
                        :class="network === n
                            ? 'border-[var(--ss-primary)] bg-[var(--ss-primary-soft)] ring-1 ring-[var(--ss-primary)]'
                            : 'border-[var(--ss-border-control)] bg-[var(--ss-surface)] hover:bg-[var(--ss-surface-2)]'">
                    <img x-show="logoSrc(n)" :src="logoSrc(n)" :alt="n + ' logo'" width="48" height="48"
                         class="h-12 w-12 rounded-lg object-contain">
                    <span x-show="!logoSrc(n)" class="text-xs font-bold text-[var(--ss-ink)]" x-text="n"></span>
                </button>
            </template>
        </div>

        <div class="mt-6 space-y-3">
            <div>
                <x-ui.input id="airtime-phone" name="airtime-phone" type="tel" label="Mobile Number"
                            inputmode="numeric" maxlength="11" placeholder="0803 000 0000"
                            autocomplete="tel" x-model="phone" />
                <p x-show="phone && !phoneValid" x-cloak class="mt-1 text-xs font-semibold text-[var(--ss-danger-ink)]">Enter valid 11-digit number</p>
            </div>

            <div x-show="networkMismatch && !portedAck" x-cloak
                 class="rounded-[var(--ss-radius-md)] bg-[var(--ss-warning-soft)] px-3 py-2 text-xs text-[var(--ss-warning-ink)]">
                <span class="font-semibold" x-text="'Number is ' + detectedNetwork + ', selected ' + network"></span>
                <div class="mt-2 flex flex-wrap gap-2">
                    <button type="button" @click="network = detectedNetwork" class="tap-target inline-flex items-center rounded-full bg-[var(--ss-primary)] px-3 text-[11px] font-bold text-[var(--ss-on-primary)]">Switch</button>
                    <button type="button" @click="portedAck = true" class="tap-target inline-flex items-center rounded-full border border-[var(--ss-border-control)] bg-[var(--ss-surface)] px-3 text-[11px] font-bold text-[var(--ss-ink)]">Ported number</button>
                </div>
            </div>

            @include('services.partials.beneficiaries', ['field' => 'phone', 'providerField' => 'network'])

            <div>
                <x-ui.input id="airtime-amount" name="airtime-amount" type="number" inputmode="numeric"
                            label="Amount" prefix="₦" placeholder="Amount"
                            x-model.number="amount" x-bind:min="min" x-bind:max="max" />
                <p class="mt-1 text-[11px] text-[var(--ss-body)]">Min ₦50 · Max ₦50,000</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <template x-for="c in chips" :key="c">
                    <button type="button" @click="amount = c"
                            class="tap-target ss-num rounded-full border px-4 text-sm font-bold transition"
                            :class="amount === c
                                ? 'border-[var(--ss-primary)] bg-[var(--ss-primary)] text-[var(--ss-on-primary)]'
                                : 'border-[var(--ss-border-control)] bg-[var(--ss-surface)] text-[var(--ss-ink)] hover:bg-[var(--ss-surface-2)]'">
                        ₦<span x-text="c.toLocaleString()"></span>
                    </button>
                </template>
            </div>

            {{-- Order summary --}}
            <x-ui.card padding="p-4">
                <div class="flex justify-between gap-3 text-sm"><span class="text-[var(--ss-body)]">Network</span><span class="font-bold text-[var(--ss-ink)]" x-text="network"></span></div>
                <div class="mt-2 flex justify-between gap-3 text-sm"><span class="text-[var(--ss-body)]">Phone</span><span class="ss-num font-bold text-[var(--ss-ink)]" x-text="phone || '—'"></span></div>
                <div class="mt-2 flex justify-between gap-3 text-sm"><span class="text-[var(--ss-body)]">Amount</span><span class="ss-num font-bold text-[var(--ss-ink)]" x-text="amountValid ? SwiftSub.fmt(amount) : '—'"></span></div>
            </x-ui.card>

            <div class="pb-24">
                <x-vtu.affordability />

                <div x-show="!phoneValid || !amountValid" x-cloak class="mb-2 rounded-[var(--ss-radius-md)] bg-[var(--ss-danger-soft)] px-3 py-2 text-xs font-bold text-[var(--ss-danger-ink)]">Enter mobile number and amount</div>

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
