<?php

namespace Database\Seeders;

use App\Models\ApiProvider;
use App\Models\PaymentGateway;
use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * PRODUCTION-SAFE base catalog: services + provider rows + platform settings.
 * Contains NO users, NO wallets, NO demo credentials (that's DatabaseSeeder,
 * which must never run in production). Idempotent — safe to re-run.
 *
 *   php artisan db:seed --class=CatalogSeeder --force
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        // ── Airtime (network × VTU/SHARE_SELL — purchases resolve on these) ──
        foreach (['MTN', 'GLO', 'AIRTEL', '9MOBILE'] as $network) {
            foreach (['VTU', 'SHARE_SELL'] as $type) {
                Service::updateOrCreate(
                    ['category' => 'airtime', 'network_or_provider' => $network,
                        'type_or_subcategory' => $type, 'name' => $network.' Airtime ('.str_replace('_', ' ', $type).')'],
                    ['face_value' => null, 'face_value_unit' => 'NGN',
                        'cost_price' => 98.00, 'selling_price' => 100.00, 'status' => 'active'],
                );
            }
        }

        // ── Electricity (8 discos × Prepaid/Postpaid) ──
        foreach (['IKEJA_ELECTRIC', 'EKO_ELECTRIC', 'KANO_ELECTRIC', 'PORTHARCOURT_ELECTRIC', 'JOS_ELECTRIC', 'IBADAN_ELECTRIC', 'KADUNA_ELECTRIC', 'ABUJA_ELECTRIC'] as $disco) {
            foreach (['PREPAID', 'POSTPAID'] as $meter) {
                Service::updateOrCreate(
                    ['category' => 'electricity', 'network_or_provider' => $disco,
                        'type_or_subcategory' => $meter, 'name' => $disco.' ('.ucfirst(strtolower($meter)).')'],
                    ['face_value' => null, 'face_value_unit' => 'NGN',
                        'cost_price' => 99.20, 'selling_price' => 100.00, 'status' => 'active'],
                );
            }
        }

        // ── Cable (DSTV/GOTV/STARTIMES) ──
        $cable = [
            'DSTV'      => [['DSTV-Padi', 4500], ['DSTV-Yanga', 6100], ['DSTV-Confam', 11100], ['DStv Compact', 19100], ['DStv Compact Plus', 30200], ['DStv Premium', 44700]],
            'GOTV'      => [['GOTV-Smallie', 2000], ['GOTV-Jinja', 4000], ['GOTV-Jolli', 5900], ['GOTV-Max', 8600], ['GOTV-Superv+', 11500]],
            'STARTIMES' => [['Startimes-Nova', 900], ['Startimes-Smart', 2000], ['Startimes-Basic', 2700], ['Startimes-Classic', 5500], ['Startimes-Super', 9100]],
        ];
        foreach ($cable as $provider => $plans) {
            foreach ($plans as [$name, $price]) {
                Service::updateOrCreate(
                    ['category' => 'cable', 'network_or_provider' => $provider,
                        'type_or_subcategory' => 'Monthly', 'name' => $name],
                    ['face_value' => 30, 'face_value_unit' => 'DAY',
                        'cost_price' => $price, 'selling_price' => $price, 'status' => 'active'],
                );
            }
        }

        // ── Education (WAEC/NECO/NABTEB — production pricing & real costs) ──
        foreach ([['WAEC', 5200, 5150], ['NECO', 2220, 2100], ['NABTEB', 910, 870]] as [$board, $sell, $cost]) {
            Service::updateOrCreate(
                ['category' => 'education', 'network_or_provider' => $board,
                    'type_or_subcategory' => 'PIN', 'name' => $board.' Result Checker'],
                ['face_value' => 1, 'face_value_unit' => 'PIN',
                    'cost_price' => $cost, 'selling_price' => $sell, 'status' => 'active'],
            );
        }

        // ── Sandbox provider rows (routing fallbacks; keys added via admin) ──
        foreach ([
            ['DataWave NG', 'datawave-ng', 'https://api.datawave.ng/v1', 10],
            ['BillSpark Pro', 'billspark-pro', 'https://api.billspark.pro/v1', 8],
            ['EduPins Direct', 'edupins-direct', 'https://api.edupins.direct/v1', 5],
        ] as [$name, $slug, $url, $prio]) {
            ApiProvider::updateOrCreate(['slug' => $slug],
                ['name' => $name, 'base_url' => $url, 'api_key' => 'sandbox-api-key', 'secret_key' => 'sandbox-secret-key',
                    'priority' => $prio, 'is_active' => true, 'is_sandbox' => true]);
        }

        // ── Gateway rows (configured via admin; inactive by default) ──
        PaymentGateway::updateOrCreate(['slug' => 'paymentpoint'],
            ['name' => 'PaymentPoint', 'base_url' => 'https://api.paymentpoint.co',
                'priority' => 10, 'is_active' => true, 'is_sandbox' => true]);
        PaymentGateway::updateOrCreate(['slug' => 'monnify'],
            ['name' => 'Monnify', 'base_url' => 'https://sandbox.monnify.com',
                'priority' => 5, 'is_active' => false, 'is_sandbox' => true]);

        // ── Platform settings ──
        \App\Models\Setting::updateOrCreate(['key' => 'whatsapp_numbers'], ['value' => ['07048773865']]);
        \App\Models\Setting::updateOrCreate(['key' => 'whatsapp_agent'], ['value' => 'Bilal']);
        \App\Models\Setting::updateOrCreate(['key' => 'whatsapp_banner'], ['value' => true]);
        \App\Models\Setting::updateOrCreate(['key' => 'whatsapp_channel'], ['value' => 'https://whatsapp.com/channel/0029VbDUfKZHVvTgG7oPyt25']);
        \App\Models\Setting::updateOrCreate(['key' => 'admin_emails'], ['value' => []]);

        $this->command?->info('CatalogSeeder: airtime 8 · electricity 16 · cable 16 · education 3 · providers+gateways+settings ✓ (no users created)');
    }
}
