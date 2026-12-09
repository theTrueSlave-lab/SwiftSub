#!/bin/bash
# SwiftSub Truehost One-Command Deploy
# Run this in cPanel Terminal - it auto-finds your site and deploys

echo "=== Finding your Laravel app ==="
cd ~
pwd

# Find where artisan is (your Laravel root)
ARTISAN_PATH=$(find ~ -maxdepth 4 -name artisan -type f 2>/dev/null | head -1)
if [ -z "$ARTISAN_PATH" ]; then
  echo "❌ artisan not found. Checking common locations..."
  ls -la ~/public_html/artisan ~/public_html/swiftsub/artisan 2>/dev/null
  echo "Manually cd to your Laravel folder first, e.g.: cd ~/public_html"
  exit 1
fi

APP_DIR=$(dirname "$ARTISAN_PATH")
echo "✅ Found Laravel at: $APP_DIR"
cd "$APP_DIR"

# Find zip
ZIP=$(find ~ -maxdepth 3 -name "swiftsub-current.zip" -type f 2>/dev/null | head -1)
if [ -z "$ZIP" ]; then
  echo "❌ swiftsub-current.zip not found in home. Upload it to File Manager first!"
  ls -lh ~/swiftsub-current.zip ~/public_html/swiftsub-current.zip 2>/dev/null
  exit 1
fi
echo "✅ Found zip: $ZIP"

echo ""
echo "=== Extracting (keeping vendor) ==="
# Backup vendor if exists to be safe
if [ -d "$APP_DIR/vendor" ]; then
  echo "Backing up vendor..."
  cp -r "$APP_DIR/vendor" /tmp/vendor_backup 2>/dev/null
fi

unzip -o "$ZIP" -d /tmp/deploy_temp
# Move contents - zip has top folder swiftsub/
if [ -d "/tmp/deploy_temp/swiftsub" ]; then
  cp -r /tmp/deploy_temp/swiftsub/* "$APP_DIR"/
  cp -r /tmp/deploy_temp/swiftsub/.* "$APP_DIR"/ 2>/dev/null || true
else
  cp -r /tmp/deploy_temp/* "$APP_DIR"/
fi

# Restore vendor if overwritten
if [ ! -d "$APP_DIR/vendor" ] && [ -d "/tmp/vendor_backup" ]; then
  echo "Restoring vendor..."
  cp -r /tmp/vendor_backup "$APP_DIR/vendor"
fi

# Clean cache that causes Pail error
rm -rf "$APP_DIR/bootstrap/cache/"*.php
rm -rf /tmp/deploy_temp /tmp/vendor_backup

echo ""
echo "=== Running migrations & fixes ==="
/opt/alt/php81/usr/bin/php artisan migrate --force
/opt/alt/php81/usr/bin/php artisan swiftsub:fix-social-network --force
/opt/alt/php81/usr/bin/php artisan config:clear
/opt/alt/php81/usr/bin/php artisan view:clear
/opt/alt/php81/usr/bin/php artisan cache:clear

echo ""
echo "✅ DONE!"
echo "My-G now only under GLO page"
echo "Airtel social under Airtel, MTN under MTN"
echo "Check your site: https://swiftsubvtu.com.ng"
