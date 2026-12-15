@extends('admin.layouts.admin')

@section('title', 'Finance Dashboard')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-[var(--ss-ink)]">Finance Dashboard</h1>
            <p class="text-xs text-[var(--ss-body)]">Revenue, vendor cost, gross profit, expenses, net profit — wallet liabilities & vendor balances</p>
        </div>
        <form method="GET" class="flex flex-wrap gap-2">
            <select name="range" onchange="this.form.submit()" class="rounded-xl bg-[var(--ss-surface)] px-3 py-2 text-xs font-bold shadow-card">
                <option value="today" {{ $range==='today'?'selected':'' }}>Today</option>
                <option value="week" {{ $range==='week'?'selected':'' }}>This Week</option>
                <option value="month" {{ $range==='month'?'selected':'' }}>This Month</option>
                <option value="custom" {{ $range==='custom'?'selected':'' }}>Custom</option>
            </select>
            @if($range==='custom')
                <input type="date" name="from" value="{{ $fromDate->format('Y-m-d') }}" class="rounded-xl bg-[var(--ss-surface)] px-3 py-2 text-xs">
                <input type="date" name="to" value="{{ $toDate->format('Y-m-d') }}" class="rounded-xl bg-[var(--ss-surface)] px-3 py-2 text-xs">
                <button class="rounded-xl bg-[var(--ss-brand)] px-4 py-2 text-xs font-bold text-[var(--ss-on-brand)] min-h-11">Apply</button>
            @endif
        </form>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[var(--ss-cat-2-fg)] bg-[var(--ss-trust-soft)] px-4 py-3">
        <div>
            <p class="text-xs font-extrabold text-[var(--ss-trust-ink)]">Live finance ledger</p>
            <p class="mt-0.5 text-[11px] text-[var(--ss-trust-ink)]">This dashboard records from {{ $cutoverAt->format('d M Y, H:i') }} onward. Earlier transactions remain archived in customer history and are excluded here.</p>
        </div>
        <span class="rounded-full bg-[var(--ss-surface)] px-3 py-1 text-[11px] font-extrabold text-[var(--ss-trust-ink)] shadow-sm">Cutover active</span>
    </div>

    @if(session('admin.success'))
        <div class="rounded-2xl bg-[var(--ss-primary-soft)] px-4 py-3 text-xs font-bold text-[var(--ss-primary-ink)]">{{ session('admin.success') }}</div>
    @endif

    <!-- Summary Cards -->
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-2xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-4">
            <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--ss-body)]">Revenue</p>
            <p class="mt-1 text-lg font-extrabold text-[var(--ss-ink)]">₦{{ number_format($summary['revenue'], 2) }}</p>
            <p class="text-[11px] text-[var(--ss-body)]">Selling price sum</p>
        </div>
        <div class="rounded-2xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-4">
            <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--ss-body)]">Vendor Cost</p>
            <p class="mt-1 text-lg font-extrabold text-[var(--ss-danger-ink)]">₦{{ number_format($summary['vendor_cost'], 2) }}</p>
            <p class="text-[11px] text-[var(--ss-body)]">Actual cost</p>
        </div>
        <div class="rounded-2xl border border-[var(--ss-primary)] bg-[var(--ss-primary-soft)] p-4">
            <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--ss-primary-ink)]">Gross Profit</p>
            <p class="mt-1 text-lg font-extrabold text-[var(--ss-primary-ink)]">₦{{ number_format($summary['gross_profit'], 2) }}</p>
            <p class="text-[11px] text-[var(--ss-primary-ink)]">Revenue - Cost</p>
        </div>
        <div class="rounded-2xl border border-[var(--ss-warning)] bg-[var(--ss-warning-soft)] p-4">
            <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--ss-warning-ink)]">Expenses</p>
            <p class="mt-1 text-lg font-extrabold text-[var(--ss-warning-ink)]">₦{{ number_format($summary['expenses'], 2) }}</p>
            <p class="text-[11px] text-[var(--ss-warning-ink)]">Gateway fees + hosting etc</p>
        </div>
        <div class="rounded-2xl border {{ $summary['net_profit']>=0 ? 'border-[var(--ss-border)] bg-[var(--ss-surface)]' : 'border-[var(--ss-danger)] bg-[var(--ss-danger-soft)]' }} p-4">
            <p class="text-[11px] font-bold uppercase tracking-widest {{ $summary['net_profit']>=0 ? 'text-[var(--ss-body)]' : 'text-[var(--ss-danger-ink)]' }}">Net Profit</p>
            <p class="mt-1 text-lg font-extrabold {{ $summary['net_profit']>=0 ? 'text-[var(--ss-ink)]' : 'text-[var(--ss-danger-ink)]' }}">₦{{ number_format($summary['net_profit'], 2) }}</p>
            <p class="text-[11px] {{ $summary['net_profit']>=0 ? 'text-[var(--ss-body)]' : 'text-[var(--ss-danger-ink)]' }}">Gross - Expenses</p>
        </div>
    </div>

    <!-- Liabilities & Vendor -->
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
            <p class="text-sm font-extrabold">Wallet Liabilities</p>
            <p class="text-[11px] text-[var(--ss-body)]">Total user balances you owe — must be covered by gateway + vendor balances</p>
            <div class="mt-4 grid grid-cols-2 gap-3">
                <div class="rounded-2xl bg-[var(--ss-surface-2)] p-4">
                    <p class="text-[11px] font-bold uppercase text-[var(--ss-body)]">Main Balances</p>
                    <p class="mt-1 text-xl font-extrabold">₦{{ number_format($walletLiabilities, 2) }}</p>
                </div>
                <div class="rounded-2xl bg-[var(--ss-surface-2)] p-4">
                    <p class="text-[11px] font-bold uppercase text-[var(--ss-body)]">Earning Pool</p>
                    <p class="mt-1 text-xl font-extrabold">₦{{ number_format($earningPool, 2) }}</p>
                </div>
                <div class="rounded-2xl bg-[var(--ss-surface)] p-4 col-span-2">
                    <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--ss-body)]">Funding in range</p>
                    <p class="mt-1 text-lg font-extrabold">₦{{ number_format($summary['funding'], 2) }} <span class="text-xs font-normal text-[var(--ss-body)]">funded</span> · ₦{{ number_format($summary['gateway_fees'], 2) }} <span class="text-xs font-normal text-[var(--ss-body)]">fees</span></p>
                </div>
            </div>
        </div>

        <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
            <div class="flex justify-between items-center">
                <p class="text-sm font-extrabold">Vendor Balances ({{ $providers->count() }})</p>
                <span class="text-[11px] text-[var(--ss-body)]">Total: ₦{{ number_format($totalVendor, 2) }}</span>
            </div>
            @if($lowVendors->isNotEmpty())
                <div class="mt-3 rounded-xl bg-[var(--ss-danger-soft)] p-3 text-xs font-bold text-[var(--ss-danger-ink)]">
                    ⚠️ Low balance alert ( < ₦{{ number_format($lowThreshold,2) }} ): {{ $lowVendors->pluck('name')->join(', ') }}
                </div>
            @endif
            <div class="mt-3 max-h-[220px] overflow-auto divide-y divide-[var(--ss-border)]">
                @foreach($providers as $p)
                    @php $bal = $vendorBalances[$p->id] ?? null; @endphp
                    <div class="flex justify-between py-2 text-xs">
                        <span class="font-bold {{ $bal!==null && $bal<$lowThreshold ? 'text-[var(--ss-danger-ink)]' : 'text-[var(--ss-ink)]' }}">{{ $p->name }} <span class="text-[11px] text-[var(--ss-body)]">{{ $p->slug }}</span></span>
                        <span class="ss-num font-extrabold {{ $bal===null ? 'text-[var(--ss-body)]' : ($bal<$lowThreshold ? 'text-[var(--ss-danger-ink)]' : 'text-[var(--ss-primary-ink)]') }}">{{ $bal!==null ? '₦'.number_format($bal,2) : '—' }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
            <p class="text-sm font-extrabold">Revenue vs Profit (last {{ $trend->count() }} days)</p>
            <canvas id="financeChart" height="200" class="max-w-full"></canvas>
        </div>
        <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
            <p class="text-sm font-extrabold">Breakdown by Service</p>
            <canvas id="serviceChart" height="200" class="max-w-full"></canvas>
        </div>
    </div>

    <!-- Breakdown tables -->
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="overflow-hidden rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] shadow-card">
            <div class="px-5 py-3 border-b border-[var(--ss-border)]"><p class="text-sm font-extrabold">By Service ({{ $fromDate->format('d M') }} - {{ $toDate->format('d M Y') }})</p></div>
            <x-ui.table-region label="Finance breakdown" class="rounded-none border-0"><table class="w-full text-left text-xs">
                <thead class="bg-[var(--ss-surface-2)] text-[11px] uppercase text-[var(--ss-body)]"><tr><th class="px-4 py-2">Service</th><th class="px-4 py-2 text-center">Cnt</th><th class="px-4 py-2 text-right">Revenue</th><th class="px-4 py-2 text-right">Cost</th><th class="px-4 py-2 text-right">Profit</th></tr></thead>
                <tbody class="divide-y divide-[var(--ss-border)]">
                    @foreach($byService as $row)
                        <tr><td class="px-4 py-2 font-bold capitalize">{{ $row->service_type }}</td><td class="px-4 py-2 text-center">{{ $row->cnt }}</td><td class="px-4 py-2 text-right">₦{{ number_format($row->revenue,2) }}</td><td class="px-4 py-2 text-right">₦{{ number_format($row->cost,2) }}</td><td class="px-4 py-2 text-right font-extrabold text-[var(--ss-primary-ink)]">₦{{ number_format($row->profit,2) }}</td></tr>
                    @endforeach
                </tbody>
            </table></x-ui.table-region>
        </div>

        <div class="overflow-hidden rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] shadow-card">
            <div class="px-5 py-3 border-b border-[var(--ss-border)]"><p class="text-sm font-extrabold">By Provider</p></div>
            <x-ui.table-region label="Finance breakdown" class="rounded-none border-0"><table class="w-full text-left text-xs">
                <thead class="bg-[var(--ss-surface-2)] text-[11px] uppercase text-[var(--ss-body)]"><tr><th class="px-4 py-2">Provider</th><th class="px-4 py-2 text-center">Cnt</th><th class="px-4 py-2 text-right">Revenue</th><th class="px-4 py-2 text-right">Profit</th></tr></thead>
                <tbody class="divide-y divide-[var(--ss-border)]">
                    @foreach($byProvider as $row)
                        <tr><td class="px-4 py-2 font-bold">{{ $row->provider_slug ?? 'unknown' }}</td><td class="px-4 py-2 text-center">{{ $row->cnt }}</td><td class="px-4 py-2 text-right">₦{{ number_format($row->revenue,2) }}</td><td class="px-4 py-2 text-right font-extrabold text-[var(--ss-primary-ink)]">₦{{ number_format($row->profit,2) }}</td></tr>
                    @endforeach
                </tbody>
            </table></x-ui.table-region>
        </div>
    </div>

    <!-- Top users -->
    <div class="overflow-hidden rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] shadow-card">
        <div class="px-5 py-3 border-b border-[var(--ss-border)]"><p class="text-sm font-extrabold">Top Users by Revenue ({{ $fromDate->format('d M') }} - {{ $toDate->format('d M') }})</p></div>
        <x-ui.table-region label="Finance breakdown" class="rounded-none border-0"><table class="w-full text-left text-xs">
            <thead class="bg-[var(--ss-surface-2)] text-[11px] uppercase text-[var(--ss-body)]"><tr><th class="px-4 py-2">User</th><th class="px-4 py-2 text-center">Txns</th><th class="px-4 py-2 text-right">Revenue</th><th class="px-4 py-2 text-right">Profit</th></tr></thead>
            <tbody class="divide-y divide-[var(--ss-border)]">
                @foreach($topUsers as $row)
                    <tr><td class="px-4 py-2"><span class="font-bold">{{ $row->user?->name }}</span> <span class="text-[11px] text-[var(--ss-body)]">{{ $row->user?->email }}</span></td><td class="px-4 py-2 text-center">{{ $row->cnt }}</td><td class="px-4 py-2 text-right">₦{{ number_format($row->revenue,2) }}</td><td class="px-4 py-2 text-right font-bold">₦{{ number_format($row->profit,2) }}</td></tr>
                @endforeach
            </tbody>
        </table></x-ui.table-region>
    </div>

    @if($reconciliationIssues->isNotEmpty())
        <div class="rounded-3xl border border-[var(--ss-warning)] bg-[var(--ss-warning-soft)] p-5">
            <p class="text-sm font-extrabold text-[var(--ss-warning-ink)]">Open Reconciliation Issues ({{ $reconciliationIssues->count() }})</p>
            <div class="mt-3 space-y-2">
                @foreach($reconciliationIssues as $issue)
                    <div class="rounded-xl bg-[var(--ss-surface)] p-3 text-xs">
                        <p class="font-bold">{{ $issue->type }} — {{ $issue->reference }} — ₦{{ number_format($issue->amount ?? 0,2) }}</p>
                        <p class="text-[11px] text-[var(--ss-muted)]">{{ $issue->description }}</p>
                    </div>
                @endforeach
            </div>
            <a href="{{ route('admin.reconciliation.index') }}" class="mt-3 inline-flex min-h-11 items-center text-xs font-bold text-[var(--ss-warning-ink)] underline">View all →</a>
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
// Chart colours come from the design tokens so Light/Dark stay in sync.
const token = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
const soft = (color) => color + '22';

new Chart(document.getElementById('financeChart'), {
    type: 'line',
    data: {
        labels: trendData.map(r=>r.date),
        datasets: [
            { label: 'Revenue', data: trendData.map(r=>r.revenue), borderColor: token('--ss-cat-2-fg'), backgroundColor: soft(token('--ss-cat-2-fg')), tension: 0.3 },
            { label: 'Profit', data: trendData.map(r=>r.profit), borderColor: token('--ss-cat-1-fg'), backgroundColor: soft(token('--ss-cat-1-fg')), tension: 0.3 },
            { label: 'Cost', data: trendData.map(r=>r.cost), borderColor: token('--ss-cat-5-fg'), backgroundColor: soft(token('--ss-cat-5-fg')), tension: 0.3 },
        ]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});

new Chart(document.getElementById('serviceChart'), {
    type: 'doughnut',
    data: {
        labels: serviceData.map(r=>r.service_type),
        datasets: [{ data: serviceData.map(r=>r.profit), backgroundColor: ['--ss-cat-2-fg','--ss-cat-1-fg','--ss-cat-5-fg','--ss-cat-4-fg','--ss-cat-3-fg','--ss-cat-6-fg'].map((n) => token(n)) }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});
});
</script>
@endsection
