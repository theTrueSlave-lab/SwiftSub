@extends('admin.layouts.admin')

@section('title', 'Services & Pricing')

@section('content')
<div x-data="{
    open: false,
    bulkIds: [],
    toggle(id){ 
        if(this.bulkIds.includes(id)){ this.bulkIds = this.bulkIds.filter(i=>i!==id) } 
        else { this.bulkIds.push(id) } 
    },
    isSelected(id){ return this.bulkIds.includes(id) },
    selectAll(checked){
        if(checked){ this.bulkIds = Array.from(document.querySelectorAll('.row-check')).map(c=>parseInt(c.value)) }
        else { this.bulkIds = [] }
    }
}">
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-[var(--ss-ink)]">Services &amp; Pricing</h1>
            <p class="text-xs text-[var(--ss-body)]">Filter by provider, edit tariffs & descriptions - bulk save changes instantly.</p>
            @if(isset($socialCount))
                <p class="mt-1 text-[11px] text-[var(--ss-body)]">
                    Total Data: {{ $totalData }} | 
                    Valid >=500MB: <span class="font-bold text-[var(--ss-primary-ink)]">{{ $filteredData ?? 0 }}</span> | 
                    Social: <span class="font-bold text-[var(--ss-cat-3-fg)]">{{ $socialCount }}</span> | 
                    Small <500MB: <span class="font-bold text-[var(--ss-danger-ink)]">{{ $smallCount ?? 0 }}</span> | 
                    Not mapped: <span class="font-bold text-[var(--ss-danger-ink)]">{{ $unmappedCount ?? 0 }}</span> | 
                    Showing: {{ $services->total() }}
                    @if(!request('show_hidden'))<span class="ml-2 rounded-full bg-[var(--ss-primary-soft)] px-2 py-0.5 text-xs font-bold text-[var(--ss-primary-ink)]">Hiding <500MB + Social</span>@endif
                </p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.services.cleanup-small-social') }}" onsubmit="return confirm('PERMANENTLY DELETE all Data <500MB and all Social?')">
                @csrf
                <input type="hidden" name="confirm" value="yes">
                <button class="min-h-11 rounded-xl bg-[var(--ss-danger)] px-4 py-2.5 text-xs font-bold text-[var(--ss-on-danger)] hover:bg-[var(--ss-danger-hover)]">Delete <500MB + Social</button>
            </form>
            <form method="POST" action="{{ route('admin.services.cleanup-unmapped') }}" onsubmit="return confirm('PERMANENTLY DELETE all {{ $unmappedCount ?? 0 }} NOT MAPPED services? Services with a provider mapping will NOT be touched.')">
                @csrf
                <button class="min-h-11 rounded-xl bg-[var(--ss-danger)] px-4 py-2.5 text-xs font-bold text-[var(--ss-on-danger)] hover:bg-[var(--ss-danger-hover)]">Delete Not Mapped ({{ $unmappedCount ?? 0 }})</button>
            </form>
            @if(request('show_hidden'))
                <a href="{{ route('admin.services.index') }}" class="rounded-xl bg-[var(--ss-surface-3)] px-4 py-2.5 text-xs font-bold text-[var(--ss-body)]">Hide small/social</a>
            @else
                <a href="{{ route('admin.services.index', array_merge(request()->all(), ['show_hidden'=>1])) }}" class="rounded-xl bg-[var(--ss-warning-soft)] px-4 py-2.5 text-xs font-bold text-[var(--ss-warning-ink)]">Show hidden</a>
            @endif
            <button @click="open = !open" class="min-h-11 rounded-xl bg-[var(--ss-primary)] px-4 py-2.5 text-xs font-bold text-[var(--ss-on-primary)] hover:bg-[var(--ss-primary-hover)]">
                <span x-text="open ? 'X Close' : '+ Add service'">+ Add service</span>
            </button>
        </div>
    </div>

    <!-- Bulk action bar - provider + services -->
    <div x-show="bulkIds.length > 0" x-transition class="sticky top-2 z-20 rounded-2xl border border-[var(--ss-brand)] bg-[var(--ss-brand)] p-4 text-[var(--ss-on-brand)] shadow-float" x-cloak>
        <form method="POST" action="{{ route('admin.services.bulk-update') }}" class="space-y-3">
            @csrf
            <template x-for="id in bulkIds" :key="id"><input type="hidden" name="bulk_ids[]" :value="id"></template>
            @if(request('provider_id'))<input type="hidden" name="bulk_provider_id" value="{{ request('provider_id') }}">@endif
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-[var(--ss-surface)] px-3 py-1 text-xs font-extrabold text-[var(--ss-cat-3-fg)]" x-text="bulkIds.length + ' selected'"></span>
                    <span class="text-xs opacity-80">Bulk edit selected services - cost is vendor price, sell you set manually</span>
                </div>
                <button type="button" @click="bulkIds=[]" class="min-h-11 rounded-xl bg-[var(--ss-surface)] px-3 py-1.5 text-xs font-bold hover:bg-[var(--ss-surface)]">Clear</button>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <!-- Cost -->
                <div class="rounded-xl border border-white/15 bg-white/10 p-2">
                    <label class="text-xs font-bold uppercase text-[var(--ss-on-brand)] opacity-80" >Cost Price (vendor)</label>
                    <div class="mt-1 flex gap-1">
                        <select name="bulk_cost_action" class="min-h-11 rounded-lg border border-[var(--ss-border-control)] bg-[var(--ss-surface)] px-2 py-1.5 text-xs font-bold text-[var(--ss-ink)]">
                            <option value="keep">Keep</option>
                            <option value="set">Set to</option>
                            <option value="add">Add +</option>
                            <option value="sub">Subtract -</option>
                            <option value="percent_add">+% </option>
                            <option value="percent_sub">-% </option>
                        </select>
                        <input type="number" step="0.01" name="bulk_cost_value" placeholder="0" class="min-h-11 rounded-lg border border-[var(--ss-border-control)] bg-[var(--ss-surface)] px-2 py-1.5 text-xs font-bold text-[var(--ss-ink)] w-full">
                    </div>
                </div>
                <!-- Sell -->
                <div class="rounded-xl border border-white/15 bg-white/10 p-2">
                    <label class="text-xs font-bold uppercase text-[var(--ss-on-brand)] opacity-80" >Sell Price (your price)</label>
                    <div class="mt-1 flex gap-1">
                        <select name="bulk_sell_action" class="min-h-11 rounded-lg border border-[var(--ss-border-control)] bg-[var(--ss-surface)] px-2 py-1.5 text-xs font-bold text-[var(--ss-ink)]">
                            <option value="keep">Keep</option>
                            <option value="set">Set to</option>
                            <option value="add">Add +</option>
                            <option value="sub">Subtract -</option>
                            <option value="percent_add">+% </option>
                            <option value="percent_sub">-% </option>
                        </select>
                        <input type="number" step="0.01" name="bulk_sell_value" placeholder="0" class="min-h-11 rounded-lg border border-[var(--ss-border-control)] bg-[var(--ss-surface)] px-2 py-1.5 text-xs font-bold text-[var(--ss-ink)] w-full">
                    </div>
                </div>
                <!-- Description -->
                <div class="rounded-xl border border-white/15 bg-white/10 p-2">
                    <label class="text-xs font-bold uppercase text-[var(--ss-on-brand)] opacity-80" >Same Description</label>
                    <input type="text" name="bulk_description" placeholder="e.g. not for all sims" class="min-h-11 rounded-lg border border-[var(--ss-border-control)] bg-[var(--ss-surface)] px-2 py-1.5 text-xs font-bold text-[var(--ss-ink)] mt-1 w-full" maxlength="255">
                </div>
                <!-- Social -->
                <div class="rounded-xl border border-white/15 bg-white/10 p-2">
                    <label class="text-xs font-bold uppercase text-[var(--ss-on-brand)] opacity-80" >Social</label>
                    <div class="mt-1 grid grid-cols-2 gap-1">
                        <select name="bulk_social_action" class="min-h-11 rounded-lg border border-[var(--ss-border-control)] bg-[var(--ss-surface)] px-2 py-1.5 text-xs font-bold text-[var(--ss-ink)] col-span-2">
                            <option value="keep">Keep social</option>
                            <option value="mark_social">Mark as Social</option>
                            <option value="unmark_social">Unmark Social</option>
                        </select>
                        <input type="text" name="bulk_social_label" placeholder="Label e.g. TikTok" class="min-h-11 rounded-lg border border-[var(--ss-border-control)] bg-[var(--ss-surface)] px-2 py-1.5 text-xs font-bold text-[var(--ss-ink)]" maxlength="80">
                        <input type="text" name="bulk_social_badge" placeholder="Badge e.g. TIKTOK" class="min-h-11 rounded-lg border border-[var(--ss-border-control)] bg-[var(--ss-surface)] px-2 py-1.5 text-xs font-bold text-[var(--ss-ink)]" maxlength="30">
                    </div>
                </div>
                <!-- Status + Provider -->
                <div class="rounded-xl border border-white/15 bg-white/10 p-2">
                    <label class="text-xs font-bold uppercase text-[var(--ss-on-brand)] opacity-80" >Status</label>
                    <select name="bulk_status_action" class="min-h-11 rounded-lg border border-[var(--ss-border-control)] bg-[var(--ss-surface)] px-2 py-1.5 text-xs font-bold text-[var(--ss-ink)] mt-1 w-full">
                        <option value="keep">Keep status</option>
                        <option value="active">Set Active</option>
                        <option value="inactive">Set Inactive</option>
                    </select>
                </div>
                <div class="rounded-xl border border-white/15 bg-white/10 p-2">
                    <label class="text-xs font-bold uppercase text-[var(--ss-on-brand)] opacity-80" >Provider Mapping @if(request('provider_id')) ({{ \App\Models\ApiProvider::find(request('provider_id'))->name ?? 'selected' }}) @endif</label>
                    <select name="bulk_provider_action" class="min-h-11 rounded-lg border border-[var(--ss-border-control)] bg-[var(--ss-surface)] px-2 py-1.5 text-xs font-bold text-[var(--ss-ink)] mt-1 w-full">
                        <option value="keep">Keep mapping</option>
                        <option value="activate">Activate for provider</option>
                        <option value="deactivate">Deactivate for provider</option>
                    </select>
                    @if(!request('provider_id'))<p class="mt-1 text-xs text-[var(--ss-on-brand)] opacity-70">Filter by provider to use this</p>@endif
                </div>
                <div class="lg:col-span-2 flex items-end">
                    <button type="submit" class="min-h-11 w-full rounded-xl bg-[var(--ss-surface)] px-6 py-3 text-sm font-extrabold text-[var(--ss-ink)]">Apply bulk to <span x-text="bulkIds.length"></span> services</button>
                </div>
            </div>
        </form>
        <!-- Bulk Delete per provider -->
        <form method="POST" action="{{ route('admin.services.bulk-delete') }}" class="mt-3 flex flex-wrap gap-2 border-t border-white/20 pt-3" onsubmit="return confirm('Bulk delete ' + bulkIds.length + ' selected? This cannot be undone!')">
            @csrf
            <template x-for="id in bulkIds" :key="'del-'+id"><input type="hidden" name="bulk_ids[]" :value="id"></template>
            @if(request('provider_id'))<input type="hidden" name="bulk_provider_id" value="{{ request('provider_id') }}">@endif
            <select name="delete_mode" class="min-h-11 rounded-lg border border-[var(--ss-border-control)] bg-[var(--ss-surface)] px-2 py-1.5 text-xs font-bold text-[var(--ss-ink)]">
                @if(request('provider_id'))
                    <option value="mapping">Remove from {{ \App\Models\ApiProvider::find(request('provider_id'))->name ?? 'this provider' }} only</option>
                    <option value="service">Delete service completely</option>
                @else
                    <option value="service">Delete service completely</option>
                    <option value="mapping" disabled>Filter by provider to remove from provider only</option>
                @endif
            </select>
            <button type="submit" class="min-h-11 rounded-xl border border-white/30 bg-[var(--ss-danger)] px-5 py-2 text-xs font-extrabold text-[var(--ss-on-danger)]">🗑 Bulk Delete <span x-text="bulkIds.length"></span></button>
        </form>
    </div>

    <form id="bulk-form" method="POST" action="{{ route('admin.services.bulk-social') }}" class="hidden">@csrf
        <template x-for="id in bulkIds" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
    </form>

    <div x-show="open" x-transition class="rounded-3xl border-2 border-[var(--ss-primary)] bg-[var(--ss-surface)] p-5 shadow-card" x-cloak>
        <form method="POST" action="{{ route('admin.services.store') }}" class="grid gap-3 sm:grid-cols-3">
            @csrf
            <select name="category" required class="rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold"><option value="data">Data</option><option value="airtime">Airtime</option><option value="cable">Cable</option><option value="electricity">Electricity</option><option value="education">Education</option></select>
            <input name="network_or_provider" required placeholder="MTN, DSTV..." class="rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs">
            <input name="type_or_subcategory" placeholder="SME, PREPAID" class="rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs">
            <input name="name" required placeholder="Display name e.g. 2GB - 30 days" class="rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs sm:col-span-2">
            <input name="plan_code" placeholder="Plan code" class="rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs">
            <input name="cost_price" type="number" step="0.01" required placeholder="Cost N (vendor)" class="rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs">
            <input name="selling_price" type="number" step="0.01" required placeholder="Sell N (your price)" class="rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs">
            <select name="face_value_unit" class="rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold"><option value="GB">GB</option><option value="MB">MB</option><option value="NGN">NGN</option></select>
            <input name="face_value" type="number" step="0.01" placeholder="Face value 2" class="rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs">
            <input name="description" placeholder="Description e.g. (not for all sims)" class="rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs sm:col-span-2">
            <label class="flex items-center gap-2 rounded-xl bg-[var(--ss-cat-3-bg)] px-3 py-2.5"><input type="checkbox" name="is_social" value="1" class="rounded"><span class="text-xs font-bold text-[var(--ss-cat-3-fg)]">Is Social?</span></label>
            <input name="social_label" placeholder="Social label e.g. TikTok Only" class="rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs">
            <div class="sm:col-span-3 rounded-xl bg-[var(--ss-surface-2)] p-3">
                <p class="text-[11px] font-bold text-[var(--ss-ink)]">Map to which providers?</p>
                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach(($providers ?? []) as $p)
                        <label class="flex items-center gap-2 rounded-lg bg-[var(--ss-surface)] px-3 py-2 text-[11px] font-bold shadow-sm">
                            <input type="checkbox" name="provider_ids[]" value="{{ $p->id }}" class="rounded">
                            <span>{{ $p->name }} <span class="text-xs {{ $p->is_sandbox ? 'text-[var(--ss-warning-ink)]' : 'text-[var(--ss-primary-ink)]' }}">({{ $p->is_sandbox ? 'SANDBOX' : 'LIVE' }})</span></span>
                        </label>
                    @endforeach
                </div>
                <p class="mt-1 text-xs text-[var(--ss-body)]">If none selected, go to Providers -> Plans to set Data ID manually.</p>
            </div>
            <div class="sm:col-span-3"><button class="min-h-11 rounded-xl bg-[var(--ss-brand)] px-6 py-2.5 text-xs font-bold text-[var(--ss-on-brand)]">Create Service</button></div>
        </form>
    </div>
</div>

    @if(request('provider_id'))
        @php $prov = \App\Models\ApiProvider::find(request('provider_id')); @endphp
        @if($prov)
        <div class="rounded-2xl border-2 border-[var(--ss-primary)] bg-[var(--ss-primary-soft)] p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-extrabold text-[var(--ss-primary-ink)]">💰 Provider Pricing — Set % for all {{ $prov->name }} services</h3>
                    <p class="text-[11px] text-[var(--ss-primary-ink)]">All {{ $services->total() }} services filtered under {{ $prov->name }} — set % increase, applies to selling price.</p>
                    @if($prov->markupPercent() !== null)
                        <p class="text-xs font-bold text-[var(--ss-primary-ink)] mt-1">Saved markup: {{ $prov->markupPercent() }}% on {{ $prov->markupBase() }}</p>
                    @endif
                </div>
                <a href="{{ route('admin.providers.mappings', $prov) }}" class="text-[11px] font-bold text-[var(--ss-primary-ink)] underline">Go to {{ $prov->name }} Plans →</a>
            </div>
            <form method="POST" action="{{ route('admin.providers.pricing', $prov) }}" class="mt-3 grid gap-2 sm:grid-cols-5">
                @csrf
                <input type="number" step="0.1" name="markup_percent" required value="{{ $prov->markupPercent() ?? 10 }}" placeholder="% e.g. 15" class="rounded-xl bg-[var(--ss-surface)] px-3 py-2.5 text-sm font-extrabold text-[var(--ss-primary-ink)]">
                <select name="markup_base" class="rounded-xl bg-[var(--ss-surface)] px-3 py-2.5 text-xs font-bold">
                    <option value="vendor_cost" {{ $prov->markupBase() === 'vendor_cost' ? 'selected' : '' }}>Vendor Cost</option>
                    <option value="cost_price" {{ $prov->markupBase() === 'cost_price' ? 'selected' : '' }}>Cost Price</option>
                </select>
                <select name="markup_round" class="rounded-xl bg-[var(--ss-surface)] px-3 py-2.5 text-xs font-bold">
                    <option value="none">No rounding</option>
                    <option value="5">Round to ₦5</option>
                    <option value="10">Round to ₦10</option>
                </select>
                <select name="apply_to" class="rounded-xl bg-[var(--ss-surface)] px-3 py-2.5 text-xs font-bold">
                    <option value="all">All {{ $services->total() }} plans</option>
                    <option value="active_only">Active only</option>
                </select>
                <button type="submit" onclick="return confirm('Apply '+this.form.markup_percent.value+'% to all {{ $prov->name }} services?')" class="min-h-11 rounded-xl bg-[var(--ss-primary)] px-4 py-2.5 text-xs font-extrabold text-[var(--ss-on-primary)]">Apply % to All</button>
            </form>
        </div>
        @endif
    @endif

    <form method="GET" class="flex flex-wrap items-center gap-2 bg-[var(--ss-surface)] p-3 rounded-2xl shadow-card">
        <select name="category" class="rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
            <option value="">All Categories</option>
            @foreach (['data' => 'Data', 'airtime' => 'Airtime', 'cable' => 'Cable', 'electricity' => 'Electricity', 'education' => 'Education'] as $c => $label)
                <option value="{{ $c }}" {{ request('category') === $c ? 'selected' : '' }}>{{ $label }} ({{ $summary[$c]->cnt ?? 0 }})</option>
            @endforeach
        </select>
        <select name="type" class="rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
            <option value="">All Types (old)</option>
            @foreach (($types ?? []) as $t)
                <option value="{{ $t }}" {{ request('type') === $t ? 'selected' : '' }}>{{ $t }}</option>
            @endforeach
        </select>
        <select name="validity" class="rounded-xl bg-[var(--ss-cat-3-bg)] px-3 py-2.5 text-xs font-bold border-2 border-[var(--ss-cat-3-fg)]">
            <option value="">All Validity</option>
            <option value="Daily" {{ request('validity') === 'Daily' ? 'selected' : '' }}>Daily</option>
            <option value="Weekly" {{ request('validity') === 'Weekly' ? 'selected' : '' }}>Weekly</option>
            <option value="Monthly" {{ request('validity') === 'Monthly' ? 'selected' : '' }}>Monthly</option>
            <option value="Yearly" {{ request('validity') === 'Yearly' ? 'selected' : '' }}>Yearly</option>
        </select>
        <select name="provider_id" class="rounded-xl bg-[var(--ss-cat-2-bg)] px-3 py-2.5 text-xs font-bold border-2 border-[var(--ss-cat-2-fg)]">
            <option value="">All Providers</option>
            @foreach(($providers ?? []) as $p)
                <option value="{{ $p->id }}" {{ (string)request('provider_id') === (string)$p->id ? 'selected' : '' }}>{{ $p->name }} ({{ $p->serviceCodes()->count() }}) {{ $p->is_sandbox ? '- SANDBOX' : '- LIVE' }}</option>
            @endforeach
        </select>
        <select name="filter" class="rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
            <option value="">All plans (filtered >=500MB)</option>
            <option value="social" {{ request('filter') === 'social' ? 'selected' : '' }}>Social ({{ $socialCount ?? 0 }})</option>
            <option value="small" {{ request('filter') === 'small' ? 'selected' : '' }}>Small <500MB ({{ $smallCount ?? 0 }})</option>
            <option value="non_social" {{ request('filter') === 'non_social' ? 'selected' : '' }}>Regular >=500MB</option>
        </select>
        <input type="text" name="q" value="{{ request('q') }}" placeholder="ID, name, TikTok, 1GB..." class="rounded-xl bg-[var(--ss-surface-2)] px-4 py-2.5 text-xs w-48">
        <button class="min-h-11 rounded-xl bg-[var(--ss-brand)] px-4 py-2.5 text-xs font-bold text-[var(--ss-on-brand)]">Filter</button>
        @if(request('q') || request('filter') || request('category') || request('type') || request('provider_id'))<a href="{{ route('admin.services.index') }}" class="rounded-xl bg-[var(--ss-surface-2)] px-4 py-2.5 text-xs font-bold text-[var(--ss-muted)]">Clear</a>@endif
        @if(request('provider_id'))
            <span class="rounded-full bg-[var(--ss-trust)] px-3 py-1 text-xs font-bold text-[var(--ss-on-trust)]">Filtered by {{ \App\Models\ApiProvider::find(request('provider_id'))->name ?? 'Provider' }} - {{ $services->total() }} plans</span>
        @endif
    </form>

    <x-ui.table-region label="Services and pricing">
            <table class="w-full min-w-[1200px] text-left text-sm">
                <thead class="bg-[var(--ss-surface-2)] text-xs font-bold uppercase tracking-wider text-[var(--ss-body)]">
                    <tr>
                        <th class="px-2 py-3"><label class="ss-checkbox"><input type="checkbox" class="ss-checkbox-input" @change="selectAll($el.checked)"><span class="sr-only">Select all services</span></label></th>
                        <th class="px-2 py-3">ID</th>
                        <th class="px-3 py-3">Service</th>
                        <th class="px-2 py-3">Validity</th>
                        <th class="px-2 py-3">Cost</th>
                        <th class="px-2 py-3">Sell</th>
                        <th class="px-2 py-3">Providers</th>
                        <th class="px-3 py-3">Description</th>
                        <th class="px-2 py-3">Social?</th>
                        <th class="px-2 py-3">Status</th>
                        <th class="px-3 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--ss-border)]">
                    @foreach ($services as $s)
                        @php $auto = $s->auto_social ?? null; @endphp
                        <tr class="hover:bg-[var(--ss-surface-2)] {{ $s->is_social ? 'bg-[var(--ss-cat-3-bg)]' : '' }}" x-bind:class="isSelected({{ $s->id }}) ? 'ring-2 ring-[var(--ss-cat-3-fg)] bg-[var(--ss-cat-3-bg)]' : ''">
                            <td class="px-2 py-2.5"><label class="ss-checkbox"><input type="checkbox" class="ss-checkbox-input row-check" value="{{ $s->id }}" :checked="isSelected({{ $s->id }})" @change="toggle({{ $s->id }})"><span class="sr-only">Select service #{{ $s->id }}</span></label></td>
                            <td class="px-2 py-2.5">
                                <span class="rounded bg-[var(--ss-ink)] px-2 py-1 text-xs font-extrabold text-[var(--ss-surface)]">#{{ $s->id }}</span>
                                <template x-if="isSelected({{ $s->id }})"><span class="ml-1 rounded-full bg-[var(--ss-cat-3-fg)] px-1.5 py-0.5 text-[11px] font-bold text-[var(--ss-surface)]">SELECTED</span></template>
                            </td>
                            <td class="px-3 py-2.5">
                                <p class="font-bold text-[var(--ss-ink)] text-xs">
                                    @if($s->is_social)
                                        {{ number_format((float)$s->face_value,0) }}{{ $s->face_value_unit }} {{ $s->social_label }} (N{{ number_format((float)$s->selling_price,0) }})
                                    @else
                                        {{ $s->name }}
                                    @endif
                                    @if($s->is_social)<span class="ml-1 rounded-full bg-[var(--ss-cat-3-fg)] px-2 py-0.5 text-[11px] font-bold text-[var(--ss-surface)]">{{ $s->social_badge }}</span>
                                    @elseif($auto && $auto['is_social'])<span class="ml-1 rounded-full bg-[var(--ss-warning-soft)] px-2 py-0.5 text-[11px] font-bold text-[var(--ss-warning-ink)]">AUTO: {{ $auto['badge'] }}</span>@endif
                                </p>
                                <p class="text-xs text-[var(--ss-body)]">{{ $s->network_or_provider }}</p>
                            </td>
                            <td class="px-2 py-2.5">
                                <span class="rounded-full px-2 py-1 text-xs font-bold {{ ($s->validity_group ?? 'Monthly') === 'Daily' ? 'bg-[var(--ss-warning-soft)] text-[var(--ss-warning-ink)]' : '' }} {{ ($s->validity_group ?? '') === 'Weekly' ? 'bg-[var(--ss-cat-2-bg)] text-[var(--ss-cat-2-fg)]' : '' }} {{ ($s->validity_group ?? '') === 'Monthly' ? 'bg-[var(--ss-primary-soft)] text-[var(--ss-primary-ink)]' : '' }} {{ ($s->validity_group ?? '') === 'Yearly' ? 'bg-[var(--ss-cat-3-bg)] text-[var(--ss-cat-3-fg)]' : '' }}">
                                    {{ $s->validity_group ?? '-' }} ({{ $s->validity_days ?? '?' }}d)
                                </span>
                                <div class="text-[11px] text-[var(--ss-body)] mt-0.5">{{ $s->type_or_subcategory ?? '' }}</div>
                            </td>
                            <form method="POST" action="{{ route('admin.services.update', $s) }}" class="contents">
                                @csrf
                                <td class="px-1 py-2.5"><input type="number" name="cost_price" step="0.01" value="{{ $s->cost_price }}" class="w-20 rounded-lg bg-[var(--ss-surface-2)] px-2 py-1.5 text-[11px] font-bold" title="Vendor cost"></td>
                                <td class="px-1 py-2.5"><input type="number" name="selling_price" step="0.01" value="{{ $s->selling_price }}" class="w-20 rounded-lg bg-[var(--ss-primary-soft)] px-2 py-1.5 text-[11px] font-bold text-[var(--ss-primary-ink)]" title="Your selling price"></td>
                                <td class="px-2 py-2.5">
                                    @if($s->providerCodes && $s->providerCodes->count() > 0)
                                        <div class="flex flex-wrap gap-1 max-w-[160px]">
                                            @foreach($s->providerCodes as $pc)
                                                @php $isFilteredProvider = request('provider_id') && (string)$pc->api_provider_id === (string)request('provider_id'); @endphp
                                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-bold {{ $pc->is_active ? 'bg-[var(--ss-primary-soft)] text-[var(--ss-primary-ink)]' : 'bg-[var(--ss-warning-soft)] text-[var(--ss-warning-ink)]' }} {{ $isFilteredProvider ? 'ring-2 ring-[var(--ss-cat-2-fg)]' : '' }}" title="{{ $pc->apiProvider->name ?? 'Provider' }}: {{ $pc->provider_plan_code }} - {{ $pc->vendor_cost ? 'Cost N'.$pc->vendor_cost : '' }}">
                                                    {{ $pc->apiProvider->name ?? 'P'.$pc->api_provider_id }}:{{ $pc->provider_plan_code }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-[var(--ss-danger-ink)] font-bold">Not mapped</span>
                                    @endif
                                </td>
                                <td class="px-1 py-2.5">
                                    <input type="text" name="description" value="{{ $s->description }}" placeholder="Desc" class="w-28 rounded-lg bg-[var(--ss-surface-2)] px-2 py-1.5 text-xs">
                                </td>
                                <td class="px-1 py-2.5">
                                    <label class="flex items-center gap-1"><input type="checkbox" name="is_social" value="1" {{ $s->is_social ? 'checked' : '' }} class="rounded"><span class="text-xs font-bold {{ $s->is_social ? 'text-[var(--ss-cat-3-fg)]' : 'text-[var(--ss-body)]' }}">{{ $s->is_social ? 'SOC' : 'REG' }}</span></label>
                                </td>
                                <td class="px-1 py-2.5"><input type="hidden" name="status" value="{{ $s->status }}"><x-ui.status-pill :status="$s->status === 'active' ? 'successful' : 'failed'" /></td>
                                <td class="px-1 py-2.5 text-right"><button class="ss-table-action bg-[var(--ss-brand)] text-[var(--ss-on-brand)]">Save</button></td>
                            </form>
                            <td class="px-2 py-2.5 text-right">
                                <div class="flex justify-end gap-1">
                                    <form method="POST" action="{{ route('admin.services.toggle-social', $s) }}">@csrf<button class="ss-table-action {{ $s->is_social ? 'bg-[var(--ss-cat-3-bg)] text-[var(--ss-cat-3-fg)]' : 'bg-[var(--ss-warning-soft)] text-[var(--ss-warning-ink)]' }}">{{ $s->is_social ? 'Un' : 'Soc' }}</button></form>
                                    <form method="POST" action="{{ route('admin.services.toggle', $s) }}">@csrf<button class="ss-table-action bg-[var(--ss-surface-2)] text-[var(--ss-muted)]">{{ $s->status === 'active' ? 'Pa' : 'Re' }}</button></form>
                                    <form method="POST" action="{{ route('admin.services.delete', $s) }}" onsubmit="return confirm('Delete #{{ $s->id }}?')">@csrf<button class="ss-table-action bg-[var(--ss-danger-soft)] text-[var(--ss-danger-ink)]">Del</button></form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
    </x-ui.table-region>

    <x-ui.pagination :paginator="$services" />

    <div class="rounded-2xl bg-[var(--ss-surface-2)] p-4">
        <p class="text-xs font-bold">How to use provider filter + bulk save:</p>
        <ul class="mt-2 list-disc pl-4 text-[11px] text-[var(--ss-muted)]">
            <li><strong>Filter by provider:</strong> Select Afrisub (or any provider) from dropdown  click Filter  shows only services mapped to that provider (190 Afrisub plans)</li>
            <li><strong>Bulk select:</strong> Tick checkboxes  purple bulk bar appears at top</li>
            <li><strong>Bulk save:</strong> Set same Cost (vendor price) or Sell (your price) using Set/Add/Percent, same Description, mark Social with label/badge, set Active/Inactive, activate/deactivate for filtered provider  Apply bulk</li>
            <li>Example: Filter Afrisub  select 10 plans  set Description to <code>not for all sims</code>  Apply  all 10 updated at once</li>
            <li>Cost = vendor price (from PDF), Sell = your manual price - bulk keeps them separate</li>
        </ul>
    </div>
</div>
@endsection
