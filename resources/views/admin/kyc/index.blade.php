@extends('admin.layouts.admin')

@section('title', 'Tier Upgrade Requests')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-slate-800 dark:text-white">Tier Upgrade Requests</h1>
            <p class="text-xs text-slate-400">Users submit BVN/NIN → you approve or reject. Tier granted <b>only</b> on approval (Tier 3 = reseller API access).</p>
        </div>
        <form method="GET" class="flex gap-2">
            <select name="status" class="rounded-xl border-0 bg-white px-3 py-2.5 text-xs font-bold shadow-card dark:bg-slate-900">
                <option value="">All ({{ array_sum($counts) }})</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending ({{ $counts['pending'] }})</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved ({{ $counts['approved'] }})</option>
                <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected ({{ $counts['rejected'] }})</option>
            </select>
            <button class="rounded-xl bg-brand-800 px-4 py-2.5 text-xs font-bold text-white">Filter</button>
        </form>
    </div>

    @if (session('admin.success'))
        <div class="rounded-2xl bg-accent-50 px-4 py-3 text-xs font-bold text-accent-600 dark:bg-accent-500/10">{{ session('admin.success') }}</div>
    @endif
    @if (session('admin.error'))
        <div class="rounded-2xl bg-rose-50 px-4 py-3 text-xs font-bold text-rose-500 dark:bg-rose-500/10">{{ session('admin.error') }}</div>
    @endif

    @forelse ($requests as $r)
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full px-2 py-px text-[9px] font-extrabold uppercase
                    {{ $r->status === 'pending' ? 'bg-amber-100 text-amber-600' : ($r->status === 'approved' ? 'bg-accent-50 text-accent-600' : 'bg-rose-100 text-rose-500') }}">{{ $r->status }}</span>
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">
                    {{ $r->user?->name }} → <span class="text-accent-500">TIER {{ $r->requested_tier }}</span>
                    <span class="text-xs font-normal text-slate-400">via {{ $r->identity_type }} ({{ $r->provider }})</span>
                </p>
                <span class="ml-auto text-[10px] text-slate-400">#{{ $r->id }} · {{ $r->created_at->format('d M Y, H:i') }}</span>
            </div>

            <div class="mt-2 grid gap-1 text-xs text-slate-500 sm:grid-cols-3 dark:text-slate-300">
                <p><span class="font-bold">User:</span> {{ $r->user?->email }} · {{ $r->user?->phone }}</p>
                <p><span class="font-bold">Current tier:</span> {{ $r->user?->tier_level }}</p>
                @if ($r->reviewed_at)
                    <p><span class="font-bold">Reviewed by:</span> {{ $r->reviewer?->name }} · {{ $r->reviewed_at->format('d M H:i') }}</p>
                @endif
            </div>
            @if ($r->status === 'rejected' && $r->rejection_reason)
                <p class="mt-2 rounded-xl bg-rose-50 px-3 py-2 text-[11px] font-semibold text-rose-500 dark:bg-rose-500/10">Reason: {{ $r->rejection_reason }}</p>
            @endif

            @if ($r->status === 'pending')
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('admin.kyc.approve', $r) }}">
                        @csrf
                        <button class="rounded-xl bg-accent-500 px-5 py-2.5 text-xs font-bold text-white hover:bg-accent-600">✓ Approve → Tier {{ $r->requested_tier }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.kyc.reject', $r) }}" class="flex flex-1 gap-2">
                        @csrf
                        <input name="reason" required maxlength="190" placeholder="Rejection reason (user will see this)…"
                               class="min-w-[180px] flex-1 rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-rose-400 dark:bg-slate-800">
                        <button class="rounded-xl bg-rose-500 px-5 py-2.5 text-xs font-bold text-white hover:bg-rose-600">✗ Reject</button>
                    </form>
                    <a href="{{ route('admin.users.show', $r->user) }}" class="rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-500 dark:bg-slate-800">User file →</a>
                </div>
            @endif
        </div>
    @empty
        <div class="rounded-3xl border border-dashed border-slate-300 p-10 text-center dark:border-slate-700">
            <p class="text-sm font-bold text-slate-600 dark:text-slate-300">No KYC requests yet 🎉</p>
        </div>
    @endforelse

    <div>{{ $requests->links() }}</div>
</div>
@endsection
