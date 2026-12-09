#!/usr/bin/env bash
# EMERGENCY FIX for swiftsubvtu.com.ng HTTP 500 after deploy
# Run in cPanel Terminal:  cd ~ && bash ~/swiftsub/EMERGENCY_FIX.sh
set -u

HOME_DIR="$HOME"
APP="$HOME/swiftsub"
PUB="$HOME/public_html"
LOG="$APP/storage/logs/laravel.log"

say() { printf '\033[1;36m▸ %s\033[0m\n' "$*"; }
ok() { printf '\033[1;32m✓ %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33m⚠ %s\033[0m\n' "$*"; }
die() { printf '\033[1;31m✗ %s\033[0m\n' "$*">&2; }

say "=== SwiftSub Emergency Fix — $(date) ==="
echo "Home: $HOME_DIR"
echo "App: $APP"
echo "Pub: $PUB"
echo ""

# 1. Show last 100 lines of laravel.log — THIS IS THE ROOT CAUSE
say "1. Last 100 lines of laravel.log (ROOT CAUSE):"
if [[ -f "$LOG" ]]; then
  tail -n 100 "$LOG" 2>&1
else
  warn "No log file at $LOG"
  ls -la "$APP/storage/logs/" 2>&1 | head -n 20
fi
echo ""

# 2. Check public_html/index.php — must point to ~/swiftsub
say "2. Checking ~/public_html/index.php"
if [[ -f "$PUB/index.php" ]]; then
  cat "$PUB/index.php"
  echo ""
  if grep -q "swiftsub/vendor" "$PUB/index.php"; then
    ok "public_html/index.php points to swiftsub/vendor — CORRECT"
  else
    warn "public_html/index.php does NOT point to swiftsub — BROKEN, fixing now"
    cat > "$PUB/index.php" <<'PHP'
<?php
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
define('LARAVEL_START', microtime(true));
if (file_exists($maintenance = __DIR__.'/../swiftsub/storage/framework/maintenance.php')) {
    require $maintenance;
}
require __DIR__.'/../swiftsub/vendor/autoload.php';
$app = require_once __DIR__.'/../swiftsub/bootstrap/app.php';
$app->handleRequest(Request::capture());
PHP
    ok "Rewrote public_html/index.php to correct cPanel version"
  fi
else
  die "public_html/index.php MISSING!"
fi
echo ""

# 3. Check .htaccess
say "3. Checking ~/public_html/.htaccess"
if [[ -f "$PUB/.htaccess" ]]; then
  head -n 30 "$PUB/.htaccess"
  if grep -q "ea-php85" "$PUB/.htaccess"; then
    warn "Found ea-php85 handler — known broken, fixing to ea-php84"
    sed -i 's/ea-php85___lsphp/ea-php84___lsphp/' "$PUB/.htaccess"
    ok "Fixed handler to ea-php84"
  fi
else
  warn "No .htaccess in public_html — creating default"
  cat > "$PUB/.htaccess" <<'HT'
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>
    RewriteEngine On
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
    RewriteCond %{HTTP:x-xsrf-token} .
    RewriteRule .* - [E=HTTP_X_XSRF_TOKEN:%{HTTP:X-XSRF-Token}]
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
HT
fi
echo ""

# 4. Check vendor
say "4. Checking vendor/"
if [[ -d "$APP/vendor" && -f "$APP/vendor/autoload.php" ]]; then
  ok "vendor/autoload.php exists"
else
  die "vendor/ MISSING — you uploaded zip WITHOUT vendor but didn't run composer. Run: cd ~/swiftsub && composer install --no-dev --optimize-autoloader"
fi
echo ""

# 5. Check .env
say "5. Checking .env"
if [[ -f "$APP/.env" ]]; then
  if grep -q "^APP_KEY=" "$APP/.env" && ! grep -q "^APP_KEY=$" "$APP/.env"; then
    ok ".env has APP_KEY"
  else
    warn ".env APP_KEY empty — generating"
    ( cd "$APP" && php artisan key:generate --force ) || true
  fi
  grep -E "^APP_URL=|^DB_CONNECTION=|^DB_DATABASE=" "$APP/.env" | head -n 10
else
  die ".env MISSING! Restore from backup or cp .env.example .env and set DB"
fi
echo ""

# 6. Fix permissions
say "6. Fixing permissions (storage & bootstrap/cache)"
chmod -R 775 "$APP/storage" "$APP/bootstrap/cache" 2>/dev/null || chmod -R 755 "$APP/storage" "$APP/bootstrap/cache" 2>/dev/null
mkdir -p "$APP/storage/framework/views" "$APP/storage/framework/sessions" "$APP/storage/framework/cache/data" "$APP/storage/logs" "$APP/bootstrap/cache"
ok "Permissions fixed"
echo ""

# 7. Nuke all caches
say "7. Nuking all Laravel caches"
rm -f "$APP/bootstrap/cache/packages.php" "$APP/bootstrap/cache/services.php" "$APP/bootstrap/cache/config.php" "$APP/bootstrap/cache/routes-v7.php"
( cd "$APP" && php artisan view:clear && php artisan config:clear && php artisan route:clear && php artisan cache:clear ) 2>&1 | tail -n 20
ok "Caches cleared"
echo ""

# 8. Re-cache (optional, but do it)
say "8. Re-caching config & routes"
( cd "$APP" && php artisan config:cache && php artisan route:cache ) 2>&1 | tail -n 10
echo ""

# 9. Doctor
say "9. Running doctor --fix"
( cd "$APP" && php artisan swiftsub:doctor --fix ) 2>&1 | tail -n 40
echo ""

# 10. HTTP check
say "10. HTTP check https://swiftsubvtu.com.ng/login"
CODE=$(curl -sL -o /dev/null -w '%{http_code}' --max-time 15 -A "Mozilla/5.0" https://swiftsubvtu.com.ng/login || echo 000)
echo "HTTP code: $CODE"
if [[ "$CODE" == "200" || "$CODE" == "301" || "$CODE" == "302" ]]; then
  ok "Site is UP (HTTP $CODE) — fixed!"
else
  die "Still HTTP $CODE — check log again: tail -n 100 $LOG"
fi

echo ""
ok "Emergency fix complete. If still 500, paste last 100 lines of laravel.log here."
