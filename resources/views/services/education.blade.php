@extends('layouts.app')

@section('title', 'Education Pins')

@push('styles')
<style>
[x-cloak]{display:none!important}
:root {
  --page-bg: #F4F5F8;
  --surface-card: #FFFFFF;
  --border: rgba(11, 15, 26, 0.10);
  --border-accent: #1B2A6B;
  --text-primary: #0B0F1A;
  --text-secondary: #5B6272;
  --text-muted: #9AA1B5;
  --fill-accent: #1B2A6B;
  --on-accent: #F5F6FA;
  --fill-success: #1E9E4A;
  --text-success: #1E9E4A;
}
.dark, [data-theme="dark"] {
  --page-bg: #0B0F1A;
  --surface-card: #131A2A;
  --border: rgba(255, 255, 255, 0.08);
  --border-accent: #2C3E8F;
  --text-primary: #F5F6FA;
  --text-secondary: #9AA1B5;
  --text-muted: #5B6272;
  --fill-accent: #1B2A6B;
  --on-accent: #F5F6FA;
  --fill-success: #22C55E;
  --text-success: #22C55E;
}
@media (prefers-color-scheme: dark) {
  :root:not([data-theme="light"]):not(.light) {
    --page-bg: #0B0F1A;
    --surface-card: #131A2A;
    --border: rgba(255, 255, 255, 0.08);
    --border-accent: #2C3E8F;
    --text-primary: #F5F6FA;
    --text-secondary: #9AA1B5;
    --text-muted: #5B6272;
    --fill-accent: #1B2A6B;
    --on-accent: #F5F6FA;
    --fill-success: #22C55E;
    --text-success: #22C55E;
  }
}
.data-page{
  background: var(--page-bg);
  color: var(--text-primary);
  min-height:100vh;
  margin:-1.5rem -1rem;
  padding:1rem;
}
@media(min-width:768px){ .data-page{ margin:-2rem; padding:1.5rem; } }
.card-input{
  width:100%;
  background:var(--surface-card);
  border:0.5px solid var(--border);
  border-radius:999px;
  color:var(--text-primary);
  padding:12px 16px;
  font-size:14px;
  outline:none;
}
.card-input::placeholder{ color:var(--text-muted); }
.btn-primary{
  width:100%;
  background:var(--fill-accent);
  color:var(--on-accent);
  border:none;
  font-weight:700;
  padding:14px 0;
  border-radius:10px;
  cursor:pointer;
  font-size:15px;
}
.btn-primary:disabled{ opacity:.5; cursor:not-allowed; }
.exam-btn{
  flex:1;
  display:flex;
  flex-direction:column;
  align-items:center;
  justify-content:center;
  gap:5px;
  border-radius:12px;
  padding:10px 6px;
  border:1px solid transparent;
  background:transparent;
  transition:all .2s;
  cursor:pointer;
}
.exam-btn.selected{
  border-color:var(--border-accent);
  background:var(--surface-card);
}
.exam-btn img{ width:48px; height:48px; object-fit:contain; border-radius:8px; }
.exam-btn .en{ font-size:12px; font-weight:700; color:var(--text-primary); }
.exam-btn .ep{ font-size:10px; color:var(--text-secondary); }
</style>
@endpush

@section('content')
<div class="data-page" x-data="educationWizard()">
<div class="mx-auto max-w-[480px]">

    <div class="flex items-center gap-3 py-2">
        <a href="{{ route('dashboard') }}" class="flex h-8 w-8 items-center justify-center rounded-full" style="background:var(--surface-card); border:0.5px solid var(--border);">
            <svg class="h-4 w-4" style="color:var(--text-primary)" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <h1 style="font-size:16px; font-weight:500; color:var(--text-primary);">Education Pins</h1>
    </div>

    <!-- Exams - same selector style as networks on Data/Airtime -->
    <div class="mt-4 flex justify-between gap-2">
        <template x-for="e in exams" :key="e.id">
            <button type="button" @click="exam = e" class="exam-btn" :class="exam?.id === e.id ? 'selected' : ''">
                <img x-show="e.logo" :src="e.logo" :alt="e.name">
                <span x-show="!e.logo" style="font-size:12px; font-weight:700; color:var(--text-primary)" x-text="e.name.split(' ')[0]"></span>
                <span class="en" x-text="e.name.split(' ')[0]"></span>
                <span class="ep" x-text="fmt(e.price) + ' / pin'"></span>
            </button>
        </template>
    </div>

    <div class="mt-6 space-y-3">
        <input type="number" inputmode="numeric" min="1" :max="maxPins" x-model.number="quantity" placeholder="Quantity (pins)" class="card-input">
        <p class="text-[12px]" style="color:var(--text-secondary)">Max <span style="font-weight:700; color:var(--text-primary)" x-text="maxPins"></span> pins per transaction</p>
        <p x-show="quantity && !quantityValid" class="text-xs font-semibold" style="color:#ef4444">Enter a quantity between 1 and <span x-text="maxPins"></span></p>

        <div class="flex flex-wrap gap-2">
            <template x-for="c in chips" :key="c">
                <button type="button" @click="quantity = c" class="rounded-full px-4 py-2 text-sm font-bold" :style="quantity === c ? 'background:var(--fill-accent); color:var(--on-accent); border:1px solid var(--border-accent);' : 'background:var(--surface-card); color:var(--text-primary); border:0.5px solid var(--border);'">
                    <span x-text="c"></span> pin<span x-show="c > 1">s</span>
                </button>
            </template>
        </div>

        <div class="rounded-xl p-4" style="background:var(--surface-card); border:0.5px solid var(--border);">
            <div class="flex justify-between text-[14px]"><span style="color:var(--text-secondary)">Exam</span><span style="font-weight:700; color:var(--text-primary)" x-text="exam ? exam.name : '-'"></span></div>
            <div class="mt-2 flex justify-between text-[14px]"><span style="color:var(--text-secondary)">Per Pin</span><span style="font-weight:700; color:var(--text-primary)" x-text="exam ? fmt(exam.price) : '-'"></span></div>
            <div class="mt-2 flex justify-between text-[14px]"><span style="color:var(--text-secondary)">Quantity</span><span style="font-weight:700; color:var(--text-primary)" x-text="quantity || '-'"></span></div>
            <div class="mt-2 flex justify-between text-[14px]"><span style="color:var(--text-secondary)">Total</span><span style="font-weight:700; color:var(--text-success)" x-text="total ? fmt(total) : '-'"></span></div>
        </div>

        <div class="pb-24">
            <div x-show="!exam" class="mb-2 rounded-lg px-3 py-2 text-xs font-bold" style="background:var(--surface-card); border:0.5px solid var(--border); color:#ef4444">Select an exam to continue</div>
            <div x-show="exam && !quantityValid" class="mb-2 rounded-lg px-3 py-2 text-xs font-bold" style="background:var(--surface-card); border:0.5px solid var(--border); color:#ef4444">Enter quantity to continue</div>
            <button type="button" @click="if(exam && quantityValid){ confirmOpen = true }"
                    class="btn-primary">
                <span x-text="exam && quantityValid ? 'Purchase - ' + fmt(total) : 'Enter details'"></span>
            </button>
        </div>
    </div>

    <form id="education-purchase-form" method="POST" action="{{ route('services.education.purchase') }}" class="hidden">
        @csrf
        <input type="hidden" name="transaction_pin" value="">
        <input type="hidden" name="exam_id" :value="exam?.id">
        <input type="hidden" name="quantity" :value="quantity">
    </form>

    @include('services.partials.pin-modal', ['formId' => 'education-purchase-form'])

</div>
</div>

@push('scripts')
<script>
function educationWizard(){
    return {
        exams: @js($exams),
        maxPins: @js($maxPins),
        exam: null,
        quantity: null,
        confirmOpen: false,
        fmt(v){ return window.SwiftSub ? window.SwiftSub.fmt(v) : 'N' + Number(v).toLocaleString('en-NG', {minimumFractionDigits:2}); },
        get chips(){ return [1,2,3,5,10,20].filter(c => c <= this.maxPins); },
        get quantityValid(){ return Number.isInteger(this.quantity) && this.quantity >= 1 && this.quantity <= this.maxPins; },
        get total(){ return this.exam && this.quantityValid ? this.exam.price * this.quantity : 0; },
        get payLabel(){ return this.total ? this.fmt(this.total) + ' ' + (this.exam ? this.exam.name.split(' ')[0] : '') + ' Pins' : ''; }
    }
}
</script>
@endpush
@endsection
