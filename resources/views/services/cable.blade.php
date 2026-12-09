@extends('layouts.app')

@section('title', 'Cable TV')

@push('styles')
    <style>[x-cloak]{display:none!important}</style>
@endpush

@section('content')
<div x-data="cableWizard()" class="mx-auto max-w-5xl">

    <div class="mb-5 flex items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-800 dark:text-white">Cable TV Subscription</h1>
            <p class="text-xs text-slate-400">DSTV, GOTV &amp; Startimes renewals in seconds.</p>
        </div>
        <div class="rounded-2xl border border-slate-200/70 bg-white px-4 py-2 text-right shadow-card dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Wallet</p>
            <p class="ss-num text-sm font-extrabold text-accent-500">₦{{ number_format((float) $wallet->main_balance, 2) }}</p>
        </div>
    </div>

    <!-- Stepper -->
    <div class="ss-scroll mb-5 flex items-center gap-2 overflow-x-auto pb-1">
        <template x-for="(label, i) in ['Provider', 'IUC / Smartcard', 'Plan']" :key="i">
            <div class="flex shrink-0 items-center gap-2">
                <div class="flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-bold transition"
                     :class="step > i + 1 ? 'bg-accent-500 text-white' : (step === i + 1 ? 'bg-brand-800 text-white' : 'bg-slate-200 text-slate-500 dark:bg-slate-800 dark:text-slate-400')">
                    <span x-text="step > i + 1 ? '✓' : (i + 1)"></span>
                    <span x-text="label"></span>
                </div>
                <svg x-show="i < 2" class="h-3.5 w-3.5 shrink-0 text-slate-300 dark:text-slate-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 5l7 7-7 7"/></svg>
            </div>
        </template>
    </div>

    <div class="grid gap-5 lg:grid-cols-[1fr_340px]">
        <div class="space-y-5">

            <!-- STEP 1: Cable provider -->
            <section x-show="step === 1" class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <p class="mb-4 text-sm font-extrabold text-slate-800 dark:text-white">Step 1 · Cable Provider</p>
                <div class="grid grid-cols-3 gap-3">
                    <template x-for="(label, code) in providers" :key="code">
                        <button type="button" @click="provider = code; step = 2"
                                class="ss-tile flex flex-col items-center gap-2 rounded-2xl border-2 p-4 transition"
                                :class="provider === code ? 'border-accent-500 bg-accent-50 dark:bg-accent-500/10' : 'border-slate-200 hover:border-brand-700/40 dark:border-slate-700'">
                            <span class="flex h-11 w-11 items-center justify-center overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200 dark:ring-slate-700">
                                <img x-cloak x-show="logoSrc(code)" :src="logoSrc(code)" :alt="label" class="h-8 w-8 object-contain">
                                <span x-show="!logoSrc(code)" class="flex h-full w-full items-center justify-center text-xs font-extrabold text-white"
                                  :class="{ DSTV: 'bg-[#0f4ea1]', GOTV: 'bg-[#f58220]', STARTIMES: 'bg-[#e2231a'] }[code]"
                                  x-text="{ DSTV: 'DStv', GOTV: 'GOtv', STARTIMES: 'Star' }[code]"></span>
                            </span>
                            <span class="text-sm font-bold text-slate-700 dark:text-slate-200" x-text="label"></span>
                        </button>
                    </template>
                </div>
            </section>

            <!-- STEP 2: IUC + verify -->
            <section x-show="step === 2" class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-4 flex items-center justify-between">
                    <p class="text-sm font-extrabold text-slate-800 dark:text-white">Step 2 · IUC / Smartcard Number</p>
                    <button @click="step = 1" class="text-xs font-bold text-slate-400 hover:text-brand-700 dark:hover:text-white">← Back</button>
                </div>

                <label class="text-xs font-bold text-slate-500 dark:text-slate-300" x-text="provider === 'STARTIMES' ? 'Enter your smartcard number' : 'Enter your IUC number'"></label>
                <div class="mt-2 flex gap-2">
                    <input type="tel" inputmode="numeric" maxlength="13" x-model="iuc" @input="customerName = ''"
                           placeholder="e.g. 7023456789"
                           class="ss-num min-w-0 flex-1 rounded-xl border-0 bg-slate-100 px-4 py-3.5 text-base font-bold tracking-widest outline-none ring-1 ring-transparent focus:ring-accent-500 dark:bg-slate-800">
                    <button type="button" @click="verify()" :disabled="verifying || iuc.length < 8"
                            class="shrink-0 rounded-xl bg-brand-800 px-5 py-3.5 text-sm font-bold text-white transition hover:bg-brand-900 active:scale-95 disabled:cursor-not-allowed disabled:opacity-40">
                        <span x-show="!verifying">Verify</span>
                        <svg x-show="verifying" class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                    </button>
                </div>

                <div x-show="verifyState === 'ok'" x-transition class="mt-3 flex items-center gap-3 rounded-2xl bg-accent-50 px-4 py-3 dark:bg-accent-500/10" x-cloak>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-accent-500 text-white">✓</span>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-accent-600 dark:text-accent-400">Decoder verified — owner</p>
                        <p class="text-sm font-extrabold text-slate-800 dark:text-white" x-text="customerName"></p>
                    </div>
                </div>
                <p x-show="verifyState === 'error'" class="mt-3 rounded-xl bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-500 dark:bg-rose-500/10" x-text="verifyError" x-cloak></p>

                @include('services.partials.beneficiaries', ['field' => 'iuc', 'providerField' => 'provider'])

                <button type="button" :disabled="!verified" @click="step = 3"
                        class="mt-5 w-full rounded-xl bg-brand-800 py-3.5 text-sm font-bold text-white transition hover:bg-brand-900 active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-40">
                    Continue
                </button>
            </section>

            <!-- STEP 3: Plan -->
            <section x-show="step === 3" class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="mb-4 flex items-center justify-between">
                    <p class="text-sm font-extrabold text-slate-800 dark:text-white">Step 3 · Choose A Plan</p>
                    <button @click="step = 2" class="text-xs font-bold text-slate-400 hover:text-brand-700 dark:hover:text-white">← Back</button>
                </div>

                <div class="ss-scroll grid max-h-[420px] grid-cols-2 gap-3 overflow-y-auto sm:grid-cols-3">
                    <template x-for="p in filteredPlans" :key="p.id">
                        <button type="button" @click="plan = p; confirmOpen = true"
                                class="ss-tile rounded-2xl border-2 p-3.5 text-left transition"
                                :class="plan?.id === p.id ? 'border-accent-500 bg-accent-50 dark:bg-accent-500/10' : 'border-slate-200 hover:border-brand-700/40 dark:border-slate-700'">
                            <p class="text-sm font-extrabold text-slate-800 dark:text-white" x-text="p.name"></p>
                            <p class="text-[11px] text-slate-400" x-text="p.duration + ' package'"></p>
                            <p class="ss-num mt-2 text-sm font-extrabold text-accent-500" x-text="SwiftSub.fmt(p.price)"></p>
                        </button>
                    </template>
                    <p x-show="filteredPlans.length === 0" class="col-span-full py-8 text-center text-sm text-slate-400">No active plans for this provider.</p>
                </div>
            </section>
        </div>

        <!-- Order Summary -->
        <aside class="h-fit rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card lg:sticky lg:top-24 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm font-extrabold text-slate-800 dark:text-white">Order Summary</p>
            <p class="text-[11px] text-slate-400">Real-time · updates as you choose</p>

            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-400">Provider</dt>
                    <dd class="flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-200">
                        <img x-cloak x-show="logoSrc(provider)" :src="logoSrc(provider)" class="h-5 w-5 object-contain" alt="">
                        <span x-text="providers[provider] ?? '—'"></span>
                    </dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-400">IUC</dt>
                    <dd class="ss-num font-bold text-slate-700 dark:text-slate-200"><span x-text="iuc || '—'"></span></dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-400">Customer Name</dt>
                    <dd class="text-right font-bold text-slate-700 dark:text-slate-200"><span x-text="customerName || '—'"></span></dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-400">Plan</dt>
                    <dd class="text-right font-bold text-slate-700 dark:text-slate-200"><span x-text="plan?.name ?? '—'"></span></dd>
                </div>
            </dl>

            <div class="mt-4 border-t border-dashed border-slate-200 pt-4 dark:border-slate-700">
                <div class="flex items-end justify-between">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">You pay</p>
                    <p class="ss-num text-2xl font-extrabold text-accent-500" x-text="SwiftSub.fmt(plan?.price)"></p>
                </div>
                <p class="mt-1 text-right text-[11px] text-slate-400">Debited from Main Wallet</p>
            </div>
        </aside>
    </div>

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

@push('scripts')
<script>
    function cableWizard() {
        return {
            providers: @js($providers),
            logos: @js($logos),
            plans: @js($plans),

            step: 1, provider: null, iuc: '', customerName: '', plan: null,
            saveBeneficiary: false, saveLabel: '',
            verifying: false, verifyState: null, verifyError: '', confirmOpen: false,

            logoSrc(p) { return this.logos?.[p] || ''; },

            get filteredPlans() { return this.plans.filter(p => p.provider === this.provider); },
            get verified() { return this.verifyState === 'ok' && !!this.customerName; },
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
@endsection
