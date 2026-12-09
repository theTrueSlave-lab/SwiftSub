#!/usr/bin/env bash
#
# SwiftSub one-command zip deploy (cPanel Terminal)
# ─────────────────────────────────────────────────
# Upload swiftsub-current.zip to your home directory (~), then run:
#
#     bash DEPLOY-FROM-ZIP.sh
#
# What it does, in order:
#   1. Backs up the current app code (~/swiftsub-backups/<date>.tar.gz)
#   2. Unzips the new code over ~/swiftsub
#   3. DELETES machine-specific boot caches that must never be deployed
#      (bootstrap/cache/packages.php + services.php) — the #1 cause of
#      "Class ... not found" white-screens after a zip deploy
#   4. Clears compiled Blade views
#   5. Syncs js/css/icons + PWA files (sw.js, manifest, robots) to ~/public_html
#      (where the site actually serves them)
#   6. Self-verifies: PHP lint on changed core files + HTTP 200 check
#
# Safe to re-run. Never touches .env, the database, vendor/, logs or uploads.
#
set -uo pipefail

ZIP="$HOME/swiftsub-current.zip"
APP="$HOME/swiftsub"
PUB="$HOME/public_html"
SITE="https://swiftsubvtu.com.ng"

say() { printf '\033[1;36m▸ %s\033[0m\n' "$*"; }
die() { printf '\033[1;31m✗ %s\033[0m\n' "$*" >&2; exit 1; }

[ -f "$ZIP" ]     || die "swiftsub-current.zip not found in ~ — upload it first."
[ -d "$APP" ]     || die "~/swiftsub not found."
[ -d "$PUB" ]     || die "~/public_html not found."
cd "$HOME"        || die "cannot cd ~"

# ── 1. Backup current code (config+app+views+routes; no vendor/storage/db) ──
BK="$HOME/swiftsub-backups/$(date +%Y%m%d-%H%M%S).tar.gz"
mkdir -p "$HOME/swiftsub-backups"
say "Backing up current app code → $BK"
tar -czf "$BK" -C "$HOME" \
    swiftsub/app swiftsub/config swiftsub/routes swiftsub/resources \
    swiftsub/database swiftsub/composer.json swiftsub/artisan 2>/dev/null \
    || die "backup failed — aborting, nothing was changed."

# ── 2. Extract new code ─────────────────────────────────────────────────────
say "Extracting $(basename "$ZIP") …"
unzip -oq "$ZIP" || die "unzip failed — restore with: tar -xzf '$BK' -C ~"

# ── 3. Remove machine-specific caches (CRITICAL) ────────────────────────────
say "Removing machine-specific boot caches (never deploy these)"
rm -f "$APP/bootstrap/cache/packages.php" \
      "$APP/bootstrap/cache/services.php" \
      "$APP/.phpunit.result.cache"

# ── 4. Clear compiled views ─────────────────────────────────────────────────
say "Clearing compiled Blade views"
( cd "$APP" && php artisan view:clear ) \
    || die "artisan failed — check for a stale bootstrap/cache manifest"

# ── 5. Sync static assets to public_html ────────────────────────────────────
say "Syncing js/css/icons/PWA to public_html"
mkdir -p "$PUB/js" "$PUB/css" "$PUB/images" "$PUB/icons"
cp -r "$APP/public/js/."     "$PUB/js/"     2>/dev/null
cp -r "$APP/public/css/."    "$PUB/css/"    2>/dev/null
cp -r "$APP/public/images/." "$PUB/images/" 2>/dev/null
cp -r "$APP/public/icons/."  "$PUB/icons/"  2>/dev/null
# PWA: service worker, manifest, robots (files — safe to overwrite)
[ -f "$APP/public/sw.js" ]                && cp "$APP/public/sw.js"                "$PUB/sw.js" 2>/dev/null
[ -f "$APP/public/manifest.webmanifest" ] && cp "$APP/public/manifest.webmanifest" "$PUB/manifest.webmanifest" 2>/dev/null
[ -f "$APP/public/robots.txt" ]           && cp "$APP/public/robots.txt"           "$PUB/robots.txt" 2>/dev/null

# ── 5b. Install the watchdog on first deploy (cron installs separately) ────
if [ -f "$APP/swiftsub-watchdog.sh" ] && [ ! -f "$HOME/swiftsub-watchdog.sh" ]; then
    say "Installing watchdog → ~/swiftsub-watchdog.sh (add the cron job once — see SITE-STABILITY-PLAYBOOK.md)"
    cp "$APP/swiftsub-watchdog.sh" "$HOME/swiftsub-watchdog.sh"
    chmod +x "$HOME/swiftsub-watchdog.sh" 2>/dev/null || true
fi

# ── 6. Self-verify ──────────────────────────────────────────────────────────
say "Lint check"
for f in "$APP/app/Support/NetworkPrefixes.php" \
         "$APP/app/Services/VendorRouterService.php" \
         "$APP/app/Http/Controllers/Services/AbstractServiceController.php"; do
    php -l "$f" >/dev/null 2>&1 || die "php -l failed on $f"
done

say "HTTP check on $SITE"
# Browser UA: many cPanel WAFs (ModSecurity etc.) 403 curl's default agent.
# Follow redirects — a 302 to /login is a healthy, booted Laravel.
httpcode() {
    curl -sL -o /dev/null -w '%{http_code}' --max-time 20 \
        -A "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/126 Safari/537.36" \
        "$SITE" || echo 000
}
healthy() { [ "$1" = "200" ] || [ "$1" = "301" ] || [ "$1" = "302" ]; }

CODE=$(httpcode)
if healthy "$CODE"; then
    printf '\033[1;32m✓ Site is up (HTTP %s)\033[0m\n' "$CODE"
else
    printf '\033[1;33m⚠ Site returned HTTP %s — running doctor self-repair…\033[0m\n' "$CODE"
    ( cd "$APP" && php artisan swiftsub:doctor --fix ) || true

    CODE=$(httpcode)
    if healthy "$CODE"; then
        printf '\033[1;32m✓ Site recovered after doctor (HTTP %s)\033[0m\n' "$CODE"
    else
        printf '\033[1;31m✗ Still HTTP %s — ROLLING BACK to the pre-deploy backup.\033[0m\n' "$CODE"
        tar -xzf "$BK" -C "$HOME"
        ( cd "$APP" && php artisan view:clear ) || true
        CODE=$(httpcode)
        if healthy "$CODE"; then
            printf '\033[1;32m✓ Rollback complete — site restored (HTTP %s).\033[0m\n' "$CODE"
        else
            printf '\033[1;31m✗ Rollback done but site still HTTP %s — the deploy was not the cause.\033[0m\n' "$CODE"
            printf '    Investigate: tail -n 40 %s/storage/logs/laravel.log\n' "$APP"
            printf '    Diagnose:    cd %s && php artisan swiftsub:doctor\n' "$APP"
        fi
    fi
fi

printf '\033[1;32m✓ Deploy complete. Rollback if needed:\033[0m\n'
printf '    tar -xzf %s -C ~\n' "$BK"
printf '    (then re-run: cd ~/swiftsub && php artisan view:clear)\n'
