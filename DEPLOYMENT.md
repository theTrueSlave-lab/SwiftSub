# 🚀 SwiftSub — Production Hosting Guide (Nigeria-ready)

This guide takes SwiftSub from your laptop to a live platform at `https://yourdomain.com`.
Three paths are covered; **Path A (VPS) is recommended** for a money-handling app.

| Path | Cost (approx.) | Difficulty | Best for |
|---|---|---|---|
| **A · VPS** (Hetzner/DigitalOcean/Vultr, or Qservers/Truehost cloud) | $4–6/mo (₦7–11k) + domain | Medium (scripted below) | Full control, queues, cron — **recommended** |
| B · cPanel shared hosting (Whogohost, Truehost, Namecheap) | ₦2–8k/mo | Easiest | Small start; needs SSH + PHP 8.3 support |
| C · Managed (Laravel Forge / Ploi on top of a VPS) | $12–14/mo total | Easiest ops | Least server work |

**Server requirements:** Ubuntu 22.04/24.04 · PHP ≥ 8.3 (ext: mbstring, xml, curl, zip, bcmath, sqlite3/mysql) · Composer 2 · MySQL 8 (recommended over SQLite for concurrency) · HTTPS.

---

## Phase 0 — Domain + DNS (all paths)

1. Buy a domain (`.com.ng` ≈ ₦2,500–5,000/yr; `.com` ≈ ₦5–12k/yr) — Whogohost, Qservers, Namecheap.
2. Point it at your server once you have the IP (Phase 1 gives you one):
   - `A` record: `@` → `SERVER_IP` · `A` record: `www` → `SERVER_IP`
3. Also plan these DNS records (needed in Phase 5):
   - **Resend (email):** the SPF/DKIM records Resend shows when you verify your sending domain.
   - Nothing else — SwiftSub needs no extra DNS.

---

## Phase 1 (Path A) — VPS server setup

```bash
# 1. Create the VPS (Ubuntu 24.04, cheapest tier is fine to start).
#    Save the root password / SSH key it gives you. Note the public IP.

# 2. SSH in from your laptop:
ssh root@SERVER_IP

# 3. Run the bootstrap script (from this repo) — installs Nginx, PHP 8.3-FPM,
#    MySQL, Composer, Certbot, configures the site + firewall:
bash scripts/server-bootstrap.sh yourdomain.com
#    (upload it first:  scp scripts/server-bootstrap.sh root@SERVER_IP:/root/ )
```

The script prints the MySQL password it generated — **save it**.

## Phase 2 — Deploy the app code

From your laptop (fresh production deploy — do **not** reuse the dev database; it contains test transactions and demo credentials):

```bash
# upload the project zip (rebuild it fresh from the workspace first)
scp swiftsub-project.zip root@SERVER_IP:/var/www/
ssh root@SERVER_IP
cd /var/www && unzip swiftsub-project.zip && cd swiftsub

composer install --no-dev --optimize-autoloader --no-interaction
bash scripts/restore-vendor-dist.sh           # error-page assets

cp .env.example .env                          # then edit (Phase 3)
nano .env
php artisan key:generate --force

mkdir -p storage/framework/{views,sessions,cache/data,testing} storage/logs
chown -R www-data:www-data /var/www/swiftsub
chmod -R 775 storage bootstrap/cache

php artisan migrate --force                   # fresh MySQL schema
```

## Phase 3 — Production `.env` checklist

```env
APP_ENV=production
APP_DEBUG=false                                   # NEVER true in production
APP_URL=https://yourdomain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=swiftsub
DB_USERNAME=swiftsub
DB_PASSWORD=<from bootstrap script>

MAIL_MAILER=resend
RESEND_API_KEY=re_xxxxxxxx
MAIL_FROM_ADDRESS="no-reply@yourdomain.com"       # verify domain in Resend first

# PaymentPoint LIVE keys (Phase 5) — leave blank until then:
PAYMENTPOINT_API_KEY=
PAYMENTPOINT_SECRET_KEY=
PAYMENTPOINT_WEBHOOK_SECRET=
```

After any `.env` change on the server: `php artisan config:clear && php artisan config:cache`.

> **Database separation:** the project zip ships with NO database file —
> production always starts a fresh schema (`migrate --force` creates it).
> The VPS path uses MySQL (data lives outside the app tree). If you ever run
> SQLite instead, point `DB_DATABASE` at an absolute path outside the code
> (e.g. `/var/lib/swiftsub/swiftsub.sqlite`) so code deploys can't touch data.

## Phase 4 — Rebuild the catalogue + create YOUR admin (no demo accounts!)

```bash
# Catalogue from the real price lists (fresh DB starts empty):
php artisan alrahuz:import-pricelist --prune
php artisan afrisub:import-pricelist
php artisan alrahuz:setup-epin          # margin-guarded epin mappings
php artisan config:clear

# Your OWN admin (strong password — not admin123!):
php artisan tinker --execute='
$u = App\Models\User::create([
  "name" => "Your Name", "email" => "you@yourdomain.com", "phone" => "07048773865",
  "password" => Illuminate\Support\Facades\Hash::make("A-LONG-STRONG-PASSWORD"),
  "transaction_pin" => Illuminate\Support\Facades\Hash::make("1234"),
  "tier_level" => 3, "is_active" => true, "is_admin" => true,
  "email_verified_at" => now(),
]);
echo "admin #{$u->id} created\n";'

# Then log in once → Admin → Settings → Authorized personnel → put your email
# in the allowlist (this locks /admin to you alone).

# Re-enter your live vendor tokens via Admin → API Providers
# (Alrahuz, Afrisub keys). OpenDataSub exam-pin token (NECO/NABTEB):
php artisan opendatasub:epin-key <OPENDATASUB-TOKEN>
```

⚠️ **Never run `db:seed` in production** — the seeder ships `demo@swiftsub.ng`/`admin@swiftsub.ng` with known passwords.

## Phase 5 — Go-live integrations

1. **HTTPS:** the bootstrap script already runs Certbot. Verify the padlock.
2. **PaymentPoint:** create live API/secret keys in their dashboard → paste into `.env` → register the webhook URL **`https://yourdomain.com/webhook/paymentpoint`** → set the same `PAYMENTPOINT_WEBHOOK_SECRET` in `.env` → then in Admin → Payment Gateways paste the live keys + webhook secret, untick Sandbox, **Provision missing DVAs**. Test with a real ₦100 transfer to your DVA.
3. **Resend:** verify your domain (add the DNS records it shows), then test: register a fresh user → verification email should arrive in seconds.
4. **Vendors:** one small live purchase per category (₦100 airtime etc.) to confirm tokens on the new server.

## Phase 6 — Background jobs (VPS only)

```bash
# Scheduler (every minute):
(crontab -l 2>/dev/null; echo "* * * * * cd /var/www/swiftsub && php artisan schedule:run >> /dev/null 2>&1") | crontab -

# Queue worker (systemd — the bootstrap script installs this):
systemctl enable --now swiftsub-queue
```

## Phase 7 — Backups & hardening

```bash
# Nightly DB backup (keeps 7 days):
(crontab -l 2>/dev/null; echo "30 2 * * * mysqldump -u swiftsub -p'DB_PASSWORD' swiftsub | gzip > /var/backups/swiftsub-\$(date +\%F).sql.gz && find /var/backups -name 'swiftsub-*.sql.gz' -mtime +7 -delete") | crontab -
```

- SSH **keys** instead of passwords; `ufw` allow only 22/80/443 (script does this)
- `php artisan config:cache && php artisan route:cache` for speed
- Weekly: check `storage/logs/laravel.log`, vendor wallet balances, and `Admin → All Transactions` for anomalies

---

## Path B — cPanel shared hosting (condensed)

1. Buy hosting with **PHP 8.3 + SSH** (Whogohost/Truehost "Laravel-friendly" plans).
2. Upload & unzip the project into your home dir; **set the document root of the domain to `swiftsub/public`** (this is THE most common Laravel hosting mistake — the panel must point at `/public`, not the project root).
3. SSH in → `cd swiftsub` → `composer install --no-dev` → `.env` (use the panel's MySQL wizard to create the DB + user; cPanel mail or Resend for email) → `key:generate` → `migrate --force` → Phase 4 steps.
4. Enable the panel's **Let's Encrypt SSL** + "Force HTTPS".
5. Cron via the panel: `* * * * * cd ~/swiftsub && php artisan schedule:run` (queue workers usually aren't possible on shared hosting — SwiftSub currently sends mail synchronously, so this is acceptable to start).

## Path C — Forge/Ploi (condensed)

Create a $5 Hetzner/DO droplet → connect it in Forge/Ploi → "New Site" (root: `/public`, PHP 8.3) → paste your Git repo or upload zip → their panel runs composer/migrate → one-click SSL + scheduler + queue worker. Then Phases 3–5 as above. (~$12/mo total; least server babysitting.)

---

## Common pitfalls (all paths)

| Symptom | Fix |
|---|---|
| Blank page / 500 on load | `storage` perms (`chown -R www-data`), `config:clear`, check `storage/logs/laravel.log` |
| Styles missing | docroot isn't `/public`, or `public/css/tailwind.css` didn't upload |
| "View path not found" | `mkdir -p storage/framework/{views,sessions,cache/data,testing}` |
| Webhook 401/403s | `APP_URL` wrong (must be https://yourdomain.com) or PaymentPoint secret mismatch |
| Emails not arriving | Resend domain not verified / DNS records missing |
| Admin login rejected | your email not in the Authorized-personnel allowlist (Admin → Settings) |

## Go-live smoke test (run once, ~₦500 of real vendor spend)

1. Register a fresh user → verify email → fund ₦1,000 via DVA transfer → wallet credits automatically (webhook working).
2. Buy ₦100 airtime to your line (Afrisub path) → SMS/data lands, receipt PDF downloads.
3. Buy the cheapest data plan → delivered.
4. Raise a test dispute → reply as admin → close it.
5. Check `Admin → Dashboard` shows all of it. **Then you're live.** 🎉
