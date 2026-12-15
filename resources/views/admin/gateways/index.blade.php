@extends('admin.layouts.admin')

@section('title', 'Payment Gateways')

@section('content')
<div x-data="{ open: false }">
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-[var(--ss-ink)]">Payment Gateways</h1>
            <p class="text-xs text-[var(--ss-body)]">PaymentPoint is the primary funding rail. Add live keys → users get real dedicated virtual accounts.</p>
        </div>
        <div class="flex gap-2">
            <form method="POST" action="{{ route('admin.gateways.provision') }}">@csrf
                <button class="rounded-xl bg-[var(--ss-primary)] px-4 py-2.5 min-h-11 text-xs font-bold text-[var(--ss-on-primary)] hover:bg-[var(--ss-primary-hover)]"
                        onclick="return confirm('Provision dedicated virtual accounts for {{ $vaCoverage }} user(s) missing one?')">
                    Provision missing DVAs ({{ $vaCoverage }})
                </button>
            </form>
            <button @click="open = !open; $nextTick(() => open && document.getElementById('new-gateway-panel').scrollIntoView({ behavior: 'smooth' }))"
                    class="rounded-xl bg-[var(--ss-brand)] px-4 py-2.5 min-h-11 text-xs font-bold text-[var(--ss-on-brand)] hover:bg-[var(--ss-brand-hover)]">
                <span x-text="open ? '✕ Close panel' : '+ Add gateway'">+ Add gateway</span>
            </button>
        </div>
    </div>

    <!-- Add gateway -->
    <div id="new-gateway-panel" x-show="open" x-transition class="rounded-3xl border-2 border-[var(--ss-primary)] bg-[var(--ss-surface)] p-5 shadow-card" x-cloak>
        <form method="POST" action="{{ route('admin.gateways.store') }}" class="grid gap-3 sm:grid-cols-3">
            @csrf
            <input name="name" required placeholder="Gateway name" class="rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none">
            <input name="slug" required placeholder="slug (paymentpoint, …)" class="rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none">
            <input name="base_url" type="url" required placeholder="https://api.paymentpoint.co" class="rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none">
            <input name="api_key" placeholder="API key" class="rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none">
            <input name="secret_key" placeholder="Secret key" class="rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none">
            <input name="webhook_secret" placeholder="Webhook HMAC secret" class="rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none">
            <input name="business_id" placeholder="Business ID" class="rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none">
            <input name="bank_codes" placeholder="Preferred bank codes (20946,20897)" class="rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none">
            <label class="flex min-h-11 items-center gap-2 text-xs font-semibold text-[var(--ss-body)]">
                <input type="checkbox" name="is_sandbox" value="1" checked class="accent-[var(--ss-primary)]"> Sandbox mode
            </label>
            <div class="sm:col-span-3"><button class="rounded-xl bg-[var(--ss-brand)] px-6 py-2.5 min-h-11 text-xs font-bold text-[var(--ss-on-brand)] hover:bg-[var(--ss-brand-hover)]">Add gateway</button></div>
        </form>
    </div>
</div>

    @foreach ($gateways as $g)
        <div class="rounded-3xl border border-[var(--ss-border)] bg-[var(--ss-surface)] p-5 shadow-card">
            <div class="flex flex-wrap items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[var(--ss-brand)] text-lg text-[var(--ss-on-brand)]">🏦</span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-extrabold text-[var(--ss-ink)]">
                        {{ $g->name }} <span class="ss-num text-xs font-normal text-[var(--ss-body)]">({{ $g->slug }})</span>
                    </p>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <x-ui.status-pill :status="(in_array($g->slug, \App\Models\PaymentGateway::DRIVER_SLUGS, true) && $g->isLive()) ? 'successful' : 'pending'" />
                        <x-ui.status-pill :status="$g->is_active ? 'successful' : 'failed'" />
                        @if (in_array($g->slug, \App\Models\PaymentGateway::DRIVER_SLUGS, true) && $g->isLive())<span class="text-xs font-semibold text-[var(--ss-primary-ink)]">Real DVAs &amp; webhooks active</span>@endif
                    </div>
                </div>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('admin.gateways.test', $g) }}">@csrf
                        <button class="ss-table-action min-h-11 bg-[var(--ss-surface-2)] text-[var(--ss-muted)] hover:bg-[var(--ss-surface-3)]">Test</button>
                    </form>
                    <form method="POST" action="{{ route('admin.gateways.toggle', $g) }}">@csrf
                        <button class="ss-table-action min-h-11 bg-[var(--ss-surface-2)] text-[var(--ss-muted)] hover:bg-[var(--ss-surface-3)]">{{ $g->is_active ? 'Disable' : 'Enable' }}</button>
                    </form>
                    @if ($g->slug !== 'paymentpoint')
                        <form method="POST" action="{{ route('admin.gateways.delete', $g) }}" onsubmit="return confirm('Remove {{ $g->name }}?')">@csrf
                            <button class="ss-table-action min-h-11 bg-[var(--ss-danger-soft)] text-[var(--ss-danger-ink)]">Delete</button>
                        </form>
                    @endif
                </div>
            </div>

            @php($isPrimary = $g->slug === 'paymentpoint')
            <form method="POST" action="{{ route('admin.gateways.update', $g) }}" class="mt-4 grid gap-3 sm:grid-cols-3">
                @csrf
                <input type="hidden" name="name" value="{{ $g->name }}">
                <div>
                    <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Base URL</label>
                    <input name="base_url" type="url" required value="{{ $g->base_url }}"
                           class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-[var(--ss-body)]">API key {{ $g->api_key ? '(set ✓)' : '' }}</label>
                    <input name="api_key" placeholder="{{ $g->api_key ? 'unchanged' : 'paste live API key' }}"
                           class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Secret key {{ $g->secret_key ? '(set ✓)' : '' }}</label>
                    <input name="secret_key" placeholder="{{ $g->secret_key ? 'unchanged' : 'paste live secret key' }}"
                           class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Webhook secret {{ $g->webhook_secret ? '(set ✓)' : '' }}</label>
                    <input name="webhook_secret" placeholder="{{ $g->webhook_secret ? 'unchanged' : 'HMAC signing secret' }}"
                           class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Business ID</label>
                    <input name="business_id" value="{{ $g->business_id }}"
                           class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-[var(--ss-body)]">Preferred bank codes</label>
                    <input name="bank_codes" value="{{ $g->bank_codes }}" placeholder="20946,20897"
                           class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-[var(--ss-primary)]">
                </div>
                <div class="flex items-center gap-4 sm:col-span-3">
                    <input type="hidden" name="priority" value="{{ $g->priority }}">
                    <label class="flex min-h-11 cursor-pointer items-center gap-2 text-xs font-bold text-[var(--ss-body)]">
                        <input type="checkbox" name="is_sandbox" value="1" {{ $g->is_sandbox ? 'checked' : '' }} class="accent-[var(--ss-primary)]">
                        Sandbox mode (uncheck + keys set = LIVE)
                    </label>
                    <button class="ml-auto rounded-xl bg-[var(--ss-brand)] px-6 py-2.5 min-h-11 text-xs font-bold text-[var(--ss-on-brand)] hover:bg-[var(--ss-brand-hover)]">Save gateway</button>
                </div>
            </form>

            @if ($isPrimary)
                <p class="mt-3 rounded-xl bg-[var(--ss-surface-2)] px-4 py-2.5 text-[11px] leading-relaxed text-[var(--ss-body)]">
                    Webhook endpoint: <span class="ss-num break-all font-bold text-[var(--ss-body)]">{{ route('webhook.paymentpoint') }}</span> — register this URL in your PaymentPoint dashboard.
                    New users get their dedicated virtual account automatically on signup; use “Provision missing DVAs” for existing users.
                </p>
            @endif
        </div>
    @endforeach

    @if ($gateways->isEmpty())
        <div class="rounded-3xl border border-dashed border-[var(--ss-border-strong)] p-10 text-center">
            <p class="text-sm font-bold text-[var(--ss-body)]">No gateways yet — add PaymentPoint to start.</p>
        </div>
    @endif
</div>
@endsection
