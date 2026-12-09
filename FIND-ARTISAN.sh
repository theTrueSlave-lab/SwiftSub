#!/bin/bash
echo "=== WHERE AM I ==="
pwd
ls -la | head -n 50

echo ""
echo "=== FIND ARTISAN (search 4 levels) ==="
find /home/klyguzr -maxdepth 4 -name artisan -type f 2>/dev/null

echo ""
echo "=== FIND .ENV ==="
find /home/klyguzr -maxdepth 4 -name ".env" -type f 2>/dev/null

echo ""
echo "=== CHECK COMMON LOCATIONS ==="
for dir in /home/klyguzr /home/klyguzr/public_html /home/klyguzr/swiftsub /home/klyguzr/public_html/swiftsub; do
  if [ -f "$dir/artisan" ]; then
    echo "FOUND ARTISAN at: $dir/artisan"
    ls -lh "$dir/artisan" "$dir/.env" 2>&1 | head -n 5
    /opt/cpanel/ea-php83/root/usr/bin/php "$dir/artisan" --version 2>&1
    echo ""
  fi
done

echo ""
echo "=== ENV FILES ==="
ls -la /home/klyguzr/.env /home/klyguzr/public_html/.env /home/klyguzr/swiftsub/.env 2>&1

echo ""
echo "=== DONE ==="
