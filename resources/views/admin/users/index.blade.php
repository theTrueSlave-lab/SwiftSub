@extends('admin.layouts.admin')

@section('title', 'Users & Wallets')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-[var(--ss-ink)]">Users &amp; Wallets</h1>
            <p class="text-xs text-[var(--ss-body)]">Credit/debit wallets, tiers, PINs and account status.</p>
        </div>
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, email or phone…"
                   class="rounded-xl border-0 bg-[var(--ss-surface)] px-4 py-2.5 text-xs shadow-card outline-none">
            <select name="status" class="rounded-xl border-0 bg-[var(--ss-surface)] px-3 py-2.5 text-xs font-bold shadow-card">
                <option value="">All statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Deactivated</option>
            </select>
            <button class="rounded-xl bg-[var(--ss-brand)] px-4 py-2.5 text-xs font-bold text-[var(--ss-on-brand)] min-h-11">Search</button>
        </form>
    </div>

    <x-ui.table-region label="Users and wallets">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="bg-[var(--ss-surface-2)] text-[11px] font-bold uppercase tracking-wider text-[var(--ss-body)]">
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
                <tbody class="divide-y divide-[var(--ss-border)]">
                    @foreach ($users as $u)
                        <tr class="hover:bg-[var(--ss-surface-2)]">
                            <td class="px-5 py-3">
                                <p class="font-bold text-[var(--ss-ink)]">
                                    {{ $u->name }}
                                    @if ($u->is_admin)<span class="ml-1 rounded bg-[var(--ss-brand)] px-1.5 py-px text-[11px] font-extrabold text-[var(--ss-on-brand)]">ADMIN</span>@endif
                                </p>
                                <p class="text-[11px] text-[var(--ss-body)]">{{ $u->email }}</p>
                            </td>
                            <td class="ss-num px-5 py-3 text-xs text-[var(--ss-muted)]">{{ $u->phone }}</td>
                            <td class="px-5 py-3"><span class="rounded bg-[var(--ss-brand)] px-1.5 py-px text-[11px] font-extrabold text-[var(--ss-on-brand)]">TIER {{ $u->tier_level }}</span></td>
                            <td class="ss-num px-5 py-3 text-right font-extrabold text-[var(--ss-primary-ink)]">₦{{ number_format((float) ($u->wallet?->main_balance ?? 0), 2) }}</td>
                            <td class="ss-num px-5 py-3 text-right text-xs text-[var(--ss-body)]">{{ $u->transactions_count }}</td>
                            <td class="px-5 py-3">
                                <x-ui.status-pill :status="$u->is_active ? 'successful' : 'failed'" />
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('admin.users.show', $u) }}" class="ss-table-action bg-[var(--ss-surface-2)] text-[var(--ss-body)] hover:bg-[var(--ss-surface-3)]">Manage</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
    </x-ui.table-region>

    <x-ui.pagination :paginator="$users" />
</div>
@endsection
