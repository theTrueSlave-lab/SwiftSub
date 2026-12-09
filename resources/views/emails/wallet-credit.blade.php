<x-mail::message>
# Wallet Credited Successfully

Hello {{ $user->name }},

Your SwiftSub wallet has been **credited** successfully.

<x-mail::panel>
**Reference:** {{ $tx->reference }}  
**Date:** {{ $tx->created_at->format('d M Y, H:i:s') }}  
**Channel:** {{ ucfirst(str_replace('_', ' ', $channel)) }}  
**Status:** {{ strtoupper($tx->status) }}

@if($isAdjustment)
**Type:** Admin Adjustment ({{ $tx->recipient_details['direction'] ?? 'credit' }})  
@if(!empty($tx->recipient_details['reason']))
**Reason:** {{ $tx->recipient_details['reason'] }}  
@endif
@else
**Gross Amount:** NGN {{ number_format($grossAmount, 2) }}  
**Service Fee:** NGN {{ number_format($fee, 2) }}  
**Net Credited:** NGN {{ number_format($netAmount, 2) }}  
@if($fee > 0)
@if($deductFee)
*Fee deducted from your deposit - you received net amount*
@else
*Fee covered by SwiftSub - you received full gross amount*
@endif
@endif
@endif

@if($newBalance !== null)
**New Wallet Balance:** NGN {{ number_format($newBalance, 2) }}  
@endif
</x-mail::panel>

@if($isAdjustment)
<x-mail::panel>
**Adjustment Details**
- Your wallet was {{ $tx->recipient_details['direction'] ?? 'credited' }} by admin
- Amount: NGN {{ number_format($netAmount, 2) }}
@if(!empty($tx->recipient_details['admin']))
- By: {{ $tx->recipient_details['admin'] }}
@endif
</x-mail::panel>
@else
@if($fee > 0)
**Fee Breakdown:**
- You sent: NGN {{ number_format($grossAmount, 2) }}
- Gateway fee: NGN {{ number_format($fee, 2) }} ({{ $grossAmount > 0 ? round($fee/$grossAmount*100, 2) : 0 }}%)
- Credited to wallet: NGN {{ number_format($netAmount, 2) }}

This fee is charged by your payment gateway ({{ $tx->recipient_details['channel'] ?? 'PaymentPoint' }}) for processing the transfer.
@else
Your full deposit of **NGN {{ number_format($netAmount, 2) }}** has been credited with **no fee**.
@endif
@endif

You can now use your wallet to buy data, airtime, cable, electricity, and education pins instantly.

<x-mail::button :url="config('app.url').'/wallet'">
View Wallet
</x-mail::button>

Thanks for using SwiftSub!<br>
{{ config('app.name') }}

<x-mail::subcopy>
Keep your reference {{ $tx->reference }} for support. New balance: NGN {{ $newBalance !== null ? number_format($newBalance, 2) : 'check dashboard' }}.
If you didn't make this transaction, contact support immediately.
</x-mail::subcopy>
</x-mail::message>
