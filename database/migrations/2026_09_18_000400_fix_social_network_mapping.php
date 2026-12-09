<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fix social bundles network mapping - My-G is GLO only.
 * 
 * Issue: My-G social was showing under Airtel because provider import
 * mislabeled network_or_provider. This migration corrects it.
 * 
 * - My-G, WTF, Glo Social Promo => GLO
 * - Ensures Airtel social stays under AIRTEL, MTN under MTN
 */
return new class extends Migration
{
    public function up(): void
    {
        // My-G is GLO exclusive - fix all My-G to GLO
        DB::table('services')
            ->where('is_social', true)
            ->where(function ($q) {
                $q->where('social_type', 'MY_G')
                  ->orWhere('social_label', 'like', '%My-G%')
                  ->orWhere('social_label', 'like', '%MY-G%')
                  ->orWhere('social_label', 'like', '%My G%')
                  ->orWhere('name', 'like', '%My-G%')
                  ->orWhere('name', 'like', '%My G%')
                  ->orWhere('name', 'like', '%MY-G%');
            })
            ->update(['network_or_provider' => 'GLO']);

        // WTF is GLO exclusive
        DB::table('services')
            ->where('is_social', true)
            ->where(function ($q) {
                $q->where('social_type', 'WTF')
                  ->orWhere('social_label', 'like', '%WTF%')
                  ->orWhere('name', 'like', '%WTF%');
            })
            ->update(['network_or_provider' => 'GLO']);

        // Glo Social Promo patterns
        DB::table('services')
            ->where('is_social', false)
            ->where(function ($q) {
                $q->where('name', 'like', '%My-G%')
                  ->orWhere('name', 'like', '%My G%')
                  ->orWhere('name', 'like', '%MY-G%')
                  ->orWhere('name', 'like', '%WTF%');
            })
            ->update([
                'network_or_provider' => 'GLO',
                'is_social' => true,
                'social_type' => 'MY_G',
                'social_label' => 'My-G Social',
                'social_badge' => 'MY-G',
            ]);

        // Log correction count
        $fixed = DB::table('services')->where('network_or_provider', 'GLO')->where('is_social', true)->count();
        \Illuminate\Support\Facades\Log::info("FixSocialNetworkMapping: {$fixed} GLO social bundles now correctly mapped");
    }

    public function down(): void
    {
        // No rollback - network correction is intentional
    }
};
