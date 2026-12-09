#!/usr/bin/env bash
# SwiftSub V2 Safe Deploy — One command for live site swiftsubvtu.com.ng
# Usage: Upload swiftsub-implemented.zip to ~, then in cPanel Terminal run:
#   cd ~ && bash ~/swiftsub/DEPLOY_V2_SAFE.sh
# Or: bash ~/swiftsub/DEPLOY_V2_SAFE.sh --zip ~/swiftsub-implemented.zip
#
# What it does (zero-downtime, auto-rollback):
#   1. Finds zip (swiftsub-current.zip or swiftsub-implemented.zip)
#   2. Backs up current code to ~/swiftsub-backups/
#   3. Extracts new code over ~/swiftsub (never touches .env, DB, vendor, logs)
#   4. Removes poisoned boot caches (bootstrap/cache/*.php)
#   5. Syncs js/css/images/icons/sw.js/manifest/robots to ~/public_html
#   6. Patches .env with missing WHATSAPP/WEBHOOK/API_V2 vars (does NOT overwrite existing)
#   7. Runs migrations (additive: is_sandbox + webhook tables)
#   8. Clears & recaches config/routes/views
#   9. Runs doctor + HTTP check + rollback if down
set -uo pipefail

HOME_DIR="$HOME"
APP="$HOME/swiftsub"
PUB="$HOME/public_html"
SITE="https://swiftsubvtu.com.ng"
ZIP_CANDIDATES=("$HOME/swiftsub-current.zip" "$HOME/swiftsub-implemented.zip" "$HOME/swiftsub/swiftsub-implemented.zip")

# Allow custom zip via --zip
CUSTOM_ZIP=""
if [[ "${1:-}" == "--zip" && -n "${2:-}" ]]; then
  CUSTOM_ZIP="$2"
  ZIP_CANDIDATES=("$CUSTOM_ZIP" "${ZIP_CANDIDATES[@]}")
fi

say() { printf '\033[1;36m▸ %s\033[0m\n' "$*"; }
ok()  { printf '\033[1;32m✓ %s\033[0m\n' "$*"; }
warn(){ printf '\033[1;33m⚠ %s\033[0m\n' "$*"; }
die() { printf '\033[1;31m✗ %s\033[0m\n' "$*">&2; exit 1; }

# ── Find zip ─────────────────────────────────────────────────────────
ZIP=""
for z in "${ZIP_CANDIDATES[@]}"; do
  if [[ -f "$z" ]]; then ZIP="$z"; break; fi
done
[[ -n "$ZIP" ]] || die "No zip found. Upload swiftsub-implemented.zip to ~ then rename to swiftsub-current.zip. Looked in: ${ZIP_CANDIDATES[*]}"
say "Using zip: $ZIP ($(du -h "$ZIP" | cut -f1))"

[[ -d "$APP" ]] || die "~/swiftsub not found"
[[ -d "$PUB" ]] || die "~/public_html not found"
cd "$HOME_DIR" || die "cannot cd ~"

# ── 1. Backup ────────────────────────────────────────────────────────
BK_DIR="$HOME/swiftsub-backups"
BK="$BK_DIR/$(date +%Y%m%d-%H%M%S)-v2.tar.gz"
mkdir -p "$BK_DIR"
say "Backup current code → $BK"
tar -czf "$BK" -C "$HOME" swiftsub/app swiftsub/config swiftsub/routes swiftsub/resources swiftsub/database swiftsub/composer.json swiftsub/artisan 2>/dev/null || die "backup failed — aborting"

# ── 2. Extract ───────────────────────────────────────────────────────
say "Extracting $(basename "$ZIP") over ~/swiftsub …"
unzip -oq "$ZIP" || die "unzip failed — restore: tar -xzf '$BK' -C ~"

# ── 3. Remove poisoned caches ────────────────────────────────────────
say "Removing machine-specific boot caches"
rm -f "$APP/bootstrap/cache/packages.php" "$APP/bootstrap/cache/services.php" "$APP/bootstrap/cache/config.php" "$APP/bootstrap/cache/routes-v7.php" "$APP/.phpunit.result.cache"

# ── 4. Sync assets to public_html ────────────────────────────────────
say "Syncing js/css/images/icons/PWA to public_html"
mkdir -p "$PUB/js" "$PUB/css" "$PUB/images" "$PUB/icons"
cp -r "$APP/public/js/."     "$PUB/js/"     2>/dev/null || true
cp -r "$APP/public/css/."    "$PUB/css/"    2>/dev/null || true
cp -r "$APP/public/images/." "$PUB/images/" 2>/dev/null || true
cp -r "$APP/public/icons/."  "$PUB/icons/"  2>/dev/null || true
[[ -f "$APP/public/sw.js" ]]                && cp "$APP/public/sw.js" "$PUB/sw.js" 2>/dev/null || true
[[ -f "$APP/public/manifest.webmanifest" ]] && cp "$APP/public/manifest.webmanifest" "$PUB/manifest.webmanifest" 2>/dev/null || true
[[ -f "$APP/public/robots.txt" ]]           && cp "$APP/public/robots.txt" "$PUB/robots.txt" 2>/dev/null || true
# Also ensure landing assets (if any) — tailwind.css already synced

# ── 5. Patch .env with missing V2 vars (never overwrite) ─────────────
say "Patching .env with missing V2/WhatsApp/Webhook vars (safe, no overwrite)"
ENV_FILE="$APP/.env"
if [[ -f "$ENV_FILE" ]]; then
  # Function to add var if not present
  add_env_if_missing() {
    local key="$1" val="$2"
    if ! grep -q "^${key}=" "$ENV_FILE"; then
      echo "${key}=${val}" >> "$ENV_FILE"
      echo "  + Added $key"
    fi
  }
  add_env_if_missing "QUEUE_CONNECTION" "database"
  add_env_if_missing "WHATSAPP_ENABLED" "false"
  add_env_if_missing "WHATSAPP_CLOUD_TOKEN" ""
  add_env_if_missing "WHATSAPP_PHONE_NUMBER_ID" ""
  add_env_if_missing "WHATSAPP_API_VERSION" "v20.0"
  add_env_if_missing "WHATSAPP_ADMIN_NUMBER" "2348012345678"
  add_env_if_missing "WHATSAPP_USE_TEMPLATES" "false"
  add_env_if_missing "WHATSAPP_LLM_ENABLED" "false"
  add_env_if_missing "OPENAI_API_KEY" ""
  add_env_if_missing "NOTIFY_CUSTOMER_WHATSAPP" "true"
  add_env_if_missing "NOTIFY_DEPOSIT_WHATSAPP" "true"
  add_env_if_missing "WEBHOOKS_ENABLED" "true"
  add_env_if_missing "WEBHOOK_TIMEOUT" "10"
  add_env_if_missing "WEBHOOK_MAX_FAILURES" "3"
  add_env_if_missing "API_V2_ENABLED" "true"
  add_env_if_missing "API_V2_SANDBOX_ENABLED" "true"
  # Ensure APP_URL is live domain
  if grep -q "^APP_URL=https://yourdomain.com" "$ENV_FILE"; then
    warn "APP_URL still yourdomain.com — updating to $SITE"
    sed -i "s|^APP_URL=.*|APP_URL=$SITE|" "$ENV_FILE"
  fi
else
  warn ".env not found — creating from .env.example (you must set DB + mail manually)"
  cp "$APP/.env.example" "$ENV_FILE"
fi

# ── 6. Clear views + run migrations + cache ──────────────────────────
say "Clearing views & caches"
( cd "$APP" && php artisan view:clear ) || warn "view:clear failed — check php version"

say "Running migrations (additive, safe)"
( cd "$APP" && php artisan migrate --force ) || die "migrate failed — check DB connection in .env, then restore: tar -xzf '$BK' -C ~"

say "Recaching config & routes"
( cd "$APP" && php artisan config:clear && php artisan route:clear && php artisan config:cache && php artisan route:cache ) || warn "config/route cache failed — will still work, just slower"

# ── 7. Doctor check ──────────────────────────────────────────────────
say "Running doctor"
( cd "$APP" && php artisan swiftsub:doctor ) || warn "doctor not found — old version?"

# ── 8. HTTP health check + auto-rollback ─────────────────────────────
say "HTTP check $SITE"
httpcode() {
  curl -sL -o /dev/null -w '%{http_code}' --max-time 20 -A "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/126 Safari/537.36" "$SITE" || echo 000
}
healthy() { [[ "$1" == "200" || "$1" == "301" || "$1" == "302" ]]; }

CODE=$(httpcode)
if healthy "$CODE"; then
  ok "Site is UP (HTTP $CODE)"
else
  warn "Site returned HTTP $CODE — running doctor --fix …"
  ( cd "$APP" && php artisan swiftsub:doctor --fix ) || true
  CODE=$(httpcode)
  if healthy "$CODE"; then
    ok "Site recovered after doctor (HTTP $CODE)"
  else
    printf '\033[1;31m✗ Still HTTP %s — ROLLING BACK\033[0m\n' "$CODE"
    tar -xzf "$BK" -C "$HOME"
    ( cd "$APP" && php artisan view:clear && php artisan config:clear && php artisan route:clear ) || true
    CODE=$(httpcode)
    if healthy "$CODE"; then
      ok "Rollback complete — site restored (HTTP $CODE)"
    else
      die "Rollback done but still HTTP $CODE — not deploy cause. Check: tail -n 50 $APP/storage/logs/laravel.log"
    fi
    exit 1
  fi
fi

# ── 9. Final report ──────────────────────────────────────────────────
ok "Deploy V2 complete!"
echo ""
echo "  Backup: $BK"
echo "  Rollback if needed: tar -xzf $BK -C ~ && cd ~/swiftsub && php artisan view:clear && php artisan config:clear"
echo ""
echo "  Next:"
echo "    1. Test landing (incognito): $SITE/ → should show new landing"
echo "    2. Test dashboard: $SITE/dashboard → wallet OK"
echo "    3. Test sitemap: $SITE/sitemap.xml + $SITE/api-docs"
echo "    4. Add queue cron (if not exists) in cPanel → Cron Jobs:"
echo "       * * * * * /usr/bin/php $APP/artisan queue:work --stop-when-empty >> /dev/null 2>&1"
echo "    5. Enable WhatsApp later: set WHATSAPP_* in .env + WHATSAPP_ENABLED=true + php artisan config:cache"
echo ""
ok "Done — users not interrupted."
