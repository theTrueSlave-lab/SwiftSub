<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Backfill: create wallets for any existing user that lacks one
     * (e.g. the seeded admin account pre-dated the auto-wallet hook).
     * Repairs databases already deployed — no re-seed needed.
     */
    public function up(): void
    {
        $missing = DB::table('users')
            ->leftJoin('wallets', 'wallets.user_id', '=', 'users.id')
            ->whereNull('wallets.id')
            ->pluck('users.id');

        foreach ($missing as $userId) {
            DB::table('wallets')->insert([
                'user_id'         => $userId,
                'main_balance'    => 0,
                'earning_balance' => 0,
                'version'         => 0,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }
    }

    public function down(): void
    {
        // No-op: wallet backfill is not reversible.
    }
};
