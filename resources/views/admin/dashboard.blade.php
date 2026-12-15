@extends('admin.layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-5">

    <!-- Stat cards -->
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['Users', number_format($stats['users']), $stats['active_users'].' active', '👥', 'bg-[var(--ss-surface-2)] text-[var(--ss-primary-ink)]'],
            ['Wallet Float', '₦'.number_format($stats['wallet_float'], 2), '₦'.number_format($stats['earning_float'], 2).' earnings pool', '💰', 'bg-[var(--ss-primary-soft)] text-[var(--ss-primary-ink)]'],
            ['Purchase Volume', '₦'.number_format($stats['volume'], 2), '₦'.number_format($stats['deposits'], 2).' funded via gateway', '📈', 'bg-[var(--ss-trust-soft)] text-[var(--ss-trust-ink)]'],
            ['Success Rate', $successRate.'%', $stats['successful'].' ok · '.$stats['failed'].' failed', '🎯', 'bg-[var(--ss-warning-soft)] text-[var(--ss-warning-ink)]'],
        ] as [$label, $value, $sub, $icon, $tone])
            <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-4 shadow-card">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold uppercase tracking-wider text-[var(--ss-body)]">{{ $label }}</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl {{ $tone }} text-sm">{{ $icon }}</span>
                </div>
                <p class="ss-num mt-2 truncate text-xl font-extrabold text-[var(--ss-ink)]">{{ $value }}</p>
                <p class="ss-num mt-0.5 truncate text-xs text-[var(--ss-body)]">{{ $sub }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <!-- 7-day activity -->
        <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card lg:col-span-2">
            <p class="text-sm font-extrabold text-[var(--ss-ink)]">Last 7 days</p>
            <p class="text-[11px] text-[var(--ss-body)]">Transactions per day (successful volume in ₦)</p>
            @php($maxCnt = max(1, $daily->max('cnt')))
            <div class="mt-4 flex h-40 items-end gap-2">
                @foreach ($daily as $d)
                    <div class="flex flex-1 flex-col items-center gap-1.5">
                        <span class="ss-num text-xs font-bold text-[var(--ss-body)]">{{ $d->cnt }}</span>
                        <div class="w-full rounded-t-lg bg-gradient-to-t from-[var(--ss-brand)] to-[var(--ss-primary)] transition-all" style="height: {{ max(6, (int) ($d->cnt / $maxCnt * 100)) }}%"></div>
                        <span class="text-xs font-semibold text-[var(--ss-body)]">{{ \Carbon\Carbon::parse($d->day)->format('D') }}</span>
                    </div>
                @endforeach
                @if ($daily->isEmpty())
                    <p class="m-auto text-sm text-[var(--ss-body)]">No activity yet.</p>
                @endif
            </div>
        </div>

        <!-- Volume by service -->
        <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
            <p class="text-sm font-extrabold text-[var(--ss-ink)]">30-day volume by service</p>
            <div class="mt-4 space-y-3">
                @foreach ($byService as $row)
                    @php($total = max(1, $byService->sum('volume')))
                    <div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold capitalize text-[var(--ss-body)]">{{ $row->service_type }}</span>
                            <span class="ss-num font-extrabold text-[var(--ss-primary-ink)]">₦{{ number_format((float) $row->volume, 2) }}</span>
                        </div>
                        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-[var(--ss-surface-2)]">
                            <div class="ss-meter-fill h-full" style="width: {{ (int) ($row->volume / $total * 100) }}%"></div>
                        </div>
                        <p class="mt-0.5 text-xs text-[var(--ss-body)]">{{ $row->cnt }} transactions</p>
                    </div>
                @endforeach
                @if ($byService->isEmpty())
                    <p class="py-6 text-center text-sm text-[var(--ss-body)]">No purchases in the last 30 days.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <!-- Recent transactions -->
        <div class="overflow-hidden rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] shadow-card lg:col-span-2">
            <div class="flex items-center justify-between border-b border-[var(--ss-border)] px-5 py-4">
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">Recent transactions</p>
                <a href="{{ route('admin.transactions.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-[var(--ss-primary-ink)] hover:underline">View all →</a>
            </div>
            <div class="divide-y divide-[var(--ss-border)]">
                @foreach ($recent as $tx)
                    <a href="{{ route('admin.transactions.show', $tx) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-[var(--ss-surface-2)]">
                        <span class="text-lg">{{ ['deposit' => '💰', 'data' => '📶', 'airtime' => '📱', 'cable' => '📺', 'electricity' => '⚡', 'education' => '🎓', 'adjustment' => '🛠️'][$tx->service_type] ?? '🧾' }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-[var(--ss-ink)]">
                                {{ $tx->user?->name }} <span class="font-normal text-[var(--ss-body)]">·</span> <span class="capitalize">{{ $tx->service_type }}</span>
                            </p>
                            <p class="ss-num text-xs text-[var(--ss-body)]">{{ $tx->reference }} · {{ $tx->created_at->format('d M H:i') }}</p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="ss-num text-sm font-extrabold text-[var(--ss-ink)]">₦{{ number_format((float) ($tx->service_type === 'deposit' ? $tx->amount : $tx->total_debited), 2) }}</p>
                            <x-ui.status-pill :status="$tx->status" />
                        </div>
                    </a>
                @endforeach
                @if ($recent->isEmpty())
                    <p class="py-8 text-center text-sm text-[var(--ss-body)]">No transactions yet.</p>
                @endif
            </div>
        </div>

        <!-- Integration status -->
        <div class="space-y-4">
            <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">PaymentPoint gateway</p>
                @if ($gateway)
                    <div class="mt-2 flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full {{ $gateway->isLive() ? 'bg-[var(--ss-primary)]' : 'bg-[var(--ss-warning-fill)]' }}"></span>
                        <p class="text-xs font-bold {{ $gateway->isLive() ? 'text-[var(--ss-primary-ink)]' : 'text-[var(--ss-warning-ink)]' }}">
                            {{ $gateway->isLive() ? 'LIVE mode' : 'Sandbox mode' }}
                        </p>
                    </div>
                    <p class="mt-1 text-[11px] text-[var(--ss-body)]">{{ $gateway->base_url }}</p>
                    <a href="{{ route('admin.gateways.index') }}" class="mt-3 block rounded-xl bg-[var(--ss-brand)] min-h-11 py-2 text-center inline-flex w-full items-center justify-center text-xs font-bold text-[var(--ss-on-brand)] hover:bg-[var(--ss-brand-hover)]">Manage gateways →</a>
                @else
                    <p class="mt-2 text-xs text-[var(--ss-body)]">No gateway configured yet.</p>
                    <a href="{{ route('admin.gateways.index') }}" class="mt-3 block rounded-xl bg-[var(--ss-primary)] min-h-11 py-2 text-center inline-flex w-full items-center justify-center text-xs font-bold text-[var(--ss-on-primary)]">Add PaymentPoint →</a>
                @endif
            </div>

            <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">VTU providers</p>
                <p class="mt-1 text-xs text-[var(--ss-body)]">{{ $stats['live_providers'] }} live · {{ $stats['providers'] - $stats['live_providers'] }} sandbox · {{ $stats['services'] }} active services</p>
                <a href="{{ route('admin.providers.index') }}" class="mt-3 block rounded-xl bg-[var(--ss-brand)] min-h-11 py-2 text-center inline-flex w-full items-center justify-center text-xs font-bold text-[var(--ss-on-brand)] hover:bg-[var(--ss-brand-hover)]">Manage providers →</a>
            </div>
        </div>
    </div>
</div>
@endsection
