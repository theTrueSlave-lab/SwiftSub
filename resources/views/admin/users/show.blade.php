@extends('admin.layouts.admin')

@section('title', 'Manage '.$user->name)

@section('content')
<div class="space-y-5">
    <a href="{{ route('admin.users.index') }}" class="text-xs font-bold text-[var(--color-body)] hover:text-brand-700 dark:hover:text-white">← All users</a>

    <!-- Profile + wallet -->
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card lg:col-span-2 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap items-center gap-4">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-600 to-brand-900 text-xl font-extrabold text-white">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-base font-extrabold text-slate-800 dark:text-white">{{ $user->name }}</p>
                    <p class="truncate text-xs text-[var(--color-body)]">{{ $user->email }} · {{ $user->phone }}</p>
                    <div class="mt-1.5 flex flex-wrap items-center gap-2">
                        <span class="rounded bg-brand-800 px-1.5 py-px text-[11px] font-extrabold text-white">TIER {{ $user->tier_level }}</span>
                        <span class="rounded-full px-2 py-px text-[11px] font-extrabold uppercase {{ $user->is_active ? 'bg-accent-50 text-accent-600' : 'bg-rose-100 text-rose-500' }} dark:bg-accent-500/15 dark:text-accent-300 dark:text-rose-300">{{ $user->is_active ? 'active' : 'disabled' }}</span>
                        @unless ($user->hasVerifiedEmail())
                            <span class="rounded-full bg-amber-100 px-2 py-px text-[11px] font-extrabold uppercase text-amber-600 dark:bg-amber-500/15 dark:text-amber-300">email unverified</span>
                        @endunless
                        <span class="text-[11px] text-[var(--color-body)]">Joined {{ $user->created_at->format('d M Y') }}</span>
                    </div>
                </div>
                <div class="text-right">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">Main wallet</p>
                    <p class="ss-num text-2xl font-extrabold text-accent-500 dark:text-accent-300">₦{{ number_format((float) ($user->wallet?->main_balance ?? 0), 2) }}</p>
                    <p class="ss-num text-[11px] text-[var(--color-body)]">Earnings ₦{{ number_format((float) ($user->wallet?->earning_balance ?? 0), 2) }} · v{{ $user->wallet?->version ?? 0 }}</p>
                </div>
            </div>

            @if ($account)
                <div class="mt-4 flex flex-wrap items-center gap-3 rounded-2xl bg-slate-50 px-4 py-3 dark:bg-slate-800/60">
                    <span class="text-lg">🏦</span>
                    <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                        PaymentPoint DVA:
                        <span class="ss-num font-extrabold text-brand-800 dark:text-brand-300">{{ $account->account_number }}</span>
                        · {{ $account->bank_name }} · {{ $account->account_name }}
                    </p>
                </div>
            @endif

            <div class="mt-4 flex flex-wrap gap-2">
                @unless ($user->hasVerifiedEmail())
                    <form method="POST" action="{{ route('admin.users.resend-verification', $user) }}">@csrf
                        <button class="rounded-xl bg-amber-100 px-4 py-2 text-xs font-bold text-amber-700 hover:bg-amber-200 dark:bg-amber-500/15 dark:text-amber-300">
                            ✉️ Re-send verification email
                        </button>
                    </form>
                @endunless
                <form method="POST" action="{{ route('admin.users.toggle', $user) }}">@csrf
                    <button class="rounded-xl px-4 py-2 text-xs font-bold {{ $user->is_active ? 'bg-rose-100 text-rose-600 hover:bg-rose-200' : 'bg-accent-500 text-white hover:bg-accent-600' }} dark:bg-rose-500/15 dark:text-rose-300">
                        {{ $user->is_active ? 'Deactivate account' : 'Activate account' }}
                    </button>
                </form>
            </div>
        </div>

        <!-- Adjust wallet -->
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm font-extrabold text-slate-800 dark:text-white">Adjust wallet</p>
            <p class="text-[11px] text-[var(--color-body)]">Locks the wallet row, writes an immutable ledger entry + adjustment transaction.</p>
            <form method="POST" action="{{ route('admin.users.wallet', $user) }}" class="mt-3 space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border-2 px-3 py-2.5 text-xs font-bold text-slate-600 dark:border-slate-700 dark:text-slate-300">
                        <input type="radio" name="direction" value="credit" checked class="accent-[#1fa55a]"> Credit
                    </label>
                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border-2 px-3 py-2.5 text-xs font-bold text-slate-600 dark:border-slate-700 dark:text-slate-300">
                        <input type="radio" name="direction" value="debit" class="accent-rose-500"> Debit
                    </label>
                </div>
                <input type="number" name="amount" step="0.01" min="1" required placeholder="Amount (₦)"
                       class="ss-num w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm font-bold outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                <input type="text" name="reason" required placeholder="Reason (audited in ledger)"
                       class="w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                @if ($errors->has('amount')) <p class="text-[11px] font-semibold text-rose-500 dark:text-rose-300">{{ $errors->first('amount') }}</p> @endif
                <button class="w-full rounded-xl bg-brand-800 py-3 text-sm font-bold text-white hover:bg-brand-900">Apply adjustment</button>
            </form>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <!-- Tier + PIN -->
        <div class="space-y-4">
            <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">KYC tier</p>
                <form method="POST" action="{{ route('admin.users.tier', $user) }}" class="mt-3 flex gap-2">
                    @csrf
                    <select name="tier" class="flex-1 rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold outline-none dark:bg-slate-800">
                        @foreach ([1, 2, 3] as $t)
                            <option value="{{ $t }}" {{ $user->tier_level === $t ? 'selected' : '' }}>Tier {{ $t }}</option>
                        @endforeach
                    </select>
                    <button class="rounded-xl bg-brand-800 px-4 py-2.5 text-xs font-bold text-white">Set</button>
                </form>
            </div>

            <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">Reset transaction PIN</p>
                <form method="POST" action="{{ route('admin.users.pin', $user) }}" class="mt-3 flex gap-2">
                    @csrf
                    <input type="text" name="transaction_pin" maxlength="4" inputmode="numeric" pattern="\d{4}" required placeholder="New PIN"
                           class="ss-num w-24 rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-center text-sm font-bold tracking-widest outline-none dark:bg-slate-800">
                    <input type="hidden" name="transaction_pin_confirmation" value="" id="pin-confirm">
                    <button class="flex-1 rounded-xl bg-brand-800 text-xs font-bold text-white" onclick="document.getElementById('pin-confirm').value=this.form.elements['transaction_pin'].value">Reset PIN</button>
                </form>
                <form method="POST" action="{{ route('admin.users.unlock-pin', $user) }}" class="mt-2">
                    @csrf
                    <button class="w-full rounded-xl bg-amber-100 py-2.5 text-xs font-bold text-amber-700 hover:bg-amber-200 dark:bg-amber-500/10 dark:text-amber-400">
                        🔓 Clear PIN lockout (attempts + 15-min lock)
                    </button>
                </form>
            </div>
        </div>

        <!-- Recent transactions -->
        <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card lg:col-span-2 dark:border-slate-800 dark:bg-slate-900">
            <p class="border-b border-slate-100 px-5 py-3.5 text-sm font-extrabold text-slate-800 dark:border-slate-800 dark:text-white">Recent transactions</p>
            <div class="ss-scroll max-h-96 divide-y divide-slate-100 overflow-y-auto dark:divide-slate-800">
                @forelse ($transactions as $tx)
                    <a href="{{ route('admin.transactions.show', $tx) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-slate-50 dark:hover:bg-slate-800/50">
                        <span class="text-base">{{ ['deposit' => '💰', 'data' => '📶', 'airtime' => '📱', 'cable' => '📺', 'electricity' => '⚡', 'education' => '🎓', 'adjustment' => '🛠️'][$tx->service_type] ?? '🧾' }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold capitalize text-slate-700 dark:text-slate-200">{{ $tx->service_type }}</p>
                            <p class="ss-num text-[11px] text-[var(--color-body)]">{{ $tx->reference }} · {{ $tx->created_at->format('d M H:i') }}</p>
                        </div>
                        <p class="ss-num text-xs font-extrabold text-slate-700 dark:text-slate-200">₦{{ number_format((float) $tx->amount, 2) }}</p>
                        <x-ui.status-pill :status="$tx->status" />
                    </a>
                @empty
                    <p class="py-8 text-center text-sm text-[var(--color-body)]">No transactions.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Ledger -->
    <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
        <p class="border-b border-slate-100 px-5 py-3.5 text-sm font-extrabold text-slate-800 dark:border-slate-800 dark:text-white">Wallet ledger (immutable)</p>
        <div class="ss-scroll overflow-x-auto">
            <table class="w-full min-w-[680px] text-left text-xs">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)] dark:bg-slate-800/80">
                    <tr><th class="px-5 py-2.5">Type</th><th class="px-5 py-2.5">Amount</th><th class="px-5 py-2.5">Before → After</th><th class="px-5 py-2.5">Description</th><th class="px-5 py-2.5">Date</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($ledger as $e)
                        <tr>
                            <td class="px-5 py-2.5"><span class="rounded px-2 py-px text-[11px] font-extrabold uppercase {{ $e->type === 'credit' ? 'bg-accent-50 text-accent-600' : 'bg-rose-100 text-rose-500' }} dark:bg-accent-500/15 dark:text-accent-300 dark:text-rose-300">{{ $e->type }}</span></td>
                            <td class="ss-num px-5 py-2.5 font-extrabold">₦{{ number_format((float) $e->amount, 2) }}</td>
                            <td class="ss-num px-5 py-2.5 text-[var(--color-body)]">₦{{ number_format((float) $e->balance_before, 2) }} → ₦{{ number_format((float) $e->balance_after, 2) }}</td>
                            <td class="px-5 py-2.5 text-slate-500 dark:text-slate-300">{{ $e->description }}</td>
                            <td class="px-5 py-2.5 text-[var(--color-body)]">{{ $e->created_at->format('d M H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-[var(--color-body)]">No ledger entries.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
