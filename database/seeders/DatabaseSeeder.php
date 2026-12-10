<?php

namespace Database\Seeders;

use App\Models\ApiProvider;
use App\Models\ProviderServiceCode;
use App\Models\Service;
use App\Models\User;
use App\Models\Wallet;
use App\Services\PaymentPointService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── Demo + admin accounts (LOCAL/TESTING ONLY) ────────────────
        // Never create these in production: they ship with known passwords.
        if (app()->environment(['local', 'testing'])) {
            // Demo account (matches the SwiftSub spec screens)
            $demo = User::updateOrCreate(
                ['email' => 'demo@swiftsub.ng'],
                [
                    'name'            => 'Simplicit',
                    'phone'           => '08031234567',
                    'password'        => Hash::make('password'),
                    'transaction_pin' => Hash::make('1234'),
                    'is_active'       => true,
                    'email_verified_at' => now(), // seeded demo account ships verified
                ],
            );
            // tier_level/is_admin are deliberately not mass-assignable.
            $demo->forceFill(['tier_level' => 1])->save();

            Wallet::firstOrCreate(['user_id' => $demo->id]);

            $paymentPoint = app(PaymentPointService::class);
            try {
                $paymentPoint->ensureVirtualAccount($demo);
            } catch (\Throwable $e) {
                $this->command?->warn('DVA seeding deferred: '.$e->getMessage());
            }

            // Admin account
            $admin = User::updateOrCreate(
                ['email' => 'admin@swiftsub.ng'],
                [
                    'name'            => 'SwiftSub Admin',
                    'phone'           => '07048773865',
                    'password'        => Hash::make('admin123'),
                    'transaction_pin' => Hash::make('1234'),
                    'is_active'       => true,
                    'email_verified_at' => now(), // seeded admin ships verified
                ],
            );
            $admin->forceFill(['tier_level' => 3, 'is_admin' => true])->save();
        }

        // ── PaymentPoint gateway row (sandbox until live keys are added
        //    from the admin panel) ──────────────────────────────────────
        \App\Models\PaymentGateway::updateOrCreate(
            ['slug' => 'paymentpoint'],
            [
                'name'           => 'PaymentPoint',
                'base_url'       => 'https://api.paymentpoint.co',
                'priority'       => 10,
                'is_active'      => true,
                'is_sandbox'     => true,
            ],
        );

        // ── Monnify gateway row: visible in admin, OFF + sandbox by default —
        //    configure keys then enable deliberately; PaymentPoint untouched. ──
        \App\Models\PaymentGateway::updateOrCreate(
            ['slug' => 'monnify'],
            [
                'name'       => 'Monnify',
                'base_url'   => 'https://sandbox.monnify.com',
                'priority'   => 5,
                'is_active'  => false,
                'is_sandbox' => true,
            ],
        );

        // ── Platform settings (WhatsApp support lines) ─────────────────
        \App\Models\Setting::updateOrCreate(['key' => 'whatsapp_numbers'], ['value' => ['07048773865']]);
        \App\Models\Setting::updateOrCreate(['key' => 'whatsapp_agent'],   ['value' => 'Bilal']);
        \App\Models\Setting::updateOrCreate(['key' => 'whatsapp_banner'],  ['value' => true]);
        \App\Models\Setting::updateOrCreate(
            ['key' => 'whatsapp_channel'],
            ['value' => 'https://whatsapp.com/channel/0029VbDUfKZHVvTgG7oPyt25'],
        );
        \App\Models\Setting::updateOrCreate(['key' => 'admin_emails'],    ['value' => ['admin@swiftsub.ng']]);

        // ── Upstream VTU providers ────────────────────────────────────
        $providers = [
            ['name' => 'DataWave NG',    'slug' => 'datawave-ng',    'base_url' => 'https://api.datawave.ng/v1',  'priority' => 10],
            ['name' => 'BillSpark Pro',  'slug' => 'billspark-pro',  'base_url' => 'https://api.billspark.pro/v1','priority' => 8],
            ['name' => 'EduPins Direct', 'slug' => 'edupins-direct', 'base_url' => 'https://api.edupins.direct/v1','priority' => 5],
        ];

        $providerIds = [];
        foreach ($providers as $p) {
            $model = ApiProvider::updateOrCreate(
                ['slug' => $p['slug']],
                [
                    'name'       => $p['name'],
                    'base_url'   => $p['base_url'],
                    'api_key'    => 'sandbox-api-key',
                    'secret_key' => 'sandbox-secret-key',
                    'priority'   => $p['priority'],
                    'is_active'  => true,
                    'is_sandbox' => true,
                ],
            );
            $providerIds[$p['slug']] = $model->id;
        }

        // ── Service catalogue ─────────────────────────────────────────
        $services = [];

        // DATA — 4 networks × SME/Daily/Weekly/Monthly (spec pricing)
        $dataCatalog = [
            'MTN' => [
                'SME'    => [[0.5, 'GB', '500MB - 30 days', 270.00], [1, 'GB', '1GB - 30 days', 530.00], [2, 'GB', '2GB - 30 days', 1010.00], [3, 'GB', '3GB - 30 days', 1480.00], [5, 'GB', '5GB - 30 days', 2350.00]],
                'DAILY'  => [[1, 'GB', '1GB - 24 Hours', 480.00], [2, 'GB', '2GB - 48 Hours', 930.00]],
                'WEEKLY' => [[1, 'GB', '1GB - 7 days', 394.90], [3, 'GB', '3GB - 7 days', 1150.00]],
                'MONTHLY'=> [[10, 'GB', '10GB - 30 days', 4600.00], [20, 'GB', '20GB - 30 days', 8900.00], [40, 'GB', '40GB - 60 days', 17200.00]],
            ],
            'GLO' => [
                'SME'    => [[0.5, 'GB', '500MB - 30 days', 285.00], [1, 'GB', '1GB - 30 days', 545.00], [2, 'GB', '2GB - 30 days', 1030.00], [5, 'GB', '5GB - 30 days', 2400.00]],
                'DAILY'  => [[1, 'GB', '1GB - 24 Hours', 490.00]],
                'WEEKLY' => [[1, 'GB', '1GB - 7 days', 400.00], [4, 'GB', '4GB - 7 days', 1480.00]],
                'MONTHLY'=> [[10, 'GB', '10GB - 30 days', 4650.00], [24, 'GB', '24GB - 30 days', 10500.00]],
            ],
            'AIRTEL' => [
                'SME'    => [[0.5, 'GB', '500MB - 30 days', 275.00], [1, 'GB', '1GB - 30 days', 540.00], [2, 'GB', '2GB - 30 days', 1020.00], [4, 'GB', '4GB - 30 days', 1950.00]],
                'DAILY'  => [[1.5, 'GB', '1.5GB - 24 Hours', 650.00]],
                'WEEKLY' => [[1, 'GB', '1GB - 7 days', 398.00], [6, 'GB', '6GB - 7 days', 2100.00]],
                'MONTHLY'=> [[12, 'GB', '12GB - 30 days', 5400.00], [25, 'GB', '25GB - 30 days', 10800.00]],
            ],
            '9MOBILE' => [
                'SME'    => [[0.5, 'GB', '500MB - 30 days', 280.00], [1, 'GB', '1GB - 30 days', 550.00], [3, 'GB', '3GB - 30 days', 1550.00]],
                'DAILY'  => [[1, 'GB', '1GB - 24 Hours', 500.00]],
                'WEEKLY' => [[3, 'GB', '3GB - 7 days', 1200.00]],
                'MONTHLY'=> [[15, 'GB', '15GB - 30 days', 7800.00]],
            ],
        ];

        foreach ($dataCatalog as $network => $categories) {
            foreach ($categories as $category => $plans) {
                foreach ($plans as [$size, $unit, $name, $price]) {
                    $services[] = Service::updateOrCreate(
                        ['category' => 'data', 'network_or_provider' => $network, 'type_or_subcategory' => $category, 'name' => $name],
                        [
                            'plan_code'     => strtoupper($network).'-'.$category.'-'.str_replace([' ', '.'], '', $size.$unit),
                            'face_value'    => $size,
                            'face_value_unit'=> 'GB',
                            'cost_price'    => round($price * 0.965, 2),
                            'selling_price' => $price,
                            'status'        => 'active',
                        ],
                    );
                }
            }
        }

        // AIRTIME — VTU + Share & Sell per network
        foreach (['MTN', 'GLO', 'AIRTEL', '9MOBILE'] as $network) {
            foreach (['VTU', 'SHARE_SELL'] as $type) {
                $services[] = Service::updateOrCreate(
                    ['category' => 'airtime', 'network_or_provider' => $network, 'type_or_subcategory' => $type, 'name' => $network.' Airtime ('.str_replace('_', ' ', $type).')'],
                    [
                        'face_value'     => null,
                        'face_value_unit'=> 'NGN',
                        'cost_price'    => 97.50,
                        'selling_price' => 100.00, // per ₦100 face-value block
                        'status'        => 'active',
                    ],
                );
            }
        }

        // ELECTRICITY — 8 discos × Prepaid/Postpaid
        foreach (['IKEJA_ELECTRIC', 'EKO_ELECTRIC', 'KANO_ELECTRIC', 'PORTHARCOURT_ELECTRIC', 'JOS_ELECTRIC', 'IBADAN_ELECTRIC', 'KADUNA_ELECTRIC', 'ABUJA_ELECTRIC'] as $disco) {
            foreach (['PREPAID', 'POSTPAID'] as $meter) {
                $services[] = Service::updateOrCreate(
                    ['category' => 'electricity', 'network_or_provider' => $disco, 'type_or_subcategory' => $meter, 'name' => $disco.' ('.ucfirst(strtolower($meter)).')'],
                    [
                        'face_value'     => null,
                        'face_value_unit'=> 'NGN',
                        'cost_price'    => 99.20,
                        'selling_price' => 100.00,
                        'status'        => 'active',
                    ],
                );
            }
        }

        // CABLE — DSTV / GOTV / STARTIMES packages
        $cableCatalog = [
            'DSTV'      => [['DSTV-Yanga', 6000], ['DSTV-Padi', 9500], ['DSTV-Confam', 13500], ['DStv Compact', 19000], ['DStv Compact Plus', 30000], ['DStv Premium', 44500]],
            'GOTV'      => [['GOTV-Junior', 1900], ['GOTV-Jolli', 3900], ['GOTV-Max', 5600], ['GOTV-Superv+', 9500]],
            'STARTIMES' => [['Startimes-Nova', 1500], ['Startimes-Smart', 2500], ['Startimes-Basic', 3800], ['Startimes-Classic', 6000]],
        ];

        foreach ($cableCatalog as $provider => $plans) {
            foreach ($plans as [$name, $price]) {
                $services[] = Service::updateOrCreate(
                    ['category' => 'cable', 'network_or_provider' => $provider, 'type_or_subcategory' => 'Monthly', 'name' => $name],
                    [
                        'plan_code'     => $provider.'-'.strtoupper(str_replace([' ', '+'], '-', $name)),
                        'face_value'    => 30,
                        'face_value_unit'=> 'DAY',
                        'cost_price'    => round($price * 0.985, 2),
                        'selling_price' => $price,
                        'status'        => 'active',
                    ],
                );
            }
        }

        // EDUCATION — result-checker pins (spec pricing)
        foreach ([['WAEC', 5150.00], ['NECO', 2120.00], ['NABTEB', 860.00]] as [$exam, $price]) {
            $services[] = Service::updateOrCreate(
                ['category' => 'education', 'network_or_provider' => $exam, 'type_or_subcategory' => 'PIN', 'name' => $exam.' Result Checker'],
                [
                    'plan_code'     => $exam.'-PIN',
                    'face_value'    => 1,
                    'face_value_unit'=> 'PIN',
                    'cost_price'    => round($price * 0.98, 2),
                    'selling_price' => $price,
                    'status'        => 'active',
                ],
            );
        }

        // ── Provider plan-code mappings (VendorRouterService routing) ──
        foreach ($services as $i => $service) {
            $providerId = match ($service->category) {
                'data', 'airtime' => $providerIds['datawave-ng'],
                'cable', 'electricity' => $providerIds['billspark-pro'],
                'education' => $providerIds['edupins-direct'],
                default => $providerIds['datawave-ng'],
            };

            ProviderServiceCode::updateOrCreate(
                ['service_id' => $service->id, 'api_provider_id' => $providerId],
                [
                    'provider_plan_code' => $service->plan_code ?? 'GEN-'.($i + 1),
                    'provider_service_id'=> strtoupper($service->category).'-'.($i + 1000),
                    'is_active' => true,
                ],
            );
        }

        $this->command?->info('SwiftSub seeded: '.count($services).' services, '.User::count().' user(s).');
    }
}
