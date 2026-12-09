# 🎛️ SwiftSub on cPanel / Truehost — Step-by-Step

For Path B of DEPLOYMENT.md. Nigerian hosts: Truehost, Whogohost, Namecheap —
steps are identical on any cPanel host.

## 0 · Buy the right plan (confirm BEFORE paying)

**Plan needs:** Linux SSD shared hosting with —
- **PHP 8.3 or 8.4** (cPanel → *Select PHP Version* — ask support if unsure)
- **SSH / Terminal access** (cPanel → *SSH Access*; Truehost enables on request —
  **this is the one deal-breaker**: you need it to run `php artisan` commands)
- MySQL databases (any plan has these)

Domain: buy `.com.ng` (~₦3–8k/yr) in the same cart; DNS is automatic when
hosting + domain are with Truehost.

## 1 · Create the MySQL database

cPanel → **MySQL® Database Wizard**:
1. DB name: `swiftsub` → becomes `cpaneluser_swiftsub`
2. User: `swiftsub` + strong password → `cpaneluser_swiftsub`
3. Privileges: **ALL**
4. Save the three values (db name, username, password).

## 2 · Upload the project

Preferred (with Terminal): upload the **zip WITHOUT vendor** (1.2MB) and run
composer on the server. Fallback (no composer): upload **WITH vendor**.

**Route A — File Manager + Terminal (recommended)**
1. cPanel → **File Manager** → go to your **home directory** (`/home/cpaneluser`, one level ABOVE `public_html`).
2. **Upload** → `swiftsub-project.zip` (1.2 MB, no vendor) → right-click → **Extract** → you now have `/home/cpaneluser/swiftsub`.
3. cPanel → **Terminal** (or SSH: `ssh cpaneluser@yourdomain.com`):
   ```bash
   cd ~/swiftsub
   composer install --no-dev --optimize-autoloader --no-interaction
   bash scripts/restore-vendor-dist.sh
   ```

**Route B — FTP (if no Terminal/composer)**
1. On your laptop, prepare the project: extract the zip, then run
   `composer install --no-dev --optimize-autoloader` locally (your laptop PHP
   version must match the server's — 8.3/8.4) — this creates `vendor/`.
2. FileZilla → Host `ftp.yourdomain.com`, credentials from cPanel → *FTP Accounts*.
3. Upload the whole `swiftsub` folder to `/home/cpaneluser/swiftsub` (~50MB, ~20–40 min).
   *Still ensure Terminal/SSH is enabled — artisan commands below cannot be run any other way.*

## 3 · Point the domain at `swiftsub/public`

**Clean way — Addon Domain (even for your main site):**
cPanel → **Addon Domains** → Domain: `yourdomain.com` →
**Document Root: `/home/cpaneluser/swiftsub/public`** → Add.
(Domain + hosting at Truehost = DNS already points here. Else add the A record at your registrar.)

**If you MUST use the primary domain on `public_html`:**
1. Upload the app to `/home/cpaneluser/swiftsub` as above.
2. Copy everything INSIDE `swiftsub/public/` into `public_html/`.
3. Edit `public_html/index.php`:
   `require __DIR__.'/../swiftsub/vendor/autoload.php';`
   `$app = require_once __DIR__.'/../swiftsub/bootstrap/app.php';`
4. Also move `.htaccess` from `public/` into `public_html/`.

## 3b · Database separation — code never touches data

The project zip ships **without any database file**. Two consequences:

- **cPanel default = MySQL** (Step 2): your data lives in MySQL, entirely
  outside the app folder — re-uploading code later can never overwrite it.
- **If you ever prefer SQLite:** keep the file OUTSIDE the code tree so code
  re-uploads never clobber data. In `.env`:
  ```env
  DB_CONNECTION=sqlite
  DB_DATABASE=/home/cpaneluser/swiftsub-data/swiftsub.sqlite
  ```
  ```bash
  mkdir -p ~/swiftsub-data && touch ~/swiftsub-data/swiftsub.sqlite
  # (keep that path in .env — NEVER database/database.sqlite in production)
  php artisan migrate --force
  ```
  Also add `~/swiftsub-data` to your weekly backup download.

## 4 · `.env` + artisan setup (Terminal)

```bash
cd ~/swiftsub
cp .env.example .env && nano .env
```
Set: `APP_ENV=production` · `APP_DEBUG=false` · `APP_URL=https://yourdomain.com`
· `DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_DATABASE=cpaneluser_swiftsub
DB_USERNAME=cpaneluser_swiftsub DB_PASSWORD=…` · `MAIL_MAILER=resend
RESEND_API_KEY=re_… MAIL_FROM_ADDRESS="no-reply@yourdomain.com"`.

```bash
php artisan key:generate --force
mkdir -p storage/framework/{views,sessions,cache/data,testing} storage/logs bootstrap/cache
php artisan migrate --force
php artisan config:clear && php artisan config:cache && php artisan route:cache
```
Permissions: `chmod -R 775 storage bootstrap/cache` (File Manager right-click → Change Permissions if needed).

## 5 · PHP settings (cPanel)

- **Select PHP Version** → 8.3/8.4 → Extensions: tick `mbstring, curl, dom/xml, zip, bcmath, pdo_mysql, sqlite3` (usually already on).
- Same page → **Options**: `max_execution_time 300`, `memory_limit 256M` (imports need headroom).

## 6 · SSL + force HTTPS

1. cPanel → **SSL/TLS Status** → *Run AutoSSL* (Let's Encrypt) for the domain — wait for the padlock.
2. cPanel → **File Manager** → `public_html/.htaccess` (or `swiftsub/public/.htaccess`) → add at the top:
   ```apache
   RewriteEngine On
   RewriteCond %{HTTPS} off
   RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]
   ```

## 7 · Rebuild catalogue + YOUR admin (Terminal)

```bash
cd ~/swiftsub
php artisan alrahuz:import-pricelist --prune
php artisan afrisub:import-pricelist
php artisan alrahuz:setup-epin
php artisan config:clear
```
Create your admin (NOT the seeder — it ships known passwords):
```bash
php artisan tinker --execute='
App\Models\User::create([
  "name"=>"Your Name","email"=>"you@yourdomain.com","phone"=>"07048773865",
  "password"=>Illuminate\Support\Facades\Hash::make("LONG-STRONG-PASSWORD"),
  "transaction_pin"=>Illuminate\Support\Facades\Hash::make("1234"),
  "tier_level"=>3,"is_active"=>true,"is_admin"=>true,"email_verified_at"=>now()]);'
```
Log in → Admin → Settings → Authorized personnel → your email.
Then Admin → API Providers → re-enter live vendor tokens (Alrahuz, Afrisub).
OpenDataSub exam-pin token (NECO/NABTEB pins) — verified + stored in one step:

```bash
php artisan opendatasub:epin-key <OPENDATASUB-TOKEN>   # live-checks the token against opendatasub.com, saves to Alrahuz meta
php artisan opendatasub:epin-key                       # status only: per-board routing, margins, vendor wallet balance
```

## 8 · Email — pick ONE: cPanel Webmail (zero extra services) or Resend

### Option A — cPanel Webmail / SMTP (simplest, everything stays in cPanel)

1. cPanel → **Email Accounts** → + Create → `no-reply@yourdomain.com` + strong password (quota: Unlimited or default is fine — sending barely uses space).
2. cPanel → Email Accounts → **Connect Devices** (for that account) — note the exact SMTP host it shows (usually `mail.yourdomain.com`).
3. `.env` mail block:
   ```env
   MAIL_MAILER=smtp
   MAIL_HOST=mail.yourdomain.com
   MAIL_PORT=465
   MAIL_SCHEME=smtps
   MAIL_USERNAME=no-reply@yourdomain.com
   MAIL_PASSWORD="the email account password"
   MAIL_FROM_ADDRESS="no-reply@yourdomain.com"
   MAIL_FROM_NAME="${APP_NAME}"
   ```
   ⚠ This Laravel build uses **`MAIL_SCHEME`**, NOT the legacy `MAIL_ENCRYPTION`
   (which is silently ignored). Pairing: port 465 → `MAIL_SCHEME=smtps`;
   port 587 → leave scheme unset (STARTTLS is automatic).
4. `php artisan config:clear`
5. cPanel → **Email Deliverability** — if SPF/DKIM show problems, click FIX for each (adds the DNS records automatically). Shared-server mail tends to land in spam until SPF/DKIM are in place.

Deliverability note: webmail sends from the shared server's IP — Gmail/Yahoo
may folder it into spam more than a dedicated service like Resend. Fine for
verification mails; if deliverability ever matters more, switch to Option B.

### Option B — Resend (better inbox rates, needs a free account)

Resend dashboard → Domains → Add `yourdomain.com` → it shows SPF/DKIM records →
add them in cPanel → **Zone Editor** → Add Record (TXT/CNAME as shown) → wait for
"Verified". `.env`: `MAIL_MAILER=resend` + `RESEND_API_KEY=re_…` + real
`MAIL_FROM_ADDRESS` → `php artisan config:clear`.

### Mail doctor (Terminal) — works with both options

```bash
php artisan swiftsub:mail-check                                # full diagnosis (transport-aware: smtp/resend)
php artisan swiftsub:mail-check --to=you@gmail.com             # send a REAL test email, report the exact error
php artisan swiftsub:mail-check --resend-verification=user@mail.com   # re-send + print their verification link
```

⚠ If `MAIL_MAILER=log` shows up, every email is only written to
`storage/logs/laravel.log` — nobody receives anything. Fix `.env`, then
`php artisan config:clear`.

## 9 · PaymentPoint webhook

PaymentPoint dashboard → webhook URL: **`https://yourdomain.com/webhook/paymentpoint`**
→ same secret in Admin → Payment Gateways + live keys → untick Sandbox →
**Provision missing DVAs** → send yourself a ₦100 transfer test.

## 10 · Cron (scheduler)

cPanel → **Cron Jobs** → Add: Common Settings *Once per minute*, Command:
```
cd /home/cpaneluser/swiftsub && /usr/local/bin/php artisan schedule:run >/dev/null 2>&1
```
(Find the exact PHP path in cPanel → *MultiPHP Manager*; `/usr/local/bin/php` is standard.
If Terminal `which php` shows another path, use that.)

## 11 · Go-live smoke test (~₦500)

Register → verify email → DVA-fund ₦1,000 (webhook credits wallet) → ₦100 airtime
to your line → cheapest data plan → receipt PDF → raise+close a dispute → check
Admin → Dashboard. **Live.** 🎉

## Pitfalls (cPanel-specific)

| Symptom | Fix |
|---|---|
| 500 / blank page | `storage`/`bootstrap/cache` perms (775), check `storage/logs/laravel.log` |
| Files visible as text / routes 404 | docroot isn't `swiftsub/public` (Step 3) |
| "View path not found" | `mkdir -p storage/framework/{views,sessions,cache/data,testing}` |
| composer fails on server | PHP CLI version ≠ 8.3 (cPanel → MultiPHP; `php -v` in Terminal) |
| artisan "could not open input file" | wrong folder — `cd ~/swiftsub` first |
| Emails landing in spam | Resend domain not verified (Step 8) |
| Webhook 401 | `APP_URL` not https://yourdomain.com, or secret mismatch |
| Cron silently failing | wrong PHP path in the cron command (Step 10) |

**Shared-hosting limitation:** no queue workers/Supervisor — fine for launch
(SwiftSub sends mail synchronously); move to a VPS (DEPLOYMENT.md Path A) when
traffic grows. Backups: cPanel → *Backup* → download DB weekly.
