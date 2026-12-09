# SIMPLE UPGRADE — No user accounts affected

**For: abdullahimuhideen66@gmail.com**
**Build: Social bundles truly verified + admin toggle + email fallback**

## What this does NOT do:
- Does NOT delete users, wallets, transactions, beneficiaries
- Does NOT drop tables
- Only ADDS columns is_social, social_type, etc to services table
- Only UPDATES is_social flag on 57 verified social plans

## One ZIP, 3 commands

### 1. Upload ZIP
- Download `swiftsub-simple-upgrade-2026-09-18.zip` (from workspace)
- cPanel → File Manager → /home/username/swiftsub
- Upload → Extract → Overwrite files when asked (only changed files)

### 2. Run 3 commands in cPanel Terminal (or via cron one-time)

```bash
cd /home/username/swiftsub
php artisan migrate --force
php artisan swiftsub:mark-social --force
php artisan config:cache && php artisan view:clear
```

That's it.

- `migrate --force` = adds is_social columns (safe, no data loss)
- `swiftsub:mark-social --force` = marks 57 truly social as SOCIAL (shows as "2GB N400 TikTok")
- `config:cache && view:clear` = refresh cache

### 3. Set admin email (one time)

Edit .env, add:
```
ADMIN_EMAIL=abdullahimuhideen66@gmail.com
```
If you already have it, skip.

Then:
```
php artisan config:cache
```

### 4. Test
- /admin/services?filter=social → should show 57 purple rows
- Buy Data → search "TikTok" → purple badge TIKTOK ONLY + "2GB N390 TikTok Only"

## Rollback (if needed)
```
php artisan migrate:rollback --step=1
```
Removes is_social columns, does NOT touch users.

## What's inside ZIP?
- app/Support/SocialBundleDetector.php (refined, high confidence only)
- app/Console/Commands/MarkSocialBundles.php (new command)
- app/Models/Service.php
- app/Http/Controllers/Services/DataController.php
- app/Http/Controllers/Admin/ServiceController.php
- app/Services/WhatsApp/WhatsAppNotifier.php (email fallback)
- app/Mail/AdminAlertMail.php
- config/swiftsub.php
- resources/views/services/data.blade.php (shows 2GB N400 TikTok)
- resources/views/admin/services/index.blade.php (Mark Social toggle)
- resources/views/pricelist.blade.php (PDF shows social)
- resources/views/emails/admin-alert.blade.php
- database/migrations/2026_09_18_000300_add_social_flags_to_services.php
- .env.example (ADMIN_EMAIL)

No vendor, no node_modules, no storage — safe overwrite.

## Cron (if not already set)
```
* * * * * /usr/bin/php /home/username/swiftsub/artisan queue:work --stop-when-empty >> /dev/null 2>&1
```
Already needed for previous upgrades — keep it.

