@extends('admin.layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-5">

    <!-- Stat cards -->
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['Users', number_format($stats['users']), $stats['active_users'].' active', '👥', 'bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300'],
            ['Wallet Float', '₦'.number_format($stats['wallet_float'], 2), '₦'.number_format($stats['earning_float'], 2).' earnings pool', '💰', 'bg-accent-50 dark:bg-accent-500/10 text-accent-600'],
            ['Purchase Volume', '₦'.number_format($stats['volume'], 2), '₦'.number_format($stats['deposits'], 2).' funded via gateway', '📈', 'bg-sky-50 dark:bg-sky-500/10 text-sky-600'],
            ['Success Rate', $successRate.'%', $stats['successful'].' ok · '.$stats['failed'].' failed', '🎯', 'bg-amber-50 dark:bg-amber-500/10 text-amber-600'],
        ] as [$label, $value, $sub, $icon, $tone])
            <div class="rounded-3xl border border-slate-200/70 bg-white p-4 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $label }}</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl {{ $tone }} text-sm">{{ $icon }}</span>
                </div>
                <p class="ss-num mt-2 truncate text-xl font-extrabold text-slate-800 dark:text-white">{{ $value }}</p>
                <p class="ss-num mt-0.5 truncate text-[10px] text-slate-400">{{ $sub }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <!-- 7-day activity -->
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card lg:col-span-2 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm font-extrabold text-slate-800 dark:text-white">Last 7 days</p>
            <p class="text-[11px] text-slate-400">Transactions per day (successful volume in ₦)</p>
            @php($maxCnt = max(1, $daily->max('cnt')))
            <div class="mt-4 flex h-40 items-end gap-2">
                @foreach ($daily as $d)
                    <div class="flex flex-1 flex-col items-center gap-1.5">
                        <span class="ss-num text-[9px] font-bold text-slate-400">{{ $d->cnt }}</span>
                        <div class="w-full rounded-t-lg bg-gradient-to-t from-brand-800 to-brand-500 transition-all" style="height: {{ max(6, (int) ($d->cnt / $maxCnt * 100)) }}%"></div>
                        <span class="text-[9px] font-semibold text-slate-400">{{ \Carbon\Carbon::parse($d->day)->format('D') }}</span>
                    </div>
                @endforeach
                @if ($daily->isEmpty())
                    <p class="m-auto text-sm text-slate-400">No activity yet.</p>
                @endif
            </div>
        </div>

        <!-- Volume by service -->
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm font-extrabold text-slate-800 dark:text-white">30-day volume by service</p>
            <div class="mt-4 space-y-3">
                @foreach ($byService as $row)
                    @php($total = max(1, $byService->sum('volume')))
                    <div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold capitalize text-slate-600 dark:text-slate-300">{{ $row->service_type }}</span>
                            <span class="ss-num font-extrabold text-accent-500">₦{{ number_format((float) $row->volume, 2) }}</span>
                        </div>
                        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="ss-meter-fill h-full" style="width: {{ (int) ($row->volume / $total * 100) }}%"></div>
                        </div>
                        <p class="mt-0.5 text-[10px] text-slate-400">{{ $row->cnt }} transactions</p>
                    </div>
                @endforeach
                @if ($byService->isEmpty())
                    <p class="py-6 text-center text-sm text-slate-400">No purchases in the last 30 days.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <!-- Recent transactions -->
        <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card lg:col-span-2 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">Recent transactions</p>
                <a href="{{ route('admin.transactions.index') }}" class="text-xs font-bold text-accent-500 hover:underline">View all →</a>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($recent as $tx)
                    <a href="{{ route('admin.transactions.show', $tx) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-slate-50 dark:hover:bg-slate-800/50">
                        <span class="text-lg">{{ ['deposit' => '💰', 'data' => '📶', 'airtime' => '📱', 'cable' => '📺', 'electricity' => '⚡', 'education' => '🎓', 'adjustment' => '🛠️'][$tx->service_type] ?? '🧾' }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-slate-700 dark:text-slate-200">
                                {{ $tx->user?->name }} <span class="font-normal text-slate-400">·</span> <span class="capitalize">{{ $tx->service_type }}</span>
                            </p>
                            <p class="ss-num text-[10px] text-slate-400">{{ $tx->reference }} · {{ $tx->created_at->format('d M H:i') }}</p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="ss-num text-sm font-extrabold text-slate-800 dark:text-white">₦{{ number_format((float) ($tx->service_type === 'deposit' ? $tx->amount : $tx->total_debited), 2) }}</p>
                            <p class="text-[9px] font-extrabold uppercase {{ $tx->status === 'successful' ? 'text-accent-500' : ($tx->status === 'pending' ? 'text-amber-500' : 'text-rose-500') }}">{{ $tx->status }}</p>
                        </div>
                    </a>
                @endforeach
                @if ($recent->isEmpty())
                    <p class="py-8 text-center text-sm text-slate-400">No transactions yet.</p>
                @endif
            </div>
        </div>

        <!-- Integration status -->
        <div class="space-y-4">
            <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">PaymentPoint gateway</p>
                @if ($gateway)
                    <div class="mt-2 flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full {{ $gateway->isLive() ? 'bg-accent-500' : 'bg-amber-400' }}"></span>
                        <p class="text-xs font-bold {{ $gateway->isLive() ? 'text-accent-600' : 'text-amber-500' }}">
                            {{ $gateway->isLive() ? 'LIVE mode' : 'Sandbox mode' }}
                        </p>
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400">{{ $gateway->base_url }}</p>
                    <a href="{{ route('admin.gateways.index') }}" class="mt-3 block rounded-xl bg-brand-800 py-2 text-center text-xs font-bold text-white hover:bg-brand-900">Manage gateways →</a>
                @else
                    <p class="mt-2 text-xs text-slate-400">No gateway configured yet.</p>
                    <a href="{{ route('admin.gateways.index') }}" class="mt-3 block rounded-xl bg-accent-500 py-2 text-center text-xs font-bold text-white">Add PaymentPoint →</a>
                @endif
            </div>

            <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">VTU providers</p>
                <p class="mt-1 text-xs text-slate-400">{{ $stats['live_providers'] }} live · {{ $stats['providers'] - $stats['live_providers'] }} sandbox · {{ $stats['services'] }} active services</p>
                <a href="{{ route('admin.providers.index') }}" class="mt-3 block rounded-xl bg-brand-800 py-2 text-center text-xs font-bold text-white hover:bg-brand-900">Manage providers →</a>
            </div>
        </div>
    </div>
</div>
@endsection
