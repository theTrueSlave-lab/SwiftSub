# SwiftSub Deployment to Truehost cPanel — Step by Step

**Admin Email:** abdullahimuhideen66@gmail.com
**Date:** 2026-09-18
**New Features in this build:**
- Social Bundle Detector (truly social 57 verified, no false positives)
- Admin toggle Mark Social / Unmark Social + bulk
- Customer UI shows "2GB N400 TikTok - TIKTOK ONLY" immediately with purple badge + warning
- Email fallback for admin alerts when WhatsApp API not ready
- Pricelist PDF shows social bundles clearly

---

## STEP 1: Prepare ZIP on your computer

### Option A: Full project ZIP (recommended if you have vendor locally)
1. On your local PC, open terminal in swiftsub folder
2. Run:
```
composer install --no-dev --optimize-autoloader
npm install && npm run build   (if you use Vite/Tailwind)
```
3. Create ZIP excluding heavy cache:
```
zip -r swiftsub-deploy.zip . -x "node_modules/*" ".git/*" ".git" "storage/logs/*" "storage/framework/cache/*" "storage/framework/sessions/*" "storage/framework/views/*" ".env"
```
   Keep vendor/ — Truehost shared hosting often cannot run composer.

### Option B: Only changed files ZIP (if you already have live site)
If your live site is already running and you just want to update social features:
```
zip -r swiftsub-social-update.zip \
app/Support/SocialBundleDetector.php \
app/Mail/AdminAlertMail.php \
app/Models/Service.php \
app/Http/Controllers/Services/DataController.php \
app/Http/Controllers/Admin/ServiceController.php \
app/Services/WhatsApp/WhatsAppNotifier.php \
config/swiftsub.php \
resources/views/services/data.blade.php \
resources/views/admin/services/index.blade.php \
resources/views/pricelist.blade.php \
resources/views/emails/admin-alert.blade.php \
database/migrations/2026_09_18_000300_add_social_flags_to_services.php \
.env.example \
DEPLOYMENT_GUIDE_TRUEHOST.md
```

---

## STEP 2: Upload to Truehost cPanel

1. Login to Truehost cPanel: https://yourdomain.com:2083 or via Truehost client area
2. Go to **File Manager** → `public_html` or `domains/yourdomain.com/public_html` or your Laravel root (often `/home/username/swiftsub` or `/home/username/public_html`)
   - **Best practice for Laravel on cPanel:** Put Laravel files in `/home/username/swiftsub` and point domain to `/home/username/swiftsub/public` via **Domains → Document Root**
3. Click **Upload** → Select `swiftsub-deploy.zip`
4. After upload, right-click ZIP → **Extract**
5. If you used Option A, move contents to correct location.

---

## STEP 3: Create Database (if not exists)

1. cPanel → **MySQL Databases**
2. Create Database: `username_swiftsub` (example: `swiftsubvtu_swiftsub`)
3. Create User: `username_swiftuser` with strong password
4. Add User to Database → tick **ALL PRIVILEGES**
5. Note: DB_HOST=127.0.0.1, DB_DATABASE, DB_USERNAME, DB_PASSWORD

---

## STEP 4: Configure .env

1. In File Manager, go to your Laravel root (`/home/username/swiftsub`)
2. If `.env` doesn't exist, copy `.env.example` to `.env` (right-click → Copy)
3. Right-click `.env` → **Edit**

Fill these (replace with your real values):

```env
APP_NAME="SwiftSub"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://swiftsubvtu.com.ng
APP_KEY=base64:... (run php artisan key:generate to get one)

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=username_swiftsub
DB_USERNAME=username_swiftuser
DB_PASSWORD=your-db-password

MAIL_MAILER=smtp
MAIL_HOST=mail.swiftsubvtu.com.ng
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=no-reply@swiftsubvtu.com.ng
MAIL_PASSWORD="your-email-password"
MAIL_FROM_ADDRESS=no-reply@swiftsubvtu.com.ng
MAIL_FROM_NAME="SwiftSub"

# ADMIN ALERTS — Email fallback
ADMIN_EMAIL=abdullahimuhideen66@gmail.com

# WhatsApp — set false until you get Cloud API
WHATSAPP_ENABLED=false
WHATSAPP_ADMIN_NUMBER=2348012345678
# When you get API, fill:
# WHATSAPP_CLOUD_TOKEN=EAA...
# WHATSAPP_PHONE_NUMBER_ID=123...
# WHATSAPP_ENABLED=true

QUEUE_CONNECTION=database
```

Save.

---

## STEP 5: Run Artisan Commands via cPanel Terminal or Cron

cPanel → **Terminal** (or SSH). If Terminal not available, use **Cron Jobs** to run one-time commands:

```bash
cd /home/username/swiftsub
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --class=CatalogSeeder --force   (production-safe catalog only — never DatabaseSeeder)
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

**Important:** The new migration `2026_09_18_000300_add_social_flags_to_services.php` adds `is_social` columns. Must run `php artisan migrate --force`.

If you cannot run terminal, create a one-time cron:
```
php /home/username/swiftsub/artisan migrate --force
```
Run once, then delete.

---

## STEP 6: Mark Truly Social Bundles as Social

Option A: Via phpMyAdmin (recommended, we generated SQL)
1. cPanel → **phpMyAdmin** → select your database
2. Click **SQL** tab
3. Open `mark_social_verified.sql` (from deployment package) and paste content
4. Click **Go** — will run 57 UPDATEs marking is_social=1 with labels like "TikTok Only", "MY-G", "SOCIAL ONLY"
5. Verify:
```sql
SELECT network_or_provider, name, selling_price, is_social, social_label, social_badge FROM services WHERE is_social=1;
```

Option B: Via Admin Panel (manual)
1. Login as admin → `/admin/services?filter=social` (after auto-detection, amber badges show)
2. Check rows → click **Mark Social** or bulk **Mark X as SOCIAL**

---

## STEP 7: Set Permissions (cPanel File Manager)

- `storage/` and `bootstrap/cache/` must be writable 775 or 755
- In File Manager, right-click `storage` → **Change Permissions** → 775 (or 755 if 775 fails)
- Same for `bootstrap/cache`

---

## STEP 8: Setup Cron for Queue (Critical for Truehost shared hosting)

You have NO persistent workers on shared hosting. Must use cron.

cPanel → **Cron Jobs** → Add:

```
* * * * * /usr/bin/php /home/username/swiftsub/artisan queue:work --stop-when-empty >> /dev/null 2>&1
```

- Every minute
- Replace `/home/username/swiftsub` with your actual path (check via File Manager → right pane shows path)
- Replace `/usr/bin/php` with your PHP binary (cPanel → Select PHP Version → shows path, often `/opt/alt/php81/usr/bin/php` or `/usr/bin/php`)

This processes:
- Customer WhatsApp notifications (queued)
- Webhook retries
- Friendly LLM tone jobs (if enabled)

Admin alerts are synchronous + email, so they work even if cron fails.

---

## STEP 9: Point Domain to public/ (If not already)

cPanel → **Domains** → your domain → **Document Root** → set to `/home/username/swiftsub/public`

Or if you put files in `public_html`, ensure `public_html` contains contents of Laravel's `public/` folder, and Laravel root is one level up with `.htaccess` that points to it. Easiest: use subdomain or addon domain pointing to `public`.

Add `.htaccess` in `public/` if missing (Laravel default).

---

## STEP 10: Test

1. Visit https://yourdomain.com → landing page should load
2. Login as user → Buy Data → choose MTN → Category GIFTING → search "TikTok"
   - You should see purple badge `TIKTOK ONLY` + title `2GB N390 TikTok Only` + `Only on TikTok`
   - Select it → Step 4 should show warning `SOCIAL BUNDLE — Read Before Paying`
3. Make a test purchase (use small amount)
   - Check `storage/logs/laravel.log` — should log notification classification
   - Check email `abdullahimuhideen66@gmail.com` — if provider balance low simulation, you should get admin alert email (since WHATSAPP_ENABLED=false)
   - Check `admin/services?filter=social` — should show 57 social bundles with purple background

4. Test email:
```
php artisan swiftsub:mail-check --to=abdullahimuhideen66@gmail.com
```
Should receive test email.

---

## STEP 11: When You Get WhatsApp Cloud API

1. Meta for Developers → create App → WhatsApp Business → API Setup
2. Get: `WHATSAPP_CLOUD_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`
3. In `.env`:
```
WHATSAPP_ENABLED=true
WHATSAPP_CLOUD_TOKEN=EAAxxxxxxxx
WHATSAPP_PHONE_NUMBER_ID=1234567890
WHATSAPP_ADMIN_NUMBER=2348012345678
ADMIN_EMAIL=abdullahimuhideen66@gmail.com
```
4. `php artisan config:cache`
5. Test transaction — admin should get BOTH WhatsApp + Email.

---

## Files Changed in This Build (for reference)

- New: `app/Support/SocialBundleDetector.php` (truly social detector)
- New: `app/Mail/AdminAlertMail.php` + `resources/views/emails/admin-alert.blade.php`
- New: `database/migrations/2026_09_18_000300_add_social_flags_to_services.php`
- Modified: `app/Models/Service.php` (is_social fields)
- Modified: `app/Http/Controllers/Services/DataController.php` (uses detector + manual override)
- Modified: `app/Http/Controllers/Admin/ServiceController.php` (toggle social, bulk)
- Modified: `app/Services/WhatsApp/WhatsAppNotifier.php` (email fallback to ADMIN_EMAIL)
- Modified: `config/swiftsub.php` (admin_email)
- Modified: `resources/views/services/data.blade.php` (purple badge, "2GB N400 TikTok")
- Modified: `resources/views/admin/services/index.blade.php` (Mark Social button, filter)
- Modified: `resources/views/pricelist.blade.php` (social in PDF)
- Modified: `.env.example` (ADMIN_EMAIL)
- Generated: `SWIFTSUB_VERIFIED_TRULY_SOCIAL_FINAL.pdf`, `mark_social_verified.sql`, `truly_social_verified.json`

---

## Quick Checklist

- [ ] ZIP uploaded and extracted to /home/username/swiftsub
- [ ] Database created and .env configured
- [ ] ADMIN_EMAIL=abdullahimuhideen66@gmail.com set
- [ ] php artisan migrate --force (adds is_social)
- [ ] mark_social_verified.sql executed (57 plans marked)
- [ ] Permissions 775 on storage/ and bootstrap/cache/
- [ ] Cron * * * * * queue:work --stop-when-empty
- [ ] Document root points to public/
- [ ] Test Buy Data → search TikTok → purple badge visible
- [ ] Test email via mail-check
- [ ] Landing page loads

Need help? Check storage/logs/laravel.log
