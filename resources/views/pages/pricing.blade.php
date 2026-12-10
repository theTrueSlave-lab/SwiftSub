@extends('layouts.app')

@section('title', 'Pricing & API')

@section('content')
<div class="mx-auto max-w-5xl">
    <div class="mb-5">
        <h1 class="text-xl font-extrabold text-slate-800 dark:text-white">Pricing &amp; API</h1>
        <p class="text-xs text-[var(--color-body)]">Live tariffs for all SwiftSub services. Reseller API v2 with webhooks & sandbox now available.</p>
        @if (auth()->user()->tier_level >= 2)
            <p class="mt-1 text-xs font-bold text-accent-500">✦ Tier {{ auth()->user()->tier_level }} pricing active — your data prices below already include your tier discount.</p>
        @endif
    </div>

    <div class="space-y-5">
        @foreach (['data' => '📶 Data Bundles', 'airtime' => '📱 Airtime', 'cable' => '📺 Cable TV', 'electricity' => '⚡ Electricity', 'education' => '🎓 Education Pins'] as $cat => $label)
            @if (($catalogue[$cat] ?? collect())->isNotEmpty())
                <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <p class="text-sm font-extrabold text-slate-800 dark:text-white">{{ $label }}</p>
                        <div class="ml-auto flex items-center gap-2 rounded-xl bg-slate-50 px-3 py-1.5 dark:bg-slate-800/60">
                            @foreach ($catalogue[$cat]->pluck('network_or_provider')->unique()->values()->take(6) as $brand)
                                <x-logo :brand="$brand" class="h-5 w-5"/>
                            @endforeach
                        </div>
                    </div>
                    <div class="ss-scroll max-h-72 overflow-y-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="sticky top-0 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)] dark:bg-slate-800/80">
                                <tr>
                                    <th class="px-5 py-2.5">Plan / Provider</th>
                                    <th class="px-5 py-2.5">Category</th>
                                    <th class="px-5 py-2.5 text-right">Price</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($catalogue[$cat] as $s)
                                    @php
                                        $isData = $s->category === 'data';
                                        $price = $isData
                                            ? $tierPricing->priceFor(auth()->user(), $s)
                                            : (float) $s->selling_price;
                                        $list = (float) $s->selling_price;
                                        $discounted = $isData && $price < $list;
                                    @endphp
                                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                        <td class="px-5 py-2.5 font-bold text-slate-700 dark:text-slate-200">{{ $s->name }}</td>
                                        <td class="px-5 py-2.5 text-xs text-[var(--color-body)]">
                                            {{ $s->network_or_provider }}{{ $s->type_or_subcategory ? ' · '.Illuminate\Support\Str::title(str_replace('_', ' ', $s->type_or_subcategory)) : '' }}
                                        </td>
                                        <td class="ss-num px-5 py-2.5 text-right font-extrabold text-accent-500">
                                            @if ($discounted)
                                                <span class="mr-1.5 text-xs font-normal text-[var(--color-body)] line-through">₦{{ number_format($list, 2) }}</span>
                                            @endif
                                            ₦{{ number_format($price, 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    <div class="mt-5 overflow-hidden rounded-3xl bg-gradient-to-br from-brand-800 to-brand-950 p-6 text-white shadow-float">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-base font-extrabold">Build on SwiftSub API v2</p>
                <p class="mt-1 max-w-xl text-sm text-brand-200">
                    Purchase all five services programmatically — same two-phase wallet pipeline, now with outgoing webhooks, sandbox test mode, and HMAC signatures. B2B differentiator.
                </p>
            </div>
            <a href="{{ route('api-docs') }}" class="rounded-xl bg-white/10 px-4 py-2 text-xs font-bold text-white hover:bg-white/20">📄 Read full docs →</a>
        </div>

        @if (session('api.key.once'))
            <div class="mt-4 rounded-2xl bg-accent-500 px-4 py-3 text-xs font-bold leading-relaxed break-all">
                🔑 {{ session('api.key.once') }}
            </div>
        @endif

        <div class="mt-4 grid gap-3 md:grid-cols-2">
            <div class="rounded-2xl bg-black/30 p-4 font-mono text-[11px] leading-relaxed text-accent-300">
                <p class="text-white font-bold">v1 (live only)</p>
                curl -X POST {{ config('app.url') }}/api/v1/purchase \<br>
                &nbsp;&nbsp;-H "Authorization: Bearer ss_live_…" \<br>
                &nbsp;&nbsp;-d '{"service_id": 12, "phone": "08012345678"}'
            </div>
            <div class="rounded-2xl bg-black/30 p-4 font-mono text-[11px] leading-relaxed text-accent-300">
                <p class="text-white font-bold">v2 sandbox (no spend)</p>
                curl -X POST {{ config('app.url') }}/api/v2/purchase \<br>
                &nbsp;&nbsp;-H "Authorization: Bearer ss_test_…" \<br>
                &nbsp;&nbsp;-H "X-Simulate-Scenario: insufficient_balance" \<br>
                &nbsp;&nbsp;-d '{"service_id": 12, "phone": "08012345678"}'
            </div>
        </div>

        <div class="mt-5 space-y-2">
            @forelse ($apiKeys as $k)
                <div class="flex flex-wrap items-center gap-3 rounded-2xl bg-white/10 px-4 py-3 text-xs">
                    <span class="font-bold">{{ $k->name }}</span>
                    <span class="ss-num text-accent-300">{{ $k->key_prefix }}</span>
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $k->is_sandbox ? 'bg-amber-400/20 text-amber-300' : 'bg-accent-500/20 text-accent-300' }}">{{ $k->is_sandbox ? 'SANDBOX' : 'LIVE' }}</span>
                    <span class="text-brand-200">
                        {{ $k->revoked_at ? 'revoked '.$k->revoked_at->format('d M Y') : 'active · last used '.($k->last_used_at?->format('d M H:i') ?? 'never') }}
                    </span>
                    @unless ($k->revoked_at)
                        <form method="POST" action="{{ route('api-keys.revoke', $k) }}" class="ml-auto">
                            @csrf
                            <button class="rounded-lg bg-rose-500/80 px-3 py-1.5 text-[11px] font-bold hover:bg-rose-500">Revoke</button>
                        </form>
                    @endunless
                </div>
            @empty
                <p class="text-xs text-brand-200">No keys yet — generate one below.</p>
            @endforelse
        </div>

        <form method="POST" action="{{ route('api-keys.store') }}" class="mt-4 flex flex-wrap gap-2">
            @csrf
            <input name="name" required maxlength="120" placeholder="Key name (e.g. Kiosk app)"
                   class="min-w-[200px] flex-1 rounded-xl border-0 bg-white/10 px-4 py-3 text-sm text-white placeholder-brand-300 outline-none focus:ring-2 focus:ring-accent-400">
            <select name="type" class="rounded-xl border-0 bg-white/10 px-4 py-3 text-sm text-white outline-none focus:ring-2 focus:ring-accent-400">
                <option value="live" class="text-slate-800">Live — ss_live_… (real money)</option>
                <option value="sandbox" class="text-slate-800">Sandbox — ss_test_… (simulated)</option>
            </select>
            <button class="rounded-xl bg-accent-500 px-5 py-3 text-sm font-bold text-white hover:bg-accent-600">Generate API key</button>
        </form>

        <div class="mt-4 rounded-2xl bg-white/5 p-4 text-xs">
            <p class="font-bold text-accent-300">Webhook quickstart</p>
            <p class="mt-1 text-brand-200">Register endpoint → get secret → verify X-SwiftSub-Signature (HMAC-SHA256 payload, secret). Retries with backoff, admin alert after 3 fails.</p>
            <div class="mt-2 font-mono text-[11px] text-brand-300">
                POST /api/v2/webhooks {"url": "https://yourapp.com/webhooks/swiftsub"}<br>
                → secret: whsec_… (save once)<br>
                GET /api/v2/webhooks/deliveries — delivery logs
            </div>
        </div>
    </div>
</div>
@endsection
