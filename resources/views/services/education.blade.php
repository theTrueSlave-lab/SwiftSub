@extends('layouts.app')

@section('title', 'Education Pins')

@section('content')
<div x-data="educationWizard()">
    <x-vtu.purchase-shell title="Education Pins" subtitle="WAEC · NECO · NABTEB result-checker PINs" :wallet="$wallet">

        {{-- Exam selector --}}
        <div class="mt-2 flex justify-between gap-2" role="group" aria-label="Examination board">
            <template x-for="e in exams" :key="e.id">
                <button type="button" @click="exam = e"
                        :aria-pressed="exam?.id === e.id"
                        class="tap-target flex flex-1 flex-col items-center justify-center gap-1 rounded-xl border p-2.5 transition"
                        :class="exam?.id === e.id
                            ? 'border-[var(--color-primary)] bg-[var(--color-surface)] ring-2 ring-[var(--color-primary)]/20'
                            : 'border-transparent'">
                    <img x-show="e.logo" :src="e.logo" :alt="e.name + ' logo'" width="48" height="48" class="h-12 w-12 rounded-lg object-contain">
                    <span x-show="!e.logo" class="text-xs font-bold text-[var(--color-ink)]" x-text="e.name.split(' ')[0]"></span>
                    <span class="text-xs font-bold text-[var(--color-ink)]" x-text="e.name.split(' ')[0]"></span>
                    <span class="text-[11px] text-[var(--color-body)]" x-text="SwiftSub.fmt(e.price) + ' / pin'"></span>
                </button>
            </template>
        </div>

        <div class="mt-6 space-y-3">
            <div>
                <label for="education-quantity" class="mb-1.5 block text-xs font-bold text-[var(--color-ink)]">Quantity (pins)</label>
                <input id="education-quantity" type="number" inputmode="numeric" min="1" :max="maxPins" x-model.number="quantity"
                       placeholder="How many pins?"
                       class="w-full rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 text-base text-[var(--color-ink)] placeholder:text-slate-400 focus:border-[var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/30">
                <p class="mt-1 text-[11px] text-[var(--color-body)]">Max <span class="font-bold text-[var(--color-ink)]" x-text="maxPins"></span> pins per transaction</p>
                <p x-show="quantity && !quantityValid" x-cloak class="mt-1 text-xs font-semibold text-[var(--color-danger)]">Enter a quantity between 1 and <span x-text="maxPins"></span></p>
            </div>

            <div class="flex flex-wrap gap-2">
                <template x-for="c in chips" :key="c">
                    <button type="button" @click="quantity = c"
                            class="tap-target rounded-full border px-4 py-2 text-sm font-bold transition"
                            :class="quantity === c
                                ? 'border-[var(--color-primary)] bg-[var(--color-primary)] text-white'
                                : 'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-ink)]'">
                        <span x-text="c"></span> pin<span x-show="c > 1">s</span>
                    </button>
                </template>
            </div>

            {{-- Order summary --}}
            <div class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-card">
                <div class="flex justify-between text-sm"><span class="text-[var(--color-body)]">Exam</span><span class="font-bold text-[var(--color-ink)]" x-text="exam ? exam.name : '—'"></span></div>
                <div class="mt-2 flex justify-between text-sm"><span class="text-[var(--color-body)]">Per Pin</span><span class="ss-num font-bold text-[var(--color-ink)]" x-text="exam ? SwiftSub.fmt(exam.price) : '—'"></span></div>
                <div class="mt-2 flex justify-between text-sm"><span class="text-[var(--color-body)]">Quantity</span><span class="font-bold text-[var(--color-ink)]" x-text="quantity || '—'"></span></div>
                <div class="mt-2 flex justify-between text-sm"><span class="text-[var(--color-body)]">Total</span><span class="ss-num font-bold text-[var(--color-primary)]" x-text="total ? SwiftSub.fmt(total) : '—'"></span></div>
            </div>

            <div class="pb-24">
                <x-vtu.affordability />

                <div x-show="!exam" x-cloak class="mb-2 rounded-xl bg-slate-100 px-3 py-2 text-xs font-bold text-[var(--color-danger)] dark:bg-slate-800">Select an exam to continue</div>
                <div x-show="exam && !quantityValid" x-cloak class="mb-2 rounded-xl bg-slate-100 px-3 py-2 text-xs font-bold text-[var(--color-danger)] dark:bg-slate-800">Enter quantity to continue</div>

                <x-ui.button type="button" class="w-full" x-bind:disabled="!canPay" @click="if (canPay) confirmOpen = true">
                    <span x-text="canPay ? 'Purchase · ' + SwiftSub.fmt(total) : (!afford.affordable && total ? 'Insufficient balance' : 'Enter details')"></span>
                </x-ui.button>
            </div>
        </div>
    </x-vtu.purchase-shell>

    <form id="education-purchase-form" method="POST" action="{{ route('services.education.purchase') }}" class="hidden">
        @csrf
        <input type="hidden" name="transaction_pin" value="">
        <input type="hidden" name="exam_id" :value="exam?.id">
        <input type="hidden" name="quantity" :value="quantity">
    </form>

    @include('services.partials.pin-modal', ['formId' => 'education-purchase-form'])
</div>
@endsection

@push('scripts')
<script>
function educationWizard(){
    return {
        exams: @js($exams),
        maxPins: @js($maxPins),
        walletBalance: @js((float) $wallet->main_balance),
        exam: null,
        quantity: null,
        confirmOpen: false,
        get chips(){ return [1,2,3,5,10,20].filter(c => c <= this.maxPins); },
        get quantityValid(){ return Number.isInteger(this.quantity) && this.quantity >= 1 && this.quantity <= this.maxPins; },
        get total(){ return this.exam && this.quantityValid ? Number(this.exam.price) * this.quantity : 0; },
        get payAmount(){ return this.total; },
        get afford(){ return SwiftSub.affordability(this.walletBalance, this.payAmount); },
        get canPay(){ return !!this.exam && this.quantityValid && this.afford.affordable; },
        get payLabel(){ return this.total ? SwiftSub.fmt(this.total) + ' ' + (this.exam ? this.exam.name.split(' ')[0] : '') + ' Pins' : ''; }
    }
}
</script>
@endpush
