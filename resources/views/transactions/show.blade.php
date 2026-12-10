@extends('layouts.app')

@section('title', 'Transaction '.$transaction->reference)

@section('content')
<div class="mx-auto max-w-2xl space-y-5">
    <a href="{{ route('transactions.index') }}" class="text-xs font-bold text-[var(--color-body)] hover:text-brand-700 dark:hover:text-white">← All transactions</a>

    @if (session('purchase.success'))
        <div class="rounded-2xl bg-accent-50 px-4 py-3 text-xs font-bold text-accent-600 dark:bg-accent-500/10">{{ session('purchase.success') }}</div>
    @endif

    <x-ui.card padding="p-0" class="overflow-hidden">
        {{-- Header: reference + 5-state pill --}}
        <div class="flex items-center justify-between gap-3 bg-gradient-to-r from-brand-800 to-brand-950 px-5 py-4">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-wider text-brand-200">SwiftSub receipt</p>
                <p class="ss-num truncate text-sm font-extrabold text-white">{{ $transaction->reference }}</p>
            </div>
            <x-ui.status-pill :status="$transaction->status" />
        </div>

        {{-- Details (user-relevant fields only — no routing/vendor internals) --}}
        <dl class="divide-y divide-slate-100 dark:divide-slate-800">
            <div class="flex justify-between gap-3 px-5 py-3 text-sm">
                <dt class="text-[var(--color-body)]">Service</dt>
                <dd class="font-bold capitalize text-slate-700 dark:text-slate-200">{{ $transaction->service_type }}</dd>
            </div>

            @php
                $displayKeys = ['network', 'provider', 'disco', 'bundle', 'plan', 'exam', 'quantity', 'phone', 'meter_number', 'iuc', 'customer_name', 'meter_type'];
                $details = collect($transaction->recipient_details ?? [])
                    ->only($displayKeys)
                    ->filter(fn ($v) => is_scalar($v) && $v !== '');
            @endphp
            @foreach ($details as $label => $value)
                <div class="flex justify-between gap-3 px-5 py-3 text-sm">
                    <dt class="text-[var(--color-body)]">{{ ucfirst(str_replace('_', ' ', $label)) }}</dt>
                    <dd class="ss-num text-right font-bold text-slate-700 dark:text-slate-200">{{ $value }}</dd>
                </div>
            @endforeach

            <div class="flex justify-between gap-3 px-5 py-3 text-sm">
                <dt class="text-[var(--color-body)]">Amount</dt>
                <dd class="font-bold text-slate-700 dark:text-slate-200"><x-ui.money :amount="$transaction->amount" /></dd>
            </div>
            <div class="flex justify-between gap-3 px-5 py-3 text-sm">
                <dt class="text-[var(--color-body)]">Total debited</dt>
                <dd class="font-extrabold text-[var(--color-primary)]"><x-ui.money :amount="$transaction->total_debited" /></dd>
            </div>
            <div class="flex justify-between gap-3 px-5 py-3 text-sm">
                <dt class="text-[var(--color-body)]">Date</dt>
                <dd class="ss-num font-bold text-slate-700 dark:text-slate-200">{{ $transaction->created_at->format('d M Y, H:i:s') }}</dd>
            </div>
        </dl>

        {{-- Indeterminate outcome explainer --}}
        @if ($transaction->status === 'processing')
            <div class="border-t border-amber-200 bg-amber-50 px-5 py-4 dark:border-amber-500/30 dark:bg-amber-500/10" role="status">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-500 text-white" aria-hidden="true">
                        <svg class="h-4 w-4 animate-pulse" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
                    </span>
                    <div>
                        <p class="text-sm font-extrabold text-amber-700 dark:text-amber-300">Confirming with network/provider</p>
                        <p class="mt-1 text-xs leading-relaxed text-amber-700/90 dark:text-amber-300/90">
                            Your funds are safely held, not lost. Do not re-purchase while confirmation is in progress; if delivery fails, your wallet is refunded automatically.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        {{-- Exam PINs / tokens (successful only) --}}
        @php
            $rawPayload = $transaction->vendor_response_payload ?? [];
            if (is_string($rawPayload)) { $d=json_decode($rawPayload,true); if(is_array($d)) $rawPayload=$d; else $rawPayload=[]; }

            $pins = data_get($rawPayload, 'pins', []);
            if (is_string($pins)) { $dp=json_decode($pins,true); if(is_array($dp)) $pins=$dp; else $pins=[]; }
            if (is_numeric($pins)) $pins = [['pin'=>(string)$pins]];
            if (!is_array($pins)) $pins = [];

            $cleanPins = [];
            $addClean = function($val, $serial=null) use (&$cleanPins) {
                if (!is_string($val) && !is_numeric($val)) return;
                $v = trim((string)$val);
                if ($v==='' || $v==='----------') return;
                if (str_starts_with($v,'{') || str_starts_with($v,'[') || str_starts_with($v,'<')) return;
                if (!ctype_digit($v)) return;
                if (strlen($v) < 10 || strlen($v) > 16) return;
                foreach ($cleanPins as $ex) { if (($ex['pin']??'')===$v) return; }
                $cleanPins[] = ['pin'=>$v, 'serial'=>$serial];
            };

            foreach ($pins as $p) {
                if (is_array($p)) {
                    $v = $p['pin'] ?? $p['code'] ?? $p['token'] ?? '';
                    $addClean($v, $p['serial'] ?? null);
                } else {
                    $addClean((string)$p);
                }
            }
            $pins = $cleanPins;

            if (empty($pins)) {
                $tmp = [];
                $addTmp = function($val) use (&$tmp) {
                    if (!$val || !is_string($val) && !is_numeric($val)) return;
                    $val = trim((string)$val);
                    if ($val==='' || $val==='----------') return;
                    if (!ctype_digit($val)) return;
                    if (strlen($val) < 10 || strlen($val) > 16) return;
                    foreach ($tmp as $ex) { if (($ex['pin']??'')===$val) return; }
                    $tmp[] = ['pin'=>$val];
                };
                for ($i=1; $i<=5; $i++) {
                    $k = $i===1 ? 'pin' : 'pin'.$i;
                    $cands = [
                        data_get($rawPayload, $k),
                        data_get($rawPayload, 'data.'.$k),
                        data_get($rawPayload, 'result.'.$k),
                        data_get($rawPayload, 'response.'.$k),
                        data_get($rawPayload, 'raw_response.'.$k),
                    ];
                    foreach ($cands as $cand) {
                        if ($cand) { $addTmp($cand); }
                    }
                }
                $pins = $tmp;
                if (empty($pins)) {
                    $rb = data_get($rawPayload, 'raw_body') ?? '';
                    if ($rb && is_string($rb)) {
                        if (preg_match_all('/"pin\d*"\s*:\s*"(\d{10,16})"/i', $rb, $m)) {
                            foreach ($m[1] as $mp) $addTmp($mp);
                            $pins = $tmp;
                        }
                    }
                }
            }
            $finalPins = [];
            $seen = [];
            foreach ($pins as $p) { $v=$p['pin']??''; if($v && !in_array($v,$seen)){ $seen[]=$v; $finalPins[]=$p; } }
            $pins = $finalPins;
        @endphp

        @if (!empty($pins) && $transaction->status === 'successful')
            <div class="border-t border-slate-100 bg-accent-50/50 px-5 py-4 dark:border-slate-800 dark:bg-accent-500/5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-accent-600 dark:text-accent-400">Your result-checker pin{{ count($pins) > 1 ? 's ('.count($pins).')' : '' }}</p>
                <div class="mt-2 grid gap-2">
                    @foreach ($pins as $idx => $pin)
                        @php $pinValue = $pin['pin'] ?? ''; @endphp
                        <div class="ss-num rounded-xl border border-accent-200 bg-white px-3 py-3 text-sm shadow-sm dark:bg-slate-900">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-[var(--color-body)]">PIN {{ $idx+1 }}</span>
                                <button type="button" x-data="{copied:false}"
                                        @click="SwiftSub.copy('{{ $pinValue }}').then(ok => { if (ok) { copied = true; setTimeout(() => copied = false, 2000); } })"
                                        class="tap-target rounded bg-brand-800 px-2.5 py-1 text-[11px] font-bold text-white"
                                        x-text="copied ? 'Copied!' : 'Copy'">
                                </button>
                            </div>
                            <div class="mt-1 text-lg font-extrabold tracking-wider text-brand-800 dark:text-brand-300">{{ $pinValue }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @elseif($transaction->service_type === 'education' && $transaction->status === 'successful')
            <div class="border-t border-amber-100 bg-amber-50 px-5 py-4 dark:border-amber-900/30 dark:bg-amber-500/10">
                <p class="text-[11px] font-bold uppercase tracking-wider text-amber-600">⚠️ Pin processing</p>
                <p class="mt-1 text-xs text-amber-700 dark:text-amber-300">Your pins are being generated. If they are not shown in 2 minutes, check {{ $transaction->user->email ?? 'your email' }}. Ref: {{ $transaction->reference }}</p>
            </div>
        @endif

        {{-- Failure / refund summary (friendly copy, no raw vendor dumps) --}}
        @if (in_array($transaction->status, ['refunded', 'failed'], true))
            <div class="border-t border-rose-100 bg-rose-50 px-5 py-4 dark:border-rose-900/30 dark:bg-rose-500/10">
                <p class="text-[11px] font-bold uppercase tracking-wider text-rose-600">{{ $transaction->status === 'refunded' ? 'Refunded' : 'Failed' }}</p>
                <p class="mt-1 text-sm font-bold text-rose-700 dark:text-rose-300">
                    @if ($transaction->status === 'refunded')
                        This purchase could not be completed. <x-ui.money :amount="$transaction->total_debited" /> has been returned to your wallet.
                    @else
                        This purchase could not be completed. Any debit has been reversed to your wallet.
                    @endif
                </p>
            </div>
        @endif

        @if ($transaction->status === 'successful')
            <div class="border-t border-green-100 bg-green-50 px-5 py-3 dark:border-green-900/30 dark:bg-green-500/10">
                <p class="text-[11px] font-bold text-green-700">✅ Successful — receipt sent to {{ $transaction->user->email ?? 'your email' }}</p>
            </div>
        @endif

        {{-- Actions --}}
        <div class="flex flex-wrap gap-3 border-t border-[var(--color-border)] px-5 py-4">
            <button type="button" x-data="{copied:false}"
                    @click="SwiftSub.copy('{{ $transaction->reference }}').then(ok => { if (ok) { copied = true; setTimeout(() => copied = false, 2000); } })"
                    class="tap-target rounded-xl border border-[var(--color-border)] px-4 py-3 text-sm font-bold text-[var(--color-ink)] hover:bg-slate-50 dark:hover:bg-slate-800"
                    aria-label="Copy transaction reference"
                    x-text="copied ? 'Copied!' : 'Copy reference'">
            </button>

            @if ($transaction->status === 'successful')
                <a href="{{ route('transactions.receipt', $transaction) }}"
                   class="tap-target flex items-center justify-center gap-1.5 rounded-xl bg-brand-800 px-4 py-3 text-sm font-bold text-white hover:opacity-90">
                    ⬇︎ Download receipt (PDF)
                </a>
            @endif

            <button type="button" x-data="{ shareMsg: '' }"
                    @click="SwiftSub.share({ title: 'SwiftSub receipt', text: 'SwiftSub {{ $transaction->status }} · {{ $transaction->reference }} · ₦{{ number_format((float) $transaction->total_debited, 2) }}', url: '{{ route('transactions.show', $transaction) }}' }).then(r => { shareMsg = r === 'copied' ? 'Copied!' : (r === 'shared' ? 'Shared!' : ''); if (shareMsg) setTimeout(() => shareMsg = '', 2000); })"
                    class="tap-target rounded-xl border border-[var(--color-border)] px-4 py-3 text-sm font-bold text-[var(--color-ink)] hover:bg-slate-50 dark:hover:bg-slate-800">
                Share receipt <span x-show="shareMsg" x-text="shareMsg" class="ml-1 text-[var(--color-primary)]"></span>
            </button>
        </div>
    </x-ui.card>
</div>
@endsection
