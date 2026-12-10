@extends('admin.layouts.admin')

@section('title', 'Finance Dashboard')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-slate-800 dark:text-white">Finance Dashboard</h1>
            <p class="text-xs text-[var(--color-body)]">Revenue, vendor cost, gross profit, expenses, net profit — wallet liabilities & vendor balances</p>
        </div>
        <form method="GET" class="flex flex-wrap gap-2">
            <select name="range" onchange="this.form.submit()" class="rounded-xl bg-white px-3 py-2 text-xs font-bold shadow-card dark:bg-slate-900">
                <option value="today" {{ $range==='today'?'selected':'' }}>Today</option>
                <option value="week" {{ $range==='week'?'selected':'' }}>This Week</option>
                <option value="month" {{ $range==='month'?'selected':'' }}>This Month</option>
                <option value="custom" {{ $range==='custom'?'selected':'' }}>Custom</option>
            </select>
            @if($range==='custom')
                <input type="date" name="from" value="{{ $fromDate->format('Y-m-d') }}" class="rounded-xl bg-white px-3 py-2 text-xs dark:bg-slate-900">
                <input type="date" name="to" value="{{ $toDate->format('Y-m-d') }}" class="rounded-xl bg-white px-3 py-2 text-xs dark:bg-slate-900">
                <button class="rounded-xl bg-brand-800 px-4 py-2 text-xs font-bold text-white">Apply</button>
            @endif
        </form>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-indigo-200 bg-indigo-50 px-4 py-3 dark:border-indigo-800 dark:bg-indigo-500/10">
        <div>
            <p class="text-xs font-extrabold text-indigo-800 dark:text-indigo-200">Live finance ledger</p>
            <p class="mt-0.5 text-[11px] text-indigo-700/80 dark:text-indigo-300/80">This dashboard records from {{ $cutoverAt->format('d M Y, H:i') }} onward. Earlier transactions remain archived in customer history and are excluded here.</p>
        </div>
        <span class="rounded-full bg-white px-3 py-1 text-[11px] font-extrabold text-indigo-700 shadow-sm dark:bg-slate-900 dark:text-indigo-300">Cutover active</span>
    </div>

    @if(session('admin.success'))
        <div class="rounded-2xl bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">{{ session('admin.success') }}</div>
    @endif

    <!-- Summary Cards -->
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--color-body)]">Revenue</p>
            <p class="mt-1 text-lg font-extrabold text-slate-800 dark:text-white">₦{{ number_format($summary['revenue'], 2) }}</p>
            <p class="text-[11px] text-[var(--color-body)]">Selling price sum</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--color-body)]">Vendor Cost</p>
            <p class="mt-1 text-lg font-extrabold text-rose-600 dark:text-rose-300">₦{{ number_format($summary['vendor_cost'], 2) }}</p>
            <p class="text-[11px] text-[var(--color-body)]">Actual cost</p>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-800 dark:bg-emerald-500/10">
            <p class="text-[11px] font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-300">Gross Profit</p>
            <p class="mt-1 text-lg font-extrabold text-emerald-700 dark:text-emerald-300">₦{{ number_format($summary['gross_profit'], 2) }}</p>
            <p class="text-[11px] text-emerald-600 dark:text-emerald-300">Revenue - Cost</p>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-800 dark:bg-amber-500/10">
            <p class="text-[11px] font-bold uppercase tracking-widest text-amber-600 dark:text-amber-300">Expenses</p>
            <p class="mt-1 text-lg font-extrabold text-amber-700 dark:text-amber-300">₦{{ number_format($summary['expenses'], 2) }}</p>
            <p class="text-[11px] text-amber-600 dark:text-amber-300">Gateway fees + hosting etc</p>
        </div>
        <div class="rounded-2xl border {{ $summary['net_profit']>=0 ? 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900' : 'border-rose-200 bg-rose-50 dark:border-rose-800 dark:bg-rose-500/10' }} p-4">
            <p class="text-[11px] font-bold uppercase tracking-widest {{ $summary['net_profit']>=0 ? 'text-[var(--color-body)]' : 'text-rose-500' }} dark:text-rose-300">Net Profit</p>
            <p class="mt-1 text-lg font-extrabold {{ $summary['net_profit']>=0 ? 'text-slate-800 dark:text-white' : 'text-rose-600' }} dark:text-rose-300">₦{{ number_format($summary['net_profit'], 2) }}</p>
            <p class="text-[11px] {{ $summary['net_profit']>=0 ? 'text-[var(--color-body)]' : 'text-rose-500' }} dark:text-rose-300">Gross - Expenses</p>
        </div>
    </div>

    <!-- Liabilities & Vendor -->
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm font-extrabold">Wallet Liabilities</p>
            <p class="text-[11px] text-[var(--color-body)]">Total user balances you owe — must be covered by gateway + vendor balances</p>
            <div class="mt-4 grid grid-cols-2 gap-3">
                <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800">
                    <p class="text-[11px] font-bold uppercase text-[var(--color-body)]">Main Balances</p>
                    <p class="mt-1 text-xl font-extrabold">₦{{ number_format($walletLiabilities, 2) }}</p>
                </div>
                <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800">
                    <p class="text-[11px] font-bold uppercase text-[var(--color-body)]">Earning Pool</p>
                    <p class="mt-1 text-xl font-extrabold">₦{{ number_format($earningPool, 2) }}</p>
                </div>
                <div class="rounded-2xl bg-slate-900 p-4 text-white col-span-2">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--color-body)]">Funding in range</p>
                    <p class="mt-1 text-lg font-extrabold">₦{{ number_format($summary['funding'], 2) }} <span class="text-xs font-normal text-[var(--color-body)]">funded</span> · ₦{{ number_format($summary['gateway_fees'], 2) }} <span class="text-xs font-normal text-[var(--color-body)]">fees</span></p>
                </div>
            </div>
        </div>

        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex justify-between items-center">
                <p class="text-sm font-extrabold">Vendor Balances ({{ $providers->count() }})</p>
                <span class="text-[11px] text-[var(--color-body)]">Total: ₦{{ number_format($totalVendor, 2) }}</span>
            </div>
            @if($lowVendors->isNotEmpty())
                <div class="mt-3 rounded-xl bg-rose-50 p-3 text-xs font-bold text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                    ⚠️ Low balance alert ( < ₦{{ number_format($lowThreshold,2) }} ): {{ $lowVendors->pluck('name')->join(', ') }}
                </div>
            @endif
            <div class="mt-3 max-h-[220px] overflow-auto divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($providers as $p)
                    @php $bal = $vendorBalances[$p->id] ?? null; @endphp
                    <div class="flex justify-between py-2 text-xs">
                        <span class="font-bold {{ $bal!==null && $bal<$lowThreshold ? 'text-rose-600' : 'text-slate-700 dark:text-slate-200' }} dark:text-rose-300">{{ $p->name }} <span class="text-[11px] text-[var(--color-body)]">{{ $p->slug }}</span></span>
                        <span class="ss-num font-extrabold {{ $bal===null ? 'text-[var(--color-body)]' : ($bal<$lowThreshold ? 'text-rose-600' : 'text-emerald-600') }} dark:text-rose-300 dark:text-emerald-300">{{ $bal!==null ? '₦'.number_format($bal,2) : '—' }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm font-extrabold">Revenue vs Profit (last {{ $trend->count() }} days)</p>
            <canvas id="financeChart" height="200"></canvas>
        </div>
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm font-extrabold">Breakdown by Service</p>
            <canvas id="serviceChart" height="200"></canvas>
        </div>
    </div>

    <!-- Breakdown tables -->
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="px-5 py-3 border-b border-slate-100 dark:border-slate-800"><p class="text-sm font-extrabold">By Service ({{ $fromDate->format('d M') }} - {{ $toDate->format('d M Y') }})</p></div>
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[11px] uppercase text-[var(--color-body)] dark:bg-slate-800"><tr><th class="px-4 py-2">Service</th><th class="px-4 py-2 text-center">Cnt</th><th class="px-4 py-2 text-right">Revenue</th><th class="px-4 py-2 text-right">Cost</th><th class="px-4 py-2 text-right">Profit</th></tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($byService as $row)
                        <tr><td class="px-4 py-2 font-bold capitalize">{{ $row->service_type }}</td><td class="px-4 py-2 text-center">{{ $row->cnt }}</td><td class="px-4 py-2 text-right">₦{{ number_format($row->revenue,2) }}</td><td class="px-4 py-2 text-right">₦{{ number_format($row->cost,2) }}</td><td class="px-4 py-2 text-right font-extrabold text-emerald-600 dark:text-emerald-300">₦{{ number_format($row->profit,2) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="px-5 py-3 border-b border-slate-100 dark:border-slate-800"><p class="text-sm font-extrabold">By Provider</p></div>
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[11px] uppercase text-[var(--color-body)] dark:bg-slate-800"><tr><th class="px-4 py-2">Provider</th><th class="px-4 py-2 text-center">Cnt</th><th class="px-4 py-2 text-right">Revenue</th><th class="px-4 py-2 text-right">Profit</th></tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($byProvider as $row)
                        <tr><td class="px-4 py-2 font-bold">{{ $row->provider_slug ?? 'unknown' }}</td><td class="px-4 py-2 text-center">{{ $row->cnt }}</td><td class="px-4 py-2 text-right">₦{{ number_format($row->revenue,2) }}</td><td class="px-4 py-2 text-right font-extrabold text-emerald-600 dark:text-emerald-300">₦{{ number_format($row->profit,2) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Top users -->
    <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="px-5 py-3 border-b border-slate-100 dark:border-slate-800"><p class="text-sm font-extrabold">Top Users by Revenue ({{ $fromDate->format('d M') }} - {{ $toDate->format('d M') }})</p></div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-[11px] uppercase text-[var(--color-body)] dark:bg-slate-800"><tr><th class="px-4 py-2">User</th><th class="px-4 py-2 text-center">Txns</th><th class="px-4 py-2 text-right">Revenue</th><th class="px-4 py-2 text-right">Profit</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($topUsers as $row)
                    <tr><td class="px-4 py-2"><span class="font-bold">{{ $row->user?->name }}</span> <span class="text-[11px] text-[var(--color-body)]">{{ $row->user?->email }}</span></td><td class="px-4 py-2 text-center">{{ $row->cnt }}</td><td class="px-4 py-2 text-right">₦{{ number_format($row->revenue,2) }}</td><td class="px-4 py-2 text-right font-bold">₦{{ number_format($row->profit,2) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($reconciliationIssues->isNotEmpty())
        <div class="rounded-3xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-800 dark:bg-amber-500/10">
            <p class="text-sm font-extrabold text-amber-800">Open Reconciliation Issues ({{ $reconciliationIssues->count() }})</p>
            <div class="mt-3 space-y-2">
                @foreach($reconciliationIssues as $issue)
                    <div class="rounded-xl bg-white p-3 text-xs dark:bg-slate-900">
                        <p class="font-bold">{{ $issue->type }} — {{ $issue->reference }} — ₦{{ number_format($issue->amount ?? 0,2) }}</p>
                        <p class="text-[11px] text-slate-500">{{ $issue->description }}</p>
                    </div>
                @endforeach
            </div>
            <a href="{{ route('admin.reconciliation.index') }}" class="mt-3 inline-block text-xs font-bold text-amber-700 underline dark:text-amber-300">View all →</a>
        </div>
    @endif
</div>

@vite('resources/js/charts.js')
<script>
// Vite modules are deferred and run before DOMContentLoaded, so wait for it
// before touching window.Chart.
document.addEventListener('DOMContentLoaded', function () {
const trendData = @json($trend);
const serviceData = @json($byService);

new Chart(document.getElementById('financeChart'), {
    type: 'line',
    data: {
        labels: trendData.map(r=>r.date),
        datasets: [
            { label: 'Revenue', data: trendData.map(r=>r.revenue), borderColor: '#1e40af', backgroundColor: 'rgba(30,64,175,0.1)', tension: 0.3 },
            { label: 'Profit', data: trendData.map(r=>r.profit), borderColor: '#059669', backgroundColor: 'rgba(5,150,105,0.1)', tension: 0.3 },
            { label: 'Cost', data: trendData.map(r=>r.cost), borderColor: '#e11d48', backgroundColor: 'rgba(225,29,72,0.05)', tension: 0.3 },
        ]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});

new Chart(document.getElementById('serviceChart'), {
    type: 'doughnut',
    data: {
        labels: serviceData.map(r=>r.service_type),
        datasets: [{ data: serviceData.map(r=>r.profit), backgroundColor: ['#1e40af','#059669','#e11d48','#d97706','#7c3aed','#0ea5e9'] }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});
});
</script>
@endsection
