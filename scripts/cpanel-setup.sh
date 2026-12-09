#!/usr/bin/env bash
# ============================================================================
# SwiftSub — cPanel/Truehost Terminal setup (run ONCE inside cPanel Terminal)
#
# BEFORE RUNNING:
#   1. Upload swiftsub-project.zip to your HOME directory (one level above
#      public_html) via File Manager and extract it → ~/swiftsub
#   2. Create the MySQL DB via cPanel → MySQL Database Wizard (Step 1 of
#      CPANEL.md) — note the prefixed names (e.g. trueh123_swiftsub).
#
# Usage:
#   bash cpanel-setup.sh \
#     --db-name=trueh123_swiftsub --db-user=trueh123_swiftsub \
#     --db-pass='YOUR_DB_PASSWORD' \
#     --url=https://yourdomain.com.ng \
#     [--resend-key=re_xxxx] [--from-email=no-reply@yourdomain.com.ng]
#
# It is SAFE to re-run (idempotent: won't overwrite an existing .env).
# ============================================================================
set -euo pipefail

DB_NAME=""; DB_USER=""; DB_PASS=""; APP_URL=""; RESEND_KEY=""; FROM_EMAIL=""
while [[ $# -gt 0 ]]; do
  case "$1" in
    --db-name=*) DB_NAME="${1#*=}";;
    --db-user=*) DB_USER="${1#*=}";;
    --db-pass=*) DB_PASS="${1#*=}";;
    --url=*)     APP_URL="${1#*=}";;
    --resend-key=*) RESEND_KEY="${1#*=}";;
    --from-email=*) FROM_EMAIL="${1#*=}";;
    *) echo "Unknown option: $1"; exit 1;;
  esac; shift
done

echo "── SwiftSub cPanel setup ─────────────────────────────────"
# Resolve the app root from THIS script's location (lives in <app>/scripts/),
# so it works inside any extract folder — not only ~/swiftsub.
APP_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_ROOT" || { echo "✗ cannot enter $APP_ROOT"; exit 1; }
echo "  ✓ in $(pwd)"

PHP_BIN="$(command -v php)"
echo "  PHP: $($PHP_BIN -v | head -1)"
[[ "$($PHP_BIN -v)" == *"8.3"* || "$($PHP_BIN -v)" == *"8.4"* || "$($PHP_BIN -v)" == *"8.2"* ]] \
  || echo "⚠ WARNING: PHP < 8.2 detected — switch version in cPanel → Select PHP Version."

echo "── 1/7 · composer install ────────────────────────────────"
if [ ! -d vendor ]; then
  composer install --no-dev --optimize-autoloader --no-interaction
else
  echo "  • vendor/ exists — skipping (delete it to force a fresh install)"
fi
bash scripts/restore-vendor-dist.sh || true

echo "── 2/7 · .env ────────────────────────────────────────────"
if [ ! -f .env ]; then
  [ -n "$DB_NAME" ]   || { echo "✗ --db-name required on first run"; exit 1; }
  [ -n "$DB_USER" ]   || { echo "✗ --db-user required on first run"; exit 1; }
  [ -n "$DB_PASS" ]   || { echo "✗ --db-pass required on first run"; exit 1; }
  [ -n "$APP_URL" ]   || { echo "✗ --url required on first run"; exit 1; }
  cp .env.example .env
  sed -i "s|^APP_ENV=.*|APP_ENV=production|;      s|^APP_DEBUG=.*|APP_DEBUG=false|;
          s|^APP_URL=.*|APP_URL=${APP_URL}|;      s|^LOG_LEVEL=.*|LOG_LEVEL=error|;
          s|^DB_CONNECTION=.*|DB_CONNECTION=mysql|; s|^DB_HOST=.*|DB_HOST=127.0.0.1|;
          s|^DB_DATABASE=.*|DB_DATABASE=${DB_NAME}|; s|^DB_USERNAME=.*|DB_USERNAME=${DB_USER}|;
          s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASS}|;
          s|^MAIL_MAILER=.*|MAIL_MAILER=resend|;
          s|^MAIL_FROM_ADDRESS=.*|MAIL_FROM_ADDRESS=${FROM_EMAIL:-no-reply@example.com}|" .env
  [ -n "$RESEND_KEY" ] && sed -i "s|^RESEND_API_KEY=.*|RESEND_API_KEY=${RESEND_KEY}|" .env
  $PHP_BIN artisan key:generate --force
  echo "  ✓ .env created (edit manually for anything extra: nano ~/swiftsub/.env)"
else
  echo "  • .env already exists — checking database config…"
  if grep -q "^DB_CONNECTION=sqlite" .env && [ -n "$DB_NAME" ]; then
    echo "  ⚠ .env was pointing at SQLITE (a past run created it from the example"
    echo "    default). Switching to your MySQL database — this is the fix for"
    echo "    'users keep disappearing': every previous run was rebuilding an"
    echo "    empty throwaway SQLite database."
    sed -i "s|^DB_CONNECTION=.*|DB_CONNECTION=mysql|; s|^DB_HOST=.*|DB_HOST=127.0.0.1|;
            s|^DB_DATABASE=.*|DB_DATABASE=${DB_NAME}|; s|^DB_USERNAME=.*|DB_USERNAME=${DB_USER}|;
            s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASS}|" .env
    $PHP_BIN artisan config:clear >/dev/null
    echo "  ✓ now on MySQL: ${DB_NAME}"
  fi
fi

echo "── 3/7 · storage dirs ────────────────────────────────────"
mkdir -p storage/framework/{views,sessions,cache/data,testing} storage/logs bootstrap/cache
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

echo "── 4/7 · migrate + production catalog (fresh DB — zip ships without one) ──"
# Safety (FIXED 2026-09-05): NEVER delete an existing sqlite database —
# that destroyed user data on every re-run. Only refuse to RUN on a stray
# bundled dev database in production; live data is untouchable.
if grep -q "^DB_CONNECTION=sqlite" .env && [ ! -f database/database.sqlite ]; then
  touch database/database.sqlite   # fresh sqlite install (local dev only)
fi
$PHP_BIN artisan migrate --force
# Base catalog (airtime/cable/electricity/education + provider rows + settings).
# CatalogSeeder is production-safe: creates NO users — unlike db:seed default.
$PHP_BIN artisan db:seed --class=CatalogSeeder --force

echo "── 5/7 · catalogue (real price lists) ────────────────────"
$PHP_BIN artisan alrahuz:import-pricelist --prune
$PHP_BIN artisan afrisub:import-pricelist
$PHP_BIN artisan alrahuz:setup-epin

echo "── 6/7 · caches ─────────────────────────────────────────"
$PHP_BIN artisan config:clear && $PHP_BIN artisan config:cache && $PHP_BIN artisan route:cache

echo "── 7/7 · your admin account ─────────────────────────────"
cat <<'ADMIN'
Create your admin account now (replace the CAPITALS). Tinker is NOT used —
shared hosts disable shell_exec, which PsySH requires:
  php artisan swiftsub:admin \
    "YOUR NAME" YOU@YOURDOMAIN.COM 07048773865 'LONG-STRONG-PASSWORD' 1234
ADMIN

echo
echo "════ STILL TO DO (not scriptable) ════════════════════════"
echo "  • Point the domain at ~/swiftsub/public (Addon Domain docroot)"
echo "  • SSL: cPanel → SSL/TLS Status → Run AutoSSL"
echo "  • Cron: cPanel → Cron Jobs → once/min → cd ~/swiftsub && $PHP_BIN artisan schedule:run"
echo "  • Log in → Admin → Settings → Authorized personnel → your email"
echo "  • Admin → API Providers → paste live vendor tokens (Alrahuz/Afrisub/opendatasub)"
echo "  • PaymentPoint dashboard → webhook https://YOURDOMAIN/webhook/paymentpoint"
echo "══════════════════════════════════════════════════════════"
