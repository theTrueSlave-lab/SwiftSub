#!/bin/bash
cd ~/swiftsub
echo "=== Fixing PaymentPoint webhook signature + payload ==="

# Backup
cp app/Services/PaymentPointService.php app/Services/PaymentPointService.php.bak
cp app/Http/Controllers/PaymentPointWebhookController.php app/Http/Controllers/PaymentPointWebhookController.php.bak

# Fix 1: PaymentPointService.php - already patched in new zip, but patch live if needed
# If you uploaded the new zip, skip this. If patching manually, replace verifyWebhookSignature:
echo "Files will be replaced from new zip. If you patch manually, upload the two fixed files from the new zip."

# Fix 2: Fix DB webhook_secret if it's a URL (common misconfig)
php artisan tinker --execute="
\$g=App\Models\PaymentGateway::where('slug','paymentpoint')->first();
if(\$g){
  echo 'Before webhook_secret: '.substr(\$g->webhook_secret ?? '',0,50).\"\n\";
  if(str_starts_with(\$g->webhook_secret ?? '', 'http')){
    echo 'WARNING: webhook_secret is a URL, not a secret! Fixing to use secret_key value' . \"\n\";
    // Set webhook_secret to secret_key so both work (code now checks both anyway)
    \$g->webhook_secret = \$g->secret_key;
    \$g->save();
    echo 'Fixed webhook_secret to match secret_key' . \"\n\";
  } else {
    echo 'webhook_secret looks OK' . \"\n\";
  }
  echo 'isLive: '.(\$g->isLive() ? 'YES' : 'NO').\" mode: \".app(App\Services\PaymentPointService::class)->modeLabel().\"\n\";
}
"

# Manually credit the lost 100 for abdullahi.m2303351
echo ""
echo "=== Crediting lost 100 for abdullahi.m2303351@st.futminna.edu.ng ==="
php artisan tinker --execute="
\$u=App\Models\User::where('email','abdullahi.m2303351@st.futminna.edu.ng')->first();
if(\$u){
  \$before=\$u->wallet->main_balance;
  echo 'Before balance: '. \$before .\"\n\";
  // Use transaction_id from webhook as reference to keep idempotency
  \$ref='1cf75e85262997759983d0b95171f0b37f8800fd';
  if(App\Models\Transaction::where('reference',\$ref)->exists()){
    echo 'Already credited (duplicate ref)' .\"\n\";
  } else {
    \$r=app(App\Services\WalletService::class)->creditDeposit(\$u, \$ref, 100, 'PaymentPoint Transfer - Ref: '.\$ref.' (manual fix)');
    echo 'After balance: '.\$u->wallet->fresh()->main_balance.\" duplicate:\".(\$r['duplicate']?'yes':'no').\"\n\";
  }
} else { echo 'User not found'; }
"

php artisan config:clear 2>&1 | head -5
rm -f bootstrap/cache/config.php
echo "=== Done. Next funding should auto-credit ==="
