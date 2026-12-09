@extends('layouts.app')

@section('title', 'Data Bundle')

@push('styles')
<style>
[x-cloak]{display:none!important}
/* SwiftSub Data/Airtime theme tokens - light + dark from PDF */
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
  --tile-bg: #EDF1FB;
  --tile-border: #D5DDF3;
  --tile-text: #1B2A6B;
  --desc: #B45309;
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
  --tile-bg: #16203A;
  --tile-border: #2A3760;
  --tile-text: #B4C0FF;
  --desc: #FBBF24;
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
    --tile-bg: #16203A;
    --tile-border: #2A3760;
    --tile-text: #B4C0FF;
    --desc: #FBBF24;
  }
}
.data-page {
  background: var(--page-bg);
  color: var(--text-primary);
  min-height: 100vh;
  margin: -1.5rem -1rem;
  padding: 1rem;
}
@media(min-width:768px){ .data-page{ margin:-2rem; padding:1.5rem; } }

.card-input {
  width:100%;
  background: var(--surface-card);
  border: 0.5px solid var(--border);
  border-radius: 999px;
  color: var(--text-primary);
  padding: 12px 16px;
  font-size:14px;
  outline:none;
}
.card-input::placeholder{ color: var(--text-muted); }

.saved-chip {
  background: var(--surface-card);
  border: 0.5px solid var(--border);
  border-radius: 8px;
  padding: 8px 10px;
}
.saved-chip .name{ font-size:13px; font-weight:500; color:var(--text-primary); margin:0; }
.saved-chip .number{ font-size:11px; color:var(--text-secondary); margin:0; }

.tab {
  font-size:12px;
  padding:8px 16px;
  border-radius:999px;
  background:transparent;
  color:var(--text-secondary);
  border:1px solid var(--border);
  text-align:center;
  cursor:pointer;
  font-weight:600;
  transition:all .2s;
  white-space:nowrap;
}
.tab.active {
  background: var(--fill-accent);
  color: var(--on-accent);
  border-color: var(--border-accent);
}

.plan-row {
  display:flex;
  justify-content:space-between;
  align-items:center;
  background: var(--surface-card);
  border: 0.5px solid var(--border);
  border-radius:10px;
  padding:12px 14px;
  width:100%;
  text-align:left;
  transition:all .15s;
}
.plan-row.selected{ border-color: var(--border-accent); border-width:1px; }
.plan-row .size{ font-size:14px; font-weight:500; color:var(--text-primary); margin:0; }
.plan-row .duration{ font-size:12px; color:var(--text-secondary); margin:2px 0 0; }
.plan-row .price{ font-weight:500; color:var(--text-primary); font-size:14px; }

/* Square tile grid (like reference design) */
.plan-grid{ display:grid; grid-template-columns:repeat(3,1fr); gap:10px; }
@media(min-width:640px){ .plan-grid{ grid-template-columns:repeat(4,1fr); } }
@media(min-width:900px){ .plan-grid{ grid-template-columns:repeat(5,1fr); } }
.plan-tile{
  position:relative;
  display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center;
  gap:3px; min-height:104px; padding:12px 8px;
  background:var(--tile-bg); border:1px solid var(--tile-border); border-radius:14px;
  cursor:pointer; transition:all .15s; width:100%;
}
.plan-tile:active{ transform:scale(.97); }
.plan-tile.selected{ border-color:var(--border-accent); box-shadow:0 0 0 1.5px var(--border-accent); background:var(--surface-card); }
.plan-tile .t-name{ font-size:13px; font-weight:700; color:var(--text-primary); line-height:1.25; margin:0; }
.plan-tile .t-price{ font-size:12.5px; font-weight:800; color:var(--tile-text); }
.plan-tile .t-days{ font-size:10px; color:var(--text-secondary); }
.plan-tile .t-desc{
  font-size:9px; line-height:1.3; color:var(--desc); font-style:italic;
  display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;
}
.plan-tile .tick{
  position:absolute; top:6px; right:6px; width:16px; height:16px; border-radius:50%;
  background:var(--fill-accent); color:#fff; display:grid; place-items:center;
}

.selected-summary {
  background: var(--surface-card);
  border: 1px solid var(--border-accent);
  border-radius:12px;
  padding:12px 14px;
}
.selected-summary .label{ font-size:11px; letter-spacing:.5px; color:var(--text-secondary); margin:0 0 4px; text-transform:uppercase; font-weight:700; }

.btn-primary {
  width:100%;
  background: var(--fill-accent);
  color: var(--on-accent);
  border:none;
  font-weight:500;
  padding:14px 0;
  border-radius:10px;
  cursor:pointer;
  font-size:15px;
  font-weight:700;
}
.btn-primary:disabled{ opacity:.5; cursor:not-allowed; }

.network-btn {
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
  border-color: var(--border-accent);
  background: var(--surface-card);
}
</style>
@endpush

@section('content')
<div class="data-page" x-data="dataBundle()">
<div class="mx-auto max-w-[480px]">

    <div class="flex items-center gap-3 py-2">
        <a href="{{ route('dashboard') }}" class="flex h-8 w-8 items-center justify-center rounded-full" style="background:var(--surface-card); border:0.5px solid var(--border);">
            <svg class="h-4 w-4" style="color:var(--text-primary)" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <h1 class="screen-title" style="font-size:16px; font-weight:500; color:var(--text-primary);">Data Bundle</h1>
    </div>

    {{-- Validation errors - were hidden before causing silent reload --}}
    @if($errors->any())
    <div class="mt-3 rounded-xl px-4 py-3 text-sm" style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b;">
        <p class="font-bold">⚠ Purchase failed:</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif
    @if(session('purchase.error'))
    <div class="mt-3 rounded-xl px-4 py-3 text-sm" style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b;">
        {{ session('purchase.error') }}
    </div>
    @endif

    <!-- Networks - same size, no white bg, selected border accent -->
    <div class="mt-4 flex justify-between gap-2">
        <template x-for="n in networks" :key="n">
            <button type="button" @click="network = n; plan = null" class="network-btn" :class="network === n ? 'selected' : ''">
                <img x-show="logoSrc(n)" :src="logoSrc(n)" :alt="n" style="width:56px; height:56px; object-fit:contain; border-radius:8px;">
                <span x-show="!logoSrc(n)" style="font-size:12px; font-weight:700; color:var(--text-primary)" x-text="n"></span>
            </button>
        </template>
    </div>

    <!-- Mobile Number -->
    <div class="mt-5">
        <input type="tel" inputmode="numeric" maxlength="11" x-model="phone" placeholder="Mobile Number" class="card-input">
        <p x-show="phone && !phoneValid" class="mt-1 text-xs font-semibold" style="color:#ef4444">Enter valid 11-digit number</p>
        <div x-show="networkMismatch && !portedAck" class="mt-2 rounded-xl px-3 py-2 text-xs" style="background:var(--surface-card); border:0.5px solid var(--border);">
            <span style="color:var(--text-primary); font-weight:600" x-text="detectedNetwork ? 'Number is ' + detectedNetwork + ', you selected ' + network : 'Check number'"></span>
            <div class="mt-1 flex gap-2">
                <button type="button" @click="network = detectedNetwork" class="rounded-full px-3 py-1 text-[11px] font-bold text-white" style="background:var(--fill-accent)">Switch</button>
                <button type="button" @click="portedAck = true" class="rounded-full px-3 py-1 text-[11px] font-bold" style="border:1px solid var(--border); color:var(--text-secondary)">Ported</button>
            </div>
        </div>
        <div class="mt-3">
            @include('services.partials.beneficiaries', ['field' => 'phone', 'providerField' => 'network'])
        </div>
    </div>

    <!-- Validity Tabs -->
    <div class="mt-5 flex gap-2 overflow-x-auto pb-1" style="scrollbar-width:none;">
        <template x-for="v in categories" :key="v">
            <button type="button" @click="validity = v; plan = null" class="tab" :class="validity === v ? 'active' : ''">
                <span x-text="v.toUpperCase()"></span>
                <span class="ml-1 text-[10px]" x-text="'(' + (validityCounts[v]||0) + ')'"></span>
            </button>
        </template>
    </div>
    <p class="mt-2 text-[12px]" style="color:var(--text-secondary)">Showing <span style="font-weight:700; color:var(--text-primary)" x-text="network"></span> - <span style="font-weight:700; color:var(--fill-accent)" x-text="validity"></span> - <span x-text="filteredPlans.length + ' plans'"></span></p>

    <!-- Search -->
    <div class="mt-4 relative">
        <input type="text" x-model="search" placeholder="Search 1GB, TikTok..." class="card-input" style="padding-left:40px;">
        <svg style="position:absolute; left:14px; top:50%; transform:translateY(-50%); width:18px; height:18px; color:var(--text-muted);" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
    </div>

    <!-- Plan Grid (square tiles) -->
    <div class="mt-5 plan-grid">
        <template x-for="p in filteredPlans" :key="p.id">
            <button type="button" @click="plan = p" class="plan-tile" :class="plan?.id === p.id ? 'selected' : ''">
                <span class="tick" x-show="plan?.id === p.id"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>
                <span class="t-name" x-text="p.afrisub_name"></span>
                <span class="t-price" x-text="'N' + Number(p.price).toLocaleString('en-NG', {minimumFractionDigits:2})"></span>
                <span class="t-days" x-text="p.days + ' days'"></span>
                <span class="t-desc" x-show="p.description" x-text="p.description"></span>
            </button>
        </template>
    </div>
    <p x-show="filteredPlans.length === 0" class="py-8 text-center text-sm" style="color:var(--text-muted)">No plans for <span x-text="network + ' ' + validity"></span></p>

    <!-- Selected Summary -->
    <div x-show="plan" x-transition class="mt-6 selected-summary">
        <div class="flex justify-between items-start">
            <div class="flex-1">
                <p class="label">Selected</p>
                <p class="size" style="font-size:15px; font-weight:700;" x-text="plan?.afrisub_name"></p>
                <p class="duration" x-text="plan ? plan.days + ' days' : ''"></p>
                <p x-show="plan?.description" class="mt-1 text-[12px] font-semibold" style="color:#d97706;" x-text="plan?.description"></p>
            </div>
            <p class="price" style="font-size:16px; font-weight:700;" x-text="plan ? 'N' + Number(plan.price).toLocaleString() : ''"></p>
        </div>
    </div>

    <!-- Purchase Button - always visible when plan selected, works like airtime -->
    <div x-show="plan" class="mt-4 pb-24">
        <div x-show="!phoneValid" class="mb-2 rounded-lg px-3 py-2 text-xs font-bold" style="background:var(--surface-card); border:0.5px solid var(--border); color:#ef4444">Enter mobile number to continue</div>
        <button type="button" @click="if(!phoneValid){ document.querySelector('.card-input')?.focus(); return; } if(networkBlocked){ return; } confirmOpen = true"
                class="btn-primary">
            <span x-text="phoneValid ? 'Purchase - N' + Number(plan?.price).toLocaleString() : 'Enter phone number'"></span>
        </button>
    </div>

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
</div>

@push('scripts')
<script>
function dataBundle(){
    return {
        networks: @js($networks),
        logos: @js($logos),
        categories: @js($categories),
        plans: @js($plans),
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
        get validityCounts(){
            const c={};
            this.plans.filter(p=>p.network===this.network).forEach(p=>{
                c[p.validity_group]=(c[p.validity_group]||0)+1;
            });
            return c;
        },
        get filteredPlans(){
            const q=this.search.trim().toLowerCase();
            let f=this.plans.filter(p=>p.network===this.network && p.validity_group===this.validity)
                .filter(p=>!q || p.afrisub_name.toLowerCase().includes(q));
            // sort by size MB ascending, then price
            return f.sort((a,b)=>{
                const mbA = a.unit === 'GB' ? a.size*1000 : a.size;
                const mbB = b.unit === 'GB' ? b.size*1000 : b.size;
                if(mbA !== mbB) return mbA - mbB;
                return a.price - b.price;
            });
        },
        get phoneValid(){ return /^0\d{10}$/.test(this.phone); },
        get detectedNetwork(){ return window.SwiftSub ? window.SwiftSub.detectNetwork(this.phone) : null; },
        get networkMismatch(){ return this.phoneValid && this.detectedNetwork && this.detectedNetwork !== this.network; },
        get networkBlocked(){ return this.networkMismatch && !this.portedAck; },
        get payLabel(){
            if(!this.plan) return '';
            return (window.SwiftSub ? window.SwiftSub.fmt(this.plan.price) : 'N'+this.plan.price) + ' ' + this.plan.afrisub_name;
        }
    }
}
</script>
@endpush
@endsection
