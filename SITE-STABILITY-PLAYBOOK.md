# SwiftSub Site Stability Playbook

**Live site:** https://swiftsubvtu.com.ng · **App:** `~/swiftsub` · **Docroot:** `~/public_html`
**Architecture:** `~/public_html/.htaccess` → `~/public_html/index.php` (front controller) → `~/swiftsub/` app.
Anything under `~/public_html/{app,bootstrap,config,database,routes,resources,storage,vendor}` is VESTIGIAL — ignore it.

---

## The 3 layers of protection (all installed, all automatic)

| Layer | What it is | When it acts |
|---|---|---|
| **1. Watchdog cron** | `~/swiftsub-watchdog.sh` every 5 min | Site breaks → `swiftsub:doctor --fix` runs automatically |
| **2. Doctor** | `php artisan swiftsub:doctor --fix` | Repairs the 3 known outage modes in seconds |
| **3. Deploy auto-rollback** | `DEPLOY-FROM-ZIP.sh` v3 | A deploy leaves the site down → pre-deploy backup is restored automatically |

## Outage modes seen so far (Sep 2026)

| Mode | Symptom | Doctor fixes it? |
|---|---|---|
| **Poisoned boot caches** — zip shipped `bootstrap/cache/{packages,services}.php` from a machine with dev packages | 500 / blank, "Class … not found" in laravel.log | ✅ deletes manifest, Laravel rebuilds from live vendor |
| **PHP handler switched to ea-php85** — cPanel MultiPHP rewrites `.htaccess`, LiteSpeed can't run it | **403 on every .php**, static files (js/app.js) still 200 | ✅ doctor rewrites the handler line back to 8.4 when it sees 403 |
| **Stale route/config cache** | Routes vanish / old config | ✅ deletes `routes-v7.php` / `config.php` from bootstrap/cache |

## Install the watchdog (one-time, 2 minutes)

1. cPanel → **Cron Jobs** → Add New Cron Job
2. Common Settings: **Every 5 minutes (*/5 * * * *)**
3. Command:
   ```
   /bin/bash /home/klygguzr/swiftsub-watchdog.sh >/dev/null 2>&1
   ```
4. (Optional) Edit `~/swiftsub-watchdog.sh`, put your email between the quotes in `ALERT_EMAIL=""` to get an email when the site stays down (max 1/hour).

Everything the watchdog does is logged in `~/swiftsub-watchdog.log`.

## Test the whole chain any time

```
php ~/swiftsub/artisan swiftsub:doctor          # diagnose only
php ~/swiftsub/artisan swiftsub:doctor --fix    # diagnose + auto-repair
tail -n 20 ~/swiftsub-watchdog.log              # what the cron has been doing
```

## The PERMANENT fix for the PHP-handler flip (do once, 1 minute)

The 403s happen when cPanel thinks the domain should use PHP 8.5. Pin it:

**cPanel → MultiPHP Manager → select swiftsubvtu.com.ng → PHP Version: `inherit` or `8.4` → Apply.**

After pinning, verify the handler line cPanel wrote:
```
grep -n "AddHandler" ~/public_html/.htaccess
```
It must say `ea-php84___lsphp` (not 85). The doctor also auto-corrects this as a safety net.

## External monitor (strongly recommended)

The watchdog can only fix what it's allowed to fix, and it can't alert you if the whole server is down. Free option: **UptimeRobot.com** → Add Monitor → HTTPS → `https://swiftsubvtu.com.ng/login` → check every 5 min → email alerts to you. Takes 3 minutes, watches even when the server itself is dead.

---

## Emergency triage (if the site is STILL down after a watchdog pass)

Run these three lines and read the table:

```
curl -sL -o /dev/null -w "%{http_code}\n" -A "Mozilla/5.0" https://swiftsubvtu.com.ng
tail -n 5 ~/public_html/.htaccess
tail -n 20 ~/swiftsub/storage/logs/laravel.log
```

| Result | Cause | Fix |
|---|---|---|
| 403 + `.htaccess` shows `ea-php85` | handler flipped again | `sed -i 's/ea-php85___lsphp/ea-php84___lsphp/' ~/public_html/.htaccess` **then pin MultiPHP (above)** |
| 403 + handler is 84 | PHP-FPM/FPM mismatch | cPanel → PHP-FPM → disable for domain |
| 500 + error in laravel.log | app error | read the last exception in the log |
| 500 + `Class … not found` | poisoned boot cache | `rm -f ~/swiftsub/bootstrap/cache/*.php` |
| 000 / timeout | server/host issue | contact hosting provider |
| Site up but `artisan` errors | cached config on CLI | `cd ~/swiftsub && php artisan config:clear && php artisan route:clear` |

## Deploying safely (from now on)

```
cd ~ && bash DEPLOY-FROM-ZIP.sh
```

v3 now: pre-deploy backup tar → deploy → HTTP check → **if down: doctor --fix → re-check → still down: automatic rollback to the backup** → final report. The script never touches `.env`, the database, or runs migrations.
