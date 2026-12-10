@extends('admin.layouts.admin')

@section('title', 'Users & Wallets')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-slate-800 dark:text-white">Users &amp; Wallets</h1>
            <p class="text-xs text-[var(--color-body)]">Credit/debit wallets, tiers, PINs and account status.</p>
        </div>
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, email or phone…"
                   class="rounded-xl border-0 bg-white px-4 py-2.5 text-xs shadow-card outline-none dark:bg-slate-900">
            <select name="status" class="rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold shadow-card dark:bg-slate-900">
                <option value="">All statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Deactivated</option>
            </select>
            <button class="rounded-xl bg-brand-800 px-4 py-2.5 text-xs font-bold text-white">Search</button>
        </form>
    </div>

    <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="ss-scroll overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)] dark:bg-slate-800/80">
                    <tr>
                        <th class="px-5 py-3">User</th>
                        <th class="px-5 py-3">Phone</th>
                        <th class="px-5 py-3">Tier</th>
                        <th class="px-5 py-3 text-right">Main Wallet</th>
                        <th class="px-5 py-3 text-right">Txns</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($users as $u)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                            <td class="px-5 py-3">
                                <p class="font-bold text-slate-700 dark:text-slate-200">
                                    {{ $u->name }}
                                    @if ($u->is_admin)<span class="ml-1 rounded bg-brand-800 px-1.5 py-px text-[8px] font-extrabold text-white">ADMIN</span>@endif
                                </p>
                                <p class="text-[11px] text-[var(--color-body)]">{{ $u->email }}</p>
                            </td>
                            <td class="ss-num px-5 py-3 text-xs text-slate-500 dark:text-[var(--color-body)]">{{ $u->phone }}</td>
                            <td class="px-5 py-3"><span class="rounded bg-brand-800 px-1.5 py-px text-[11px] font-extrabold text-white">TIER {{ $u->tier_level }}</span></td>
                            <td class="ss-num px-5 py-3 text-right font-extrabold text-accent-500 dark:text-accent-300">₦{{ number_format((float) ($u->wallet?->main_balance ?? 0), 2) }}</td>
                            <td class="ss-num px-5 py-3 text-right text-xs text-[var(--color-body)]">{{ $u->transactions_count }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2 py-px text-[11px] font-extrabold uppercase {{ $u->is_active ? 'bg-accent-50 text-accent-600' : 'bg-rose-100 text-rose-500' }} dark:bg-accent-500/15 dark:text-accent-300 dark:text-rose-300">
                                    {{ $u->is_active ? 'active' : 'disabled' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('admin.users.show', $u) }}" class="rounded-lg bg-slate-100 px-3 py-1.5 text-[11px] font-bold text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300">Manage</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{ $users->links() }}
</div>
@endsection
