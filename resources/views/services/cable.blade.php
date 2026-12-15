@extends('layouts.app')

@section('title', 'Cable TV')

@section('content')
<div x-data="cableWizard()">
    <x-vtu.purchase-shell title="Cable TV Subscription" subtitle="DSTV · GOtv · Startimes renewals" :wallet="$wallet" width="wide">

        {{-- Stepper --}}
        <div class="ss-scroll mb-5 flex items-center gap-2 overflow-x-auto pb-1" aria-label="Purchase steps">
            <template x-for="(label, i) in ['Provider', 'IUC / Smartcard', 'Plan']" :key="i">
                <div class="flex shrink-0 items-center gap-2">
                    <div class="flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-bold transition"
                         :class="step > i + 1
                            ? 'bg-[var(--ss-primary)] text-[var(--ss-on-primary)]'
                            : (step === i + 1 ? 'bg-[var(--ss-brand)] text-[var(--ss-on-brand)]' : 'bg-[var(--ss-surface-2)] text-[var(--ss-body)]')">
                        <span x-text="step > i + 1 ? '✓' : (i + 1)"></span>
                        <span x-text="label"></span>
                    </div>
                    <svg x-show="i < 2" class="h-3.5 w-3.5 shrink-0 text-[var(--ss-muted)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M9 5l7 7-7 7"/></svg>
                </div>
            </template>
        </div>

        <div class="grid gap-5 lg:grid-cols-[1fr_340px]">
            <div class="min-w-0 space-y-5">

                {{-- STEP 1: Cable provider --}}
                <section x-show="step === 1">
                    <x-ui.card>
                        <p class="mb-4 text-sm font-extrabold text-[var(--ss-ink)]">Step 1 · Cable Provider</p>
                        <div class="grid grid-cols-3 gap-3">
                            <template x-for="(label, code) in providers" :key="code">
                                <button type="button" @click="provider = code; step = 2"
                                        :aria-pressed="provider === code"
                                        class="ss-tile flex min-h-[88px] flex-col items-center justify-center gap-2 rounded-[var(--ss-radius-md)] border-2 p-4 transition"
                                        :class="provider === code
                                            ? 'border-[var(--ss-primary)] bg-[var(--ss-primary-soft)]'
                                            : 'border-[var(--ss-border-control)] bg-[var(--ss-surface)] hover:border-[var(--ss-primary)]'">
                                    <span class="flex h-11 w-11 items-center justify-center overflow-hidden rounded-[var(--ss-radius-sm)] bg-[var(--ss-surface)] shadow-sm ring-1 ring-[var(--ss-border)]">
                                        <img x-cloak x-show="logoSrc(code)" :src="logoSrc(code)" :alt="label + ' logo'" width="32" height="32" class="h-8 w-8 object-contain">
                                        <span x-show="!logoSrc(code)" class="flex h-full w-full items-center justify-center bg-[var(--ss-brand)] text-xs font-extrabold text-[var(--ss-on-brand)]"
                                              x-text="{ DSTV: 'DStv', GOTV: 'GOtv', STARTIMES: 'Star' }[code]"></span>
                                    </span>
                                    <span class="text-sm font-bold text-[var(--ss-ink)]" x-text="label"></span>
                                </button>
                            </template>
                        </div>
                    </x-ui.card>
                </section>

                {{-- STEP 2: IUC + verify --}}
                <section x-show="step === 2">
                    <x-ui.card>
                        <div class="mb-4 flex items-center justify-between gap-2">
                            <p class="text-sm font-extrabold text-[var(--ss-ink)]">Step 2 · IUC / Smartcard Number</p>
                            <button @click="step = 1" class="tap-target inline-flex items-center rounded-[var(--ss-radius-sm)] px-2 text-xs font-bold text-[var(--ss-body)] hover:text-[var(--ss-ink)]">← Back</button>
                        </div>

                        <label for="cable-iuc" class="ss-label" x-text="provider === 'STARTIMES' ? 'Enter your smartcard number' : 'Enter your IUC number'"></label>
                        <div class="mt-2 flex gap-2">
                            <input id="cable-iuc" type="tel" inputmode="numeric" maxlength="13" x-model="iuc" @input="customerName = ''"
                                   placeholder="e.g. 7023456789"
                                   class="ss-num ss-control min-w-0 flex-1 font-bold tracking-widest">
                            <x-ui.button type="button" variant="secondary" class="shrink-0" @click="verify()" x-bind:disabled="verifying || iuc.length < 8">
                                <span x-show="!verifying">Verify</span>
                                <svg x-show="verifying" class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                            </x-ui.button>
                        </div>

                        <div x-show="verifyState === 'ok'" x-transition x-cloak aria-live="polite"
                             class="mt-3 flex items-center gap-3 rounded-[var(--ss-radius-md)] bg-[var(--ss-primary-soft)] px-4 py-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[var(--ss-primary)] text-[var(--ss-on-primary)]" aria-hidden="true">✓</span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ss-primary-ink)]">Decoder verified — owner</p>
                                <p class="break-words text-sm font-extrabold text-[var(--ss-ink)]" x-text="customerName"></p>
                            </div>
                        </div>
                        <p x-show="verifyState === 'error'" x-cloak role="alert"
                           class="mt-3 rounded-[var(--ss-radius-md)] bg-[var(--ss-danger-soft)] px-4 py-3 text-xs font-semibold text-[var(--ss-danger-ink)]" x-text="verifyError"></p>

                        @include('services.partials.beneficiaries', ['field' => 'iuc', 'providerField' => 'provider'])

                        <x-ui.button type="button" class="mt-5 w-full" x-bind:disabled="!verified" @click="step = 3">
                            Continue
                        </x-ui.button>
                    </x-ui.card>
                </section>

                {{-- STEP 3: Plan --}}
                <section x-show="step === 3">
                    <x-ui.card>
                        <div class="mb-4 flex items-center justify-between gap-2">
                            <p class="text-sm font-extrabold text-[var(--ss-ink)]">Step 3 · Choose A Plan</p>
                            <button @click="step = 2" class="tap-target inline-flex items-center rounded-[var(--ss-radius-sm)] px-2 text-xs font-bold text-[var(--ss-body)] hover:text-[var(--ss-ink)]">← Back</button>
                        </div>

                        <div class="ss-scroll grid max-h-[420px] grid-cols-2 gap-3 overflow-y-auto sm:grid-cols-3">
                            <template x-for="p in filteredPlans" :key="p.id">
                                <button type="button" @click="plan = p"
                                        :aria-pressed="plan?.id === p.id"
                                        class="ss-tile min-h-[88px] rounded-[var(--ss-radius-md)] border-2 p-3.5 text-left transition"
                                        :class="plan?.id === p.id
                                            ? 'border-[var(--ss-primary)] bg-[var(--ss-primary-soft)]'
                                            : 'border-[var(--ss-border-control)] bg-[var(--ss-surface)] hover:border-[var(--ss-primary)]'">
                                    <p class="break-words text-sm font-extrabold text-[var(--ss-ink)]" x-text="p.name"></p>
                                    <p class="text-[11px] text-[var(--ss-body)]" x-text="p.duration + ' package'"></p>
                                    <p class="ss-num mt-2 text-sm font-extrabold text-[var(--ss-primary-ink)]" x-text="SwiftSub.fmt(p.price)"></p>
                                </button>
                            </template>
                            <p x-show="filteredPlans.length === 0" class="col-span-full py-8 text-center text-sm text-[var(--ss-body)]">No active plans for this provider.</p>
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
                            <dd class="flex min-w-0 items-center gap-1.5 font-bold text-[var(--ss-ink)]">
                                <img x-cloak x-show="logoSrc(provider)" :src="logoSrc(provider)" width="20" height="20" class="h-5 w-5 object-contain" alt="">
                                <span class="break-words text-right" x-text="providers[provider] ?? '—'"></span>
                            </dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-[var(--ss-body)]">IUC</dt>
                            <dd class="ss-num min-w-0 break-all text-right font-bold text-[var(--ss-ink)]" x-text="iuc || '—'"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-[var(--ss-body)]">Customer Name</dt>
                            <dd class="min-w-0 break-words text-right font-bold text-[var(--ss-ink)]" x-text="customerName || '—'"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-[var(--ss-body)]">Plan</dt>
                            <dd class="min-w-0 break-words text-right font-bold text-[var(--ss-ink)]" x-text="plan?.name ?? '—'"></dd>
                        </div>
                    </dl>

                    <div class="mt-4 border-t border-dashed border-[var(--ss-border-strong)] pt-4">
                        <div class="flex items-end justify-between gap-3">
                            <p class="text-xs font-bold uppercase tracking-[0.08em] text-[var(--ss-body)]">You pay</p>
                            <p class="ss-num text-2xl font-extrabold text-[var(--ss-primary-ink)]" x-text="SwiftSub.fmt(plan?.price)"></p>
                        </div>
                        <p class="mt-1 text-right text-[11px] text-[var(--ss-body)]">Debited from Main Wallet</p>
                    </div>

                    <div class="mt-4">
                        <x-vtu.affordability />
                    </div>

                    <x-ui.button type="button" class="mt-2 w-full" x-bind:disabled="!canPay" @click="if (canPay) confirmOpen = true">
                        <span x-text="canPay ? 'Pay · ' + SwiftSub.fmt(plan?.price) : (!afford.affordable && plan ? 'Insufficient balance' : 'Choose a plan')"></span>
                    </x-ui.button>
                </x-ui.card>
            </aside>
        </div>

    </x-vtu.purchase-shell>

    <form id="cable-purchase-form" method="POST" action="{{ route('services.cable.purchase') }}" class="hidden">
        @csrf
        <input type="hidden" name="transaction_pin" value="">
        <input type="hidden" name="provider" :value="provider">
        <input type="hidden" name="iuc_number" :value="iuc">
        <input type="hidden" name="customer_name" :value="customerName">
        <input type="hidden" name="plan_id" :value="plan?.id">
        <input type="hidden" name="save_beneficiary" :value="saveBeneficiary ? '1' : ''">
        <input type="hidden" name="beneficiary_label" :value="saveLabel">
    </form>

    @include('services.partials.pin-modal', ['formId' => 'cable-purchase-form'])
</div>
@endsection

@push('scripts')
<script>
    function cableWizard() {
        return {
            providers: @js($providers),
            logos: @js($logos),
            plans: @js($plans),
            walletBalance: @js((float) $wallet->main_balance),

            step: 1, provider: null, iuc: '', customerName: '', plan: null,
            saveBeneficiary: false, saveLabel: '',
            verifying: false, verifyState: null, verifyError: '', confirmOpen: false,

            logoSrc(p) { return this.logos?.[p] || ''; },

            get filteredPlans() { return this.plans.filter(p => p.provider === this.provider); },
            get verified() { return this.verifyState === 'ok' && !!this.customerName; },
            get payAmount() { return this.plan ? Number(this.plan.price) : 0; },
            get afford() { return SwiftSub.affordability(this.walletBalance, this.payAmount); },
            get canPay() { return this.verified && !!this.plan && this.afford.affordable; },
            get payLabel() { return this.plan ? SwiftSub.fmt(this.plan.price) : ''; },

            async verify() {
                this.verifying = true; this.verifyState = null; this.verifyError = '';
                try {
                    const res = await SwiftSub.verify('{{ route('services.cable.verify') }}', {
                        provider: this.provider, iuc_number: this.iuc,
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
