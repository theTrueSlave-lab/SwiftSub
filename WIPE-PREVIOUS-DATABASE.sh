#!/bin/bash
# WIPE PREVIOUS DATABASE - Run this on cPanel SSH to scrape out old data
# This will DELETE ALL DATA in klygguzr_SwiftSub and recreate fresh tables
echo "=== SCRAPING OUT PREVIOUS DATABASE ==="
echo "Database: klygguzr_SwiftSub"
echo "This will DELETE ALL TABLES and data!"
echo "Press Ctrl+C to cancel, or wait 5 seconds to continue..."
sleep 5

cd ~/swiftsub

# Option 1: Laravel fresh (recommended - keeps DB but wipes tables)
echo "Running migrate:fresh..."
php artisan config:clear
php artisan cache:clear
rm -f bootstrap/cache/config.php
php artisan migrate:fresh --force
# Production-safe catalog only — NEVER DatabaseSeeder (it creates
# demo/admin accounts with known passwords in non-production envs).
php artisan db:seed --class=CatalogSeeder --force

echo ""
echo "Done! Checking status..."
php artisan migrate:status

echo ""
echo "=== ALTERNATIVE: If you want to DROP the whole database manually ==="
echo "Run these mysql commands instead:"
echo "mysql -u klygguzr_swiftsub -p -e 'DROP DATABASE klygguzr_SwiftSub; CREATE DATABASE klygguzr_SwiftSub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'"
echo "Then: php artisan migrate --force && php artisan db:seed --class=CatalogSeeder --force"
