{{-- dompdf receipt: supports both successful and failed with reason --}}
<?php $c = config('design'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>SwiftSub Receipt {{ $tx->reference }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: {{ $c['brand'] }}; margin: 24px; }
        .header { border-bottom: 3px solid {{ $tx->status === 'successful' ? $c['primary_fill'] : $c['danger'] }}; padding-bottom: 10px; margin-bottom: 16px; }
        .brand { font-size: 22px; font-weight: bold; color: {{ $c['brand'] }}; }
        .tag   { font-size: 11px; color: {{ $c['muted'] }}; }
        .badge-success { display: inline-block; background: {{ $c['primary_fill'] }}; color: {{ $c['surface'] }}; font-size: 11px; font-weight: bold; padding: 3px 10px; border-radius: 10px; }
        .badge-failed { display: inline-block; background: {{ $c['danger'] }}; color: {{ $c['surface'] }}; font-size: 11px; font-weight: bold; padding: 3px 10px; border-radius: 10px; }
        .badge-refunded { display: inline-block; background: {{ $c['trust'] }}; color: {{ $c['surface'] }}; font-size: 11px; font-weight: bold; padding: 3px 10px; border-radius: 10px; }
        .badge-processing { display: inline-block; background: {{ $c['warning_fill'] }}; color: {{ $c['ink'] }}; font-size: 11px; font-weight: bold; padding: 3px 10px; border-radius: 10px; }
        .badge-pending { display: inline-block; background: {{ $c['warning_fill'] }}; color: {{ $c['ink'] }}; font-size: 11px; font-weight: bold; padding: 3px 10px; border-radius: 10px; }
        table  { width: 100%; border-collapse: collapse; margin-top: 8px; }
        td     { padding: 8px 4px; border-bottom: 1px solid {{ $c['border'] }}; font-size: 13px; }
        td.k   { color: {{ $c['muted'] }}; width: 40%; }
        td.v   { font-weight: bold; text-align: right; }
        .total { background: {{ $c['trust_soft'] }}; }
        .total td { border-bottom: none; font-size: 15px; }
        .fail-box { margin-top: 16px; background: {{ $c['danger_soft'] }}; border: 1px solid {{ $c['danger'] }}; padding: 12px; border-radius: 8px; }
        .fail-title { font-size: 12px; font-weight: bold; color: {{ $c['danger'] }}; }
        .fail-reason { font-size: 13px; color: {{ $c['danger'] }}; margin-top: 4px; }
        .success-box { margin-top: 16px; background: {{ $c['primary_soft'] }}; border: 1px solid {{ $c['primary_fill'] }}; padding: 12px; border-radius: 8px; font-size: 12px; color: {{ $c['primary'] }}; }
        .footer { margin-top: 22px; font-size: 11px; color: {{ $c['muted'] }}; text-align: center; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="header">
        <table><tr>
            <td style="border:none; width:70%;">
                <span class="brand">SwiftSub</span><br>
                <span class="tag">Virtual Top-Up · Data · Airtime · Bills · Pins</span>
            </td>
            <td style="border:none; text-align:right;">
                @if($tx->status === 'successful')
                    <span class="badge-success">PAID · SUCCESSFUL</span>
                @elseif($tx->status === 'refunded')
                    <span class="badge-refunded">REFUNDED</span>
                @elseif($tx->status === 'processing')
                    <span class="badge-processing">PROCESSING</span>
                @elseif($tx->status === 'pending')
                    <span class="badge-pending">PENDING</span>
                @else
                    <span class="badge-failed">FAILED</span>
                @endif
                <br>
                <span class="tag">{{ $tx->created_at->format('d M Y, H:i') }}</span>
            </td>
        </tr></table>
    </div>

    <table>
        <tr><td class="k">Receipt reference</td><td class="v">{{ $tx->reference }}</td></tr>
        <tr><td class="k">Customer</td><td class="v">{{ $user->name }} ({{ $user->email }})</td></tr>
        <tr><td class="k">Service</td><td class="v">{{ ucfirst($tx->service_type) }}</td></tr>
        @php
            $statusLabel = ['pending' => 'Pending', 'processing' => 'Processing', 'successful' => 'Successful', 'failed' => 'Failed', 'refunded' => 'Refunded'][$tx->status] ?? ucfirst((string) $tx->status);
        @endphp
        <tr><td class="k">Status</td><td class="v">{{ strtoupper($statusLabel) }}</td></tr>
        @foreach (($tx->recipient_details ?? []) as $label => $value)
            @if (is_scalar($value) && ! in_array($label, ['service_name'], true))
                <tr><td class="k">{{ ucfirst(str_replace('_', ' ', $label)) }}</td><td class="v">{{ $value }}</td></tr>
            @endif
        @endforeach
        <tr><td class="k">Amount</td><td class="v"><x-ui.money :amount="$tx->amount" /></td></tr>
        @if ((float) ($tx->discount ?? 0) > 0)
            <tr><td class="k">Tier discount</td><td class="v">−<x-ui.money :amount="$tx->discount" /></td></tr>
        @endif
        @if ((float) $tx->fee > 0)
            <tr><td class="k">Fee</td><td class="v"><x-ui.money :amount="$tx->fee" /></td></tr>
        @endif
        <tr class="total"><td class="k">{{ $tx->status === 'successful' ? 'Total paid' : 'Total debited' }}</td><td class="v"><x-ui.money :amount="$tx->total_debited" /></td></tr>
    </table>

    @if($tx->status !== 'successful')
        {{-- Customer-friendly copy only: never echo raw upstream error dumps. --}}
        @php
            $reason = match ($tx->status) {
                'processing' => 'We are confirming this purchase with the network/provider. Your funds are safely held, not lost.',
                'pending'    => 'This purchase is still pending confirmation.',
                'refunded'   => 'This purchase could not be completed. Your payment was returned to your wallet.',
                default      => 'This purchase could not be completed. Any debit has been reversed to your wallet.',
            };
        @endphp
        <div class="fail-box">
            <div class="fail-title">TRANSACTION {{ strtoupper($statusLabel) }}</div>
            <div class="fail-reason">{{ $reason }}</div>
            @if(in_array($tx->status, ['refunded', 'failed'], true))
                <div style="margin-top:8px; font-size:11px; color:{{ $c['primary'] }}; font-weight:bold;">✅ Refunded: <x-ui.money :amount="$tx->total_debited" /> returned to your wallet</div>
            @endif
        </div>
    @else
        @php
            $rawPayload = $tx->vendor_response_payload ?? [];
            if (is_string($rawPayload)) { $d=json_decode($rawPayload,true); if(is_array($d)) $rawPayload=$d; else $rawPayload=[]; }
            $pins = data_get($rawPayload, 'pins', []);
            if (is_string($pins)) { $dp=json_decode($pins,true); if(is_array($dp)) $pins=$dp; else $pins=[]; }
            if (!is_array($pins)) $pins=[];
            $cleanPins=[];
            $add=function($v){ if(!$v||!is_string($v)&&!is_numeric($v))return; $v=trim((string)$v); if($v===''||$v==='----------'||strlen($v)<6||strlen($v)>60)return; if(str_starts_with($v,'{')||str_starts_with($v,'[')||preg_match_all('/\d/',$v)<6)return; foreach($GLOBALS['cleanPins']??[] as $ex){ if(($ex['pin']??'')===$v)return; } $GLOBALS['cleanPins'][]=['pin'=>$v]; };
            // Use closure with reference
            $cleanPins=[];
            $addClean=function($val) use (&$cleanPins){ if(!$val||!is_string($val)&&!is_numeric($val))return; $val=trim((string)$val); if($val===''||$val==='----------'||strlen($val)<6||strlen($val)>60)return; if(str_starts_with($val,'{')||str_starts_with($val,'[')||preg_match_all('/\d/',$val)<6)return; foreach($cleanPins as $ex){ if(($ex['pin']??'')===$val)return; } $cleanPins[]=['pin'=>$val]; };
            foreach($pins as $p){ $v=is_array($p)?($p['pin']??$p['code']??''):(string)$p; $addClean($v); }
            if(empty($cleanPins)){
                for($i=1;$i<=5;$i++){ $k=$i===1?'pin':'pin'.$i; $c=$rawPayload[$k]??$rawPayload['data'][$k]??$rawPayload['result'][$k]??$rawPayload['response'][$k]??$rawPayload['raw_response'][$k]??null; if($c){ $addClean($c); } }
            }
            if(empty($cleanPins)){
                $tmp=[]; $addTmp=function($val) use (&$tmp){ if(!$val||!is_string($val)&&!is_numeric($val))return; $val=trim((string)$val); if($val===''||$val==='----------'||strlen($val)<6||strlen($val)>60)return; if(str_starts_with($val,'{')||preg_match_all('/\d/',$val)<6)return; foreach($tmp as $ex){ if(($ex['pin']??'')===$val)return; } $tmp[]=['pin'=>$val]; };
                $search=function($data,$d=0) use (&$search,$addTmp){ if($d>5||!is_array($data))return; foreach($data as $kk=>$vv){ $lk=strtolower((string)$kk); if(str_contains($lk,'pin')||$lk==='code'||$lk==='token'){ if(is_string($vv)||is_numeric($vv)) $addTmp($vv); } if(is_array($vv)) $search($vv,$d+1); } };
                $search($rawPayload);
                $cleanPins=$tmp;
                if(empty($cleanPins)){
                    $rb=$rawPayload['raw_body']??''; if($rb&&is_string($rb)){ if(preg_match_all('/"pin\d*"\s*:\s*"([^"]+)"/i',$rb,$m)){ foreach($m[1] as $mp) $addTmp($mp); $cleanPins=$tmp; } elseif(preg_match_all('/\b\d{12,16}\b/',$rb,$nm)){ foreach($nm[0] as $np) $addTmp($np); $cleanPins=$tmp; } }
                }
            }
        @endphp
        @if(!empty($cleanPins))
        <div class="success-box">
            <div style="font-weight:bold; margin-bottom:6px;">🎓 Your Result-Checker PIN{{ count($cleanPins)>1 ? 's ('.count($cleanPins).')' : '' }}:</div>
            @foreach($cleanPins as $idx=>$p)
                <div style="margin:4px 0; padding:6px 10px; background:{{ $c['surface'] }}; border:1px solid {{ $c['primary_fill'] }}; border-radius:6px; font-family:monospace; font-weight:bold;">PIN {{ $idx+1 }}: {{ $p['pin'] }}</div>
            @endforeach
        </div>
        @else
        <div class="success-box">
            ✅ Transaction successful — Receipt sent to {{ $user->email }}. PIN: Check dashboard (Ref: {{ $tx->reference }})
        </div>
        @endif
    @endif

    <div class="footer">
        @if($tx->status === 'successful')
            This receipt confirms a successful SwiftSub payment.<br>
        @elseif($tx->status === 'processing')
            This receipt confirms a purchase that is still being confirmed. Funds are held, not lost.<br>
        @else
            This receipt confirms a transaction that was not completed. Any debit was returned to your wallet.<br>
        @endif
        Keep the reference {{ $tx->reference }} for any support enquiry — swiftsub.ng
    </div>
</body>
</html>
