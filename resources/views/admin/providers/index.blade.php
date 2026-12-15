@extends('admin.layouts.admin')

@section('title', 'API Providers')

@section('content')
<div x-data="{ open: false }">
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-[var(--ss-ink)]">VTU API Providers</h1>
            <p class="text-xs text-[var(--ss-body)]">Highest-priority active provider wins each service. Sandbox = simulated, uncheck for live dispatch.</p>
        </div>
        <button @click="open = !open; $nextTick(() => open && document.getElementById('new-provider-panel').scrollIntoView({ behavior: 'smooth' }))"
                class="min-h-11 rounded-xl bg-[var(--ss-primary)] px-4 py-2.5 text-xs font-bold text-[var(--ss-on-primary)] hover:bg-[var(--ss-primary-hover)]">
            <span x-text="open ? '✕ Close panel' : '+ Add provider'">+ Add provider</span>
        </button>
    </div>

    <!-- Add provider -->
    <div id="new-provider-panel" x-show="open" x-transition class="rounded-3xl border-2 border-[var(--ss-primary)] bg-[var(--ss-surface)] p-5 shadow-card" x-cloak>
        <form method="POST" action="{{ route('admin.providers.store') }}" class="grid gap-3 sm:grid-cols-3" x-data="{ driver: 'generic', isTokenVtu() { return ['alrahuz', 'maskawa', 'opendatasub'].includes(this.driver); } }">
            @csrf
            <input name="name" required placeholder="Provider name" class="rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none">
            <input name="slug" required placeholder="slug (e.g. alrahuz-data)" class="rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none">
            <select name="driver" x-model="driver" class="rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs font-bold outline-none">
                <option value="generic">Driver: Generic (/purchase)</option>
                <option value="alrahuz">Driver: Alrahuz Data</option>
                <option value="maskawa">Driver: Maskawa Sub</option>
                <option value="opendatasub">Driver: OpenDataSub</option>
            </select>
            <input name="base_url" type="url" required placeholder="https://api.vendor.com/v1 (Alrahuz: https://alrahuzdata.com.ng/api)" class="rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none">
            <input name="api_key" required placeholder="API key / token" class="rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none">
            <input name="secret_key" placeholder="Secret key" class="rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none">
            <input name="priority" type="number" min="0" max="999" value="10" placeholder="Priority (higher wins)" class="rounded-xl border-0 bg-[var(--ss-surface-2)] px-3 py-2.5 text-xs outline-none">

            <!-- Token-VTU only: numeric network ids + Maskawa payment_medium -->
            <div x-show="isTokenVtu()" x-transition class="sm:col-span-3 rounded-2xl bg-[var(--ss-warning-soft)] p-4" x-cloak>
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[var(--ss-warning-ink)]">Vendor network IDs <span class="font-normal normal-case">(from the vendor's dashboard — required per network you sell)</span></p>
                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach (['MTN' => 'MTN', 'GLO' => 'GLO', 'AIRTEL' => 'Airtel', '9MOBILE' => '9mobile'] as $net => $label)
                        <label class="block">
                            <span class="text-[11px] font-bold text-[var(--ss-muted)]">{{ $label }} network_id</span>
                            <input name="network_ids[{{ $net }}]" type="number" min="0" placeholder="e.g. {{ $loop->iteration }}"
                                   class="ss-num mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface)] px-3 py-2 text-xs outline-none">
                        </label>
                    @endforeach
                </div>
                <div x-show="driver === 'maskawa'" class="mt-3" x-cloak>
                    <label class="block">
                        <span class="text-[11px] font-bold text-[var(--ss-warning-ink)]">payment_medium (OPTIONAL &amp; UNCONFIRMED — Maskawa only)</span>
                        <input name="payment_medium" placeholder="leave blank unless Maskawa confirms a value"
                               class="mt-1 w-full rounded-xl border-0 bg-[var(--ss-surface)] px-3 py-2 text-xs outline-none">
                    </label>
                    <p class="mt-1 text-[11px] leading-relaxed text-[var(--ss-warning-ink)]">⚠️ Appears in Maskawa's example data body with a truncated note — requirement unknown. Blank = the key is omitted from requests entirely. Data purchases may fail against Maskawa if it turns out to be required.</p>
                </div>
                <p class="mt-2 text-[11px] text-[var(--ss-warning-ink)]">⚠️ Plan IDs are set per-plan afterwards: open <b>Edit → Plan IDs / mappings</b> and enter the vendor's numeric plan id for each data plan. Cable/electricity/education are not supported by this driver.</p>
            </div>

            <div class="sm:col-span-3">
                <p class="mb-1 text-[11px] font-bold uppercase tracking-wider text-[var(--ss-body)]">Map to service categories (auto-creates plan-code mappings)</p>
                <div class="flex flex-wrap gap-3 text-xs font-semibold text-[var(--ss-body)]">
                    @foreach (['data' => '📶 Data', 'airtime' => '📱 Airtime', 'cable' => '📺 Cable', 'electricity' => '⚡ Electricity', 'education' => '🎓 Education'] as $c => $label)
                        <label class="flex min-h-11 items-center gap-1.5" :class="isTokenVtu() && !['data','airtime'].includes('{{ $c }}') && 'pointer-events-none opacity-40'">
                            <input type="checkbox" name="categories[]" value="{{ $c }}" checked
                                   :disabled="isTokenVtu() && !['data','airtime'].includes('{{ $c }}')" class="accent-[var(--ss-primary)]"> {{ $label }}
                        </label>
                    @endforeach
                    <label class="flex min-h-11 items-center gap-1.5"><input type="checkbox" name="is_sandbox" value="1" class="accent-[var(--ss-primary)]"> 🧪 Sandbox mode (simulate)</label>
                </div>
            </div>
            <div class="sm:col-span-3">
                <button class="min-h-11 rounded-xl bg-[var(--ss-brand)] px-6 py-2.5 text-xs font-bold text-[var(--ss-on-brand)] hover:bg-[var(--ss-brand-hover)]">Add provider &amp; map services</button>
            </div>
        </form>
    </div>
</div>

    <!-- Provider list -->
    <x-ui.table-region label="API providers">
            <table class="w-full min-w-[1020px] text-left text-sm">
                <thead class="bg-[var(--ss-surface-2)] text-[11px] font-bold uppercase tracking-wider text-[var(--ss-body)]">
                    <tr>
                        <th class="px-5 py-3">Provider</th>
                        <th class="px-5 py-3">Base URL</th>
                        <th class="px-5 py-3 text-center">Driver</th>
                        <th class="px-5 py-3 text-center">Priority</th>
                        <th class="px-5 py-3 text-center">Mappings</th>
                        <th class="px-5 py-3 text-center">Balance</th>
                        <th class="px-5 py-3">Mode</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--ss-border)]">
                    @foreach ($providers as $p)
                        <tr class="hover:bg-[var(--ss-surface-2)]">
                            <td class="px-5 py-3">
                                <p class="font-bold text-[var(--ss-ink)]">{{ $p->name }}</p>
                                <p class="text-[11px] text-[var(--ss-body)]">{{ $p->slug }}</p>
                            </td>
                            <td class="px-5 py-3 text-[11px] text-[var(--ss-muted)]">{{ $p->base_url }}</td>
                            <td class="px-5 py-3 text-center">
                                <span class="rounded-full px-2 py-px text-[11px] font-extrabold uppercase {{ $p->isTokenVtuDriver() ? 'bg-[var(--ss-trust-soft)] text-[var(--ss-trust-ink)]' : 'bg-[var(--ss-surface-2)] text-[var(--ss-muted)]' }}">
                                    {{ strtoupper($p->isTokenVtuDriver() ? $p->driver : 'generic') }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-center">
                                <form method="POST" action="{{ route('admin.providers.update', $p) }}" class="inline-flex">
                                    @csrf
                                    <input type="hidden" name="name" value="{{ $p->name }}">
                                    <input type="hidden" name="base_url" value="{{ $p->base_url }}">
                                    <input type="hidden" name="api_key" value="">
                                    <input type="hidden" name="secret_key" value="">
                                    <input type="hidden" name="is_sandbox" value="{{ $p->is_sandbox ? '1' : '0' }}">
                                    <input type="number" name="priority" min="0" max="999" value="{{ $p->priority }}"
                                           onchange="this.form.submit()"
                                           class="ss-num w-16 rounded-lg border-0 bg-[var(--ss-surface-2)] px-2 py-1.5 text-center text-xs font-bold outline-none">
                                </form>
                            </td>
                            <td class="ss-num px-5 py-3 text-center text-xs font-bold text-[var(--ss-body)]">{{ $p->mappings }}</td>
                            <td class="px-5 py-3 text-center">
                                @php $bal = $balances[$p->id] ?? null; @endphp
                                @if($bal !== null)
                                    <span class="ss-num inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-extrabold {{ $bal < 2000 ? 'bg-[var(--ss-danger-soft)] text-[var(--ss-danger-ink)]' : ($bal < 5000 ? 'bg-[var(--ss-warning-soft)] text-[var(--ss-warning-ink)]' : 'bg-[var(--ss-primary-soft)] text-[var(--ss-primary-ink)]') }}">
                                        ₦{{ number_format($bal, 0) }}
                                    </span>
                                @else
                                    <span class="text-[11px] text-[var(--ss-body)]">—</span>
                                @endif
                                <form method="POST" action="{{ route('admin.providers.balance', $p) }}" class="mt-1">
                                    @csrf
                                    <button class="ss-table-action text-[var(--ss-primary-ink)] hover:underline">Refresh</button>
                                </form>
                            </td>
                            <td class="px-5 py-3">
                                <form method="POST" action="{{ route('admin.providers.update', $p) }}">
                                    @csrf
                                    <input type="hidden" name="name" value="{{ $p->name }}">
                                    <input type="hidden" name="base_url" value="{{ $p->base_url }}">
                                    <input type="hidden" name="api_key" value="">
                                    <input type="hidden" name="secret_key" value="">
                                    <input type="hidden" name="priority" value="{{ $p->priority }}">
                                    <label class="flex min-h-11 cursor-pointer items-center gap-2 text-[11px] font-bold {{ $p->is_sandbox ? 'text-[var(--ss-warning-ink)]' : 'text-[var(--ss-primary-ink)]' }}">
                                        <input type="checkbox" name="is_sandbox" value="1" {{ $p->is_sandbox ? 'checked' : '' }} onchange="this.checked || this.form.append(Object.assign(document.createElement('input'),{type:'hidden',name:'is_sandbox',value:'0'})); this.form.submit()" class="accent-[var(--ss-primary)]">
                                        {{ $p->is_sandbox ? 'SANDBOX' : 'LIVE' }}
                                    </label>
                                </form>
                            </td>
                            <td class="px-5 py-3">
                                <x-ui.status-pill :status="$p->is_active ? 'successful' : 'failed'" />
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.providers.edit', $p) }}" class="ss-table-action bg-[var(--ss-brand)] text-[var(--ss-on-brand)]">Edit</a>
                                    <a href="{{ route('admin.providers.mappings', $p) }}" class="ss-table-action bg-[var(--ss-surface-2)] text-[var(--ss-primary-ink)]">Plan IDs</a>
                                    <form method="POST" action="{{ route('admin.providers.test', $p) }}">@csrf
                                        <button class="ss-table-action bg-[var(--ss-surface-2)] text-[var(--ss-muted)] hover:bg-[var(--ss-surface-3)]">Test</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.providers.toggle', $p) }}">@csrf
                                        <button class="ss-table-action bg-[var(--ss-surface-2)] text-[var(--ss-muted)] hover:bg-[var(--ss-surface-3)]">{{ $p->is_active ? 'Disable' : 'Enable' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.providers.delete', $p) }}" onsubmit="return confirm('Remove {{ $p->name }} and all its plan mappings?')">@csrf
                                        <button class="ss-table-action bg-[var(--ss-danger-soft)] text-[var(--ss-danger-ink)]">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
    </x-ui.table-region>

    <div class="rounded-3xl bg-[var(--ss-surface)] p-5 text-[11px] leading-relaxed text-[var(--ss-body)]">
        <p class="mb-2 text-xs font-extrabold text-[var(--ss-primary-ink)]">Live provider contract (dispatched by VendorRouterService)</p>
        <pre class="ss-code ss-scroll mt-2">POST {base_url}/purchase
Authorization: Bearer {api_key}
X-Secret-Key: {secret_key}

{ "request_id": "AIRTIME-…", "plan_code": "MTN-SME-1GB", "service_id": "DATA-1001",
  "recipient": { "phone": "0803…" } }

success ⇔ HTTP 2xx + { "status": "success|successful|delivered|completed" }  (or code 200|00|000)</pre>
        <p class="mt-2">Identity look-ups (meter / IUC verify) call <span class="font-bold">POST {base_url}/verify</span> expecting <span class="font-bold">customer_name</span>.</p>
    </div>
</div>
@endsection
