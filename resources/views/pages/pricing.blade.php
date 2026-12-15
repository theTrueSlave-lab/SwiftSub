@extends('layouts.app')

@section('title', 'Pricing & API')

@section('content')
<div class="mx-auto max-w-5xl">
    <div class="mb-5">
        <h1 class="text-xl font-extrabold text-[var(--ss-ink)]">Pricing &amp; API</h1>
        <p class="text-xs text-[var(--ss-body)]">Live tariffs for all SwiftSub services. Reseller API v2 with webhooks &amp; sandbox now available.</p>
        @if (auth()->user()->tier_level >= 2)
            <p class="mt-1 text-xs font-bold text-[var(--ss-primary-ink)]">✦ Tier {{ auth()->user()->tier_level }} pricing active — your data prices below already include your tier discount.</p>
        @endif
    </div>

    <div class="space-y-5">
        @foreach (['data' => '📶 Data Bundles', 'airtime' => '📱 Airtime', 'cable' => '📺 Cable TV', 'electricity' => '⚡ Electricity', 'education' => '🎓 Education Pins'] as $cat => $label)
            @if (($catalogue[$cat] ?? collect())->isNotEmpty())
                <div class="overflow-hidden rounded-[var(--ss-radius-lg)] border border-[var(--ss-border)] bg-[var(--ss-surface)] shadow-card">
                    <div class="flex flex-wrap items-center gap-3 border-b border-[var(--ss-border)] px-5 py-4">
                        <p class="text-sm font-extrabold text-[var(--ss-ink)]">{{ $label }}</p>
                        <div class="ml-auto flex flex-wrap items-center gap-2 rounded-[var(--ss-radius-md)] bg-[var(--ss-surface-2)] px-3 py-1.5">
                            @foreach ($catalogue[$cat]->pluck('network_or_provider')->unique()->values()->take(6) as $brand)
                                <x-logo :brand="$brand" class="h-5 w-5"/>
                            @endforeach
                        </div>
                    </div>

                    <x-ui.table-region :label="$label.' price table'" class="max-h-80 overflow-y-auto rounded-none border-0">
                        <table class="min-w-[560px] text-left text-sm">
                            <thead class="sticky top-0 z-10 bg-[var(--ss-surface-2)]">
                                <tr>
                                    <th>Plan / Provider</th>
                                    <th>Category</th>
                                    <th class="text-right">Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($catalogue[$cat] as $s)
                                    @php
                                        $isData = $s->category === 'data';
                                        $price = $isData
                                            ? $tierPricing->priceFor(auth()->user(), $s)
                                            : (float) $s->selling_price;
                                        $list = (float) $s->selling_price;
                                        $discounted = $isData && $price < $list;
                                    @endphp
                                    <tr>
                                        <td class="min-w-[160px] font-bold text-[var(--ss-ink)]">{{ $s->name }}</td>
                                        <td class="text-xs text-[var(--ss-body)]">
                                            {{ $s->network_or_provider }}{{ $s->type_or_subcategory ? ' · '.Illuminate\Support\Str::title(str_replace('_', ' ', $s->type_or_subcategory)) : '' }}
                                        </td>
                                        <td class="ss-num whitespace-nowrap text-right font-extrabold text-[var(--ss-primary-ink)]">
                                            @if ($discounted)
                                                <x-ui.money :amount="$list" class="mr-1.5 text-xs font-normal text-[var(--ss-body)] line-through" />
                                            @endif
                                            <x-ui.money :amount="$price" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </x-ui.table-region>
                </div>
            @endif
        @endforeach
    </div>

    <div class="mt-5 overflow-hidden rounded-[var(--ss-radius-lg)] bg-[var(--ss-brand)] p-5 text-[var(--ss-on-brand)] shadow-float sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-base font-extrabold">Build on SwiftSub API v2</p>
                <p class="mt-1 max-w-xl text-sm">
                    Purchase all five services programmatically — same two-phase wallet pipeline, now with outgoing webhooks, sandbox test mode, and HMAC signatures. B2B differentiator.
                </p>
            </div>
            <x-ui.button :href="route('api-docs')" variant="ghost" class="border border-[var(--ss-on-brand)] text-[var(--ss-on-brand)] hover:bg-[var(--ss-on-brand)]/10 hover:text-[var(--ss-on-brand)]">
                📄 Read full docs →
            </x-ui.button>
        </div>

        @if (session('api.key.once'))
            <div class="mt-4 break-all rounded-[var(--ss-radius-md)] bg-[var(--ss-primary-soft)] px-4 py-3 text-xs font-bold leading-relaxed text-[var(--ss-primary-ink)]">
                🔑 {{ session('api.key.once') }}
            </div>
        @endif

        <div class="mt-4 grid gap-3 md:grid-cols-2">
            <pre class="ss-code"><span class="ss-code-prompt">v1 (live only)</span>
curl -X POST {{ config('app.url') }}/api/v1/purchase \
  -H "Authorization: Bearer ss_live_…" \
  -d '{"service_id": 12, "phone": "08012345678"}'</pre>
            <pre class="ss-code"><span class="ss-code-prompt">v2 sandbox (no spend)</span>
curl -X POST {{ config('app.url') }}/api/v2/purchase \
  -H "Authorization: Bearer ss_test_…" \
  -H "X-Simulate-Scenario: insufficient_balance" \
  -d '{"service_id": 12, "phone": "08012345678"}'</pre>
        </div>

        <div class="mt-5 space-y-2">
            @forelse ($apiKeys as $k)
                <div class="flex flex-wrap items-center gap-3 rounded-[var(--ss-radius-md)] bg-[var(--ss-on-brand)]/10 px-4 py-2 text-xs">
                    <span class="min-w-0 break-words font-bold">{{ $k->name }}</span>
                    <span class="ss-num break-all">{{ $k->key_prefix }}</span>
                    <span class="ss-pill {{ $k->is_sandbox ? 'ss-pill-warning' : 'ss-pill-success' }}">{{ $k->is_sandbox ? 'SANDBOX' : 'LIVE' }}</span>
                    <span class="min-w-0 break-words">
                        {{ $k->revoked_at ? 'revoked '.$k->revoked_at->format('d M Y') : 'active · last used '.($k->last_used_at?->format('d M H:i') ?? 'never') }}
                    </span>
                    @unless ($k->revoked_at)
                        <form method="POST" action="{{ route('api-keys.revoke', $k) }}" class="ml-auto">
                            @csrf
                            <x-ui.button type="submit" variant="danger">Revoke</x-ui.button>
                        </form>
                    @endunless
                </div>
            @empty
                <p class="text-xs">No keys yet — generate one below.</p>
            @endforelse
        </div>

        <form method="POST" action="{{ route('api-keys.store') }}" class="mt-4 flex flex-wrap gap-2">
            @csrf
            <input name="name" required maxlength="120" placeholder="Key name (e.g. Kiosk app)"
                   class="ss-control min-w-[200px] flex-1">
            <select name="type" class="ss-control w-full sm:w-auto">
                <option value="live">Live — ss_live_… (real money)</option>
                <option value="sandbox">Sandbox — ss_test_… (simulated)</option>
            </select>
            <x-ui.button type="submit">Generate API key</x-ui.button>
        </form>

        <div class="mt-4 rounded-[var(--ss-radius-md)] bg-[var(--ss-on-brand)]/5 p-4 text-xs">
            <p class="font-bold">Webhook quickstart</p>
            <p class="mt-1">Register endpoint → get secret → verify X-SwiftSub-Signature (HMAC-SHA256 payload, secret). Retries with backoff, admin alert after 3 fails.</p>
            <pre class="ss-code mt-2"><span class="ss-code-method">POST</span> /api/v2/webhooks {"url": "https://yourapp.com/webhooks/swiftsub"}
→ secret: whsec_… (save once)
<span class="ss-code-method">GET</span> /api/v2/webhooks/deliveries — delivery logs</pre>
        </div>
    </div>
</div>
@endsection
