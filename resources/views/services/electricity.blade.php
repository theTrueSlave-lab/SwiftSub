@extends('layouts.app')

@section('title', 'Electricity Bills')

@push('styles')
    <style>[x-cloak]{display:none!important}</style>
@endpush

@section('content')
<div x-data="electricityWizard()" class="mx-auto max-w-5xl">

    <div class="mb-5 flex items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-800 dark:text-white">Electricity Bills</h1>
            <p class="text-xs text-slate-400">Pay prepaid &amp; postpaid bills across all 8 discos.</p>
        </div>
        <div class="rounded-2xl border border-slate-200/70 bg-white px-4 py-2 text-right shadow-card dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Wallet</p>
            <p class="ss-num text-sm font-extrabold text-accent-500">₦{{ number_format((float) $wallet->main_balance, 2) }}</p>
        </div>
    </div>

    <!-- Stepper -->
    <div class="ss-scroll mb-5 flex items-center gap-2 overflow-x-auto pb-1">
        <template x-for="(label, i) in ['Provider', 'Meter Type', 'Meter Number', 'Amount']" :key="i">
            <div class="flex shrink-0 items-center gap-2">
                <div class="flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-bold transition"
                     :class="step > i + 1 ? 'bg-accent-500 text-white' : (step === i + 1 ? 'bg-brand-800 text-white' : 'bg-slate-200 text-slate-500 dark:bg-slate-800 dark:text-slate-400')">
                    <span x-text="step > i + 1 ? '✓' : (i + 1)"></span>
                    <span x-text="label"></span>
                </div>
                <svg x-show="i < 3" class="h-3.5 w-3.5 shrink-0 text-slate-300 dark:text-slate-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 5l7 7-7 7"/></svg>
            </div>
        </template>
    </div>

    <div class="grid gap-5 lg:grid-cols-[1fr_340px]">
        <div class="space-y-5">

            <!-- STEP 1: Provider -->
            <section x-show="step === 1" class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <p class="mb-4 text-sm font-extrabold text-slate-800 dark:text-white">Step 1 · Choose Provider</p>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <template x-for="(label, code) in discos" :key="code">
                        <button type="button" @click="disco = code; step = 2"
                                class="ss-tile flex flex-col items-center gap-2 rounded-2xl border-2 p-3.5 transition"
                                :class="disco === code ? 'border-accent-500 bg-accent-50 dark:bg-accent-500/10' : 'border-slate-200 hover:border-brand-700/40 dark:border-slate-700'">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-500/10 text-amber-500">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            </span>
                            <span class="text-center text-[11px] font-bold leading-tight text-slate-700 dark:text-slate-200" x-text="label.replace(' Electric', '')"></span>
                        </button>
                    </template>
                </div>
            </section>

            <!-- STEP 2: Meter type -->
            <section x-show="step === 2" class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-4 flex items-center justify-between">
                    <p class="text-sm font-extrabold text-slate-800 dark:text-white">Step 2 · Meter Type</p>
                    <button @click="step = 1" class="text-xs font-bold text-slate-400 hover:text-brand-700 dark:hover:text-white">← Back</button>
                </div>
                <div class="flex gap-3">
                    <template x-for="(label, value) in types" :key="value">
                        <label class="flex flex-1 cursor-pointer items-center gap-3 rounded-2xl border-2 p-4 transition"
                               :class="meterType === value ? 'border-accent-500 bg-accent-50 dark:bg-accent-500/10' : 'border-slate-200 hover:border-brand-700/40 dark:border-slate-700'">
                            <input type="radio" name="meter_type_radio" :value="value" x-model="meterType" @change="customerName = ''; step = 3" class="h-4 w-4 accent-[#1fa55a]">
                            <div>
                                <p class="text-sm font-extrabold text-slate-800 dark:text-white" x-text="label"></p>
                                <p class="text-[11px] text-slate-400" x-text="value === 'PREPAID' ? 'Get a token instantly' : 'Settles against your monthly bill'"></p>
                            </div>
                        </label>
                    </template>
                </div>
            </section>

            <!-- STEP 3: Meter number + inline verify -->
            <section x-show="step === 3" class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-4 flex items-center justify-between">
                    <p class="text-sm font-extrabold text-slate-800 dark:text-white">Step 3 · Meter Number</p>
                    <button @click="step = 2" class="text-xs font-bold text-slate-400 hover:text-brand-700 dark:hover:text-white">← Back</button>
                </div>

                <label class="text-xs font-bold text-slate-500 dark:text-slate-300">Enter your meter number</label>
                <div class="mt-2 flex gap-2">
                    <input type="tel" inputmode="numeric" maxlength="13" x-model="meterNumber" @input="customerName = ''"
                           placeholder="e.g. 45321098765"
                           class="ss-num min-w-0 flex-1 rounded-xl border-0 bg-slate-100 px-4 py-3.5 text-base font-bold tracking-widest outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                    <button type="button" @click="verify()" :disabled="verifying || meterNumber.length < 10"
                            class="shrink-0 rounded-xl bg-brand-800 px-5 py-3.5 text-sm font-bold text-white transition hover:bg-brand-900 active:scale-95 disabled:cursor-not-allowed disabled:opacity-40">
                        <span x-show="!verifying">Verify</span>
                        <svg x-show="verifying" class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                    </button>
                </div>

<div x-show="verifyState === 'ok'" x-transition class="mt-3 flex items-center gap-3 rounded-2xl bg-accent-50 px-4 py-3 dark:bg-accent-500/10" x-cloak>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-accent-500 text-white">✓</span>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-accent-600 dark:text-accent-400">Verified customer</p>
                        <p class="text-sm font-extrabold text-slate-800 dark:text-white" x-text="customerName"></p>
                    </div>
                </div>
                <p x-show="verifyState === 'error'" class="mt-3 rounded-xl bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-500 dark:bg-rose-500/10" x-text="verifyError" x-cloak></p>

                @include('services.partials.beneficiaries', ['field' => 'meterNumber', 'providerField' => 'disco'])

                <button type="button" :disabled="!verified" @click="step = 4"
                        class="mt-5 w-full rounded-xl bg-brand-800 py-3.5 text-sm font-bold text-white transition hover:bg-brand-900 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-40">
                    Continue
                </button>
            </section>

            <!-- STEP 4: Amount -->
            <section x-show="step === 4" class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-4 flex items-center justify-between">
                    <p class="text-sm font-extrabold text-slate-800 dark:text-white">Step 4 · Amount</p>
                    <button @click="step = 3" class="text-xs font-bold text-slate-400 hover:text-brand-700 dark:hover:text-white">← Back</button>
                </div>

                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-lg font-extrabold text-slate-400">₦</span>
                    <input type="number" x-model.number="amount" :min="min" placeholder="0.00"
                           class="ss-num w-full rounded-xl border-0 bg-slate-100 py-4 pl-10 pr-4 text-2xl font-extrabold outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                </div>
                <p class="mt-2 text-xs text-slate-400">Minimum ₦{{ number_format($min) }} per transaction.</p>
                <p x-show="!amountValid" class="mt-1 text-xs font-semibold text-rose-500">Enter at least ₦{{ number_format($min) }}.</p>

                <div class="mt-4 flex flex-wrap gap-2">
                    <template x-for="c in chips" :key="c">
                        <button type="button" @click="amount = c"
                                class="ss-num ss-tile rounded-xl px-4 py-2 text-sm font-bold transition"
                                :class="amount === c ? 'bg-accent-500 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300'">
                            ₦<span x-text="c.toLocaleString()"></span>
                        </button>
                    </template>
                </div>

                <button type="button" :disabled="!amountValid" @click="confirmOpen = true"
                        class="mt-5 w-full rounded-xl bg-brand-800 py-3.5 text-sm font-bold text-white transition hover:bg-brand-900 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-40">
                    Pay Bill · <span x-text="SwiftSub.fmt(amount)"></span>
                </button>
            </section>
        </div>

        <!-- Order Summary -->
        <aside class="h-fit rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card lg:sticky lg:top-24 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm font-extrabold text-slate-800 dark:text-white">Order Summary</p>
            <p class="text-[11px] text-slate-400">Real-time · updates as you choose</p>

            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-400">Provider</dt>
                    <dd class="text-right font-bold text-slate-700 dark:text-slate-200"><span x-text="discos[disco] ?? '—'"></span></dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-400">Type</dt>
                    <dd class="font-bold text-slate-700 dark:text-slate-200"><span x-text="types[meterType] ?? '—'"></span></dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-400">Meter Number</dt>
                    <dd class="ss-num font-bold text-slate-700 dark:text-slate-200"><span x-text="meterNumber || '—'"></span></dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-400">Customer Name</dt>
                    <dd class="text-right font-bold text-slate-700 dark:text-slate-200"><span x-text="customerName || '—'"></span></dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-400">Amount</dt>
                    <dd class="ss-num font-bold text-slate-700 dark:text-slate-200"><span x-text="SwiftSub.fmt(amountValid ? amount : 0)"></span></dd>
                </div>
            </dl>

            <div class="mt-4 border-t border-dashed border-slate-200 pt-4 dark:border-slate-700">
                <div class="flex items-end justify-between">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">You pay</p>
                    <p class="ss-num text-2xl font-extrabold text-accent-500" x-text="SwiftSub.fmt(amountValid ? amount : 0)"></p>
                </div>
                <p class="mt-1 text-right text-[11px] text-slate-400">Debited from Main Wallet</p>
            </div>
        </aside>
    </div>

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

@push('scripts')
<script>
    function electricityWizard() {
        return {
            discos: @js($discos),
            types: @js($types),
            chips: @js($chips),
            min: @js($min),

            step: 1, disco: null, meterType: 'PREPAID', meterNumber: '', customerName: '',
            saveBeneficiary: false, saveLabel: '',
            amount: null, verifying: false, verifyState: null, verifyError: '', confirmOpen: false,

            get amountValid() { return typeof this.amount === 'number' && this.amount >= this.min; },
            get verified() { return this.verifyState === 'ok' && !!this.customerName; },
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
@endsection
