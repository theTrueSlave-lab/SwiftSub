<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Immutable client Idempotency-Key for reseller API purchases.
 *
 * Kept separate from external_reference (which holds vendor/other references
 * and IS overwritten on fulfilment). The composite unique index is the
 * concurrency guard: two simultaneous requests with the same key can never
 * both debit the wallet. NULL keys are allowed (non-idempotent purchases) and
 * remain distinct under both MySQL and SQLite unique semantics.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('idempotency_key', 100)->nullable()->after('external_reference');
            $table->unique(['user_id', 'idempotency_key'], 'transactions_user_idempotency_unique');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique('transactions_user_idempotency_unique');
            $table->dropColumn('idempotency_key');
        });
    }
};
