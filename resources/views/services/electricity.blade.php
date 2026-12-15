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
                         :class="step > i + 1
                            ? 'bg-[var(--ss-primary)] text-[var(--ss-on-primary)]'
                            : (step === i + 1 ? 'bg-[var(--ss-brand)] text-[var(--ss-on-brand)]' : 'bg-[var(--ss-surface-2)] text-[var(--ss-body)]')">
                        <span x-text="step > i + 1 ? '✓' : (i + 1)"></span>
                        <span x-text="label"></span>
                    </div>
                    <svg x-show="i < 3" class="h-3.5 w-3.5 shrink-0 text-[var(--ss-muted)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M9 5l7 7-7 7"/></svg>
                </div>
            </template>
        </div>

        <div class="grid gap-5 lg:grid-cols-[1fr_340px]">
            <div class="min-w-0 space-y-5">

                {{-- STEP 1: Provider --}}
                <section x-show="step === 1">
                    <x-ui.card>
                        <p class="mb-4 text-sm font-extrabold text-[var(--ss-ink)]">Step 1 · Choose Provider</p>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <template x-for="(label, code) in discos" :key="code">
                                <button type="button" @click="disco = code; step = 2"
                                        :aria-pressed="disco === code"
                                        class="ss-tile flex min-h-[88px] flex-col items-center justify-center gap-2 rounded-[var(--ss-radius-md)] border-2 p-3.5 transition"
                                        :class="disco === code
                                            ? 'border-[var(--ss-primary)] bg-[var(--ss-primary-soft)]'
                                            : 'border-[var(--ss-border-control)] bg-[var(--ss-surface)] hover:border-[var(--ss-primary)]'">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-[var(--ss-radius-sm)] bg-[var(--ss-warning-soft)] text-[var(--ss-warning-ink)]">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                    </span>
                                    <span class="text-center text-[11px] font-bold leading-tight text-[var(--ss-ink)]" x-text="label.replace(' Electric', '')"></span>
                                </button>
                            </template>
                        </div>
                    </x-ui.card>
                </section>

                {{-- STEP 2: Meter type --}}
                <section x-show="step === 2">
                    <x-ui.card>
                        <div class="mb-4 flex items-center justify-between gap-2">
                            <p class="text-sm font-extrabold text-[var(--ss-ink)]">Step 2 · Meter Type</p>
                            <button @click="step = 1" class="tap-target inline-flex items-center rounded-[var(--ss-radius-sm)] px-2 text-xs font-bold text-[var(--ss-body)] hover:text-[var(--ss-ink)]">← Back</button>
                        </div>
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <template x-for="(label, value) in types" :key="value">
                                <label class="flex min-h-[72px] flex-1 cursor-pointer items-center gap-3 rounded-[var(--ss-radius-md)] border-2 p-4 transition"
                                       :class="meterType === value
                                            ? 'border-[var(--ss-primary)] bg-[var(--ss-primary-soft)]'
                                            : 'border-[var(--ss-border-control)] bg-[var(--ss-surface)] hover:border-[var(--ss-primary)]'">
                                    <input type="radio" name="meter_type_radio" :value="value" x-model="meterType" @change="customerName = ''; step = 3" class="h-[18px] w-[18px] accent-[var(--ss-primary)]">
                                    <div class="min-w-0">
                                        <p class="text-sm font-extrabold text-[var(--ss-ink)]" x-text="label"></p>
                                        <p class="text-[11px] text-[var(--ss-body)]" x-text="value === 'PREPAID' ? 'Get a token instantly' : 'Settles against your monthly bill'"></p>
                                    </div>
                                </label>
                            </template>
                        </div>
                    </x-ui.card>
                </section>

                {{-- STEP 3: Meter number + inline verify --}}
                <section x-show="step === 3">
                    <x-ui.card>
                        <div class="mb-4 flex items-center justify-between gap-2">
                            <p class="text-sm font-extrabold text-[var(--ss-ink)]">Step 3 · Meter Number</p>
                            <button @click="step = 2" class="tap-target inline-flex items-center rounded-[var(--ss-radius-sm)] px-2 text-xs font-bold text-[var(--ss-body)] hover:text-[var(--ss-ink)]">← Back</button>
                        </div>

                        <label for="electricity-meter" class="ss-label">Enter your meter number</label>
                        <div class="mt-2 flex gap-2">
                            <input id="electricity-meter" type="tel" inputmode="numeric" maxlength="13" x-model="meterNumber" @input="customerName = ''"
                                   placeholder="e.g. 45321098765"
                                   class="ss-num ss-control min-w-0 flex-1 font-bold tracking-widest">
                            <x-ui.button type="button" variant="secondary" class="shrink-0" @click="verify()" x-bind:disabled="verifying || meterNumber.length < 10">
                                <span x-show="!verifying">Verify</span>
                                <svg x-show="verifying" class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                            </x-ui.button>
                        </div>

                        <div x-show="verifyState === 'ok'" x-transition x-cloak aria-live="polite"
                             class="mt-3 flex items-center gap-3 rounded-[var(--ss-radius-md)] bg-[var(--ss-primary-soft)] px-4 py-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[var(--ss-primary)] text-[var(--ss-on-primary)]" aria-hidden="true">✓</span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-primary-ink)]">Verified customer</p>
                                <p class="break-words text-sm font-extrabold text-[var(--ss-ink)]" x-text="customerName"></p>
                            </div>
                        </div>
                        <p x-show="verifyState === 'error'" x-cloak role="alert"
                           class="mt-3 rounded-[var(--ss-radius-md)] bg-[var(--ss-danger-soft)] px-4 py-3 text-xs font-semibold text-[var(--ss-danger-ink)]" x-text="verifyError"></p>

                        @include('services.partials.beneficiaries', ['field' => 'meterNumber', 'providerField' => 'disco'])

                        <x-ui.button type="button" class="mt-5 w-full" x-bind:disabled="!verified" @click="step = 4">
                            Continue
                        </x-ui.button>
                    </x-ui.card>
                </section>

                {{-- STEP 4: Amount --}}
                <section x-show="step === 4">
                    <x-ui.card>
                        <div class="mb-4 flex items-center justify-between gap-2">
                            <p class="text-sm font-extrabold text-[var(--ss-ink)]">Step 4 · Amount</p>
                            <button @click="step = 3" class="tap-target inline-flex items-center rounded-[var(--ss-radius-sm)] px-2 text-xs font-bold text-[var(--ss-body)] hover:text-[var(--ss-ink)]">← Back</button>
                        </div>

                        <label for="electricity-amount" class="sr-only">Amount</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-lg font-extrabold text-[var(--ss-body)]" aria-hidden="true">₦</span>
                            <input id="electricity-amount" type="number" inputmode="numeric" x-model.number="amount" :min="min" placeholder="0.00"
                                   class="ss-num ss-control py-4 pl-10 pr-4 text-2xl font-extrabold">
                        </div>
                        <p class="mt-2 text-xs text-[var(--ss-body)]">Minimum ₦{{ number_format($min) }} per transaction.</p>
                        <p x-show="!amountValid" x-cloak class="mt-1 text-xs font-semibold text-[var(--ss-danger-ink)]">Enter at least ₦{{ number_format($min) }}.</p>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <template x-for="c in chips" :key="c">
                                <button type="button" @click="amount = c"
                                        class="ss-num ss-tile tap-target rounded-[var(--ss-radius-md)] border px-4 text-sm font-bold transition"
                                        :class="amount === c
                                            ? 'border-[var(--ss-primary)] bg-[var(--ss-primary)] text-[var(--ss-on-primary)]'
                                            : 'border-[var(--ss-border-control)] bg-[var(--ss-surface)] text-[var(--ss-ink)] hover:bg-[var(--ss-surface-2)]'">
                                    ₦<span x-text="c.toLocaleString()"></span>
                                </button>
                            </template>
                        </div>
                    </x-ui.card>
                </section>
            </div>

            {{-- Order Summary --}}
            <aside class="min-w-0">
                <x-ui.card class="h-fit lg:sticky lg:top-24">
                    <p class="text-sm font-extrabold text-[var(--ss-ink)]">Order Summary</p>
                    <p class="text-[11px] text-[var(--ss-body)]">Real-time · updates as you choose</p>

                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-[var(--ss-body)]">Provider</dt>
                            <dd class="min-w-0 break-words text-right font-bold text-[var(--ss-ink)]" x-text="discos[disco] ?? '—'"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-[var(--ss-body)]">Type</dt>
                            <dd class="font-bold text-[var(--ss-ink)]" x-text="types[meterType] ?? '—'"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-[var(--ss-body)]">Meter Number</dt>
                            <dd class="ss-num min-w-0 break-all text-right font-bold text-[var(--ss-ink)]" x-text="meterNumber || '—'"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-[var(--ss-body)]">Customer Name</dt>
                            <dd class="min-w-0 break-words text-right font-bold text-[var(--ss-ink)]" x-text="customerName || '—'"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-[var(--ss-body)]">Amount</dt>
                            <dd class="ss-num font-bold text-[var(--ss-ink)]" x-text="SwiftSub.fmt(amountValid ? amount : 0)"></dd>
                        </div>
                    </dl>

                    <div class="mt-4 border-t border-dashed border-[var(--ss-border-strong)] pt-4">
                        <div class="flex items-end justify-between gap-3">
                            <p class="text-xs font-bold uppercase tracking-[0.08em] text-[var(--ss-body)]">You pay</p>
                            <p class="ss-num text-2xl font-extrabold text-[var(--ss-primary-ink)]" x-text="SwiftSub.fmt(amountValid ? amount : 0)"></p>
                        </div>
                        <p class="mt-1 text-right text-[11px] text-[var(--ss-body)]">Debited from Main Wallet</p>
                    </div>

                    <div class="mt-4">
                        <x-vtu.affordability />
                    </div>

                    <x-ui.button type="button" class="mt-2 w-full" x-bind:disabled="!canPay" @click="if (canPay) confirmOpen = true">
                        <span x-text="canPay ? 'Pay Bill · ' + SwiftSub.fmt(amount) : (!afford.affordable && amountValid ? 'Insufficient balance' : 'Enter amount')"></span>
                    </x-ui.button>
                </x-ui.card>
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
