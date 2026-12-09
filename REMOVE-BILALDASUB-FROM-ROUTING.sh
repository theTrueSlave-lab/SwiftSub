#!/bin/bash
# Remove Bilaldasub from routing comparison - run on cPanel SSH
cd ~/swiftsub

echo "=== Removing Bilaldasub from cheapest routing ==="

# Option 1: If artisan works after composer install
php artisan tinker --execute="
\$b = App\Models\ApiProvider::where('slug','bilaldasub')->first();
if(\$b){ 
  \$c = App\Models\ProviderServiceCode::where('api_provider_id',\$b->id)->update(['is_active'=>false]); 
  echo \"Deactivated \$c Bilaldasub mappings\n\";
  \$b->update(['priority'=>0]);
  echo \"Set Bilaldasub priority to 0\n\";
} else { echo \"No bilaldasub provider found\n\"; }
"

# Re-run cheapest routing without Bilaldasub (2-way)
php artisan afrisub:import-pricelist 2>&1 | tail -20

echo ""
echo "=== Alternative: Direct SQL if artisan fails ==="
echo "mysql -u klygguzr_swiftsub -p -e \"UPDATE provider_service_codes SET is_active=0 WHERE api_provider_id=(SELECT id FROM api_providers WHERE slug='bilaldasub'); UPDATE api_providers SET priority=0 WHERE slug='bilaldasub';\" klygguzr_SwiftSub"

php artisan config:clear 2>&1
rm -f bootstrap/cache/config.php
echo "Done - Bilaldasub excluded from routing"
