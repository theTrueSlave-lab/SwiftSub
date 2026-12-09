# Running SwiftSub on your laptop (Linux / macOS)

The error below means `vendor/` is incomplete — the framework's exception-renderer
assets were never installed (usually the vendor folder was copied from a download
instead of installed by Composer):

```
file_get_contents(.../vendor/laravel/framework/.../renderer/dist/styles.css):
Failed to open stream: No such file or directory
```

⚠️ Note: when this error appears, it is **hiding the real error** underneath —
the pretty error page itself crashed. Fix the vendor folder first, then any
genuine error will display properly.

## One-shot setup

```bash
cd ~/swiftsub

# 0. PHP 8.3+ with required extensions (Ubuntu/Debian example)
sudo apt install php-cli php-sqlite3 php-mbstring php-xml php-curl php-zip php-bcmath

# 1. REBUILD vendor cleanly (this fixes the missing renderer/dist/styles.css)
rm -rf vendor
composer install --no-interaction --prefer-dist
#   if it complains, retry with: composer install --prefer-source

# 2. Environment (skip whatever you already have)
[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=' .env || php artisan key:generate

# 3. Database (SQLite is preconfigured; MySQL works too — edit .env)
touch database/database.sqlite
php artisan migrate --seed

# 4. Clear every cache, then run
php artisan optimize:clear
php artisan serve
```

Open **http://127.0.0.1:8000**

| Account | Email | Password | PIN | Lands on |
|---|---|---|---|---|
| User | `demo@swiftsub.ng` | `password` | `1234` | `/` (user dashboard) |
| Admin | `admin@swiftsub.ng` | `admin123` | `1234` | `/admin` (admin console) |

## Testing the money pipeline locally

```bash
# Simulated PaymentPoint bank transfer → webhook → wallet credit
php artisan paymentpoint:simulate-deposit demo@swiftsub.ng 5000

# Replay the same reference (idempotency — wallet must NOT double-credit)
php artisan paymentpoint:simulate-deposit demo@swiftsub.ng 5000 --reference=PP-TRF-42

# Full test suite (30 tests / 116 assertions)
php artisan test
```

Sandbox mode is on by default: vendor fulfilment (including Alrahuz/Maskawa-style
Token-VTU drivers) is simulated with ~8% random failures so auto-reversals are
visible, and PaymentPoint runs simulated dedicated virtual accounts — no live
keys needed for local testing.

## Going live with real APIs

1. **PaymentPoint** — Admin → Payment Gateways → paste live API/secret keys,
   set the webhook secret, untick *Sandbox*, then *Provision missing DVAs*.
2. **VTU vendors** — Admin → API Providers → add provider (e.g. Alrahuz:
   `https://alrahuzdata.com.ng/api`, Token auth, network IDs + numeric plan IDs).
   ⚠️ Capture a real success/failure response before taking live money — the
   response shapes are flagged unverified in the code.
3. Follow `README.md` § 4 (queue workers, MySQL, HTTPS, webhook registration).

## Common local errors

| Error | Fix |
|---|---|
| `could not find driver` | `sudo apt install php-sqlite3` (or `php-mysql` if you switched) |
| `No application encryption key` | `php artisan key:generate` |
| `Database file ... does not exist` | `touch database/database.sqlite && php artisan migrate --seed` |
| Missing styles (plain HTML) | Nothing to build — assets are self-hosted in `public/`. Check `public/css/tailwind.css` exists (re-download if missing) |
| `renderer/dist/styles.css` missing | `rm -rf vendor && composer install` (the guide above) |
| 419 Page Expired after logout | Already handled — you get a friendly redirect; clear browser cache if it persists |
| **PIN locked "3 wrong attempts" without entering a PIN** | The lockout lives in the `cache` table inside `database.sqlite` — a project copy can inherit one from a previous environment (check `storage/logs/laravel.log`: entries tagged `testing.` come from test-suite runs, not you). Fix: `php artisan cache:clear` or `php artisan pin:unlock demo@swiftsub.ng` |
| Log shows entries you didn't cause (e.g. `testing.WARNING: PIN attempt failed`) | `storage/logs/laravel.log` ships inside project copies — old entries are from the previous environment's testing. Safe to delete the file. |
