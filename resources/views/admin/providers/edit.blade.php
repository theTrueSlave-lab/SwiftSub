@extends('admin.layouts.admin')

@section('title', 'Edit '.$provider->name)

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <a href="{{ route('admin.providers.index') }}" class="text-xs font-bold text-[var(--color-body)] hover:text-brand-700 dark:hover:text-white">← All providers</a>

    <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-base font-extrabold text-slate-800 dark:text-white">{{ $provider->name }}</p>
                <p class="text-xs text-[var(--color-body)]">
                    <span class="ss-num">{{ $provider->slug }}</span> ·
                    <span class="rounded-full px-2 py-px text-[11px] font-extrabold uppercase {{ $provider->driver === 'alrahuz' ? 'bg-indigo-100 text-indigo-600' : 'bg-slate-100 text-slate-500 dark:bg-slate-800' }}">{{ $provider->driver }}</span> driver ·
                    {{ $provider->mappings ?? $provider->serviceCodes()->count() }} mappings
                </p>
            </div>
            <a href="{{ route('admin.providers.mappings', $provider) }}"
               class="rounded-xl bg-accent-500 px-4 py-2.5 text-xs font-bold text-white hover:bg-accent-600">
                {{ $provider->driver === 'alrahuz' ? 'Set numeric plan IDs →' : 'Edit plan codes →' }}
            </a>
        </div>

        <form method="POST" action="{{ route('admin.providers.update', $provider) }}" class="mt-5 grid gap-3 sm:grid-cols-2"
      x-data="{ driver: '{{ $provider->driver }}', isTokenVtu() { return ['alrahuz', 'maskawa'].includes(this.driver); } }">
            @csrf
            <div>
                <label class="text-[11px] font-bold uppercase text-[var(--color-body)]">Name</label>
                <input name="name" required value="{{ $provider->name }}"
                       class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-[var(--color-body)]">Driver (wire contract)</label>
                <select name="driver" x-model="driver" class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold outline-none dark:bg-slate-800">
                    @foreach (\App\Models\ApiProvider::DRIVERS as $value => $label)
                        <option value="{{ $value }}" {{ $provider->driver === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="text-[11px] font-bold uppercase text-[var(--color-body)]">Base URL</label>
                <input name="base_url" type="url" required value="{{ $provider->base_url }}"
                       class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-[var(--color-body)]">API key / token {{ $provider->api_key ? '(set ✓)' : '' }}</label>
                <input name="api_key" placeholder="{{ $provider->api_key ? 'unchanged' : 'API key' }}"
                       class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
            </div>
            <div x-show="!isTokenVtu()">
                <label class="text-[11px] font-bold uppercase text-[var(--color-body)]">Secret key {{ $provider->secret_key ? '(set ✓)' : '' }}</label>
                <input name="secret_key" placeholder="{{ $provider->secret_key ? 'unchanged' : 'secret key (generic driver)' }}"
                       class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
            </div>
            <div x-show="isTokenVtu()" x-cloak class="rounded-xl bg-slate-50 px-4 py-2.5 text-[11px] text-[var(--color-body)] dark:bg-slate-800/60">
                Token-VTU drivers (Alrahuz / Maskawa / OpenDataSub) use their own provider API token — no secret key needed.
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-[var(--color-body)]">Priority (higher wins routing)</label>
                <input name="priority" type="number" min="0" max="999" required value="{{ $provider->priority }}"
                       class="ss-num mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                <p class="mt-1 text-[11px] leading-tight text-emerald-600">Changing priority alone will NOT re-map deleted plans. Only newly ticked categories will auto-map.</p>
            </div>

            <!-- Token-VTU network IDs (Alrahuz / Maskawa) -->
            <div x-show="isTokenVtu()" class="sm:col-span-2 rounded-2xl bg-amber-50 p-4 dark:bg-amber-500/10" x-cloak>
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-amber-600">Vendor network IDs <span class="font-normal normal-case">(from the vendor's dashboard)</span></p>
                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach (\App\Models\ApiProvider::NETWORKS as $net)
                        <label class="block">
                            <span class="text-[11px] font-bold text-slate-500 dark:text-slate-300">{{ $net }}</span>
                            <input name="network_ids[{{ $net }}]" type="number" min="0"
                                   value="{{ $provider->networkIds()[$net] ?? '' }}" placeholder="network_id"
                                   class="ss-num mt-1 w-full rounded-xl border-0 bg-white px-3 py-2 text-xs outline-none dark:bg-slate-800">
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Maskawa ONLY: optional, UNCONFIRMED payment_medium -->
            <div x-show="driver === 'maskawa'" class="sm:col-span-2 rounded-2xl bg-amber-50 p-4 dark:bg-amber-500/10" x-cloak>
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-amber-600">payment_medium <span class="font-normal normal-case">— OPTIONAL &amp; UNCONFIRMED (Maskawa only)</span></p>
                <input name="payment_medium" value="{{ $provider->paymentMedium() ?? '' }}" placeholder="leave blank unless Maskawa confirms a value"
                       class="mt-2 w-full rounded-xl border-0 bg-white px-3 py-2 text-xs outline-none dark:bg-slate-800">
                <p class="mt-2 text-[11px] leading-relaxed text-amber-600">
                    ⚠️ Maskawa's data-purchase example body includes this field, but their note was cut off — it is unknown whether it is required, what values it accepts, or what happens if omitted.
                    Leave it <b>blank</b> (the key is then omitted from requests entirely) until Maskawa's full documentation or support confirms it. Data purchases may fail against Maskawa if it turns out to be required.
                </p>
            </div>

            <!-- Provider-Level Pricing Markup - NEW -->
            <div class="sm:col-span-2 rounded-2xl border-2 border-green-200 bg-green-50 p-4 dark:border-green-800 dark:bg-green-900/10">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-green-700">💰 Provider Pricing Markup — Set % for all services under {{ $provider->name }}</p>
                <p class="mt-1 text-[11px] text-green-600">Set a % increase, it will apply to all services mapped to this provider. E.g., 10% means sell = cost + 10%. Saved in provider meta.</p>
                <div class="mt-3 grid grid-cols-3 gap-2">
                    <label class="block">
                        <span class="text-[11px] font-bold text-slate-600">Markup %</span>
                        <input name="markup_percent" type="number" step="0.1" min="-100" max="1000" value="{{ $provider->markupPercent() ?? '' }}" placeholder="e.g. 15" class="mt-1 w-full rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold outline-none focus:ring-2 focus:ring-green-500 dark:bg-slate-800">
                    </label>
                    <label class="block">
                        <span class="text-[11px] font-bold text-slate-600">Base</span>
                        <select name="markup_base" class="mt-1 w-full rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                            <option value="vendor_cost" {{ $provider->markupBase() === 'vendor_cost' ? 'selected' : '' }}>Vendor Cost</option>
                            <option value="cost_price" {{ $provider->markupBase() === 'cost_price' ? 'selected' : '' }}>Cost Price</option>
                        </select>
                    </label>
                    <label class="block">
                        <span class="text-[11px] font-bold text-slate-600">Round</span>
                        <select name="markup_round" class="mt-1 w-full rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                            <option value="none" {{ $provider->markupRound() === 'none' ? 'selected' : '' }}>No rounding</option>
                            <option value="5" {{ $provider->markupRound() === '5' ? 'selected' : '' }}>Round to ₦5</option>
                            <option value="10" {{ $provider->markupRound() === '10' ? 'selected' : '' }}>Round to ₦10</option>
                        </select>
                    </label>
                </div>
                @if($provider->markupPercent() !== null)
                    <p class="mt-2 text-[11px] font-bold text-green-700">Current: {{ $provider->markupPercent() }}% on {{ $provider->markupBase() }} ({{ $provider->markupRound() === 'none' ? 'no rounding' : 'round to ₦'.$provider->markupRound() }})</p>
                @endif
                <div class="mt-3 grid grid-cols-2 gap-2 rounded-xl bg-white p-3 dark:bg-slate-800">
                    <label class="flex items-center gap-2 text-[11px] font-bold">
                        <input type="hidden" name="auto_update_cost" value="0">
                        <input type="checkbox" name="auto_update_cost" value="1" {{ $provider->autoUpdateCost() ? 'checked' : '' }} class="accent-green-600"> Auto-update cost from API response?
                    </label>
                    <label class="flex items-center gap-2 text-[11px] font-bold">
                        <input type="hidden" name="auto_apply_markup_on_cost_change" value="0">
                        <input type="checkbox" name="auto_apply_markup_on_cost_change" value="1" {{ $provider->autoApplyMarkupOnCostChange() ? 'checked' : '' }} class="accent-green-600"> Re-apply % markup when cost changes?
                    </label>
                </div>
                <p class="mt-2 text-[11px] text-slate-500">If enabled, when a user buys a plan and vendor API returns different actual cost (e.g., price list says ₦294 but API charges ₦300), system auto-updates vendor_cost and service cost_price. Logs to laravel.log.</p>
            </div>

            <div class="sm:col-span-2">
                <p class="mb-1 text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">(Re)map to categories</p>
                <div class="flex flex-wrap gap-3 text-xs font-semibold text-slate-600 dark:text-slate-300">
                    @foreach (['data' => '📶 Data', 'airtime' => '📱 Airtime', 'cable' => '📺 Cable', 'electricity' => '⚡ Electricity', 'education' => '🎓 Education'] as $c => $label)
                        @php($supported = in_array($c, $allowedCategories))
                        <label class="flex items-center gap-1.5 {{ $supported ? '' : 'cursor-not-allowed opacity-40' }}">
                            <input type="checkbox" name="categories[]" value="{{ $c }}"
                                   {{ in_array($c, $mappedCategories) ? 'checked' : '' }} {{ $supported ? '' : 'disabled' }} class="accent-[#1fa55a]"> {{ $label }}
                        </label>
                    @endforeach
                    <label class="flex items-center gap-1.5">
                        <input type="hidden" name="is_sandbox" value="0">
                        <input type="checkbox" name="is_sandbox" value="1" {{ $provider->is_sandbox ? 'checked' : '' }} class="accent-[#1fa55a]"> 🧪 Sandbox
                    </label>
                </div>
            </div>

            <div class="sm:col-span-2 flex gap-2">
                <button class="flex-1 rounded-xl bg-brand-800 py-3 text-sm font-bold text-white hover:bg-brand-900">Save provider</button>
            </div>
        </form>
    </div>

    <!-- Apply Pricing to All Services Under This Provider -->
    <div class="rounded-3xl border-2 border-brand-200 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
        <h3 class="text-sm font-extrabold text-slate-800 dark:text-white">Apply Pricing to All {{ $provider->serviceCodes()->count() }} Services Under {{ $provider->name }}</h3>
        <p class="mt-1 text-[11px] text-slate-500">Set a % increase and it will update selling price for ALL services mapped to this provider. Base is vendor_cost (from PDF) or cost_price. Rounding optional.</p>
        <form method="POST" action="{{ route('admin.providers.pricing', $provider) }}" class="mt-4 grid gap-3 sm:grid-cols-5">
            @csrf
            <div>
                <label class="text-[11px] font-bold uppercase text-green-700">% Markup</label>
                <input name="markup_percent" type="number" step="0.1" required value="{{ $provider->markupPercent() ?? 10 }}" class="mt-1 w-full rounded-xl bg-green-50 px-3 py-2.5 text-sm font-extrabold text-green-700 dark:bg-slate-800">
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-slate-500">Base Cost</label>
                <select name="markup_base" class="mt-1 w-full rounded-xl bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                    <option value="vendor_cost" {{ $provider->markupBase() === 'vendor_cost' ? 'selected' : '' }}>Vendor Cost (recommended)</option>
                    <option value="cost_price" {{ $provider->markupBase() === 'cost_price' ? 'selected' : '' }}>Service Cost Price</option>
                </select>
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-slate-500">Rounding</label>
                <select name="markup_round" class="mt-1 w-full rounded-xl bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                    <option value="none" {{ $provider->markupRound() === 'none' ? 'selected' : '' }}>No rounding</option>
                    <option value="5" {{ $provider->markupRound() === '5' ? 'selected' : '' }}>Round up to ₦5</option>
                    <option value="10" {{ $provider->markupRound() === '10' ? 'selected' : '' }}>Round up to ₦10</option>
                </select>
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-slate-500">Apply To</label>
                <select name="apply_to" class="mt-1 w-full rounded-xl bg-slate-100 px-3 py-2.5 text-xs font-bold dark:bg-slate-800">
                    <option value="all">All plans ({{ $provider->serviceCodes()->count() }})</option>
                    <option value="active_only">Active only</option>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" onclick="return confirm('Apply '+this.form.markup_percent.value+'% markup to ALL {{ $provider->serviceCodes()->count() }} services under {{ $provider->name }}? This will overwrite selling prices!')" class="w-full rounded-xl bg-green-600 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-green-700">Apply % to All</button>
            </div>
        </form>
        <form method="POST" action="{{ route('admin.providers.update', $provider) }}" class="mt-3 flex flex-wrap gap-2 rounded-xl bg-amber-50 p-3 dark:bg-amber-900/10">
            @csrf
            <input type="hidden" name="name" value="{{ $provider->name }}">
            <input type="hidden" name="base_url" value="{{ $provider->base_url }}">
            <input type="hidden" name="priority" value="{{ $provider->priority }}">
            <div class="flex items-center gap-2">
                <input type="hidden" name="auto_update_cost" value="0">
                <label class="flex items-center gap-1 text-[11px] font-bold"><input type="checkbox" name="auto_update_cost" value="1" {{ $provider->autoUpdateCost() ? 'checked' : '' }} class="accent-amber-600"> Auto-update cost from API?</label>
            </div>
            <div class="flex items-center gap-2">
                <input type="hidden" name="auto_apply_markup_on_cost_change" value="0">
                <label class="flex items-center gap-1 text-[11px] font-bold"><input type="checkbox" name="auto_apply_markup_on_cost_change" value="1" {{ $provider->autoApplyMarkupOnCostChange() ? 'checked' : '' }} class="accent-amber-600"> Auto re-apply markup on cost change?</label>
            </div>
            <button class="rounded-lg bg-amber-600 px-3 py-1.5 text-[11px] font-bold text-white">Save Auto-Update Settings</button>
            <span class="text-[11px] text-amber-700">If enabled, vendor cost auto-updates when API response differs from price list (e.g., ₦294 → ₦300)</span>
        </form>
        <p class="mt-2 text-[11px] text-[var(--color-body)]">Example: Cost ₦294 (500MB SME) + 10% = ₦323.40 sell. With rounding to ₦5 => ₦325. Saved % will be remembered for future imports.</p>
    </div>
</div>
@endsection
