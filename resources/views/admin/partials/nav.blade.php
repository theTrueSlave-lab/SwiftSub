{{-- Admin navigation — shared by the desktop sidebar AND the mobile drawer
     (edit links once here and both render). --}}
@php($pendingKyc = \App\Models\KycRequest::where('status', 'pending')->count())
<nav class="ss-scroll flex-1 space-y-5 overflow-y-auto px-3 py-5">
    <div class="space-y-1">
        <p class="px-3 pb-1 text-[11px] font-bold uppercase tracking-[0.15em] text-[var(--ss-muted)]">Overview</p>
        <x-nav-item href="{{ route('admin.dashboard') }}" pattern="admin.dashboard" icon="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z">Dashboard</x-nav-item>
    </div>
    <div class="space-y-1">
        <p class="px-3 pb-1 text-[11px] font-bold uppercase tracking-[0.15em] text-[var(--ss-muted)]">Operations</p>
        <x-nav-item href="{{ route('admin.users.index') }}" pattern="admin.users.*" icon="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-6.93M16 3.13a4 4 0 010 7.75">Users &amp; Wallets</x-nav-item>
        <x-nav-item href="{{ route('admin.services.index') }}" pattern="admin.services.*" icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V6m0 12v-2m9-4a9 9 0 11-18 0 9 9 0 0118 0z">Services &amp; Pricing</x-nav-item>
        <x-nav-item href="{{ route('admin.transactions.index') }}" pattern="admin.transactions.*" icon="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4">All Transactions</x-nav-item>
        <x-nav-item href="{{ route('admin.kyc.index') }}" pattern="admin.kyc.*" icon="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z">
            Tier Requests
            @if($pendingKyc)<span class="ml-1 rounded-full bg-[var(--ss-warning-fill)] px-1.5 text-[11px] font-extrabold text-[var(--ss-on-warning)]">{{ $pendingKyc }}</span>@endif
        </x-nav-item>
        <x-nav-item href="{{ route('admin.tickets.index') }}" pattern="admin.tickets.*" icon="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z">Support Tickets</x-nav-item>
        <x-nav-item href="{{ route('admin.notifications.index') }}" pattern="admin.notifications.*" icon="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.66V5a2 2 0 10-4 0v.34A6 6 0 006 11v3.2c0 .53-.2 1.04-.57 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9">Notifications</x-nav-item>
    </div>
    <div class="space-y-1">
        <p class="px-3 pb-1 text-[11px] font-bold uppercase tracking-[0.15em] text-[var(--ss-muted)]">Finance</p>
        <x-nav-item href="{{ route('admin.finance.dashboard') }}" pattern="admin.finance.*" icon="M3 3h18v4H3V3zm0 7h18v4H3v-4zm0 7h18v4H3v-4z">Finance Dashboard</x-nav-item>
        <x-nav-item href="{{ route('admin.expenses.index') }}" pattern="admin.expenses.*" icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V6m0 12v-2m9-4a9 9 0 11-18 0 9 9 0 0118 0z">Expenses</x-nav-item>
        <x-nav-item href="{{ route('admin.reconciliation.index') }}" pattern="admin.reconciliation.*" icon="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4">Reconciliation</x-nav-item>
    </div>
    <div class="space-y-1">
        <p class="px-3 pb-1 text-[11px] font-bold uppercase tracking-[0.15em] text-[var(--ss-muted)]">Integrations</p>
        <x-nav-item href="{{ route('admin.providers.index') }}" pattern="admin.providers.*" icon="M5 12a7 7 0 017-7m-7 7a7 7 0 017 7m-7-7h14m-7-7a7 7 0 017 7m-7-7a7 7 0 017 7">API Providers</x-nav-item>
        <x-nav-item href="{{ route('admin.providers.funding.index') }}" pattern="admin.providers.funding.*" icon="M3 6.5A2.5 2.5 0 015.5 4h13A2.5 2.5 0 0121 6.5v11A2.5 2.5 0 0118.5 20h-13A2.5 2.5 0 013 17.5v-11zM7 8h10M7 12h10M7 16h6">Live Balances</x-nav-item>
        <x-nav-item href="{{ route('admin.routing.index') }}" pattern="admin.routing.*" icon="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4">Data Routing</x-nav-item>
        <x-nav-item href="{{ route('admin.gateways.index') }}" pattern="admin.gateways.*" icon="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z">Payment Gateways</x-nav-item>
        <x-nav-item href="{{ route('admin.referrals.index') }}" pattern="admin.referrals.*" icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1">Referrals</x-nav-item>
        <x-nav-item href="{{ route('admin.settings.index') }}" pattern="admin.settings.*" icon="M10.325 4.317a1.724 1.724 0 012.573-1.066M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.66V5a2 2 0 10-4 0v.34A6 6 0 006 11v3.2c0 .53-.2 1.04-.57 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1h6z">Settings</x-nav-item>
    </div>
</nav>
