<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Finance reporting starts cleanly at deployment. Existing transactions
        // remain available to customers but are archived out of live finance.
        DB::table('settings')->updateOrInsert(
            ['key' => 'finance_cutover_at'],
            ['value' => json_encode(now()->toIso8601String()), 'created_at' => now(), 'updated_at' => now()],
        );
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'finance_cutover_at')->delete();
    }
};
