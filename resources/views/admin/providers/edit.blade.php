@extends('admin.layouts.admin')

@section('title', 'Edit '.$provider->name)

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <a href="{{ route('admin.providers.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-[var(--ss-body)] hover:text-[var(--ss-primary-ink)]">← All providers</a>

    <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-base font-extrabold text-[var(--ss-ink)]">{{ $provider->name }}</p>
                <p class="text-xs text-[var(--ss-body)]">
                    <span class="ss-num">{{ $provider->slug }}</span> ·
                    <span class="rounded-full px-2 py-px text-[11px] font-extrabold uppercase {{ $provider->driver === 'alrahuz' ? 'bg-[var(--ss-trust-soft)] text-[var(--ss-trust-ink)]' : 'bg-[var(--ss-surface-2)] text-[var(--ss-muted)]' }}">{{ $provider->driver }}</span> driver ·
                    {{ $provider->mappings ?? $provider->serviceCodes()->count() }} mappings
                </p>
            </div>
            <a href="{{ route('admin.providers.mappings', $provider) }}"
               class="min-h-11 rounded-xl bg-[var(--ss-primary)] px-4 py-2.5 text-xs font-bold text-[var(--ss-on-primary)] hover:bg-[var(--ss-primary-hover)]">
                {{ $provider->driver === 'alrahuz' ? 'Set numeric plan IDs →' : 'Edit plan codes →' }}
            </a>
        </div>

        <form method="POST" action="{{ route('admin.providers.update', $provider) }}" class="mt-5 grid gap-3 sm:grid-cols-2"
      x-data="{ driver: '{{ $provider->driver }}', isTokenVtu() { return ['alrahuz', 'maskawa'].includes(this.driver); } }">
            @csrf
            <div>
                <label class="text-[11px] font-bold uppercase text-[var(--ss-body)]">Name</label>
                <input name="name" required value="{{ $provider->name }}"
                       class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-[var(--ss-body)]">Driver (wire contract)</label>
                <select name="driver" x-model="driver" class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold outline-none">
                    @foreach (\App\Models\ApiProvider::DRIVERS as $value => $label)
                        <option value="{{ $value }}" {{ $provider->driver === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="text-[11px] font-bold uppercase text-[var(--ss-body)]">Base URL</label>
                <input name="base_url" type="url" required value="{{ $provider->base_url }}"
                       class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-[var(--ss-body)]">API key / token {{ $provider->api_key ? '(set ✓)' : '' }}</label>
                <input name="api_key" placeholder="{{ $provider->api_key ? 'unchanged' : 'API key' }}"
                       class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
            </div>
            <div x-show="!isTokenVtu()">
                <label class="text-[11px] font-bold uppercase text-[var(--ss-body)]">Secret key {{ $provider->secret_key ? '(set ✓)' : '' }}</label>
                <input name="secret_key" placeholder="{{ $provider->secret_key ? 'unchanged' : 'secret key (generic driver)' }}"
                       class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
            </div>
            <div x-show="isTokenVtu()" x-cloak class="rounded-xl bg-[var(--ss-surface-2)] px-4 py-2.5 text-[11px] text-[var(--ss-body)]">
                Token-VTU drivers (Alrahuz / Maskawa / OpenDataSub) use their own provider API token — no secret key needed.
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-[var(--ss-body)]">Priority (higher wins routing)</label>
                <input name="priority" type="number" min="0" max="999" required value="{{ $provider->priority }}"
                       class="ss-num mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
                <p class="mt-1 text-[11px] leading-tight text-[var(--ss-primary-ink)]">Changing priority alone will NOT re-map deleted plans. Only newly ticked categories will auto-map.</p>
            </div>

            <!-- Token-VTU network IDs (Alrahuz / Maskawa) -->
            <div x-show="isTokenVtu()" class="sm:col-span-2 rounded-2xl bg-[var(--ss-warning-soft)] p-4" x-cloak>
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[var(--ss-warning-ink)]">Vendor network IDs <span class="font-normal normal-case">(from the vendor's dashboard)</span></p>
                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach (\App\Models\ApiProvider::NETWORKS as $net)
                        <label class="block">
                            <span class="text-[11px] font-bold text-[var(--ss-muted)]">{{ $net }}</span>
                            <input name="network_ids[{{ $net }}]" type="number" min="0"
                                   value="{{ $provider->networkIds()[$net] ?? '' }}" placeholder="network_id"
                                   class="ss-num mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface)] px-3 py-2 text-xs outline-none">
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Maskawa ONLY: optional, UNCONFIRMED payment_medium -->
            <div x-show="driver === 'maskawa'" class="sm:col-span-2 rounded-2xl bg-[var(--ss-warning-soft)] p-4" x-cloak>
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[var(--ss-warning-ink)]">payment_medium <span class="font-normal normal-case">— OPTIONAL &amp; UNCONFIRMED (Maskawa only)</span></p>
                <input name="payment_medium" value="{{ $provider->paymentMedium() ?? '' }}" placeholder="leave blank unless Maskawa confirms a value"
                       class="mt-2 w-full rounded-xl border-0 bg-[var(--ss-surface)] px-3 py-2 text-xs outline-none">
                <p class="mt-2 text-[11px] leading-relaxed text-[var(--ss-warning-ink)]">
                    ⚠️ Maskawa's data-purchase example body includes this field, but their note was cut off — it is unknown whether it is required, what values it accepts, or what happens if omitted.
                    Leave it <b>blank</b> (the key is then omitted from requests entirely) until Maskawa's full documentation or support confirms it. Data purchases may fail against Maskawa if it turns out to be required.
                </p>
            </div>

            <!-- Provider-Level Pricing Markup - NEW -->
            <div class="sm:col-span-2 rounded-2xl border-2 border-[var(--ss-primary)] bg-[var(--ss-primary-soft)] p-4">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[var(--ss-primary-ink)]">💰 Provider Pricing Markup — Set % for all services under {{ $provider->name }}</p>
                <p class="mt-1 text-[11px] text-[var(--ss-primary-ink)]">Set a % increase, it will apply to all services mapped to this provider. E.g., 10% means sell = cost + 10%. Saved in provider meta.</p>
                <div class="mt-3 grid grid-cols-3 gap-2">
                    <label class="block">
                        <span class="text-[11px] font-bold text-[var(--ss-body)]">Markup %</span>
                        <input name="markup_percent" type="number" step="0.1" min="-100" max="1000" value="{{ $provider->markupPercent() ?? '' }}" placeholder="e.g. 15" class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
                    </label>
                    <label class="block">
                        <span class="text-[11px] font-bold text-[var(--ss-body)]">Base</span>
                        <select name="markup_base" class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface)] px-3 py-2.5 text-xs font-bold">
                            <option value="vendor_cost" {{ $provider->markupBase() === 'vendor_cost' ? 'selected' : '' }}>Vendor Cost</option>
                            <option value="cost_price" {{ $provider->markupBase() === 'cost_price' ? 'selected' : '' }}>Cost Price</option>
                        </select>
                    </label>
                    <label class="block">
                        <span class="text-[11px] font-bold text-[var(--ss-body)]">Round</span>
                        <select name="markup_round" class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface)] px-3 py-2.5 text-xs font-bold">
                            <option value="none" {{ $provider->markupRound() === 'none' ? 'selected' : '' }}>No rounding</option>
                            <option value="5" {{ $provider->markupRound() === '5' ? 'selected' : '' }}>Round to ₦5</option>
                            <option value="10" {{ $provider->markupRound() === '10' ? 'selected' : '' }}>Round to ₦10</option>
                        </select>
                    </label>
                </div>
                @if($provider->markupPercent() !== null)
                    <p class="mt-2 text-[11px] font-bold text-[var(--ss-primary-ink)]">Current: {{ $provider->markupPercent() }}% on {{ $provider->markupBase() }} ({{ $provider->markupRound() === 'none' ? 'no rounding' : 'round to ₦'.$provider->markupRound() }})</p>
                @endif
                <div class="mt-3 grid grid-cols-2 gap-2 rounded-xl bg-[var(--ss-surface)] p-3">
                    <label class="flex min-h-11 items-center gap-2 text-[11px] font-bold">
                        <input type="hidden" name="auto_update_cost" value="0">
                        <input type="checkbox" name="auto_update_cost" value="1" {{ $provider->autoUpdateCost() ? 'checked' : '' }} class="accent-[var(--ss-primary)]"> Auto-update cost from API response?
                    </label>
                    <label class="flex min-h-11 items-center gap-2 text-[11px] font-bold">
                        <input type="hidden" name="auto_apply_markup_on_cost_change" value="0">
                        <input type="checkbox" name="auto_apply_markup_on_cost_change" value="1" {{ $provider->autoApplyMarkupOnCostChange() ? 'checked' : '' }} class="accent-[var(--ss-primary)]"> Re-apply % markup when cost changes?
                    </label>
                </div>
                <p class="mt-2 text-[11px] text-[var(--ss-body)]">If enabled, when a user buys a plan and vendor API returns different actual cost (e.g., price list says ₦294 but API charges ₦300), system auto-updates vendor_cost and service cost_price. Logs to laravel.log.</p>
            </div>

            <div class="sm:col-span-2">
                <p class="mb-1 text-[11px] font-bold uppercase tracking-wider text-[var(--ss-body)]">(Re)map to categories</p>
                <div class="flex flex-wrap gap-3 text-xs font-semibold text-[var(--ss-body)]">
                    @foreach (['data' => '📶 Data', 'airtime' => '📱 Airtime', 'cable' => '📺 Cable', 'electricity' => '⚡ Electricity', 'education' => '🎓 Education'] as $c => $label)
                        @php($supported = in_array($c, $allowedCategories))
                        <label class="flex min-h-11 items-center gap-1.5 {{ $supported ? '' : 'cursor-not-allowed opacity-40' }}">
                            <input type="checkbox" name="categories[]" value="{{ $c }}"
                                   {{ in_array($c, $mappedCategories) ? 'checked' : '' }} {{ $supported ? '' : 'disabled' }} class="accent-[var(--ss-primary)]"> {{ $label }}
                        </label>
                    @endforeach
                    <label class="flex min-h-11 items-center gap-1.5">
                        <input type="hidden" name="is_sandbox" value="0">
                        <input type="checkbox" name="is_sandbox" value="1" {{ $provider->is_sandbox ? 'checked' : '' }} class="accent-[var(--ss-primary)]"> 🧪 Sandbox
                    </label>
                </div>
            </div>

            <div class="sm:col-span-2 flex gap-2">
                <button class="min-h-11 flex-1 rounded-xl bg-[var(--ss-brand)] py-3 text-sm font-bold text-[var(--ss-on-brand)] hover:bg-[var(--ss-brand-hover)]">Save provider</button>
            </div>
        </form>
    </div>

    <!-- Apply Pricing to All Services Under This Provider -->
    <div class="rounded-3xl border-2 border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
        <h3 class="text-sm font-extrabold text-[var(--ss-ink)]">Apply Pricing to All {{ $provider->serviceCodes()->count() }} Services Under {{ $provider->name }}</h3>
        <p class="mt-1 text-[11px] text-[var(--ss-muted)]">Set a % increase and it will update selling price for ALL services mapped to this provider. Base is vendor_cost (from PDF) or cost_price. Rounding optional.</p>
        <form method="POST" action="{{ route('admin.providers.pricing', $provider) }}" class="mt-4 grid gap-3 sm:grid-cols-5">
            @csrf
            <div>
                <label class="text-[11px] font-bold uppercase text-[var(--ss-primary-ink)]">% Markup</label>
                <input name="markup_percent" type="number" step="0.1" required value="{{ $provider->markupPercent() ?? 10 }}" class="mt-1 w-full rounded-xl bg-[var(--ss-primary-soft)] px-3 py-2.5 text-sm font-extrabold text-[var(--ss-primary-ink)]">
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-[var(--ss-muted)]">Base Cost</label>
                <select name="markup_base" class="mt-1 w-full rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
                    <option value="vendor_cost" {{ $provider->markupBase() === 'vendor_cost' ? 'selected' : '' }}>Vendor Cost (recommended)</option>
                    <option value="cost_price" {{ $provider->markupBase() === 'cost_price' ? 'selected' : '' }}>Service Cost Price</option>
                </select>
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-[var(--ss-muted)]">Rounding</label>
                <select name="markup_round" class="mt-1 w-full rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
                    <option value="none" {{ $provider->markupRound() === 'none' ? 'selected' : '' }}>No rounding</option>
                    <option value="5" {{ $provider->markupRound() === '5' ? 'selected' : '' }}>Round up to ₦5</option>
                    <option value="10" {{ $provider->markupRound() === '10' ? 'selected' : '' }}>Round up to ₦10</option>
                </select>
            </div>
            <div>
                <label class="text-[11px] font-bold uppercase text-[var(--ss-muted)]">Apply To</label>
                <select name="apply_to" class="mt-1 w-full rounded-xl bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold">
                    <option value="all">All plans ({{ $provider->serviceCodes()->count() }})</option>
                    <option value="active_only">Active only</option>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" onclick="return confirm('Apply '+this.form.markup_percent.value+'% markup to ALL {{ $provider->serviceCodes()->count() }} services under {{ $provider->name }}? This will overwrite selling prices!')" class="min-h-11 w-full rounded-xl bg-[var(--ss-primary)] px-4 py-2.5 text-xs font-extrabold text-[var(--ss-on-primary)] hover:bg-[var(--ss-primary-hover)]">Apply % to All</button>
            </div>
        </form>
        <form method="POST" action="{{ route('admin.providers.update', $provider) }}" class="mt-3 flex flex-wrap gap-2 rounded-xl bg-[var(--ss-warning-soft)] p-3">
            @csrf
            <input type="hidden" name="name" value="{{ $provider->name }}">
            <input type="hidden" name="base_url" value="{{ $provider->base_url }}">
            <input type="hidden" name="priority" value="{{ $provider->priority }}">
            <div class="flex items-center gap-2">
                <input type="hidden" name="auto_update_cost" value="0">
                <label class="flex min-h-11 items-center gap-1 text-[11px] font-bold"><input type="checkbox" name="auto_update_cost" value="1" {{ $provider->autoUpdateCost() ? 'checked' : '' }} class="accent-[var(--ss-warning-fill)]"> Auto-update cost from API?</label>
            </div>
            <div class="flex items-center gap-2">
                <input type="hidden" name="auto_apply_markup_on_cost_change" value="0">
                <label class="flex min-h-11 items-center gap-1 text-[11px] font-bold"><input type="checkbox" name="auto_apply_markup_on_cost_change" value="1" {{ $provider->autoApplyMarkupOnCostChange() ? 'checked' : '' }} class="accent-[var(--ss-warning-fill)]"> Auto re-apply markup on cost change?</label>
            </div>
            <button class="min-h-11 rounded-lg bg-[var(--ss-warning-fill)] px-3 py-1.5 text-[11px] font-bold text-[var(--ss-on-warning)]">Save Auto-Update Settings</button>
            <span class="text-[11px] text-[var(--ss-warning-ink)]">If enabled, vendor cost auto-updates when API response differs from price list (e.g., ₦294 → ₦300)</span>
        </form>
        <p class="mt-2 text-[11px] text-[var(--ss-body)]">Example: Cost ₦294 (500MB SME) + 10% = ₦323.40 sell. With rounding to ₦5 => ₦325. Saved % will be remembered for future imports.</p>
    </div>
</div>
@endsection
