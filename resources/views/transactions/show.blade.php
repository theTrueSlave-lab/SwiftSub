@extends('layouts.app')

@section('title', 'Transaction '.$transaction->reference)

@section('content')
<div class="mx-auto max-w-2xl space-y-5">
    <a href="{{ route('transactions.index') }}" class="text-xs font-bold text-slate-400 hover:text-brand-700 dark:hover:text-white">← All transactions</a>

    @if (session('purchase.success'))
        <div class="rounded-2xl bg-accent-50 px-4 py-3 text-xs font-bold text-accent-600 dark:bg-accent-500/10">{{ session('purchase.success') }}</div>
    @endif

    <div class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-card dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between bg-gradient-to-r from-brand-800 to-brand-950 px-5 py-4">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-brand-200">SwiftSub receipt</p>
                <p class="ss-num text-sm font-extrabold text-white">{{ $transaction->reference }}</p>
            </div>
            <span class="rounded-full px-3 py-1 text-[10px] font-extrabold uppercase
                {{ $transaction->status === 'successful' ? 'bg-accent-500 text-white' : ($transaction->status === 'refunded' ? 'bg-sky-500 text-white' : ($transaction->status === 'pending' ? 'bg-amber-400 text-slate-900' : 'bg-rose-500 text-white')) }}">
                {{ $transaction->status }}
            </span>
        </div>

        <dl class="divide-y divide-slate-100 dark:divide-slate-800">
            <div class="flex justify-between px-5 py-3 text-sm">
                <dt class="text-slate-400">Service</dt>
                <dd class="font-bold capitalize text-slate-700 dark:text-slate-200">{{ $transaction->service_type }}</dd>
            </div>
            @if ($transaction->recipient_details)
                @foreach ($transaction->recipient_details as $label => $value)
                    @if (is_scalar($value))
                        <div class="flex justify-between px-5 py-3 text-sm">
                            <dt class="text-slate-400">{{ ucfirst(str_replace('_', ' ', $label)) }}</dt>
                            <dd class="ss-num font-bold text-slate-700 dark:text-slate-200">{{ $value }}</dd>
                        </div>
                    @endif
                @endforeach
            @endif
            <div class="flex justify-between px-5 py-3 text-sm">
                <dt class="text-slate-400">Amount</dt>
                <dd class="ss-num font-bold text-slate-700 dark:text-slate-200">₦{{ number_format((float) $transaction->amount, 2) }}</dd>
            </div>
            <div class="flex justify-between px-5 py-3 text-sm">
                <dt class="text-slate-400">Total debited</dt>
                <dd class="ss-num font-extrabold text-accent-500">₦{{ number_format((float) $transaction->total_debited, 2) }}</dd>
            </div>
            <div class="flex justify-between px-5 py-3 text-sm">
                <dt class="text-slate-400">Date</dt>
                <dd class="ss-num font-bold text-slate-700 dark:text-slate-200">{{ $transaction->created_at->format('d M Y, H:i:s') }}</dd>
            </div>
        </dl>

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
                // STRICT: numeric only 10-16 digits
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
                <p class="text-[10px] font-bold uppercase tracking-wider text-accent-600 dark:text-accent-400">Your result-checker pin{{ count($pins) > 1 ? 's ('.count($pins).')' : '' }}</p>
                <div class="mt-2 grid gap-2">
                    @foreach ($pins as $idx => $pin)
                        @php $pinValue = $pin['pin'] ?? ''; @endphp
                        <div class="ss-num rounded-xl bg-white px-3 py-3 text-sm shadow-sm dark:bg-slate-900 border border-accent-200">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold text-slate-400">PIN {{ $idx+1 }}</span>
                                <button x-data="{copied:false}" @click="navigator.clipboard.writeText('{{ $pinValue }}'); copied=true; setTimeout(()=>copied=false,2000)" class="rounded bg-brand-800 px-2.5 py-1 text-[10px] text-white" x-text="copied ? 'Copied ✓' : 'Copy'"></button>
                            </div>
                            <div class="mt-1 font-extrabold tracking-wider text-lg text-brand-800 dark:text-brand-300">{{ $pinValue }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @elseif($transaction->service_type === 'education' && $transaction->status === 'successful')
            <div class="border-t border-amber-100 bg-amber-50 px-5 py-4 dark:border-amber-900/30 dark:bg-amber-500/10">
                <p class="text-[10px] font-bold uppercase tracking-wider text-amber-600">⚠️ Pin processing</p>
                <p class="mt-1 text-xs text-amber-700 dark:text-amber-300">Your pins are being generated. If not shown in 2 minutes, check email <span class="font-bold">{{ $transaction->user->email ?? '' }}</span>. Ref: {{ $transaction->reference }} | Provider: {{ $transaction->provider_slug ?? 'auto' }}</p>
            </div>
        @endif

        @if(in_array($transaction->status, ['refunded', 'failed']))
            @php
                $payload = $transaction->vendor_response_payload ?? [];
                $failureReason = $payload['error'] ?? $payload['message'] ?? $payload['reason'] ?? 'Vendor could not fulfil this purchase. Your wallet has been auto-refunded.';
                if (is_array($failureReason)) $failureReason = json_encode($failureReason);
            @endphp
            <div class="border-t border-rose-100 bg-rose-50 px-5 py-4 dark:border-rose-900/30 dark:bg-rose-500/10">
                <p class="text-[10px] font-bold uppercase tracking-wider text-rose-600">❌ Failure Reason</p>
                <p class="mt-1 text-sm font-bold text-rose-700 dark:text-rose-300">{{ $failureReason }}</p>
            </div>
        @endif

        @if($transaction->status === 'successful')
            <div class="border-t border-green-100 bg-green-50 px-5 py-3 dark:border-green-900/30 dark:bg-green-500/10">
                <p class="text-[11px] font-bold text-green-700">✅ Successful — receipt sent to {{ $transaction->user->email ?? 'your email' }}</p>
            </div>
        @endif

        <div class="flex gap-3 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
            <a href="{{ route('transactions.receipt', $transaction) }}" class="flex flex-1 items-center justify-center gap-1.5 rounded-xl px-4 py-3 text-sm font-bold text-white hover:opacity-90 {{ $transaction->status === 'successful' ? 'bg-brand-800' : 'bg-slate-700' }}">
                ⬇︎ Download receipt (PDF) — {{ ucfirst($transaction->status) }}
            </a>
        </div>
    </div>
</div>
@endsection
