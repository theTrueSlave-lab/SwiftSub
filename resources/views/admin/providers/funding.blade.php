@extends('admin.layouts.admin')

@section('title', 'Live Balances')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-[var(--ss-ink)]">💳 Live Provider Wallets</h1>
            <p class="mt-1 max-w-2xl text-xs text-[var(--ss-body)]">
                Real-time wallet balance extracted from vendor API response after each successful VTU purchase.
                Auto-funding removed — fund vendors manually on their websites. Low balance alerts go to admin WhatsApp only.
            </p>
        </div>
        <div class="flex gap-2">
            <button id="live-toggle" class="min-h-11 rounded-xl bg-[var(--ss-primary)] px-4 py-2.5 text-xs font-bold text-[var(--ss-on-primary)]">⏸ Pause live</button>
            <a href="{{ route('admin.providers.index') }}" class="rounded-xl bg-[var(--ss-surface-2)] px-4 py-2.5 text-xs font-bold text-[var(--ss-body)]">← Providers</a>
        </div>
    </div>

    <div id="live-status" class="rounded-xl bg-[var(--ss-surface)] px-3 py-2 text-[11px] font-bold text-[var(--ss-primary-ink)]">● Live • Auto-refresh every 30s • Last: <span id="live-last">just now</span></div>

    @if (session('admin.success'))
        <div class="rounded-2xl bg-[var(--ss-primary-soft)] px-4 py-3 text-xs font-bold text-[var(--ss-primary-ink)]">{{ session('admin.success') }}</div>
    @endif
    @if (session('admin.error'))
        <div class="rounded-2xl bg-[var(--ss-danger-soft)] px-4 py-3 text-xs font-bold text-[var(--ss-danger-ink)]">{{ session('admin.error') }}</div>
    @endif

    <div class="rounded-2xl border border-[var(--ss-cat-2-fg)] bg-[var(--ss-trust-soft)] p-4">
        <p class="text-xs font-extrabold text-[var(--ss-trust-ink)]">ℹ️ How Live Balance Works</p>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-[11px] text-[var(--ss-trust-ink)]">
            <li><b>After each purchase</b> — VendorRouterService scans the API response for <code>balance</code> / <code>wallet</code> / <code>wallet_balance</code> / <code>data.balance</code> etc and updates DB + cache.</li>
            <li><b>Supported drivers:</b> Alrahuz Data, Maskawa Sub, OpenDataSub, Bilaldasub, Afrisub, Generic — each has different response shapes, handled recursively.</li>
            <li><b>Manual refresh</b> — Probes <code>/user/</code> for Token-VTU drivers (Alrahuz etc) and <code>/balance</code> for generic. For Bilaldasub/Afrisub which have no balance endpoint, balance is captured only from purchase responses.</li>
            <li><b>Storage:</b> <code>api_providers.wallet_balance</code> + <code>wallet_balance_updated_at</code> + cache <code>provider_live_balance_{id}</code> (10 min).</li>
            <li><b>Low balance</b> — No auto-fund. If vendor returns insufficient balance, transaction fails over to next provider and admin gets WhatsApp alert.</li>
        </ul>
    </div>

    <!-- Summary stats -->
    @php
        $total = collect($balances)->filter(fn($b)=>$b!==null)->sum();
        $lowCount = collect($balances)->filter(fn($b)=>$b!==null && $b<2000)->count();
        $okCount = collect($balances)->filter(fn($b)=>$b!==null && $b>=2000)->count();
        $unknownCount = collect($balances)->filter(fn($b)=>$b===null)->count();
    @endphp
    <div class="grid gap-3 sm:grid-cols-4">
        <div class="rounded-2xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-4">
            <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--ss-body)]">Total Live</p>
            <p class="mt-1 text-lg font-extrabold text-[var(--ss-ink)]">₦{{ number_format($total, 2) }}</p>
            <p class="text-[11px] text-[var(--ss-body)]">Across {{ $okCount + $lowCount }} providers</p>
        </div>
        <div class="rounded-2xl border border-[var(--ss-primary)] bg-[var(--ss-primary-soft)] p-4">
            <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--ss-primary-ink)]">Healthy</p>
            <p class="mt-1 text-lg font-extrabold text-[var(--ss-primary-ink)]">{{ $okCount }}</p>
            <p class="text-[11px] text-[var(--ss-primary-ink)]">≥ ₦2,000</p>
        </div>
        <div class="rounded-2xl border {{ $lowCount>0 ? 'border-[var(--ss-danger)] bg-[var(--ss-danger-soft)]' : 'border-[var(--ss-border)] bg-[var(--ss-surface)]' }} p-4">
            <p class="text-[11px] font-bold uppercase tracking-widest {{ $lowCount>0 ? 'text-[var(--ss-danger-ink)]' : 'text-[var(--ss-body)]' }}">Low</p>
            <p class="mt-1 text-lg font-extrabold {{ $lowCount>0 ? 'text-[var(--ss-danger-ink)]' : 'text-[var(--ss-ink)]' }}">{{ $lowCount }}</p>
            <p class="text-[11px] {{ $lowCount>0 ? 'text-[var(--ss-danger-ink)]' : 'text-[var(--ss-body)]' }}">&lt; ₦2,000 — fund manually</p>
        </div>
        <div class="rounded-2xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-4">
            <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--ss-body)]">Unknown</p>
            <p class="mt-1 text-lg font-extrabold text-[var(--ss-body)]">{{ $unknownCount }}</p>
            <p class="text-[11px] text-[var(--ss-body)]">No purchase yet</p>
        </div>
    </div>

    <!-- Live grid -->
    <div class="overflow-hidden rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] shadow-card">
        <div class="border-b border-[var(--ss-border)] px-5 py-3">
            <p class="text-sm font-extrabold">Provider Wallets ({{ $providers->count() }}) — Live from API response</p>
            <p class="text-[11px] text-[var(--ss-body)]">Updated automatically after each successful VTU purchase. Refresh pulls /user/ endpoint.</p>
        </div>

        <div class="grid gap-0 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($providers as $p)
                @php
                    $bal = $balances[$p->id] ?? null;
                    $upd = $updatedAt[$p->id] ?? null;
                    $isLow = $bal !== null && $bal < 2000;
                    $isMid = $bal !== null && $bal >= 2000 && $bal < 5000;
                @endphp
                <div data-provider-id="{{ $p->id }}" class="border-b border-r border-[var(--ss-border)] p-4 {{ $isLow ? 'bg-[var(--ss-danger-soft)]' : ($isMid ? 'bg-[var(--ss-warning-soft)]' : '') }} transition-all">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-extrabold text-[var(--ss-ink)]">
                                {{ $p->name }}
                                <span class="ml-1 rounded-full px-1.5 py-0.5 text-[11px] font-bold {{ $p->is_sandbox ? 'bg-[var(--ss-warning-soft)] text-[var(--ss-warning-ink)]' : 'bg-[var(--ss-primary-soft)] text-[var(--ss-primary-ink)]' }}">{{ $p->is_sandbox ? 'SANDBOX' : 'LIVE' }}</span>
                            </p>
                            <p class="truncate text-[11px] text-[var(--ss-body)]">{{ $p->slug }} · {{ $p->driver }} · prio {{ $p->priority }}</p>
                            <p class="mt-1 truncate text-[11px] text-[var(--ss-body)]">{{ \Illuminate\Support\Str::limit($p->base_url, 40) }}</p>
                        </div>
                        @if($isLow)
                            <span class="shrink-0 rounded-full bg-[var(--ss-danger)] px-2 py-0.5 text-[11px] font-extrabold text-[var(--ss-on-danger)]">LOW</span>
                        @elseif($isMid)
                            <span class="shrink-0 rounded-full bg-[var(--ss-warning-fill)] px-2 py-0.5 text-[11px] font-extrabold text-[var(--ss-ink)]">MID</span>
                        @endif
                    </div>

                    <div class="mt-3">
                        @if($bal !== null)
                            <p data-balance class="ss-num text-xl font-extrabold {{ $isLow ? 'text-[var(--ss-danger-ink)]' : ($isMid ? 'text-[var(--ss-warning-ink)]' : 'text-[var(--ss-primary-ink)]') }}">₦{{ number_format($bal, 2) }}</p>
                            <p data-updated class="mt-1 text-[11px] text-[var(--ss-body)]">@if($upd) Updated {{ $upd->diffForHumans() }} · {{ $upd->format('Y-m-d H:i:s') }} @endif</p>
                            <span data-low-badge class="hidden mt-1 inline-block rounded-full bg-[var(--ss-danger)] px-2 py-0.5 text-[11px] font-bold text-[var(--ss-on-danger)]" style="display: {{ $isLow ? 'inline-block' : 'none' }}">LOW — fund manually</span>
                        @else
                            <p data-balance class="text-sm font-bold text-[var(--ss-body)]">— No balance yet —</p>
                            <p data-updated class="mt-1 text-[11px] text-[var(--ss-body)]">Will appear after first successful purchase via this provider, or use Refresh for Token-VTU drivers.</p>
                            <span data-low-badge class="hidden"></span>
                        @endif
                    </div>

                    <div class="mt-3 flex gap-2">
                        <form method="POST" action="{{ route('admin.providers.balance', $p) }}">
                            @csrf
                            <button class="min-h-11 rounded-xl bg-[var(--ss-brand)] px-3 py-1.5 text-[11px] font-bold text-[var(--ss-on-brand)] hover:bg-[var(--ss-brand-hover)]">↻ Refresh</button>
                        </form>
                        <form method="POST" action="{{ route('admin.providers.funding.refresh', $p) }}">
                            @csrf
                            <button class="min-h-11 rounded-xl bg-[var(--ss-surface-2)] px-3 py-1.5 text-[11px] font-bold text-[var(--ss-body)]">Live probe</button>
                        </form>
                        <a href="{{ route('admin.providers.edit', $p) }}" class="min-h-11 rounded-xl bg-[var(--ss-surface-2)] px-3 py-1.5 text-[11px] font-bold text-[var(--ss-muted)]">Edit</a>
                    </div>
                </div>
            @endforeach
        </div>

        @if($providers->isEmpty())
            <p class="p-10 text-center text-xs text-[var(--ss-body)]">No providers configured yet.</p>
        @endif
    </div>

    <div class="rounded-2xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-4">
        <p class="text-xs font-bold text-[var(--ss-ink)]">Response shape examples that are auto-detected:</p>
        <pre class="ss-code ss-scroll mt-2">Alrahuz / Maskawa / OpenDataSub purchase:
{ "status": "success", "data": { "balance": "12345.50", "ref": "..." } }

Bilaldasub:
{ "status": "success", "oldbal": 50000, "newbal": 48500, "wallet": 48500 }

Generic:
{ "balance": 12345 } or { "data": { "wallet_balance": 12345 } } or { "user": { "balance": 12345 } }</pre>
        <p class="mt-2 text-[11px] text-[var(--ss-body)]">If vendor stops returning balance, last known value stays until next purchase. Check Laravel log for "LiveBalance: no balance key".</p>
    </div>
</div>

<script>
(function(){
    const endpoint = "{{ route('admin.providers.funding.data') }}";
    const toggle = document.getElementById('live-toggle');
    const lastEl = document.getElementById('live-last');
    let paused = false;
    let interval;

    function updateCard(p) {
        // Find card by provider id — we use data-provider-id attribute
        const card = document.querySelector(`[data-provider-id="${p.id}"]`);
        if (!card) return;
        const balEl = card.querySelector('[data-balance]');
        const humanEl = card.querySelector('[data-updated]');
        const lowBadge = card.querySelector('[data-low-badge]');

        if (p.balance !== null) {
            balEl.textContent = p.balance_formatted;
            balEl.className = 'ss-num text-xl font-extrabold ' + (p.is_low ? 'text-[var(--ss-danger-ink)]' : (p.balance < 5000 ? 'text-[var(--ss-warning-ink)]' : 'text-[var(--ss-primary-ink)]'));
            if (lowBadge) {
                lowBadge.style.display = p.is_low ? '' : 'none';
            }
        }
        if (humanEl && p.updated_human) {
            humanEl.textContent = 'Updated ' + p.updated_human;
        }
        // flash animation
        card.classList.add('ring-2','ring-[var(--ss-primary)]');
        setTimeout(()=>card.classList.remove('ring-2','ring-[var(--ss-primary)]'), 800);
    }

    async function refreshLive() {
        if (paused) return;
        try {
            const res = await fetch(endpoint, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) throw new Error('HTTP '+res.status);
            const json = await res.json();
            (json.providers || []).forEach(updateCard);
            if (lastEl) lastEl.textContent = new Date().toLocaleTimeString();
        } catch(e) {
            console.warn('Live balance poll failed', e);
            if (lastEl) lastEl.textContent = 'poll failed';
        }
    }

    toggle.addEventListener('click', ()=>{
        paused = !paused;
        toggle.textContent = paused ? '▶ Resume live' : '⏸ Pause live';
        toggle.className = paused ? 'min-h-11 rounded-xl bg-[var(--ss-surface-3)] px-4 py-2.5 text-xs font-bold text-[var(--ss-ink)]' : 'min-h-11 rounded-xl bg-[var(--ss-primary)] px-4 py-2.5 text-xs font-bold text-[var(--ss-on-primary)]';
        document.getElementById('live-status').textContent = paused ? '○ Paused' : '● Live • Auto-refresh every 30s';
    });

    interval = setInterval(refreshLive, 30000);
})();
</script>
@endsection
