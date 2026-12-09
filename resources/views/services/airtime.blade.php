@extends('layouts.app')

@section('title', 'Airtime TopUp')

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
  :root:not([data-theme="light"]) {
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
.tab{
  font-size:12px;
  padding:8px 16px;
  border-radius:999px;
  background:transparent;
  color:var(--text-secondary);
  border:1px solid var(--border);
  font-weight:600;
  white-space:nowrap;
}
.tab.active{
  background:var(--fill-accent);
  color:var(--on-accent);
  border-color:var(--border-accent);
}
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
.network-btn{
  flex:1;
  display:flex;
  align-items:center;
  justify-content:center;
  border-radius:12px;
  padding:8px;
  border:1px solid transparent;
  background:transparent;
  transition:all .2s;
}
.network-btn.selected{
  border-color:var(--border-accent);
  background:var(--surface-card);
}
</style>
@endpush

@section('content')
<div class="data-page" x-data="airtimeBundle()">
<div class="mx-auto max-w-[480px]">

    <div class="flex items-center gap-3 py-2">
        <a href="{{ route('dashboard') }}" class="flex h-8 w-8 items-center justify-center rounded-full" style="background:var(--surface-card); border:0.5px solid var(--border);">
            <svg class="h-4 w-4" style="color:var(--text-primary)" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <h1 style="font-size:16px; font-weight:500; color:var(--text-primary);">Airtime TopUp</h1>
    </div>

    <div class="mt-4 flex justify-between gap-2">
        <template x-for="n in networks" :key="n">
            <button type="button" @click="network = n" class="network-btn" :class="network === n ? 'selected' : ''">
                <img x-show="logoSrc(n)" :src="logoSrc(n)" :alt="n" style="width:56px; height:56px; object-fit:contain; border-radius:8px;">
                <span x-show="!logoSrc(n)" style="font-size:12px; font-weight:700; color:var(--text-primary)" x-text="n"></span>
            </button>
        </template>
    </div>

    <div class="mt-6 space-y-3">
        <input type="tel" inputmode="numeric" maxlength="11" x-model="phone" placeholder="Mobile Number" class="card-input">
        <p x-show="phone && !phoneValid" class="text-xs font-semibold" style="color:#ef4444">Enter valid 11-digit number</p>

        <div x-show="networkMismatch && !portedAck" class="rounded-xl px-3 py-2 text-xs" style="background:var(--surface-card); border:0.5px solid var(--border);">
            <span style="font-weight:600; color:var(--text-primary)" x-text="'Number is ' + detectedNetwork + ', selected ' + network"></span>
            <div class="mt-1 flex gap-2">
                <button type="button" @click="network = detectedNetwork" class="rounded-full px-3 py-1 text-[11px] font-bold text-white" style="background:var(--fill-accent)">Switch</button>
                <button type="button" @click="portedAck = true" class="rounded-full px-3 py-1 text-[11px] font-bold" style="border:1px solid var(--border); color:var(--text-secondary)">Ported</button>
            </div>
        </div>

        @include('services.partials.beneficiaries', ['field' => 'phone', 'providerField' => 'network'])

        <input type="number" x-model.number="amount" :min="min" :max="max" placeholder="Amount" class="card-input">

        <p class="text-[12px]" style="color:var(--text-secondary)">Min N50 - Max N50,000</p>

        <div class="flex flex-wrap gap-2">
            <template x-for="c in chips" :key="c">
                <button type="button" @click="amount = c" class="rounded-full px-4 py-2 text-sm font-bold" :style="amount === c ? 'background:var(--fill-accent); color:var(--on-accent); border:1px solid var(--border-accent);' : 'background:var(--surface-card); color:var(--text-primary); border:0.5px solid var(--border);'">
                    N<span x-text="c.toLocaleString()"></span>
                </button>
            </template>
        </div>

        <div class="rounded-xl p-4" style="background:var(--surface-card); border:0.5px solid var(--border);">
            <div class="flex justify-between text-[14px]"><span style="color:var(--text-secondary)">Network</span><span style="font-weight:700; color:var(--text-primary)" x-text="network"></span></div>
            <div class="mt-2 flex justify-between text-[14px]"><span style="color:var(--text-secondary)">Phone</span><span style="font-weight:700; color:var(--text-primary)" x-text="phone || '-'"></span></div>
            <div class="mt-2 flex justify-between text-[14px]"><span style="color:var(--text-secondary)">Amount</span><span style="font-weight:700; color:var(--text-primary)" x-text="amount ? 'N' + Number(amount).toLocaleString() : '-'"></span></div>
        </div>

        <div class="pb-24">
            <div x-show="!phoneValid" class="mb-2 rounded-lg px-3 py-2 text-xs font-bold" style="background:var(--surface-card); border:0.5px solid var(--border); color:#ef4444">Enter mobile number</div>
            <button type="button" @click="if(phoneValid && amountValid && !networkBlocked){ confirmOpen = true }"
                    class="btn-primary">
                <span x-text="phoneValid && amountValid ? 'Purchase - N' + Number(amount).toLocaleString() : 'Enter details'"></span>
            </button>
        </div>
    </div>

    <form id="airtime-purchase-form" method="POST" action="{{ route('services.airtime.purchase') }}" class="hidden">
        @csrf
        <input type="hidden" name="transaction_pin" value="">
        <input type="hidden" name="network" :value="network">
        <input type="hidden" name="type" :value="type">
        <input type="hidden" name="amount" :value="amount">
        <input type="hidden" name="phone" :value="phone">
        <input type="hidden" name="ported_ack" :value="portedAck ? '1' : ''">
        <input type="hidden" name="save_beneficiary" :value="saveBeneficiary ? '1' : ''">
        <input type="hidden" name="beneficiary_label" :value="saveLabel">
    </form>

    @include('services.partials.pin-modal', ['formId' => 'airtime-purchase-form'])

</div>
</div>

@push('scripts')
<script>
function airtimeBundle(){
    return {
        networks: @js($networks),
        logos: @js($logos),
        types: @js($types),
        chips: @js($chips),
        min: @js($min), max: @js($max),
        network: 'MTN',
        type: 'VTU',
        amount: null,
        phone: '',
        confirmOpen: false,
        portedAck: false,
        saveBeneficiary: false,
        saveLabel: '',
        init(){ this.$watch('phone', ()=>{ this.portedAck = false; }); },
        logoSrc(n){ return this.logos?.[n] || ''; },
        get amountValid(){ return typeof this.amount === 'number' && this.amount >= this.min && this.amount <= this.max; },
        get phoneValid(){ return /^0\d{10}$/.test(this.phone); },
        get detectedNetwork(){ return window.SwiftSub ? window.SwiftSub.detectNetwork(this.phone) : null; },
        get networkMismatch(){ return this.phoneValid && this.detectedNetwork && this.detectedNetwork !== this.network; },
        get networkBlocked(){ return this.networkMismatch && !this.portedAck; },
        get payLabel(){
            if(!this.amount) return '';
            return (window.SwiftSub ? window.SwiftSub.fmt(this.amount) : 'N'+this.amount) + ' Airtime';
        }
    }
}
</script>
@endpush
@endsection
