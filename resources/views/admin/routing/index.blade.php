@extends('admin.layouts.admin')

@section('title', 'Routing')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-[var(--ss-ink)]">Routing — cheapest provider wins, auto-failover</h1>
            <p class="text-xs text-[var(--ss-body)]">
                Data purchases pick each plan's <b>cheapest active provider first</b> and automatically fail over to the next cheapest when one is down
                (Alrahuz · Afrisub · Maskawa · OpenDataSub — any provider with a cost). Providers offline sit <span class="line-through">grayed out</span> with historical costs kept;
                paused plans rejoin with one click. The margin guard never activates a plan that would sell at a loss.
            </p>
        </div>
        <form method="POST" onsubmit="return confirm('Re-apply pool routing for ALL data plans? (activates every profitable costed mapping, re-checks margins)')">
            @csrf
            <button formaction="{{ route('admin.routing.recompare') }}" class="rounded-xl bg-[var(--ss-primary)] px-4 py-2.5 min-h-11 text-xs font-bold text-[var(--ss-on-primary)] hover:bg-[var(--ss-primary-hover)]">
                ↻ Re-run pool routing
            </button>
        </form>
    </div>

    @if (session('admin.success'))
        <div class="rounded-2xl bg-[var(--ss-primary-soft)] px-4 py-3 text-xs font-bold text-[var(--ss-primary-ink)]">{{ session('admin.success') }}</div>
    @endif

    {{-- ══ DATA: every provider side-by-side ══ --}}
    <div class="overflow-hidden rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] shadow-card">
        <div class="border-b border-[var(--ss-border)] px-5 py-3.5">
            <p class="text-sm font-extrabold text-[var(--ss-ink)]">📶 Data plans — 3-way price comparison</p>
        </div>
        <x-ui.table-region label="Data routing comparison">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-[var(--ss-surface-2)] text-xs font-bold uppercase tracking-wider text-[var(--ss-body)]">
                    <tr>
                        <th class="px-5 py-3">Plan</th>
                        <th class="px-5 py-3">Network</th>
                        <th class="px-5 py-3">Provider costs (cheapest → priciest) — active highlighted</th>
                        <th class="px-5 py-3 text-right">Sell</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--ss-border)]">
                    @forelse ($services as $service)
                        @php($rows = $mappings->get($service->id, collect())->sortBy('vendor_cost'))
                        <tr class="hover:bg-[var(--ss-surface-2)]">
                            <td class="px-5 py-2.5">
                                <p class="font-bold text-[var(--ss-ink)]">{{ $service->name }}</p>
                                <p class="text-xs text-[var(--ss-body)]">{{ $service->type_or_subcategory }}</p>
                            </td>
                            <td class="px-5 py-2.5 text-xs font-bold text-[var(--ss-muted)]">{{ $service->network_or_provider }}</td>
                            <td class="px-5 py-2.5">
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($rows as $m)
                                        @php($providerOff = ! $m->apiProvider?->is_active)
                                        <span class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-bold {{ $m->is_active && ! $providerOff ? 'bg-[var(--ss-primary)] text-[var(--ss-on-primary)]' : 'bg-[var(--ss-surface-2)] text-[var(--ss-body)] line-through decoration-[var(--ss-border-strong)]' }}"
                                            {{ $providerOff ? 'title="provider inactive — historical cost, excluded from routing"' : '' }}>
                                            {{ $m->apiProvider?->name }}<span class="ss-num opacity-80">₦{{ number_format((float) $m->vendor_cost, 0) }}</span>
                                            <span class="ss-num opacity-60">#{{ $m->provider_plan_code }}</span>
                                            {{ $providerOff ? '· provider inactive' : ($m->apiProvider?->is_sandbox ? '·sbx' : '') }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="ss-num px-5 py-2.5 text-right font-extrabold text-[var(--ss-ink)]">₦{{ number_format((float) $service->selling_price, 2) }}</td>
                            <td class="px-5 py-2.5 text-right">
                                @foreach ($rows as $m)
                                    @php($providerOff = ! $m->apiProvider?->is_active)
                                    @if ($providerOff) @continue @endif
                                    <form method="POST" action="{{ route('admin.routing.toggle', $m) }}" class="inline">
                                        @csrf
                                        <button class="ss-table-action mb-1 text-xs font-bold {{ $m->is_active ? 'bg-[var(--ss-warning-soft)] text-[var(--ss-warning-ink)] hover:bg-[var(--ss-warning-soft)]' : 'bg-[var(--ss-surface-2)] text-[var(--ss-body)] hover:bg-[var(--ss-surface-3)]' }}">
                                            {{ $m->is_active ? '⏸ pause' : '▶ resume' }} {{ $m->apiProvider?->name }}
                                        </button>
                                    </form>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-[var(--ss-body)]">No costed data mappings yet — run an import first.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-ui.table-region>
    </div>

    <div><x-ui.pagination :paginator="$services" /></div>

    {{-- ══ AIRTIME: Afrisub fixed-active, Alrahuz fallback ══ --}}
    <div class="overflow-hidden rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] shadow-card">
        <div class="border-b border-[var(--ss-border)] px-5 py-3.5">
            <p class="text-sm font-extrabold text-[var(--ss-ink)]">📱 Airtime — active providers serve in priority order</p>
            <p class="text-xs text-[var(--ss-body)]">Airtime has no fixed per-plan vendor cost, so purchases go to the highest-priority active provider and fail over automatically when one is down.</p>
        </div>
        <div class="divide-y divide-[var(--ss-border)]">
            @foreach ($airtime as $svc)
                <div class="flex flex-wrap items-center gap-3 px-5 py-2.5">
                    <p class="w-40 text-xs font-bold text-[var(--ss-ink)]">{{ $svc->network_or_provider }} · {{ str_replace('_', ' ', $svc->type_or_subcategory) }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($airtimeMappings->get($svc->id, collect()) as $m)
                            @php($providerOff = ! $m->apiProvider?->is_active)
                            <span class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-bold {{ $m->is_active && ! $providerOff ? ($m->apiProvider?->driver === 'afrisub' ? 'bg-[var(--ss-primary)] text-[var(--ss-on-primary)]' : 'bg-[var(--ss-brand)] text-[var(--ss-on-brand)]') : 'bg-[var(--ss-surface-2)] text-[var(--ss-body)] line-through decoration-[var(--ss-border-strong)]' }}">
                                {{ $m->apiProvider?->name }}
                                @if ($providerOff) · provider inactive @else {{ $m->is_active ? '· ACTIVE' : '· fallback' }} {{ $m->apiProvider?->is_sandbox ? '·sbx' : '·LIVE' }} @endif
                            </span>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
