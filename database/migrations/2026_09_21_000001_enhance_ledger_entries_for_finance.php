<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ledger_entries', function (Blueprint $table) {
            // Add new columns — nullable first for safe backfill
            $table->foreignId('user_id')->nullable()->after('wallet_id')->constrained()->cascadeOnDelete();
            $table->string('category', 20)->nullable()->after('type')->comment('funding|purchase|refund|commission|adjustment');
            $table->foreignId('transaction_id')->nullable()->after('reference')->constrained('transactions')->nullOnDelete();
            $table->string('provider', 60)->nullable()->after('transaction_id')->comment('vendor slug or gateway slug');
            $table->json('meta')->nullable()->after('provider');
            $table->string('description')->nullable()->change();

            // Indexes for finance dashboard
            $table->index(['user_id', 'created_at']);
            $table->index(['category']);
            $table->index(['transaction_id']);
            $table->index(['provider']);
        });

        // Backfill user_id from wallets where possible
        try {
            DB::statement("
                UPDATE ledger_entries le
                JOIN wallets w ON w.id = le.wallet_id
                SET le.user_id = w.user_id
                WHERE le.user_id IS NULL
            ");
        } catch (\Throwable $e) {
            // Fallback for SQLite or if join syntax fails — do in chunks via Eloquent
            \App\Models\LedgerEntry::with('wallet')->chunkById(500, function ($entries) {
                foreach ($entries as $entry) {
                    if (!$entry->user_id && $entry->wallet) {
                        $entry->forceFill(['user_id' => $entry->wallet->user_id])->saveQuietly();
                    }
                }
            });
        }

        // Backfill category from description heuristic where null
        \App\Models\LedgerEntry::whereNull('category')->chunkById(500, function ($chunk) {
            foreach ($chunk as $entry) {
                $desc = strtolower($entry->description ?? '');
                $cat = 'adjustment';
                if (str_contains($desc, 'deposit') || str_contains($desc, 'funding') || str_contains($desc, 'transfer')) {
                    $cat = 'funding';
                } elseif (str_contains($desc, 'purchase')) {
                    $cat = 'purchase';
                } elseif (str_contains($desc, 'reversal') || str_contains($desc, 'refund')) {
                    $cat = 'refund';
                } elseif (str_contains($desc, 'admin')) {
                    $cat = 'adjustment';
                }
                $entry->forceFill(['category' => $cat])->saveQuietly();
            }
        });
    }

    public function down(): void
    {
        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['transaction_id']);
            $table->dropIndex(['user_id_created_at']);
            $table->dropIndex(['category']);
            $table->dropIndex(['transaction_id']);
            $table->dropIndex(['provider']);
            $table->dropColumn(['user_id', 'category', 'transaction_id', 'provider', 'meta']);
        });

        // Restore description to not nullable if needed (safe)
        try {
            Schema::table('ledger_entries', function (Blueprint $table) {
                $table->string('description')->nullable(false)->change();
            });
        } catch (\Throwable $e) {
            // ignore if doctrine/dbal not available
        }
    }
};
