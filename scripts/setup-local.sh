#!/usr/bin/env bash
# SwiftSub — local bootstrap (Linux/macOS)
# Fixes the incomplete-vendor error (missing renderer/dist/styles.css)
# and prepares a fully working local environment.

set -e
cd "$(dirname "$0")/.."

echo "── SwiftSub local setup ──────────────────────────────"

# 1. Rebuild vendor cleanly
echo "① Rebuilding vendor/ (this fixes the broken exception renderer)…"
rm -rf vendor
composer install --no-interaction --prefer-dist || {
  echo "   dist failed — retrying with --prefer-source…"
  composer install --no-interaction --prefer-source
}

# 2. Environment
if [ ! -f .env ]; then
  echo "② Creating .env…"
  cp .env.example .env
fi
if ! grep -q '^APP_KEY=base64:' .env; then
  echo "③ Generating APP_KEY…"
  php artisan key:generate --force
fi

# 3. Database
echo "④ Preparing SQLite database…"
touch database/database.sqlite
php artisan migrate --seed --force

# 4. Caches — including the CACHE TABLE (a copied database.sqlite can carry
#    stale PIN lockouts / rate-limits from the previous environment!)
echo "⑤ Clearing caches (incl. any inherited PIN lockouts)…"
php artisan optimize:clear
php artisan cache:clear
php artisan pin:unlock

echo ""
echo "✅ Done. Start the server with:"
echo "     php artisan serve"
echo "   then open http://127.0.0.1:8000"
echo "   demo@swiftsub.ng / password (PIN 1234)  → user dashboard"
echo "   admin@swiftsub.ng / admin123 (PIN 1234) → /admin console"
