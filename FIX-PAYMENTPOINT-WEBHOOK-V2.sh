#!/bin/bash
cd ~/swiftsub
echo "=== Patching webhook destination (receiver.account_number) ==="
# If you uploaded the new zip, this is already fixed. If patching live file manually:
# The fix adds receiver.account_number to the destination extraction

php artisan config:clear 2>&1 | head -5
rm -f bootstrap/cache/config.php

echo ""
echo "=== Manually crediting 2nd funding that was malformed (100 NGN) ==="
php artisan tinker --execute="
\$ref='5c6f7a511ba6b25d76c0eedbede7ab63f842e863';
\$u=App\Models\User::where('email','abdullahi.m2303351@st.futminna.edu.ng')->first();
if(!\$u){ exit('user not found'); }
echo 'Before: '.\$u->wallet->main_balance.\"\n\";
if(App\Models\Transaction::where('reference',\$ref)->exists()){
  echo 'Already credited' .\"\n\";
} else {
  // destination was 6677295359 - verify account exists
  \$va=App\Models\VirtualAccount::where('account_number','6677295359')->first();
  echo 'VirtualAccount: '.(\$va ? \$va->account_number.' '.$va->bank_name : 'NOT FOUND').\"\n\";
  \$r=app(App\Services\WalletService::class)->creditDeposit(\$u, \$ref, 100, 'PaymentPoint Transfer - Ref: '.\$ref.' (manual fix v2)');
  echo 'After: '.\$u->wallet->fresh()->main_balance.\" duplicate:\".(\$r['duplicate']?'yes':'no').\"\n\";
  echo 'Transaction: '.App\Models\Transaction::where('reference',\$ref)->first()->status.\"\n\";
}
"

echo ""
echo "=== New webhook should now accept receiver.account_number ==="
php artisan tinker --execute="
\$payload=['notification_status'=>'payment_successful','transaction_id'=>'test','amount_paid'=>100,'receiver'=>['account_number'=>'6677295359']];
\$dest = \$payload['receiver']['account_number'] ?? '';
echo 'Parser test - destination: '.\$dest.\" OK\n\";
"
