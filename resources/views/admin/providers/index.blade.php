@extends('admin.layouts.admin')

@section('title', 'API Providers')

@section('content')
<div x-data="{ open: false }">
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-extrabold text-slate-800 dark:text-white">VTU API Providers</h1>
            <p class="text-xs text-[var(--color-body)]">Highest-priority active provider wins each service. Sandbox = simulated, uncheck for live dispatch.</p>
        </div>
        <button @click="open = !open; $nextTick(() => open && document.getElementById('new-provider-panel').scrollIntoView({ behavior: 'smooth' }))"
                class="rounded-xl bg-accent-500 px-4 py-2.5 text-xs font-bold text-white hover:bg-accent-600">
            <span x-text="open ? '✕ Close panel' : '+ Add provider'">+ Add provider</span>
        </button>
    </div>

    <!-- Add provider -->
    <div id="new-provider-panel" x-show="open" x-transition class="rounded-3xl border-2 border-accent-500/40 bg-white p-5 shadow-card dark:border-slate-800 dark:bg-slate-900" x-cloak>
        <form method="POST" action="{{ route('admin.providers.store') }}" class="grid gap-3 sm:grid-cols-3" x-data="{ driver: 'generic', isTokenVtu() { return ['alrahuz', 'maskawa', 'opendatasub'].includes(this.driver); } }">
            @csrf
            <input name="name" required placeholder="Provider name" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">
            <input name="slug" required placeholder="slug (e.g. alrahuz-data)" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">
            <select name="driver" x-model="driver" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs font-bold outline-none dark:bg-slate-800">
                <option value="generic">Driver: Generic (/purchase)</option>
                <option value="alrahuz">Driver: Alrahuz Data</option>
                <option value="maskawa">Driver: Maskawa Sub</option>
                <option value="opendatasub">Driver: OpenDataSub</option>
            </select>
            <input name="base_url" type="url" required placeholder="https://api.vendor.com/v1 (Alrahuz: https://alrahuzdata.com.ng/api)" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">
            <input name="api_key" required placeholder="API key / token" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">
            <input name="secret_key" placeholder="Secret key" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">
            <input name="priority" type="number" min="0" max="999" value="10" placeholder="Priority (higher wins)" class="rounded-xl border-0 bg-slate-100 px-3 py-2.5 text-xs outline-none dark:bg-slate-800">

            <!-- Token-VTU only: numeric network ids + Maskawa payment_medium -->
            <div x-show="isTokenVtu()" x-transition class="sm:col-span-3 rounded-2xl bg-amber-50 p-4 dark:bg-amber-500/10" x-cloak>
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-amber-600 dark:text-amber-300">Vendor network IDs <span class="font-normal normal-case">(from the vendor's dashboard — required per network you sell)</span></p>
                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach (['MTN' => 'MTN', 'GLO' => 'GLO', 'AIRTEL' => 'Airtel', '9MOBILE' => '9mobile'] as $net => $label)
                        <label class="block">
                            <span class="text-[11px] font-bold text-slate-500 dark:text-slate-300">{{ $label }} network_id</span>
                            <input name="network_ids[{{ $net }}]" type="number" min="0" placeholder="e.g. {{ $loop->iteration }}"
                                   class="ss-num mt-1 w-full rounded-xl border-0 bg-white px-3 py-2 text-xs outline-none dark:bg-slate-800">
                        </label>
                    @endforeach
                </div>
                <div x-show="driver === 'maskawa'" class="mt-3" x-cloak>
                    <label class="block">
                        <span class="text-[11px] font-bold text-amber-600 dark:text-amber-300">payment_medium (OPTIONAL &amp; UNCONFIRMED — Maskawa only)</span>
                        <input name="payment_medium" placeholder="leave blank unless Maskawa confirms a value"
                               class="mt-1 w-full rounded-xl border-0 bg-white px-3 py-2 text-xs outline-none dark:bg-slate-800">
                    </label>
                    <p class="mt-1 text-[11px] leading-relaxed text-amber-600 dark:text-amber-300">⚠️ Appears in Maskawa's example data body with a truncated note — requirement unknown. Blank = the key is omitted from requests entirely. Data purchases may fail against Maskawa if it turns out to be required.</p>
                </div>
                <p class="mt-2 text-[11px] text-amber-600 dark:text-amber-300">⚠️ Plan IDs are set per-plan afterwards: open <b>Edit → Plan IDs / mappings</b> and enter the vendor's numeric plan id for each data plan. Cable/electricity/education are not supported by this driver.</p>
            </div>

            <div class="sm:col-span-3">
                <p class="mb-1 text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)]">Map to service categories (auto-creates plan-code mappings)</p>
                <div class="flex flex-wrap gap-3 text-xs font-semibold text-slate-600 dark:text-slate-300">
                    @foreach (['data' => '📶 Data', 'airtime' => '📱 Airtime', 'cable' => '📺 Cable', 'electricity' => '⚡ Electricity', 'education' => '🎓 Education'] as $c => $label)
                        <label class="flex items-center gap-1.5" :class="isTokenVtu() && !['data','airtime'].includes('{{ $c }}') && 'pointer-events-none opacity-40'">
                            <input type="checkbox" name="categories[]" value="{{ $c }}" checked
                                   :disabled="isTokenVtu() && !['data','airtime'].includes('{{ $c }}')" class="accent-[#1fa55a]"> {{ $label }}
                        </label>
                    @endforeach
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_sandbox" value="1" class="accent-[#1fa55a]"> 🧪 Sandbox mode (simulate)</label>
                </div>
            </div>
            <div class="sm:col-span-3">
                <button class="rounded-xl bg-brand-800 px-6 py-2.5 text-xs font-bold text-white hover:bg-brand-900">Add provider &amp; map services</button>
            </div>
        </form>
    </div>
</div>

    <!-- Provider list -->
    <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="ss-scroll overflow-x-auto">
            <table class="w-full min-w-[1020px] text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-[var(--color-body)] dark:bg-slate-800/80">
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
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($providers as $p)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                            <td class="px-5 py-3">
                                <p class="font-bold text-slate-700 dark:text-slate-200">{{ $p->name }}</p>
                                <p class="text-[11px] text-[var(--color-body)]">{{ $p->slug }}</p>
                            </td>
                            <td class="px-5 py-3 text-[11px] text-slate-500">{{ $p->base_url }}</td>
                            <td class="px-5 py-3 text-center">
                                <span class="rounded-full px-2 py-px text-[11px] font-extrabold uppercase {{ $p->isTokenVtuDriver() ? 'bg-indigo-100 text-indigo-600' : 'bg-slate-100 text-slate-500 dark:bg-slate-800' }} dark:text-indigo-300">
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
                                           class="ss-num w-16 rounded-lg border-0 bg-slate-100 px-2 py-1.5 text-center text-xs font-bold outline-none dark:bg-slate-800">
                                </form>
                            </td>
                            <td class="ss-num px-5 py-3 text-center text-xs font-bold text-slate-600 dark:text-slate-300">{{ $p->mappings }}</td>
                            <td class="px-5 py-3 text-center">
                                @php $bal = $balances[$p->id] ?? null; @endphp
                                @if($bal !== null)
                                    <span class="ss-num inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-extrabold {{ $bal < 2000 ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/10' : ($bal < 5000 ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/10' : 'bg-accent-50 text-accent-700 dark:bg-accent-500/10') }} dark:text-rose-300 dark:text-amber-300 dark:text-accent-300">
                                        ₦{{ number_format($bal, 0) }}
                                    </span>
                                @else
                                    <span class="text-[11px] text-[var(--color-body)]">—</span>
                                @endif
                                <form method="POST" action="{{ route('admin.providers.balance', $p) }}" class="mt-1">
                                    @csrf
                                    <button class="text-[11px] font-bold text-brand-600 hover:underline dark:text-brand-400">Refresh</button>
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
                                    <label class="flex cursor-pointer items-center gap-2 text-[11px] font-bold {{ $p->is_sandbox ? 'text-amber-500' : 'text-accent-500' }} dark:text-amber-300 dark:text-accent-300">
                                        <input type="checkbox" name="is_sandbox" value="1" {{ $p->is_sandbox ? 'checked' : '' }} onchange="this.checked || this.form.append(Object.assign(document.createElement('input'),{type:'hidden',name:'is_sandbox',value:'0'})); this.form.submit()" class="accent-[#1fa55a]">
                                        {{ $p->is_sandbox ? 'SANDBOX' : 'LIVE' }}
                                    </label>
                                </form>
                            </td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2 py-px text-[11px] font-extrabold uppercase {{ $p->is_active ? 'bg-accent-50 text-accent-600' : 'bg-slate-200 text-slate-500' }} dark:bg-accent-500/15 dark:text-accent-300">{{ $p->is_active ? 'enabled' : 'disabled' }}</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('admin.providers.edit', $p) }}" class="rounded-lg bg-brand-800 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-brand-900">Edit</a>
                                    <a href="{{ route('admin.providers.mappings', $p) }}" class="rounded-lg bg-brand-50 px-2.5 py-1.5 text-[11px] font-bold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-300">Plan IDs</a>
                                    <form method="POST" action="{{ route('admin.providers.test', $p) }}">@csrf
                                        <button class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-[11px] font-bold text-slate-500 hover:bg-slate-200 dark:bg-slate-800">Test</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.providers.toggle', $p) }}">@csrf
                                        <button class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-[11px] font-bold text-slate-500 hover:bg-slate-200 dark:bg-slate-800">{{ $p->is_active ? 'Disable' : 'Enable' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.providers.delete', $p) }}" onsubmit="return confirm('Remove {{ $p->name }} and all its plan mappings?')">@csrf
                                        <button class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-500 hover:bg-rose-100 dark:bg-rose-500/15 dark:text-rose-300">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-3xl bg-slate-900 p-5 text-[11px] leading-relaxed text-slate-300">
        <p class="mb-2 text-xs font-extrabold text-accent-400">Live provider contract (dispatched by VendorRouterService)</p>
        <pre class="ss-scroll overflow-x-auto">POST {base_url}/purchase
Authorization: Bearer {api_key}
X-Secret-Key: {secret_key}

{ "request_id": "AIRTIME-…", "plan_code": "MTN-SME-1GB", "service_id": "DATA-1001",
  "recipient": { "phone": "0803…" } }

success ⇔ HTTP 2xx + { "status": "success|successful|delivered|completed" }  (or code 200|00|000)</pre>
        <p class="mt-2">Identity look-ups (meter / IUC verify) call <span class="font-bold">POST {base_url}/verify</span> expecting <span class="font-bold">customer_name</span>.</p>
    </div>
</div>
@endsection
