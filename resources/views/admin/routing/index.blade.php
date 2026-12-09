@extends('admin.layouts.admin')

@section('title', 'Routing')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-slate-800 dark:text-white">Routing — cheapest provider wins, auto-failover</h1>
            <p class="text-xs text-slate-400">
                Data purchases pick each plan's <b>cheapest active provider first</b> and automatically fail over to the next cheapest when one is down
                (Alrahuz · Afrisub · Maskawa · OpenDataSub — any provider with a cost). Providers offline sit <span class="line-through">grayed out</span> with historical costs kept;
                paused plans rejoin with one click. The margin guard never activates a plan that would sell at a loss.
            </p>
        </div>
        <form method="POST" onsubmit="return confirm('Re-apply pool routing for ALL data plans? (activates every profitable costed mapping, re-checks margins)')">
            @csrf
            <button formaction="{{ route('admin.routing.recompare') }}" class="rounded-xl bg-accent-500 px-4 py-2.5 text-xs font-bold text-white hover:bg-accent-600">
                ↻ Re-run pool routing
            </button>
        </form>
    </div>

    @if (session('admin.success'))
        <div class="rounded-2xl bg-accent-50 px-4 py-3 text-xs font-bold text-accent-600 dark:bg-accent-500/10">{{ session('admin.success') }}</div>
    @endif

    {{-- ══ DATA: every provider side-by-side ══ --}}
    <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
            <p class="text-sm font-extrabold text-slate-800 dark:text-white">📶 Data plans — 3-way price comparison</p>
        </div>
        <div class="ss-scroll overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:bg-slate-800/80">
                    <tr>
                        <th class="px-5 py-3">Plan</th>
                        <th class="px-5 py-3">Network</th>
                        <th class="px-5 py-3">Provider costs (cheapest → priciest) — active highlighted</th>
                        <th class="px-5 py-3 text-right">Sell</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($services as $service)
                        @php($rows = $mappings->get($service->id, collect())->sortBy('vendor_cost'))
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                            <td class="px-5 py-2.5">
                                <p class="font-bold text-slate-700 dark:text-slate-200">{{ $service->name }}</p>
                                <p class="text-[10px] text-slate-400">{{ $service->type_or_subcategory }}</p>
                            </td>
                            <td class="px-5 py-2.5 text-xs font-bold text-slate-500">{{ $service->network_or_provider }}</td>
                            <td class="px-5 py-2.5">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($rows as $m)
                                        @php($providerOff = ! $m->apiProvider?->is_active)
                                        <span class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[10px] font-bold
                                            {{ $m->is_active && ! $providerOff ? 'bg-accent-500 text-white' : 'bg-slate-100 text-slate-400 line-through decoration-slate-300 dark:bg-slate-800 dark:text-slate-500' }}"
                                            {{ $providerOff ? 'title="provider inactive — historical cost, excluded from routing"' : '' }}>
                                            {{ $m->apiProvider?->name }}<span class="ss-num opacity-80">₦{{ number_format((float) $m->vendor_cost, 0) }}</span>
                                            <span class="ss-num opacity-60">#{{ $m->provider_plan_code }}</span>
                                            {{ $providerOff ? '· provider inactive' : ($m->apiProvider?->is_sandbox ? '·sbx' : '') }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="ss-num px-5 py-2.5 text-right font-extrabold text-slate-700 dark:text-slate-200">₦{{ number_format((float) $service->selling_price, 2) }}</td>
                            <td class="px-5 py-2.5 text-right">
                                @foreach ($rows as $m)
                                    @php($providerOff = ! $m->apiProvider?->is_active)
                                    @if ($providerOff) @continue @endif
                                    <form method="POST" action="{{ route('admin.routing.toggle', $m) }}" class="inline">
                                        @csrf
                                        <button class="mb-1 rounded-lg px-2.5 py-1 text-[9px] font-bold
                                            {{ $m->is_active ? 'bg-amber-100 text-amber-600 hover:bg-amber-200' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}">
                                            {{ $m->is_active ? '⏸ pause' : '▶ resume' }} {{ $m->apiProvider?->name }}
                                        </button>
                                    </form>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">No costed data mappings yet — run an import first.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $services->links() }}</div>

    {{-- ══ AIRTIME: Afrisub fixed-active, Alrahuz fallback ══ --}}
    <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
            <p class="text-sm font-extrabold text-slate-800 dark:text-white">📱 Airtime — active providers serve in priority order</p>
            <p class="text-xs text-slate-400">Airtime has no fixed per-plan vendor cost, so purchases go to the highest-priority active provider and fail over automatically when one is down.</p>
        </div>
        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach ($airtime as $svc)
                <div class="flex flex-wrap items-center gap-3 px-5 py-2.5">
                    <p class="w-40 text-xs font-bold text-slate-700 dark:text-slate-200">{{ $svc->network_or_provider }} · {{ str_replace('_', ' ', $svc->type_or_subcategory) }}</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($airtimeMappings->get($svc->id, collect()) as $m)
                            @php($providerOff = ! $m->apiProvider?->is_active)
                            <span class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[10px] font-bold
                                {{ $m->is_active && ! $providerOff ? ($m->apiProvider?->driver === 'afrisub' ? 'bg-accent-500 text-white' : 'bg-brand-800 text-white') : 'bg-slate-100 text-slate-400 line-through decoration-slate-300 dark:bg-slate-800' }}">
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
