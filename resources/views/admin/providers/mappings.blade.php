@extends('admin.layouts.admin')

@php($tokenVtu = $provider->isTokenVtuDriver())
@section('title', 'Plans  '.$provider->name)

@section('content')
<div class="space-y-4" x-data="{
    search: '',
    sortBy: 'data_id',
    categoryFilter: 'all',
    showAdd: false,
    addMode: 'existing',
    bulkSelected: [],
    toggleBulk(id) {
        if (this.bulkSelected.includes(id)) {
            this.bulkSelected = this.bulkSelected.filter(i => i !== id);
        } else {
            this.bulkSelected.push(id);
        }
    },
    isBulkSelected(id) {
        return this.bulkSelected.includes(id);
    },
    selectAllCategory(group) {
        const ids = group.map(c => c.id);
        const allSelected = ids.every(id => this.bulkSelected.includes(id));
        if (allSelected) {
            this.bulkSelected = this.bulkSelected.filter(id => !ids.includes(id));
        } else {
            ids.forEach(id => { if (!this.bulkSelected.includes(id)) this.bulkSelected.push(id); });
        }
    },
    matches(code) {
        if (this.categoryFilter !== 'all') {
            const cf = this.categoryFilter.toLowerCase();
            if (code.category.toLowerCase() !== cf && !code.category.toLowerCase().includes(cf)) return false;
        }
        if (!this.search) return true;
        const q = this.search.toLowerCase();
        return (code.service_name + ' ' + code.provider_plan_code + ' ' + (code.description||'') + ' ' + (code.social_label||'') + ' ' + code.network_or_provider + ' ' + code.selling_price + ' ' + code.category).toLowerCase().includes(q);
    },
    matchesGroup(cat) {
        if (this.categoryFilter === 'all') return true;
        return cat.toLowerCase() === this.categoryFilter.toLowerCase() || cat.toLowerCase().includes(this.categoryFilter.toLowerCase());
    }
}">
    <a href="{{ route('admin.providers.edit', $provider) }}" class="text-xs font-bold text-[var(--color-body)] hover:text-brand-700 dark:hover:text-white"> Edit provider</a>

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-slate-800 dark:text-white">{{ $provider->name }}  plans ({{ $codes->count() }} total)</h1>
            <p class="text-xs text-[var(--color-body)]">
                Pick multiple plans  bulk mark social / same description. Provider pre-selected as <span class="font-bold text-brand-700">{{ $provider->name }}</span>.
            </p>
        </div>
        <div class="flex gap-2">
            <span class="rounded-full bg-slate-100 px-3 py-1 text-[11px] font-bold text-slate-600 dark:bg-slate-800">{{ $provider->driver }} driver</span>
            <span class="rounded-full bg-accent-50 px-3 py-1 text-[11px] font-bold text-accent-600">Priority {{ $provider->priority }}</span>
            <button @click="showAdd = !showAdd" class="rounded-full bg-brand-800 px-4 py-1.5 text-[11px] font-extrabold text-white">+ Add Service</button>
        </div>
    </div>

    @if (session('admin.success'))
        <div class="rounded-2xl bg-accent-50 px-4 py-3 text-xs font-semibold text-accent-700 dark:bg-accent-500/10">{{ session('admin.success') }}</div>
    @endif
    @if (session('admin.error'))
        <div class="rounded-2xl bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-600 dark:bg-rose-500/10">{{ session('admin.error') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-2xl bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-500 dark:bg-rose-500/10">{{ $errors->first() }}</div>
    @endif

    <!-- Provider-Level Pricing Bar - NEW -->
    <div class="rounded-3xl border-2 border-green-200 bg-green-50 p-4 shadow-sm dark:border-green-800 dark:bg-green-900/10">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-extrabold text-green-800 dark:text-green-200">💰 Set Price for All {{ $provider->name }} Services — % Markup</h3>
                <p class="text-[11px] text-green-600">Set any % and it applies to ALL {{ $codes->count() }} services under this provider. Sell = Cost + %.</p>
                @if($provider->markupPercent() !== null)
                    <p class="mt-1 text-[11px] font-bold text-green-700">Saved: {{ $provider->markupPercent() }}% on {{ $provider->markupBase() }} ({{ $provider->markupRound() }})</p>
                @endif
            </div>
            <span class="rounded-full bg-white px-3 py-1 text-[11px] font-bold text-green-700 dark:bg-slate-800 dark:text-green-400">{{ $codes->count() }} plans</span>
        </div>
        <form method="POST" action="{{ route('admin.providers.pricing', $provider) }}" class="mt-3 grid gap-3 sm:grid-cols-5">
            @csrf
            <div>
                <label class="text-[11px] font-bold uppercase text-green-700">% Increase</label>
                <input name="markup_percent" type="number" step="0.1" required value="{{ $provider->markupPercent() ?? 10 }}" class="mt-1 w-full rounded-xl border-0 bg-white px-3 py-2.5 text-sm font-extrabold text-green-700 dark:bg-slate-900" placeholder="10">
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-slate-500">Base</label>
                <select name="markup_base" class="mt-1 w-full rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold dark:bg-slate-900">
                    <option value="vendor_cost" {{ $provider->markupBase() === 'vendor_cost' ? 'selected' : '' }}>Vendor Cost</option>
                    <option value="cost_price" {{ $provider->markupBase() === 'cost_price' ? 'selected' : '' }}>Cost Price</option>
                </select>
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-slate-500">Round</label>
                <select name="markup_round" class="mt-1 w-full rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold dark:bg-slate-900">
                    <option value="none" {{ $provider->markupRound() === 'none' ? 'selected' : '' }}>No rounding</option>
                    <option value="5" {{ $provider->markupRound() === '5' ? 'selected' : '' }}>To ₦5</option>
                    <option value="10" {{ $provider->markupRound() === '10' ? 'selected' : '' }}>To ₦10</option>
                </select>
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-slate-500">Apply To</label>
                <select name="apply_to" class="mt-1 w-full rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold dark:bg-slate-900">
                    <option value="all">All {{ $codes->count() }}</option>
                    <option value="active_only">Active only</option>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" onclick="return confirm('Apply '+this.form.markup_percent.value+'% to ALL {{ $codes->count() }} {{ $provider->name }} plans?')" class="w-full rounded-xl bg-green-600 px-4 py-3 text-xs font-extrabold text-white hover:bg-green-700">Apply % to All {{ $provider->name }}</button>
            </div>
        </form>
        <p class="mt-2 text-[11px] text-slate-500">Example: 500MB SME Cost ₦294 + 15% = ₦338.10 → rounded to ₦340 sell. Updates selling_price for all services under {{ $provider->name }}. Future cost updates keep this % in meta.</p>
    </div>

    <!-- Bulk Action Bar - appears when any selected -->
    <div x-show="bulkSelected.length > 0" x-transition class="sticky top-2 z-20 rounded-3xl border-2 border-purple-300 bg-purple-50 p-4 shadow-lg dark:border-purple-700 dark:bg-purple-900/20">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm font-extrabold text-purple-800 dark:text-purple-200"><span x-text="bulkSelected.length"></span> plan(s) selected - bulk edit social & description</p>
            <button @click="bulkSelected=[]" class="text-[11px] font-bold text-purple-400">Clear</button>
        </div>
        <form method="POST" action="{{ route('admin.providers.mappings.bulk', $provider) }}" class="mt-3 grid gap-3 md:grid-cols-6">
            @csrf
            <template x-for="id in bulkSelected" :key="id">
                <input type="hidden" name="bulk_ids[]" :value="id">
            </template>
            <div class="md:col-span-2">
                <label class="text-[11px] font-bold uppercase text-slate-600">Same Description for all selected</label>
                <input name="bulk_description" placeholder="e.g. not for all sims, TikTok only" class="mt-1 w-full rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold dark:bg-slate-900">
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-purple-700">Social Action</label>
                <select name="bulk_social_action" class="mt-1 w-full rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold dark:bg-slate-900">
                    <option value="keep">Keep as is</option>
                    <option value="mark_social">Mark as Social</option>
                    <option value="unmark_social">Unmark Social</option>
                </select>
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-purple-600">Social Label (bulk)</label>
                <input name="bulk_social_label" placeholder="TikTok, Instagram..." class="mt-1 w-full rounded-xl border-0 bg-purple-50 px-3 py-2.5 text-xs font-bold dark:bg-slate-900">
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-purple-600">Badge (bulk)</label>
                <input name="bulk_social_badge" placeholder="TIKTOK" class="mt-1 w-full rounded-xl border-0 bg-purple-50 px-3 py-2.5 text-xs font-bold dark:bg-slate-900">
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-amber-700">Pause Action</label>
                <select name="bulk_pause_action" class="mt-1 w-full rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold dark:bg-slate-900">
                    <option value="keep">Keep</option>
                    <option value="pause">Pause all</option>
                    <option value="unpause">Unpause all</option>
                </select>
            </div>
            <div class="md:col-span-6 flex gap-2">
                <button class="flex-1 rounded-xl bg-purple-600 px-4 py-3 text-sm font-extrabold text-white">Apply bulk to <span x-text="bulkSelected.length"></span> plans</button>
                <span class="text-[11px] text-purple-400 self-center">Same description & social will reflect on all selected</span>
            </div>
        </form>
        <form method="POST" action="{{ route('admin.providers.mappings.bulk-delete', $provider) }}" class="mt-3 flex gap-2" onsubmit="return confirm('Delete ' + bulkSelected.length + ' selected mappings from {{ $provider->name }}? This cannot be undone!')">
            @csrf
            <template x-for="id in bulkSelected" :key="'del-'+id"><input type="hidden" name="bulk_ids[]" :value="id"></template>
            <button type="submit" class="w-full rounded-xl bg-rose-600 px-4 py-3 text-sm font-extrabold text-white hover:bg-rose-700">🗑 Delete <span x-text="bulkSelected.length"></span> selected from {{ $provider->name }}</button>
        </form>
    </div>

    <!-- Add Service - 2 modes -->
    <div x-show="showAdd" x-transition class="rounded-3xl border-2 border-brand-200 bg-white p-5 shadow-card dark:border-slate-700 dark:bg-slate-900">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-800 dark:text-white">Add Service to {{ $provider->name }}</h3>
            <div class="flex rounded-xl bg-slate-100 p-1 dark:bg-slate-800">
                <button @click="addMode='existing'" :class="addMode==='existing' ? 'bg-white dark:bg-slate-900 shadow text-slate-800 dark:text-white' : 'text-[var(--color-body)]'" class="rounded-lg px-3 py-1.5 text-[11px] font-bold">Existing Service</button>
                <button @click="addMode='new'" :class="addMode==='new' ? 'bg-white dark:bg-slate-900 shadow text-slate-800 dark:text-white' : 'text-[var(--color-body)]'" class="rounded-lg px-3 py-1.5 text-[11px] font-bold">+ Create New</button>
            </div>
        </div>

        <div x-show="addMode==='existing'" class="mt-4">
            <form method="POST" action="{{ route('admin.providers.mappings.add', $provider) }}" class="grid gap-3 md:grid-cols-5">
                @csrf
                <div class="md:col-span-2">
                    <label class="text-[11px] font-bold uppercase text-[var(--color-body)]">Service ({{ $availableServices->count() }} available)</label>
                    <select name="service_id" required class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                        <option value="">-- Select --</option>
                        @foreach($availableServices->groupBy('category') as $cat => $list)
                            <optgroup label="{{ strtoupper($cat) }} ({{ $list->count() }})">
                                @foreach($list as $svc)
                                    <option value="{{ $svc->id }}">{{ $svc->network_or_provider }} - {{ $svc->name }} - {{ number_format($svc->selling_price,2) }} @if($svc->is_social) [SOCIAL {{ $svc->social_label }}] @endif</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[11px] font-bold uppercase text-[var(--color-body)]">Vendor Plan Code *</label>
                    <input name="provider_plan_code" required placeholder="{{ $tokenVtu ? 'e.g. 14' : 'e.g. mtn_1gb' }}" class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                </div>
                <div>
                    <label class="text-[11px] font-bold uppercase text-amber-600">Vendor Cost</label>
                    <input name="vendor_cost" type="number" step="0.01" min="0" placeholder="e.g. 240" class="mt-1 w-full rounded-xl border-0 bg-amber-50 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                </div>
                <div class="flex items-end gap-2">
                    <label class="flex items-center gap-2 text-[11px] font-bold"><input type="checkbox" name="is_active" value="1" checked> Active</label>
                    <button class="flex-1 rounded-xl bg-brand-800 px-4 py-2.5 text-xs font-extrabold text-white">Add</button>
                </div>
            </form>
        </div>

        <div x-show="addMode==='new'" class="mt-4">
            <form method="POST" action="{{ route('admin.providers.mappings.add', $provider) }}" class="space-y-3">
                @csrf
                <input type="hidden" name="create_new_service" value="1">
                <input type="hidden" name="service_id" value="new">
                <div class="grid gap-3 md:grid-cols-4">
                    <div>
                        <label class="text-[11px] font-bold uppercase text-[var(--color-body)]">Category *</label>
                        <select name="category" required class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                            <option value="data">DATA</option>
                            <option value="airtime">AIRTIME</option>
                            <option value="cable">CABLE</option>
                            <option value="electricity">ELECTRICITY</option>
                            <option value="education">EDUCATION</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[11px] font-bold uppercase text-[var(--color-body)]">Network / Provider *</label>
                        <input name="network_or_provider" required placeholder="MTN, DSTV..." class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold uppercase text-[var(--color-body)]">Type</label>
                        <input name="type_or_subcategory" placeholder="SME, GIFTING, VTU..." class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold uppercase text-[var(--color-body)]">Face Value</label>
                        <input name="face_value" type="number" step="0.01" placeholder="1, 2..." class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                    </div>
                </div>
                <div class="grid gap-3 md:grid-cols-3">
                    <div class="md:col-span-2">
                        <label class="text-[11px] font-bold uppercase text-[var(--color-body)]">Service Name *</label>
                        <input name="name" required placeholder="e.g. 1GB MTN SME - 30 days" class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold uppercase text-[var(--color-body)]">Description</label>
                        <input name="description" placeholder="e.g. not for all sims" class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                    </div>
                </div>
                <div class="grid gap-3 md:grid-cols-6 rounded-2xl bg-brand-50/50 p-3 dark:bg-slate-800/50">
                    <div>
                        <label class="text-[11px] font-bold uppercase text-amber-700">Cost Price *</label>
                        <input name="cost_price" required type="number" step="0.01" min="0" placeholder="240" class="mt-1 w-full rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold uppercase text-green-700">Selling Price *</label>
                        <input name="selling_price" required type="number" step="0.01" min="0" placeholder="270" class="mt-1 w-full rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold uppercase text-slate-800">Vendor Plan Code * for {{ $provider->name }}</label>
                        <input name="provider_plan_code" required placeholder="{{ $tokenVtu ? '14' : 'mtn_1gb' }}" class="mt-1 w-full rounded-xl border-2 border-brand-300 bg-white px-3 py-2.5 text-xs font-extrabold dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold uppercase text-purple-600">Social Label</label>
                        <input name="social_label" placeholder="TikTok..." class="mt-1 w-full rounded-xl border-0 bg-purple-50 px-3 py-2.5 text-xs font-bold dark:bg-slate-900">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold uppercase text-purple-600">Badge</label>
                        <input name="social_badge" placeholder="TIKTOK" class="mt-1 w-full rounded-xl border-0 bg-purple-50 px-3 py-2.5 text-xs font-bold dark:bg-slate-900">
                    </div>
                    <div class="flex items-end gap-2">
                        <label class="flex items-center gap-1 text-[11px] font-bold"><input type="checkbox" name="is_social" value="1"> Social?</label>
                        <button class="flex-1 rounded-xl bg-brand-800 px-3 py-2.5 text-xs font-extrabold text-white">Create & Map</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Search & Filter -->
    <div class="rounded-2xl border border-slate-200/70 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-wrap gap-3">
            <div class="flex-1 min-w-[160px]">
                <label class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">Search Data ID / Name / Description</label>
                <input x-model="search" type="text" placeholder="e.g. 14, 1GB, not for all sims, TikTok..." class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-4 py-2.5 text-sm font-bold outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800" />
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">Filter Category</label>
                <select x-model="categoryFilter" class="mt-1 rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                    <option value="all">All ({{ $codes->groupBy('category')->count() }})</option>
                    @foreach($codes->groupBy('category')->sortKeys() as $cat => $g)
                        <option value="{{ $cat }}">{{ strtoupper($cat) }} ({{ $g->count() }})</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button @click="search=''; categoryFilter='all'" class="rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-600 dark:bg-slate-800">Clear</button>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.providers.mappings.update', $provider) }}" x-data="{ 
        getSorted(group) {
            let arr = [...group];
            if (this.sortBy === 'data_id') {
                arr.sort((a,b) => {
                    const an = parseInt(a.provider_plan_code)||0, bn = parseInt(b.provider_plan_code)||0;
                    if (an!==bn) return an-bn;
                    return (a.provider_plan_code||'').localeCompare(b.provider_plan_code||'');
                });
            } else if (this.sortBy === 'network') {
                arr.sort((a,b) => {
                    if (a.network_or_provider!==b.network_or_provider) return a.network_or_provider.localeCompare(b.network_or_provider);
                    return (parseFloat(a.face_value)||0) - (parseFloat(b.face_value)||0);
                });
            } else if (this.sortBy === 'name') {
                arr.sort((a,b) => a.service_name.localeCompare(b.service_name));
            } else if (this.sortBy === 'sell_asc') {
                arr.sort((a,b) => parseFloat(a.selling_price)-parseFloat(b.selling_price));
            } else if (this.sortBy === 'sell_desc') {
                arr.sort((a,b) => parseFloat(b.selling_price)-parseFloat(a.selling_price));
            }
            return arr;
        }
    }">
        @csrf
        @foreach ($codes->groupBy('category') as $category => $group)
            <div x-show="matchesGroup('{{ $category }}')" class="mt-4 overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900" 
                 x-data="{ 
                    localGroup: {{ Js::from($group->map(fn($c)=>[
                        'id'=>$c->id,
                        'service_name'=>$c->service_name,
                        'category'=>$c->category,
                        'network_or_provider'=>$c->network_or_provider,
                        'provider_plan_code'=>$c->provider_plan_code,
                        'face_value'=>$c->face_value,
                        'selling_price'=>$c->selling_price,
                        'vendor_cost'=>$c->vendor_cost,
                        'is_active'=>$c->is_active,
                        'description'=>$c->description,
                        'is_social'=>$c->is_social,
                        'social_label'=>$c->social_label,
                        'social_badge'=>$c->social_badge,
                    ])->values()) }},
                    get sorted() { return this.getSorted(this.localGroup); }
                 }">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30">
                    <div class="flex items-center gap-3">
                        <label class="flex items-center gap-1 text-[11px] font-bold"><input type="checkbox" @click="selectAllCategory(localGroup)" :checked="localGroup.every(c => bulkSelected.includes(c.id))" class="accent-purple-600"> Select All {{ $category }}</label>
                        <p class="text-sm font-extrabold capitalize text-slate-800 dark:text-white">{{ $category }} ({{ $group->count() }})</p>
                    </div>
                    <p class="text-[11px] font-semibold text-[var(--color-body)]">Bulk: tick boxes  top bulk bar -  = delete</p>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-for="code in sorted" :key="code.id">
                        <div x-show="matches(code)" class="flex flex-col gap-2 px-5 py-3" :class="code.is_active ? '' : 'opacity-50 bg-amber-50/30'">
                            <div class="flex flex-wrap items-center gap-2">
                                <input type="checkbox" :checked="isBulkSelected(code.id)" @click="toggleBulk(code.id)" class="h-4 w-4 rounded accent-purple-600" :title="'Select for bulk - ID '+code.id">
                                <div class="min-w-0 flex-1">
                                    <p class="flex items-center gap-2 truncate text-xs font-bold text-slate-700 dark:text-slate-200">
                                        <span class="inline-flex min-w-[36px] justify-center rounded-lg bg-slate-900 px-2 py-0.5 text-[11px] font-extrabold text-white dark:bg-white dark:text-slate-900" x-text="code.provider_plan_code || '-'"></span>
                                        <span x-text="code.service_name"></span>
                                        <span x-show="code.is_social" class="rounded-full bg-purple-100 px-2 py-0.5 text-[11px] font-extrabold text-purple-600" x-text="code.social_badge || 'SOCIAL'"></span>
                                        <span x-show="!code.is_active" class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-extrabold text-amber-600">PAUSED</span>
                                        <span x-show="isBulkSelected(code.id)" class="rounded-full bg-purple-600 px-2 py-0.5 text-[11px] font-bold text-white">SELECTED</span>
                                    </p>
                                    <p class="text-[11px] text-[var(--color-body)]" x-text="`${code.network_or_provider} - ${code.category} - ${code.face_value ? code.face_value + 'GB' : ''} - ${code.description || ''}`"></p>
                                </div>
                                <input :name="`codes[${code.id}]`" :value="code.provider_plan_code" placeholder="Data ID" class="ss-num w-[68px] rounded-xl border-0 bg-slate-100 px-2 py-2 text-center text-xs font-bold dark:bg-slate-800">
                                <label class="flex items-center gap-1 text-[11px] font-bold text-amber-600">Cost<input :name="`costs[${code.id}]`" :value="code.vendor_cost ? Number(code.vendor_cost).toFixed(2) : ''" class="ml-1 w-[68px] rounded-xl border-0 bg-amber-50 px-2 py-2 text-center text-xs font-bold dark:bg-slate-800"></label>
                                <label class="flex items-center gap-1 text-[11px] font-bold text-green-600">Sell<input :name="`sells[${code.id}]`" :value="Number(code.selling_price).toFixed(2)" class="ml-1 w-[72px] rounded-xl border-0 bg-green-50 px-2 py-2 text-center text-xs font-extrabold dark:bg-green-900/20"></label>
                                <label class="flex items-center gap-1 text-[11px] font-bold text-[var(--color-body)]"><input type="checkbox" name="paused[]" :value="code.id" :checked="!code.is_active" class="accent-amber-500">Pause</label>
                                <form :action="`/admin/providers/{{ $provider->id }}/mappings/${code.id}`" method="POST" onsubmit="return confirm('Delete this mapping?')">
                                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="rounded-lg bg-rose-50 px-2 py-1.5 text-[11px] font-extrabold text-rose-600 hover:bg-rose-100 dark:bg-rose-500/10"></button>
                                </form>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 p-2 dark:bg-slate-800/50">
                                <label class="flex-1 min-w-[160px] text-[11px] font-bold text-slate-500">Description
                                    <input :name="`descriptions[${code.id}]`" :value="code.description || ''" placeholder="e.g. not for all sims, TikTok only" class="mt-1 w-full rounded-lg border-0 bg-white px-2 py-1.5 text-[11px] font-bold dark:bg-slate-900">
                                </label>
                                <label class="flex items-center gap-1 text-[11px] font-bold text-purple-600"><input type="checkbox" :name="`is_social[${code.id}]`" :value="code.id" :checked="code.is_social" class="accent-purple-600"> Social?</label>
                                <label class="text-[11px] font-bold text-purple-600">Label
                                    <input :name="`social_labels[${code.id}]`" :value="code.social_label || ''" placeholder="TikTok" class="mt-1 w-[90px] rounded-lg border-0 bg-purple-50 px-2 py-1.5 text-[11px] font-bold dark:bg-slate-900">
                                </label>
                                <label class="text-[11px] font-bold text-purple-600">Badge
                                    <input :name="`social_badges[${code.id}]`" :value="code.social_badge || ''" placeholder="TIKTOK" class="mt-1 w-[70px] rounded-lg border-0 bg-purple-50 px-2 py-1.5 text-[11px] font-bold dark:bg-slate-900">
                                </label>
                            </div>
                        </div>
                    </template>
                    <div x-show="sorted.filter(c=>matches(c)).length===0" class="px-5 py-6 text-center text-xs text-[var(--color-body)]">No match</div>
                </div>
            </div>
        @endforeach

        <div class="sticky bottom-4 mt-6 flex gap-3">
            <button class="flex-1 rounded-xl bg-accent-500 py-3.5 text-sm font-bold text-white shadow-lg"> Save all changes (plan ID, cost, sell, description, social)</button>
            <a href="{{ route('admin.providers.index') }}" class="rounded-xl bg-slate-100 px-6 py-3.5 text-sm font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Back</a>
        </div>
    </form>
</div>
@endsection
