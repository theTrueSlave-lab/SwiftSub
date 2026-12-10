@extends('layouts.app')

@section('title', 'Electricity Bills')

@section('content')
<div x-data="electricityWizard()">
    <x-vtu.purchase-shell title="Electricity Bills" subtitle="Prepaid & postpaid across all 8 discos" :wallet="$wallet" width="wide">

        {{-- Stepper --}}
        <div class="ss-scroll mb-5 flex items-center gap-2 overflow-x-auto pb-1" aria-label="Purchase steps">
            <template x-for="(label, i) in ['Provider', 'Meter Type', 'Meter Number', 'Amount']" :key="i">
                <div class="flex shrink-0 items-center gap-2">
                    <div class="flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-bold transition"
                         :class="step > i + 1 ? 'bg-accent-500 text-white' : (step === i + 1 ? 'bg-brand-800 text-white' : 'bg-slate-200 text-slate-500 dark:bg-slate-800 dark:text-slate-400')">
                        <span x-text="step > i + 1 ? '✓' : (i + 1)"></span>
                        <span x-text="label"></span>
                    </div>
                    <svg x-show="i < 3" class="h-3.5 w-3.5 shrink-0 text-slate-300 dark:text-slate-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M9 5l7 7-7 7"/></svg>
                </div>
            </template>
        </div>

        <div class="grid gap-5 lg:grid-cols-[1fr_340px]">
            <div class="space-y-5">

                {{-- STEP 1: Provider --}}
                <section x-show="step === 1" class="rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-card">
                    <p class="mb-4 text-sm font-extrabold text-[var(--color-ink)]">Step 1 · Choose Provider</p>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <template x-for="(label, code) in discos" :key="code">
                            <button type="button" @click="disco = code; step = 2"
                                    :aria-pressed="disco === code"
                                    class="ss-tile flex min-h-[88px] flex-col items-center justify-center gap-2 rounded-2xl border-2 p-3.5 transition"
                                    :class="disco === code ? 'border-[var(--color-primary)] bg-accent-50 dark:bg-accent-500/10' : 'border-[var(--color-border)] hover:border-brand-700/40 dark:border-slate-700'">
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-500/10 text-amber-500">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                </span>
                                <span class="text-center text-[11px] font-bold leading-tight text-slate-700 dark:text-slate-200" x-text="label.replace(' Electric', '')"></span>
                            </button>
                        </template>
                    </div>
                </section>

                {{-- STEP 2: Meter type --}}
                <section x-show="step === 2" class="rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-card">
                    <div class="mb-4 flex items-center justify-between">
                        <p class="text-sm font-extrabold text-[var(--color-ink)]">Step 2 · Meter Type</p>
                        <button @click="step = 1" class="tap-target rounded-lg px-2 text-xs font-bold text-[var(--color-body)] hover:text-brand-700 dark:hover:text-white">← Back</button>
                    </div>
                    <div class="flex gap-3">
                        <template x-for="(label, value) in types" :key="value">
                            <label class="flex min-h-[72px] flex-1 cursor-pointer items-center gap-3 rounded-2xl border-2 p-4 transition"
                                   :class="meterType === value ? 'border-[var(--color-primary)] bg-accent-50 dark:bg-accent-500/10' : 'border-[var(--color-border)] hover:border-brand-700/40 dark:border-slate-700'">
                                <input type="radio" name="meter_type_radio" :value="value" x-model="meterType" @change="customerName = ''; step = 3" class="h-4 w-4 accent-[#1fa55a]">
                                <div>
                                    <p class="text-sm font-extrabold text-slate-800 dark:text-white" x-text="label"></p>
                                    <p class="text-[11px] text-[var(--color-body)]" x-text="value === 'PREPAID' ? 'Get a token instantly' : 'Settles against your monthly bill'"></p>
                                </div>
                            </label>
                        </template>
                    </div>
                </section>

                {{-- STEP 3: Meter number + inline verify --}}
                <section x-show="step === 3" class="rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-card">
                    <div class="mb-4 flex items-center justify-between">
                        <p class="text-sm font-extrabold text-[var(--color-ink)]">Step 3 · Meter Number</p>
                        <button @click="step = 2" class="tap-target rounded-lg px-2 text-xs font-bold text-[var(--color-body)] hover:text-brand-700 dark:hover:text-white">← Back</button>
                    </div>

                    <label for="electricity-meter" class="text-xs font-bold text-[var(--color-body)]">Enter your meter number</label>
                    <div class="mt-2 flex gap-2">
                        <input id="electricity-meter" type="tel" inputmode="numeric" maxlength="13" x-model="meterNumber" @input="customerName = ''"
                               placeholder="e.g. 45321098765"
                               class="ss-num min-w-0 flex-1 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3.5 text-base font-bold tracking-widest text-[var(--color-ink)] placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/30">
                        <button type="button" @click="verify()" :disabled="verifying || meterNumber.length < 10"
                                class="tap-target shrink-0 rounded-xl bg-brand-800 px-5 py-3.5 text-sm font-bold text-white transition hover:bg-brand-900 active:scale-95 disabled:cursor-not-allowed disabled:opacity-40">
                            <span x-show="!verifying">Verify</span>
                            <svg x-show="verifying" class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                        </button>
                    </div>

                    <div x-show="verifyState === 'ok'" x-transition x-cloak class="mt-3 flex items-center gap-3 rounded-2xl bg-accent-50 px-4 py-3 dark:bg-accent-500/10">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-accent-500 text-white" aria-hidden="true">✓</span>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-accent-600 dark:text-accent-400">Verified customer</p>
                            <p class="text-sm font-extrabold text-slate-800 dark:text-white" x-text="customerName"></p>
                        </div>
                    </div>
                    <p x-show="verifyState === 'error'" x-cloak class="mt-3 rounded-xl bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-500 dark:bg-rose-500/10" x-text="verifyError" role="alert"></p>

                    @include('services.partials.beneficiaries', ['field' => 'meterNumber', 'providerField' => 'disco'])

                    <button type="button" :disabled="!verified" @click="step = 4"
                            class="mt-5 w-full rounded-xl bg-brand-800 py-3.5 text-sm font-bold text-white transition hover:bg-brand-900 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-40">
                        Continue
                    </button>
                </section>

                {{-- STEP 4: Amount --}}
                <section x-show="step === 4" class="rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-card">
                    <div class="mb-4 flex items-center justify-between">
                        <p class="text-sm font-extrabold text-[var(--color-ink)]">Step 4 · Amount</p>
                        <button @click="step = 3" class="tap-target rounded-lg px-2 text-xs font-bold text-[var(--color-body)] hover:text-brand-700 dark:hover:text-white">← Back</button>
                    </div>

                    <label for="electricity-amount" class="sr-only">Amount</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-lg font-extrabold text-[var(--color-body)]">₦</span>
                        <input id="electricity-amount" type="number" inputmode="numeric" x-model.number="amount" :min="min" placeholder="0.00"
                               class="ss-num w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] py-4 pl-10 pr-4 text-2xl font-extrabold text-[var(--color-ink)] placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/30">
                    </div>
                    <p class="mt-2 text-xs text-[var(--color-body)]">Minimum ₦{{ number_format($min) }} per transaction.</p>
                    <p x-show="!amountValid" x-cloak class="mt-1 text-xs font-semibold text-[var(--color-danger)]">Enter at least ₦{{ number_format($min) }}.</p>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <template x-for="c in chips" :key="c">
                            <button type="button" @click="amount = c"
                                    class="ss-num ss-tile tap-target rounded-xl px-4 py-2 text-sm font-bold transition"
                                    :class="amount === c ? 'bg-[var(--color-primary)] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300'">
                                ₦<span x-text="c.toLocaleString()"></span>
                            </button>
                        </template>
                    </div>
                </section>
            </div>

            {{-- Order Summary --}}
            <aside class="h-fit rounded-3xl border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-card lg:sticky lg:top-24">
                <p class="text-sm font-extrabold text-[var(--color-ink)]">Order Summary</p>
                <p class="text-[11px] text-[var(--color-body)]">Real-time · updates as you choose</p>

                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-[var(--color-body)]">Provider</dt>
                        <dd class="text-right font-bold text-slate-700 dark:text-slate-200" x-text="discos[disco] ?? '—'"></dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-[var(--color-body)]">Type</dt>
                        <dd class="font-bold text-slate-700 dark:text-slate-200" x-text="types[meterType] ?? '—'"></dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-[var(--color-body)]">Meter Number</dt>
                        <dd class="ss-num font-bold text-slate-700 dark:text-slate-200" x-text="meterNumber || '—'"></dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-[var(--color-body)]">Customer Name</dt>
                        <dd class="text-right font-bold text-slate-700 dark:text-slate-200" x-text="customerName || '—'"></dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-[var(--color-body)]">Amount</dt>
                        <dd class="ss-num font-bold text-slate-700 dark:text-slate-200" x-text="SwiftSub.fmt(amountValid ? amount : 0)"></dd>
                    </div>
                </dl>

                <div class="mt-4 border-t border-dashed border-[var(--color-border)] pt-4">
                    <div class="flex items-end justify-between">
                        <p class="text-xs font-bold uppercase tracking-wider text-[var(--color-body)]">You pay</p>
                        <p class="ss-num text-2xl font-extrabold text-[var(--color-primary)]" x-text="SwiftSub.fmt(amountValid ? amount : 0)"></p>
                    </div>
                    <p class="mt-1 text-right text-[11px] text-[var(--color-body)]">Debited from Main Wallet</p>
                </div>

                <div class="mt-4">
                    <x-vtu.affordability />
                </div>

                <x-ui.button type="button" class="mt-2 w-full" x-bind:disabled="!canPay" @click="if (canPay) confirmOpen = true">
                    <span x-text="canPay ? 'Pay Bill · ' + SwiftSub.fmt(amount) : (!afford.affordable && amountValid ? 'Insufficient balance' : 'Enter amount')"></span>
                </x-ui.button>
            </aside>
        </div>

    </x-vtu.purchase-shell>

    <form id="electricity-purchase-form" method="POST" action="{{ route('services.electricity.purchase') }}" class="hidden">
        @csrf
        <input type="hidden" name="transaction_pin" value="">
        <input type="hidden" name="disco" :value="disco">
        <input type="hidden" name="meter_type" :value="meterType">
        <input type="hidden" name="meter_number" :value="meterNumber">
        <input type="hidden" name="customer_name" :value="customerName">
        <input type="hidden" name="amount" :value="amount">
        <input type="hidden" name="save_beneficiary" :value="saveBeneficiary ? '1' : ''">
        <input type="hidden" name="beneficiary_label" :value="saveLabel">
    </form>

    @include('services.partials.pin-modal', ['formId' => 'electricity-purchase-form'])
</div>
@endsection

@push('scripts')
<script>
    function electricityWizard() {
        return {
            discos: @js($discos),
            types: @js($types),
            chips: @js($chips),
            min: @js($min),
            walletBalance: @js((float) $wallet->main_balance),

            step: 1, disco: null, meterType: 'PREPAID', meterNumber: '', customerName: '',
            saveBeneficiary: false, saveLabel: '',
            amount: null, verifying: false, verifyState: null, verifyError: '', confirmOpen: false,

            get amountValid() { return typeof this.amount === 'number' && this.amount >= this.min; },
            get verified() { return this.verifyState === 'ok' && !!this.customerName; },
            get payAmount() { return this.amountValid ? Number(this.amount) : 0; },
            get afford() { return SwiftSub.affordability(this.walletBalance, this.payAmount); },
            get canPay() { return this.verified && this.amountValid && this.afford.affordable; },
            get payLabel() { return this.amountValid ? SwiftSub.fmt(this.amount) : ''; },

            async verify() {
                this.verifying = true; this.verifyState = null; this.verifyError = '';
                try {
                    const res = await SwiftSub.verify('{{ route('services.electricity.verify') }}', {
                        disco: this.disco, meter_type: this.meterType, meter_number: this.meterNumber,
                    });
                    this.customerName = res.customer_name;
                    this.verifyState = 'ok';
                } catch (e) {
                    this.verifyState = 'error';
                    this.verifyError = e.message || 'Verification failed. Try again.';
                } finally {
                    this.verifying = false;
                }
            },
        };
    }
</script>
@endpush
