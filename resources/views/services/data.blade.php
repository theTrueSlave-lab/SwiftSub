@extends('layouts.app')

@section('title', 'Data Bundle')

@section('content')
<div x-data="dataBundle()">
    <x-vtu.purchase-shell title="Data Bundle" subtitle="MTN · GLO · Airtel · 9mobile" :wallet="$wallet">

        {{-- Network selector: selected = primary-soft + primary border + ink --}}
        <div class="mt-2 grid grid-cols-4 gap-2" role="group" aria-label="Network">
            <template x-for="n in networks" :key="n">
                <button type="button" @click="network = n; plan = null"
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

        {{-- Mobile number --}}
        <div class="mt-5">
            <x-ui.input id="data-phone" name="data-phone" type="tel" label="Mobile Number"
                        inputmode="numeric" maxlength="11" placeholder="0803 000 0000" autocomplete="tel"
                        x-model="phone" />

            <p x-show="phone && !phoneValid" x-cloak class="mt-1 text-xs font-semibold text-[var(--ss-danger-ink)]">Enter valid 11-digit number</p>

            <div x-show="networkMismatch && !portedAck" x-cloak
                 class="mt-2 rounded-[var(--ss-radius-md)] bg-[var(--ss-warning-soft)] px-3 py-2 text-xs text-[var(--ss-warning-ink)]">
                <span class="font-semibold" x-text="detectedNetwork ? 'Number is ' + detectedNetwork + ', you selected ' + network : 'Check number'"></span>
                <div class="mt-2 flex flex-wrap gap-2">
                    <button type="button" @click="network = detectedNetwork" class="tap-target inline-flex items-center rounded-full bg-[var(--ss-primary)] px-3 text-[11px] font-bold text-[var(--ss-on-primary)]">Switch</button>
                    <button type="button" @click="portedAck = true" class="tap-target inline-flex items-center rounded-full border border-[var(--ss-border-control)] bg-[var(--ss-surface)] px-3 text-[11px] font-bold text-[var(--ss-ink)]">Ported number</button>
                </div>
            </div>

            <div class="mt-3">
                @include('services.partials.beneficiaries', ['field' => 'phone', 'providerField' => 'network'])
            </div>
        </div>

        {{-- Validity tabs --}}
        <div class="ss-segmented mt-5 w-full" role="tablist" aria-label="Plan validity">
            <template x-for="v in categories" :key="v">
                <button type="button" @click="validity = v; plan = null"
                        role="tab" :aria-selected="validity === v"
                        class="ss-segment shrink-0">
                    <span x-text="v.toUpperCase()"></span>
                    <span class="ml-1 text-[11px]" x-text="'(' + (validityCounts[v] || 0) + ')'"></span>
                </button>
            </template>
        </div>

        <p class="mt-2 text-xs text-[var(--ss-body)]">
            Showing <span class="font-bold text-[var(--ss-ink)]" x-text="network"></span> ·
            <span class="font-bold text-[var(--ss-primary-ink)]" x-text="validity"></span> ·
            <span x-text="filteredPlans.length + ' plans'"></span>
        </p>

        {{-- Search --}}
        <div class="relative mt-4">
            <label for="data-search" class="sr-only">Search plans</label>
            <input id="data-search" type="text" x-model="search" placeholder="Search 1GB, TikTok..."
                   class="ss-control pl-10 pr-4">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-[var(--ss-muted)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        </div>

        {{-- Plan grid --}}
        <div class="mt-5 grid grid-cols-2 gap-2.5 min-[420px]:grid-cols-3 sm:grid-cols-4 lg:grid-cols-5">
            <template x-for="p in filteredPlans" :key="p.id">
                <button type="button" @click="plan = p"
                        :aria-pressed="plan?.id === p.id"
                        class="relative flex min-h-[104px] flex-col items-center justify-center gap-1 rounded-[var(--ss-radius-md)] border p-3 text-center transition active:scale-[.97]"
                        :class="plan?.id === p.id
                            ? 'border-[var(--ss-primary)] bg-[var(--ss-primary-soft)] ring-1 ring-[var(--ss-primary)]'
                            : 'border-[var(--ss-border-control)] bg-[var(--ss-surface)] hover:border-[var(--ss-primary)]'">
                    <span x-show="plan?.id === p.id" class="absolute right-1.5 top-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-[var(--ss-primary)] text-[var(--ss-on-primary)]" aria-hidden="true">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                    <span class="text-[13px] font-bold leading-tight text-[var(--ss-ink)]" x-text="p.afrisub_name"></span>
                    <span class="ss-num text-xs font-extrabold text-[var(--ss-primary-ink)]" x-text="SwiftSub.fmt(p.price)"></span>
                    <span class="text-[11px] text-[var(--ss-body)]" x-text="p.days + ' days'"></span>
                    <span x-show="p.description" class="line-clamp-2 text-[11px] italic leading-tight text-[var(--ss-warning-ink)]" x-text="p.description"></span>
                </button>
            </template>
        </div>
        <p x-show="filteredPlans.length === 0" class="py-8 text-center text-sm text-[var(--ss-body)]">No plans for <span x-text="network + ' ' + validity"></span></p>

        {{-- Selected summary --}}
        <div x-show="plan" x-cloak x-transition class="mt-6">
            <x-ui.card padding="p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-muted)]">Selected</p>
                        <p class="break-words text-base font-bold text-[var(--ss-ink)]" x-text="plan?.afrisub_name"></p>
                        <p class="text-xs text-[var(--ss-body)]" x-text="plan ? plan.days + ' days' : ''"></p>
                        <p x-show="plan?.description" class="mt-1 break-words text-xs font-semibold text-[var(--ss-warning-ink)]" x-text="plan?.description"></p>
                    </div>
                    <p class="ss-num shrink-0 text-lg font-extrabold text-[var(--ss-ink)]" x-text="plan ? SwiftSub.fmt(plan.price) : ''"></p>
                </div>
            </x-ui.card>
        </div>

        {{-- Affordability + pay --}}
        <div x-show="plan" x-cloak class="mt-4 pb-24">
            <x-vtu.affordability />

            <div x-show="!phoneValid" x-cloak class="mb-2 rounded-[var(--ss-radius-md)] bg-[var(--ss-danger-soft)] px-3 py-2 text-xs font-bold text-[var(--ss-danger-ink)]">Enter mobile number to continue</div>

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
