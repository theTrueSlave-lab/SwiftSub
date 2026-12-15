@extends('admin.layouts.admin')

@section('title', 'Manage '.$user->name)

@section('content')
<div class="space-y-5">
    <a href="{{ route('admin.users.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-[var(--ss-body)] hover:text-[var(--ss-primary-ink)]">← All users</a>

    <!-- Profile + wallet -->
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card lg:col-span-2">
            <div class="flex flex-wrap items-center gap-4">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[var(--ss-brand)] text-xl font-extrabold text-[var(--ss-on-brand)]">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-base font-extrabold text-[var(--ss-ink)]">{{ $user->name }}</p>
                    <p class="truncate text-xs text-[var(--ss-body)]">{{ $user->email }} · {{ $user->phone }}</p>
                    <div class="mt-1.5 flex flex-wrap items-center gap-2">
                        <span class="rounded bg-[var(--ss-brand)] px-1.5 py-px text-[11px] font-extrabold text-[var(--ss-on-brand)]">TIER {{ $user->tier_level }}</span>
                        <x-ui.status-pill :status="$user->is_active ? 'successful' : 'failed'" />
                        @unless ($user->hasVerifiedEmail())
                            <span class="rounded-full bg-[var(--ss-warning-soft)] px-2 py-px text-[11px] font-extrabold uppercase text-[var(--ss-warning-ink)]">email unverified</span>
                        @endunless
                        <span class="text-[11px] text-[var(--ss-body)]">Joined {{ $user->created_at->format('d M Y') }}</span>
                    </div>
                </div>
                <div class="text-right">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ss-body)]">Main wallet</p>
                    <p class="ss-num text-2xl font-extrabold text-[var(--ss-primary-ink)]">₦{{ number_format((float) ($user->wallet?->main_balance ?? 0), 2) }}</p>
                    <p class="ss-num text-[11px] text-[var(--ss-body)]">Earnings ₦{{ number_format((float) ($user->wallet?->earning_balance ?? 0), 2) }} · v{{ $user->wallet?->version ?? 0 }}</p>
                </div>
            </div>

            @if ($account)
                <div class="mt-4 flex flex-wrap items-center gap-3 rounded-2xl bg-[var(--ss-surface-2)] px-4 py-3">
                    <span class="text-lg">🏦</span>
                    <p class="text-xs font-semibold text-[var(--ss-body)]">
                        PaymentPoint DVA:
                        <span class="ss-num font-extrabold text-[var(--ss-primary-ink)]">{{ $account->account_number }}</span>
                        · {{ $account->bank_name }} · {{ $account->account_name }}
                    </p>
                </div>
            @endif

            <div class="mt-4 flex flex-wrap gap-2">
                @unless ($user->hasVerifiedEmail())
                    <form method="POST" action="{{ route('admin.users.resend-verification', $user) }}">@csrf
                        <button class="min-h-11 rounded-xl bg-[var(--ss-warning-soft)] px-4 py-2 text-xs font-bold text-[var(--ss-warning-ink)] hover:bg-[var(--ss-warning-soft)]">
                            ✉️ Re-send verification email
                        </button>
                    </form>
                @endunless
                <form method="POST" action="{{ route('admin.users.toggle', $user) }}">@csrf
                    <button class="min-h-11 rounded-xl px-4 py-2 text-xs font-bold {{ $user->is_active ? 'bg-[var(--ss-danger-soft)] text-[var(--ss-danger-ink)] hover:bg-[var(--ss-danger-soft)]' : 'bg-[var(--ss-primary)] text-[var(--ss-on-primary)] hover:bg-[var(--ss-primary-hover)]' }}">
                        {{ $user->is_active ? 'Deactivate account' : 'Activate account' }}
                    </button>
                </form>
            </div>
        </div>

        <!-- Adjust wallet -->
        <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
            <p class="text-sm font-extrabold text-[var(--ss-ink)]">Adjust wallet</p>
            <p class="text-[11px] text-[var(--ss-body)]">Locks the wallet row, writes an immutable ledger entry + adjustment transaction.</p>
            <form method="POST" action="{{ route('admin.users.wallet', $user) }}" class="mt-3 space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl border-2 px-3 py-2.5 text-xs font-bold text-[var(--ss-body)]">
                        <input type="radio" name="direction" value="credit" checked class="accent-[var(--ss-primary)]"> Credit
                    </label>
                    <label class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl border-2 px-3 py-2.5 text-xs font-bold text-[var(--ss-body)]">
                        <input type="radio" name="direction" value="debit" class="accent-[var(--ss-danger)]"> Debit
                    </label>
                </div>
                <input type="number" name="amount" step="0.01" min="1" required placeholder="Amount (₦)"
                       class="ss-num w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-4 py-3 text-sm font-bold outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
                <input type="text" name="reason" required placeholder="Reason (audited in ledger)"
                       class="w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
                @if ($errors->has('amount')) <p class="text-[11px] font-semibold text-[var(--ss-danger-ink)]">{{ $errors->first('amount') }}</p> @endif
                <button class="min-h-11 w-full rounded-xl bg-[var(--ss-brand)] py-3 text-sm font-bold text-[var(--ss-on-brand)] hover:bg-[var(--ss-brand-hover)]">Apply adjustment</button>
            </form>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <!-- Tier + PIN -->
        <div class="space-y-4">
            <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">KYC tier</p>
                <form method="POST" action="{{ route('admin.users.tier', $user) }}" class="mt-3 flex gap-2">
                    @csrf
                    <select name="tier" class="flex-1 rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold outline-none">
                        @foreach ([1, 2, 3] as $t)
                            <option value="{{ $t }}" {{ $user->tier_level === $t ? 'selected' : '' }}>Tier {{ $t }}</option>
                        @endforeach
                    </select>
                    <button class="min-h-11 rounded-xl bg-[var(--ss-brand)] px-4 py-2.5 text-xs font-bold text-[var(--ss-on-brand)]">Set</button>
                </form>
            </div>

            <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
                <p class="text-sm font-extrabold text-[var(--ss-ink)]">Reset transaction PIN</p>
                <form method="POST" action="{{ route('admin.users.pin', $user) }}" class="mt-3 flex gap-2">
                    @csrf
                    <input type="text" name="transaction_pin" maxlength="4" inputmode="numeric" pattern="\d{4}" required placeholder="New PIN"
                           class="ss-num w-24 rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-center text-sm font-bold tracking-widest outline-none">
                    <input type="hidden" name="transaction_pin_confirmation" value="" id="pin-confirm">
                    <button class="min-h-11 flex-1 rounded-xl bg-[var(--ss-brand)] text-xs font-bold text-[var(--ss-on-brand)]" onclick="document.getElementById('pin-confirm').value=this.form.elements['transaction_pin'].value">Reset PIN</button>
                </form>
                <form method="POST" action="{{ route('admin.users.unlock-pin', $user) }}" class="mt-2">
                    @csrf
                    <button class="min-h-11 w-full rounded-xl bg-[var(--ss-warning-soft)] py-2.5 text-xs font-bold text-[var(--ss-warning-ink)] hover:bg-[var(--ss-warning-soft)]">
                        🔓 Clear PIN lockout (attempts + 15-min lock)
                    </button>
                </form>
            </div>
        </div>

        <!-- Recent transactions -->
        <div class="overflow-hidden rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] shadow-card lg:col-span-2">
            <p class="border-b border-[var(--ss-border)] px-5 py-3.5 text-sm font-extrabold text-[var(--ss-ink)]">Recent transactions</p>
            <div class="ss-scroll max-h-96 divide-y divide-[var(--ss-border)] overflow-y-auto">
                @forelse ($transactions as $tx)
                    <a href="{{ route('admin.transactions.show', $tx) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-[var(--ss-surface-2)]">
                        <span class="text-base">{{ ['deposit' => '💰', 'data' => '📶', 'airtime' => '📱', 'cable' => '📺', 'electricity' => '⚡', 'education' => '🎓', 'adjustment' => '🛠️'][$tx->service_type] ?? '🧾' }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold capitalize text-[var(--ss-ink)]">{{ $tx->service_type }}</p>
                            <p class="ss-num text-[11px] text-[var(--ss-body)]">{{ $tx->reference }} · {{ $tx->created_at->format('d M H:i') }}</p>
                        </div>
                        <p class="ss-num text-xs font-extrabold text-[var(--ss-ink)]">₦{{ number_format((float) $tx->amount, 2) }}</p>
                        <x-ui.status-pill :status="$tx->status" />
                    </a>
                @empty
                    <p class="py-8 text-center text-sm text-[var(--ss-body)]">No transactions.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Ledger -->
    <div class="overflow-hidden rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] shadow-card">
        <p class="border-b border-[var(--ss-border)] px-5 py-3.5 text-sm font-extrabold text-[var(--ss-ink)]">Wallet ledger (immutable)</p>
        <x-ui.table-region label="Wallet ledger" class="rounded-none border-0">
            <table class="w-full min-w-[680px] text-left text-xs">
                <thead class="bg-[var(--ss-surface-2)] text-[11px] font-bold uppercase tracking-wider text-[var(--ss-body)]">
                    <tr><th class="px-5 py-2.5">Type</th><th class="px-5 py-2.5">Amount</th><th class="px-5 py-2.5">Before → After</th><th class="px-5 py-2.5">Description</th><th class="px-5 py-2.5">Date</th></tr>
                </thead>
                <tbody class="divide-y divide-[var(--ss-border)]">
                    @forelse ($ledger as $e)
                        <tr>
                            <td class="px-5 py-2.5"><span class="rounded px-2 py-px text-[11px] font-extrabold uppercase {{ $e->type === 'credit' ? 'bg-[var(--ss-primary-soft)] text-[var(--ss-primary-ink)]' : 'bg-[var(--ss-danger-soft)] text-[var(--ss-danger-ink)]' }}">{{ $e->type }}</span></td>
                            <td class="ss-num px-5 py-2.5 font-extrabold">₦{{ number_format((float) $e->amount, 2) }}</td>
                            <td class="ss-num px-5 py-2.5 text-[var(--ss-body)]">₦{{ number_format((float) $e->balance_before, 2) }} → ₦{{ number_format((float) $e->balance_after, 2) }}</td>
                            <td class="px-5 py-2.5 text-[var(--ss-muted)]">{{ $e->description }}</td>
                            <td class="px-5 py-2.5 text-[var(--ss-body)]">{{ $e->created_at->format('d M H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-[var(--ss-body)]">No ledger entries.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-ui.table-region>
    </div>
</div>
@endsection
