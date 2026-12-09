#!/bin/bash
# SwiftSub Finance Deploy for /home/klyguzr (Truehost cPanel)
# Upload this file + swiftsub-finance-tracking-PATCH.zip to /home/klyguzr then run in Terminal

PHP="/opt/cpanel/ea-php83/root/usr/bin/php"
HOME_DIR="/home/klyguzr"

echo "=== Finding artisan ==="
if [ -f "$HOME_DIR/artisan" ]; then
  APP_DIR="$HOME_DIR"
elif [ -f "$HOME_DIR/public_html/artisan" ]; then
  APP_DIR="$HOME_DIR/public_html"
elif [ -f "$HOME_DIR/swiftsub/artisan" ]; then
  APP_DIR="$HOME_DIR/swiftsub"
else
  echo "artisan not found! Searching..."
  find $HOME_DIR -maxdepth 3 -name artisan -type f 2>/dev/null
  exit 1
fi

echo "App dir: $APP_DIR"

cd $APP_DIR || exit 1

echo "=== Extracting PATCH (overwrite) ==="
if [ -f "$HOME_DIR/swiftsub-finance-tracking-PATCH.zip" ]; then
  unzip -o "$HOME_DIR/swiftsub-finance-tracking-PATCH.zip"
elif [ -f "$APP_DIR/swiftsub-finance-tracking-PATCH.zip" ]; then
  unzip -o "$APP_DIR/swiftsub-finance-tracking-PATCH.zip"
else
  echo "PATCH zip not found in $HOME_DIR or $APP_DIR"
  echo "Upload swiftsub-finance-tracking-PATCH.zip first!"
  exit 1
fi

echo "=== Clearing caches ==="
$PHP $APP_DIR/artisan view:clear
$PHP $APP_DIR/artisan config:clear
$PHP $APP_DIR/artisan route:clear

echo "=== Running migrations (creates 4 finance tables) ==="
$PHP $APP_DIR/artisan migrate --force

echo "=== Verifying ledger ==="
$PHP $APP_DIR/artisan finance:verify-ledger

echo "=== Backfill profit ==="
$PHP $APP_DIR/artisan finance:backfill-profit --limit=5000

echo "=== Reconcile last 7 days ==="
$PHP $APP_DIR/artisan finance:reconcile --days=7

echo "=== Test daily summary email (change email) ==="
# $PHP $APP_DIR/artisan finance:daily-summary --email=admin@swiftsubvtu.com.ng

echo "=== Re-cache ==="
$PHP $APP_DIR/artisan config:cache
$PHP $APP_DIR/artisan route:cache
$PHP $APP_DIR/artisan view:cache

echo "=== DONE ==="
echo "Check /admin/finance dashboard"
echo "DB: 4 new migrations added:"
echo " - enhance ledger_entries (user_id, category, provider, meta)"
echo " - add profit columns to transactions (vendor_cost, selling_price, profit, provider_slug, gateway_fee_amount)"
echo " - create expenses table"
echo " - create reconciliation_issues table"
