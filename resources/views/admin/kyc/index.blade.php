@extends('admin.layouts.admin')

@section('title', 'Tier Upgrade Requests')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-[var(--ss-ink)]">Tier Upgrade Requests</h1>
            <p class="text-xs text-[var(--ss-body)]">Users submit BVN/NIN → you approve or reject. Tier granted <b>only</b> on approval (Tier 3 = reseller API access).</p>
        </div>
        <form method="GET" class="flex gap-2">
            <select name="status" class="rounded-xl border-0 bg-[var(--ss-surface)] px-3 py-2.5 text-xs font-bold shadow-card">
                <option value="">All ({{ array_sum($counts) }})</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending ({{ $counts['pending'] }})</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved ({{ $counts['approved'] }})</option>
                <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected ({{ $counts['rejected'] }})</option>
            </select>
            <button class="rounded-xl bg-[var(--ss-brand)] px-4 py-2.5 text-xs font-bold text-[var(--ss-on-brand)] min-h-11">Filter</button>
        </form>
    </div>

    @if (session('admin.success'))
        <div class="rounded-2xl bg-[var(--ss-primary-soft)] px-4 py-3 text-xs font-bold text-[var(--ss-primary-ink)]">{{ session('admin.success') }}</div>
    @endif
    @if (session('admin.error'))
        <div class="rounded-2xl bg-[var(--ss-danger-soft)] px-4 py-3 text-xs font-bold text-[var(--ss-danger-ink)]">{{ session('admin.error') }}</div>
    @endif

    @forelse ($requests as $r)
        <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.status-pill :status="$r->status === 'approved' ? 'successful' : ($r->status === 'rejected' ? 'failed' : 'pending')" />
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">
                    {{ $r->user?->name }} → <span class="text-[var(--ss-primary-ink)]">TIER {{ $r->requested_tier }}</span>
                    <span class="text-xs font-normal text-[var(--ss-body)]">via {{ $r->identity_type }} ({{ $r->provider }})</span>
                </p>
                <span class="ml-auto text-[11px] text-[var(--ss-body)]">#{{ $r->id }} · {{ $r->created_at->format('d M Y, H:i') }}</span>
            </div>

            <div class="mt-2 grid gap-1 text-xs text-[var(--ss-muted)] sm:grid-cols-3">
                <p><span class="font-bold">User:</span> {{ $r->user?->email }} · {{ $r->user?->phone }}</p>
                <p><span class="font-bold">Current tier:</span> {{ $r->user?->tier_level }}</p>
                @if ($r->reviewed_at)
                    <p><span class="font-bold">Reviewed by:</span> {{ $r->reviewer?->name }} · {{ $r->reviewed_at->format('d M H:i') }}</p>
                @endif
            </div>
            @if ($r->status === 'rejected' && $r->rejection_reason)
                <p class="mt-2 rounded-xl bg-[var(--ss-danger-soft)] px-3 py-2 text-[11px] font-semibold text-[var(--ss-danger-ink)]">Reason: {{ $r->rejection_reason }}</p>
            @endif

            @if ($r->status === 'pending')
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('admin.kyc.approve', $r) }}">
                        @csrf
                        <button class="rounded-xl bg-[var(--ss-primary)] px-5 py-2.5 min-h-11 text-xs font-bold text-[var(--ss-on-primary)] hover:bg-[var(--ss-primary-hover)]">✓ Approve → Tier {{ $r->requested_tier }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.kyc.reject', $r) }}" class="flex flex-1 gap-2">
                        @csrf
                        <input name="reason" required maxlength="190" placeholder="Rejection reason (user will see this)…"
                               class="min-w-[180px] flex-1 rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-[var(--ss-danger)]">
                        <button class="rounded-xl bg-[var(--ss-danger)] px-5 py-2.5 min-h-11 text-xs font-bold text-[var(--ss-on-danger)] hover:bg-[var(--ss-danger-hover)]">✗ Reject</button>
                    </form>
                    <a href="{{ route('admin.users.show', $r->user) }}" class="inline-flex min-h-11 items-center rounded-xl bg-[var(--ss-surface-2)] px-4 py-2.5 text-xs font-bold text-[var(--ss-muted)]">User file →</a>
                </div>
            @endif
        </div>
    @empty
        <div class="rounded-3xl border border-dashed border-[var(--ss-border-strong)] p-10 text-center">
            <p class="text-sm font-bold text-[var(--ss-body)]">No KYC requests yet 🎉</p>
        </div>
    @endforelse

    <div><x-ui.pagination :paginator="$requests" /></div>
</div>
@endsection
