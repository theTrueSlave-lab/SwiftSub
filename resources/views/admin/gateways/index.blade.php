@extends('admin.layouts.admin')

@section('title', 'Payment Gateways')

@section('content')
<div x-data="{ open: false }">
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-slate-800 dark:text-white">Payment Gateways</h1>
            <p class="text-xs text-body">PaymentPoint is the primary funding rail. Add live keys → users get real dedicated virtual accounts.</p>
        </div>
        <div class="flex gap-2">
            <form method="POST" action="{{ route('admin.gateways.provision') }}">@csrf
                <button class="rounded-xl bg-accent-500 px-4 py-2.5 text-xs font-bold text-white hover:bg-accent-600"
                        onclick="return confirm('Provision dedicated virtual accounts for {{ $vaCoverage }} user(s) missing one?')">
                    Provision missing DVAs ({{ $vaCoverage }})
                </button>
            </form>
            <button @click="open = !open; $nextTick(() => open && document.getElementById('new-gateway-panel').scrollIntoView({ behavior: 'smooth' }))"
                    class="rounded-xl bg-brand-800 px-4 py-2.5 text-xs font-bold text-white hover:bg-brand-900">
                <span x-text="open ? '✕ Close panel' : '+ Add gateway'">+ Add gateway</span>
            </button>
        </div>
    </div>

    <!-- Add gateway -->
    <div id="new-gateway-panel" x-show="open" x-transition class="rounded-3xl border-2 border-accent-500/40 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900" x-cloak>
        <form method="POST" action="{{ route('admin.gateways.store') }}" class="grid gap-3 sm:grid-cols-3">
            @csrf
            <input name="name" required placeholder="Gateway name" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">
            <input name="slug" required placeholder="slug (paymentpoint, …)" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">
            <input name="base_url" type="url" required placeholder="https://api.paymentpoint.co" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">
            <input name="api_key" placeholder="API key" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">
            <input name="secret_key" placeholder="Secret key" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">
            <input name="webhook_secret" placeholder="Webhook HMAC secret" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">
            <input name="business_id" placeholder="Business ID" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">
            <input name="bank_codes" placeholder="Preferred bank codes (20946,20897)" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">
            <label class="flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                <input type="checkbox" name="is_sandbox" value="1" checked class="accent-[#1fa55a]"> Sandbox mode
            </label>
            <div class="sm:col-span-3"><button class="rounded-xl bg-brand-800 px-6 py-2.5 text-xs font-bold text-white hover:bg-brand-900">Add gateway</button></div>
        </form>
    </div>
</div>

    @foreach ($gateways as $g)
        <div class="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-800 text-lg">🏦</span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-extrabold text-slate-800 dark:text-white">
                        {{ $g->name }} <span class="ss-num text-xs font-normal text-body">({{ $g->slug }})</span>
                    </p>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <span class="rounded-full px-2 py-px text-xs font-extrabold uppercase {{ (in_array($g->slug, \App\Models\PaymentGateway::DRIVER_SLUGS, true) && $g->isLive()) ? 'bg-accent-50 text-accent-600' : 'bg-amber-100 text-amber-600' }} dark:bg-accent-500/15 dark:text-accent-300 dark:text-amber-300">
                            {{ (in_array($g->slug, \App\Models\PaymentGateway::DRIVER_SLUGS, true) && $g->isLive()) ? 'LIVE' : 'SANDBOX' }}
                        </span>
                        <span class="rounded-full px-2 py-px text-xs font-extrabold uppercase {{ $g->is_active ? 'bg-sky-100 text-sky-600' : 'bg-slate-200 text-slate-500' }} dark:bg-sky-500/15 dark:text-sky-300">{{ $g->is_active ? 'enabled' : 'disabled' }}</span>
                        @if (in_array($g->slug, \App\Models\PaymentGateway::DRIVER_SLUGS, true) && $g->isLive())<span class="text-xs font-semibold text-accent-500 dark:text-accent-300">Real DVAs &amp; webhooks active</span>@endif
                    </div>
                </div>
                <div class="flex gap-1.5">
                    <form method="POST" action="{{ route('admin.gateways.test', $g) }}">@csrf
                        <button class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-500 hover:bg-slate-200 dark:bg-slate-800">Test</button>
                    </form>
                    <form method="POST" action="{{ route('admin.gateways.toggle', $g) }}">@csrf
                        <button class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-500 hover:bg-slate-200 dark:bg-slate-800">{{ $g->is_active ? 'Disable' : 'Enable' }}</button>
                    </form>
                    @if ($g->slug !== 'paymentpoint')
                        <form method="POST" action="{{ route('admin.gateways.delete', $g) }}" onsubmit="return confirm('Remove {{ $g->name }}?')">@csrf
                            <button class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-500 hover:bg-rose-100 dark:bg-rose-500/15 dark:text-rose-300">Delete</button>
                        </form>
                    @endif
                </div>
            </div>

            @php($isPrimary = $g->slug === 'paymentpoint')
            <form method="POST" action="{{ route('admin.gateways.update', $g) }}" class="mt-4 grid gap-3 sm:grid-cols-3">
                @csrf
                <input type="hidden" name="name" value="{{ $g->name }}">
                <div>
                    <label class="text-xs font-bold uppercase text-body">Base URL</label>
                    <input name="base_url" type="url" required value="{{ $g->base_url }}"
                           class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-body">API key {{ $g->api_key ? '(set ✓)' : '' }}</label>
                    <input name="api_key" placeholder="{{ $g->api_key ? 'unchanged' : 'paste live API key' }}"
                           class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-body">Secret key {{ $g->secret_key ? '(set ✓)' : '' }}</label>
                    <input name="secret_key" placeholder="{{ $g->secret_key ? 'unchanged' : 'paste live secret key' }}"
                           class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-body">Webhook secret {{ $g->webhook_secret ? '(set ✓)' : '' }}</label>
                    <input name="webhook_secret" placeholder="{{ $g->webhook_secret ? 'unchanged' : 'HMAC signing secret' }}"
                           class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-body">Business ID</label>
                    <input name="business_id" value="{{ $g->business_id }}"
                           class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                </div>
                <div>
                    <label class="text-xs font-bold uppercase text-body">Preferred bank codes</label>
                    <input name="bank_codes" value="{{ $g->bank_codes }}" placeholder="20946,20897"
                           class="mt-1 w-full rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none focus:ring-2 focus:ring-accent-500 dark:bg-slate-800">
                </div>
                <div class="flex items-center gap-4 sm:col-span-3">
                    <input type="hidden" name="priority" value="{{ $g->priority }}">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-bold text-slate-600 dark:text-slate-300">
                        <input type="checkbox" name="is_sandbox" value="1" {{ $g->is_sandbox ? 'checked' : '' }} class="accent-[#1fa55a]">
                        Sandbox mode (uncheck + keys set = LIVE)
                    </label>
                    <button class="ml-auto rounded-xl bg-brand-800 px-6 py-2.5 text-xs font-bold text-white hover:bg-brand-900">Save gateway</button>
                </div>
            </form>

            @if ($isPrimary)
                <p class="mt-3 rounded-xl bg-slate-50 px-4 py-2.5 text-[11px] leading-relaxed text-body dark:bg-slate-800/60">
                    Webhook endpoint: <span class="ss-num font-bold text-slate-600 dark:text-slate-300">{{ route('webhook.paymentpoint') }}</span> — register this URL in your PaymentPoint dashboard.
                    New users get their dedicated virtual account automatically on signup; use “Provision missing DVAs” for existing users.
                </p>
            @endif
        </div>
    @endforeach

    @if ($gateways->isEmpty())
        <div class="rounded-3xl border border-dashed border-slate-300 p-10 text-center dark:border-slate-700">
            <p class="text-sm font-bold text-slate-600 dark:text-slate-300">No gateways yet — add PaymentPoint to start.</p>
        </div>
    @endif
</div>
@endsection
