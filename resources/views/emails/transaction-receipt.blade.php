<x-mail::message>
# {{ $tx->status === 'successful' ? 'Transaction Successful' : 'Transaction '.ucfirst($tx->status) }}

Hello {{ $user->name }},

Your SwiftSub transaction **{{ $tx->reference }}** has been **{{ strtoupper($tx->status) }}**.

<x-mail::panel>
**Service:** {{ ucfirst($tx->service_type) }}  
**Amount:** NGN {{ number_format((float) $tx->amount, 2) }}  
**Total Debited:** NGN {{ number_format((float) $tx->total_debited, 2) }}  
**Date:** {{ $tx->created_at->format('d M Y, H:i:s') }}  
**Reference:** {{ $tx->reference }}

@foreach(($tx->recipient_details ?? []) as $label => $value)
@if(is_scalar($value))
**{{ ucfirst(str_replace('_', ' ', $label)) }}:** {{ $value }}  
@endif
@endforeach
</x-mail::panel>

@if($tx->status === 'successful')
<x-mail::panel>
**SUCCESS** - Your {{ $tx->service_type }} purchase was completed successfully.

@php
// AGGRESSIVE PIN EXTRACTION FOR EMAIL
$rawPayload = $tx->vendor_response_payload ?? [];
if (is_string($rawPayload)) { $d=json_decode($rawPayload,true); if(is_array($d)) $rawPayload=$d; else $rawPayload=[]; }
$pins = data_get($rawPayload, 'pins', []);
if (is_string($pins)) { $dp=json_decode($pins,true); if(is_array($dp)) $pins=$dp; else $pins=[]; }
if (is_numeric($pins)) $pins = [['pin'=>(string)$pins]];
if (!is_array($pins)) $pins = [];
$cleanPins = [];
$add = function($val) use (&$cleanPins) {
    if (!$val || !is_string($val) && !is_numeric($val)) return;
    $val = trim((string)$val);
    if ($val==='' || $val==='----------' || strlen($val)<6 || strlen($val)>60) return;
    if (str_starts_with($val,'{') || str_starts_with($val,'[') || preg_match_all('/\d/',$val)<6) return;
    foreach ($cleanPins as $ex) { if (($ex['pin']??'')===$val) return; }
    $cleanPins[] = ['pin'=>$val];
};
foreach ($pins as $p) {
    if (is_array($p)) { $v=$p['pin']??$p['code']??$p['token']??''; $add($v); }
    else { $v=(string)$p; if(str_starts_with(trim($v),'{')) { if(preg_match_all('/"pin\d*"\s*:\s*"([^"]+)"/i',$v,$mm)){ foreach($mm[1] as $mv) $add($mv); } } else $add($v); }
}
$pins = $cleanPins;
if (empty($pins)) {
    $tmp=[]; $addTmp=function($val) use (&$tmp){ if(!$val||!is_string($val)&&!is_numeric($val))return; $val=trim((string)$val); if($val===''||$val==='----------'||strlen($val)<6||strlen($val)>60)return; if(str_starts_with($val,'{')||preg_match_all('/\d/',$val)<6)return; foreach($tmp as $ex){ if(($ex['pin']??'')===$val)return; } $tmp[]=['pin'=>$val]; };
    for($i=1;$i<=5;$i++){ $keys=[$i===1?'pin':'pin'.$i,$i===1?'code':'code'.$i,$i===1?'token':'token'.$i]; foreach($keys as $k){ $c=$rawPayload[$k]??$rawPayload['data'][$k]??$rawPayload['result'][$k]??$rawPayload['response'][$k]??$rawPayload['raw_response'][$k]??null; if($c){ $addTmp($c); break; } } }
    if(!empty($tmp)){ $pins=$tmp; } else {
        $search=function($data,$d=0) use (&$search,$addTmp){ if($d>5||!is_array($data))return; foreach($data as $kk=>$vv){ $lk=strtolower((string)$kk); if(str_contains($lk,'pin')||$lk==='code'||$lk==='token'){ if(is_string($vv)||is_numeric($vv)) $addTmp($vv); elseif(is_array($vv)){ foreach($vv as $it){ if(is_string($it)||is_numeric($it)) $addTmp($it); elseif(is_array($it)){ $pv=$it['pin']??$it['code']??$it['token']??null; if($pv) $addTmp($pv); } } } } if(is_array($vv)) $search($vv,$d+1); } };
        $search($rawPayload); $pins=$tmp;
        if(empty($pins)){ $rb=$rawPayload['raw_body']??$rawPayload['raw_response']['raw_body']??''; if($rb&&is_string($rb)){ if(preg_match_all('/"pin\d*"\s*:\s*"([^"]+)"/i',$rb,$m)){ foreach($m[1] as $mp) $addTmp($mp); $pins=$tmp; } elseif(preg_match_all('/\b\d{12,16}\b/',$rb,$nm)){ foreach($nm[0] as $np) $addTmp($np); $pins=$tmp; } } }
    }
}
@endphp
@if($pins !== [])
**Your PINs:**
@foreach($pins as $idx => $pin)
@php
$pinValue = is_array($pin) ? ($pin['pin'] ?? $pin['code'] ?? $pin['token'] ?? '') : (string) $pin;
$serial = is_array($pin) ? ($pin['serial'] ?? $pin['serial_number'] ?? '') : '';
@endphp
@if($pinValue !== '')
- PIN {{ $idx+1 }}: {{ $pinValue }} @if($serial !== '') (SN: {{ $serial }}) @endif
@endif
@endforeach
@else
**Your PIN:** Check your dashboard receipt - PIN processing may still be in progress. Ref: {{ $tx->reference }}
@endif
</x-mail::panel>

Your receipt is available in your account. You can download the PDF receipt anytime from your transaction history.

@else
<x-mail::panel>
**FAILED - {{ $failureReason ?? 'Vendor could not fulfil this purchase' }}**

**What happened:**
{{ $failureReason ?? 'The provider could not complete your request at this time.' }}

**What next:**
- Your wallet has been **auto-refunded** - NGN {{ number_format((float) $tx->total_debited, 2) }} returned to your balance
- Please check your recipient details and try again
- If issue persists, contact support with reference **{{ $tx->reference }}**

**Reference:** {{ $tx->reference }}  
**Auto-refunded:** Yes
</x-mail::panel>
@endif

<x-mail::button :url="config('app.url').'/transactions/'.$tx->id">
View Receipt Online
</x-mail::button>

Thanks for using SwiftSub!<br>
{{ config('app.name') }}

<x-mail::subcopy>
Keep your reference {{ $tx->reference }} for any support enquiry. This is an automated notification.
</x-mail::subcopy>
</x-mail::message>
