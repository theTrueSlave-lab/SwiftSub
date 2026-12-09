#!/usr/bin/env bash
#
# SwiftSub watchdog — self-healing for the live site. Install as a cron job
# running EVERY 5 MINUTES (cPanel → Cron Jobs → Common Settings: */5 * * * *):
#
#   /bin/bash /home/klygguzr/swiftsub-watchdog.sh >/dev/null 2>&1
#
# Every run: hit the site like a customer. On failure it runs the doctor
# (swiftsub:doctor --fix), which auto-repairs the known outage modes
# (poisoned boot caches, stale route/config cache, broken PHP handler line),
# then re-tests. Still down → writes an urgent line to ~/swiftsub-watchdog.log
# and (optionally) emails you — at most once per hour so your inbox survives.
#
set -u

URL="https://swiftsubvtu.com.ng/login"
LOG="$HOME/swiftsub-watchdog.log"
ALERT_EMAIL=""                          # ← put your email between the quotes to get alerts
ALERT_COOLDOWN_FILE="$HOME/.swiftsub-alert-sent"
UA="Mozilla/5.0 (X11; Linux x86_64) SwiftSubWatchdog/1.0"

ok() { [ "$1" = "200" ] || [ "$1" = "301" ] || [ "$1" = "302" ]; }

probe() {
    curl -sL -o /dev/null -w '%{http_code}' --max-time 12 -A "$UA" "$URL" 2>/dev/null || echo 000
}

code=$(probe)
ok "$code" && exit 0

echo "[$(date '+%F %T')] DOWN (HTTP $code) — running doctor --fix" >> "$LOG"
( cd "$HOME/swiftsub" && php artisan swiftsub:doctor --fix ) >> "$LOG" 2>&1

code=$(probe)
if ok "$code"; then
    echo "[$(date '+%F %T')] RECOVERED (HTTP $code) after doctor self-repair" >> "$LOG"
    exit 0
fi

echo "[$(date '+%F %T')] STILL DOWN (HTTP $code) — NEEDS HUMAN ATTENTION" >> "$LOG"

# Optional email alert, max once per hour.
if [ -n "$ALERT_EMAIL" ]; then
    now=$(date +%s)
    last=0
    [ -f "$ALERT_COOLDOWN_FILE" ] && last=$(cat "$ALERT_COOLDOWN_FILE" 2>/dev/null || echo 0)
    if [ $((now - last)) -ge 3600 ]; then
        echo "SwiftSub is DOWN (HTTP $code) after self-repair. See ~/swiftsub-watchdog.log and ~/swiftsub/storage/logs/laravel.log" \
            | mail -s "🔴 SwiftSub DOWN — needs attention" "$ALERT_EMAIL" 2>/dev/null
        echo "$now" > "$ALERT_COOLDOWN_FILE"
    fi
fi
exit 1
