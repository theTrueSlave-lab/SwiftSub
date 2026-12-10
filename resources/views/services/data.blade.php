@extends('layouts.app')

@section('title', 'Data Bundle')

@section('content')
<div x-data="dataBundle()">
    <x-vtu.purchase-shell title="Data Bundle" subtitle="MTN · GLO · Airtel · 9mobile" :wallet="$wallet">

        {{-- Network selector --}}
        <div class="mt-2 flex justify-between gap-2" role="group" aria-label="Network">
            <template x-for="n in networks" :key="n">
                <button type="button" @click="network = n; plan = null"
                        :aria-pressed="network === n"
                        class="tap-target flex flex-1 items-center justify-center rounded-xl border p-2 transition"
                        :class="network === n ? 'border-[var(--color-primary)] bg-[var(--color-surface)] ring-2 ring-[var(--color-primary)]/20' : 'border-transparent'">
                    <img x-show="logoSrc(n)" :src="logoSrc(n)" :alt="n + ' logo'" width="48" height="48"
                         class="h-12 w-12 rounded-lg object-contain">
                    <span x-show="!logoSrc(n)" class="text-xs font-bold text-[var(--color-ink)]" x-text="n"></span>
                </button>
            </template>
        </div>

        {{-- Mobile number --}}
        <div class="mt-5">
            <label for="data-phone" class="mb-1.5 block text-xs font-bold text-[var(--color-ink)]">Mobile Number</label>
            <input id="data-phone" type="tel" inputmode="numeric" maxlength="11" x-model="phone"
                   placeholder="0803 000 0000" autocomplete="tel"
                   class="w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 text-base text-[var(--color-ink)] placeholder:text-slate-500 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/30">

            <p x-show="phone && !phoneValid" x-cloak class="mt-1 text-xs font-semibold text-[var(--color-danger)]">Enter valid 11-digit number</p>

            <div x-show="networkMismatch && !portedAck" x-cloak
                 class="mt-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-xs">
                <span class="font-semibold text-[var(--color-ink)]" x-text="detectedNetwork ? 'Number is ' + detectedNetwork + ', you selected ' + network : 'Check number'"></span>
                <div class="mt-2 flex gap-2">
                    <button type="button" @click="network = detectedNetwork" class="tap-target rounded-full bg-brand-800 px-3 py-1 text-[11px] font-bold text-white">Switch</button>
                    <button type="button" @click="portedAck = true" class="tap-target rounded-full border border-[var(--color-border)] px-3 py-1 text-[11px] font-bold text-[var(--color-body)]">Ported number</button>
                </div>
            </div>

            <div class="mt-3">
                @include('services.partials.beneficiaries', ['field' => 'phone', 'providerField' => 'network'])
            </div>
        </div>

        {{-- Validity tabs --}}
        <div class="mt-5 flex gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Plan validity">
            <template x-for="v in categories" :key="v">
                <button type="button" @click="validity = v; plan = null"
                        role="tab" :aria-selected="validity === v"
                        class="tap-target shrink-0 whitespace-nowrap rounded-full border px-4 py-2 text-xs font-bold transition"
                        :class="validity === v
                            ? 'border-[var(--color-primary)] bg-[var(--color-primary)] text-white'
                            : 'border-[var(--color-border)] bg-transparent text-[var(--color-body)]'">
                    <span x-text="v.toUpperCase()"></span>
                    <span class="ml-1 text-[11px]" x-text="'(' + (validityCounts[v] || 0) + ')'"></span>
                </button>
            </template>
        </div>

        <p class="mt-2 text-xs text-[var(--color-body)]">
            Showing <span class="font-bold text-[var(--color-ink)]" x-text="network"></span> ·
            <span class="font-bold text-[var(--color-primary)]" x-text="validity"></span> ·
            <span x-text="filteredPlans.length + ' plans'"></span>
        </p>

        {{-- Search --}}
        <div class="relative mt-4">
            <label for="data-search" class="sr-only">Search plans</label>
            <input id="data-search" type="text" x-model="search" placeholder="Search 1GB, TikTok..."
                   class="w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] py-3 pl-10 pr-4 text-base text-[var(--color-ink)] placeholder:text-slate-500 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/30">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-[var(--color-body)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        </div>

        {{-- Plan grid --}}
        <div class="mt-5 grid grid-cols-3 gap-2.5 sm:grid-cols-4 lg:grid-cols-5">
            <template x-for="p in filteredPlans" :key="p.id">
                <button type="button" @click="plan = p"
                        :aria-pressed="plan?.id === p.id"
                        class="relative flex min-h-[104px] flex-col items-center justify-center gap-1 rounded-2xl border p-3 text-center transition active:scale-[.97]"
                        :class="plan?.id === p.id
                            ? 'border-[var(--color-primary)] bg-[var(--color-surface)] ring-2 ring-[var(--color-primary)]/25'
                            : 'border-[var(--color-border)] bg-slate-50 dark:bg-slate-800/60'">
                    <span x-show="plan?.id === p.id" class="absolute right-1.5 top-1.5 flex h-4 w-4 items-center justify-center rounded-full bg-[var(--color-primary)] text-white" aria-hidden="true">
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                    <span class="text-[13px] font-bold leading-tight text-[var(--color-ink)]" x-text="p.afrisub_name"></span>
                    <span class="ss-num text-xs font-extrabold text-brand-700 dark:text-brand-300" x-text="SwiftSub.fmt(p.price)"></span>
                    <span class="text-[11px] text-[var(--color-body)]" x-text="p.days + ' days'"></span>
                    <span x-show="p.description" class="line-clamp-2 text-[11px] italic leading-tight text-amber-600" x-text="p.description"></span>
                </button>
            </template>
        </div>
        <p x-show="filteredPlans.length === 0" class="py-8 text-center text-sm text-[var(--color-body)]">No plans for <span x-text="network + ' ' + validity"></span></p>

        {{-- Selected summary --}}
        <div x-show="plan" x-cloak x-transition class="mt-6 rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-card">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">Selected</p>
                    <p class="text-base font-bold text-[var(--color-ink)]" x-text="plan?.afrisub_name"></p>
                    <p class="text-xs text-[var(--color-body)]" x-text="plan ? plan.days + ' days' : ''"></p>
                    <p x-show="plan?.description" class="mt-1 text-xs font-semibold text-amber-600" x-text="plan?.description"></p>
                </div>
                <p class="ss-num text-lg font-extrabold text-[var(--color-ink)]" x-text="plan ? SwiftSub.fmt(plan.price) : ''"></p>
            </div>
        </div>

        {{-- Affordability + pay --}}
        <div x-show="plan" x-cloak class="mt-4 pb-24">
            <x-vtu.affordability />

            <div x-show="!phoneValid" x-cloak class="mb-2 rounded-xl bg-slate-100 px-3 py-2 text-xs font-bold text-[var(--color-danger)] dark:bg-slate-800">Enter mobile number to continue</div>

            <x-ui.button type="button" class="w-full" x-bind:disabled="!canPay" @click="if (canPay) confirmOpen = true">
                <span x-text="canPay ? 'Purchase · ' + SwiftSub.fmt(plan?.price) : (!afford.affordable && plan ? 'Insufficient balance' : 'Enter phone number')"></span>
            </x-ui.button>
        </div>
    </x-vtu.purchase-shell>

    <form id="data-purchase-form" method="POST" action="{{ route('services.data.purchase') }}" class="hidden">
        @csrf
        <input type="hidden" name="transaction_pin" value="">
        <input type="hidden" name="network" :value="network">
        <input type="hidden" name="category" :value="validity">
        <input type="hidden" name="plan_id" :value="plan?.id">
        <input type="hidden" name="phone" :value="phone">
        <input type="hidden" name="ported_ack" :value="portedAck ? '1' : ''">
        <input type="hidden" name="save_beneficiary" :value="saveBeneficiary ? '1' : ''">
        <input type="hidden" name="beneficiary_label" :value="saveLabel">
    </form>

    @include('services.partials.pin-modal', ['formId' => 'data-purchase-form'])
</div>
@endsection

@push('scripts')
<script>
function dataBundle(){
    return {
        networks: @js($networks),
        logos: @js($logos),
        categories: @js($categories),
        plans: @js($plans),
        walletBalance: @js((float) $wallet->main_balance),
        network: 'MTN',
        validity: 'Monthly',
        plan: null,
        phone: '',
        search: '',
        confirmOpen: false,
        portedAck: false,
        saveBeneficiary: false,
        saveLabel: '',
        init(){
            if(this.categories.length>0){
                this.validity = this.categories.includes('Monthly') ? 'Monthly' : this.categories[0];
            }
            this.$watch('phone', ()=>{ this.portedAck = false; });
        },
        logoSrc(n){ return this.logos?.[n] || ''; },
        get validityCounts(){ return SwiftSub.countBy(this.plans.filter(p=>p.network===this.network), 'validity_group'); },
        get filteredPlans(){ return SwiftSub.filterDataPlans(this.plans, this.network, this.validity, this.search); },
        get phoneValid(){ return /^0\d{10}$/.test(this.phone); },
        get detectedNetwork(){ return SwiftSub.detectNetwork(this.phone); },
        get networkMismatch(){ return this.phoneValid && this.detectedNetwork && this.detectedNetwork !== this.network; },
        get networkBlocked(){ return this.networkMismatch && !this.portedAck; },
        get payAmount(){ return this.plan ? Number(this.plan.price) : 0; },
        get afford(){ return SwiftSub.affordability(this.walletBalance, this.payAmount); },
        get canPay(){ return !!this.plan && this.phoneValid && !this.networkBlocked && this.afford.affordable; },
        get payLabel(){
            if(!this.plan) return '';
            return SwiftSub.fmt(this.plan.price) + ' ' + this.plan.afrisub_name;
        }
    }
}
</script>
@endpush
