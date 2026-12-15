@extends('layouts.app')

@section('title', 'Education Pins')

@section('content')
<div x-data="educationWizard()">
    <x-vtu.purchase-shell title="Education Pins" subtitle="WAEC · NECO · NABTEB result-checker PINs" :wallet="$wallet">

        {{-- Exam selector --}}
        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3" role="group" aria-label="Examination board">
            <template x-for="e in exams" :key="e.id">
                <button type="button" @click="exam = e"
                        :aria-pressed="exam?.id === e.id"
                        class="tap-target flex min-h-[88px] flex-col items-center justify-center gap-1 rounded-[var(--ss-radius-md)] border p-2.5 transition"
                        :class="exam?.id === e.id
                            ? 'border-[var(--ss-primary)] bg-[var(--ss-primary-soft)] ring-1 ring-[var(--ss-primary)]'
                            : 'border-[var(--ss-border-control)] bg-[var(--ss-surface)] hover:bg-[var(--ss-surface-2)]'">
                    <img x-show="e.logo" :src="e.logo" :alt="e.name + ' logo'" width="48" height="48" class="h-12 w-12 rounded-lg object-contain">
                    <span class="text-xs font-bold text-[var(--ss-ink)]" x-text="e.name.split(' ')[0]"></span>
                    <span class="ss-num text-[11px] text-[var(--ss-body)]" x-text="SwiftSub.fmt(e.price) + ' / pin'"></span>
                </button>
            </template>
        </div>

        <div class="mt-6 space-y-3">
            <div>
                <x-ui.input id="education-quantity" name="education-quantity" type="number" inputmode="numeric"
                            label="Quantity (pins)" placeholder="How many pins?" x-model.number="quantity"
                            min="1" x-bind:max="maxPins" />
                <p class="mt-1 text-[11px] text-[var(--ss-body)]">Max <span class="font-bold text-[var(--ss-ink)]" x-text="maxPins"></span> pins per transaction</p>
                <p x-show="quantity && !quantityValid" x-cloak class="mt-1 text-xs font-semibold text-[var(--ss-danger-ink)]">Enter a quantity between 1 and <span x-text="maxPins"></span></p>
            </div>

            <div class="flex flex-wrap gap-2">
                <template x-for="c in chips" :key="c">
                    <button type="button" @click="quantity = c"
                            class="tap-target rounded-full border px-4 text-sm font-bold transition"
                            :class="quantity === c
                                ? 'border-[var(--ss-primary)] bg-[var(--ss-primary)] text-[var(--ss-on-primary)]'
                                : 'border-[var(--ss-border-control)] bg-[var(--ss-surface)] text-[var(--ss-ink)] hover:bg-[var(--ss-surface-2)]'">
                        <span x-text="c"></span> pin<span x-show="c > 1">s</span>
                    </button>
                </template>
            </div>

            {{-- Order summary --}}
            <x-ui.card padding="p-4">
                <div class="flex justify-between gap-3 text-sm"><span class="text-[var(--ss-body)]">Exam</span><span class="min-w-0 break-words text-right font-bold text-[var(--ss-ink)]" x-text="exam ? exam.name : '—'"></span></div>
                <div class="mt-2 flex justify-between gap-3 text-sm"><span class="text-[var(--ss-body)]">Per Pin</span><span class="ss-num font-bold text-[var(--ss-ink)]" x-text="exam ? SwiftSub.fmt(exam.price) : '—'"></span></div>
                <div class="mt-2 flex justify-between gap-3 text-sm"><span class="text-[var(--ss-body)]">Quantity</span><span class="font-bold text-[var(--ss-ink)]" x-text="quantity || '—'"></span></div>
                <div class="mt-2 flex justify-between gap-3 text-sm"><span class="text-[var(--ss-body)]">Total</span><span class="ss-num font-bold text-[var(--ss-primary-ink)]" x-text="total ? SwiftSub.fmt(total) : '—'"></span></div>
            </x-ui.card>

            <div class="pb-24">
                <x-vtu.affordability />

                <div x-show="!exam" x-cloak class="mb-2 rounded-[var(--ss-radius-md)] bg-[var(--ss-danger-soft)] px-3 py-2 text-xs font-bold text-[var(--ss-danger-ink)]">Select an exam to continue</div>
                <div x-show="exam && !quantityValid" x-cloak class="mb-2 rounded-[var(--ss-radius-md)] bg-[var(--ss-danger-soft)] px-3 py-2 text-xs font-bold text-[var(--ss-danger-ink)]">Enter quantity to continue</div>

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
