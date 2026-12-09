<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add is_sandbox to existing api_keys table
        Schema::table('api_keys', function (Blueprint $table) {
            if (!Schema::hasColumn('api_keys', 'is_sandbox')) {
                $table->boolean('is_sandbox')->default(false)->after('key_prefix')->index();
            }
        });

        // Webhook endpoints (reseller registered URLs)
        Schema::create('webhook_endpoints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('url', 500);
            $table->string('secret', 120); // for HMAC signing
            $table->boolean('is_active')->default(true)->index();
            $table->integer('consecutive_failures')->default(0);
            $table->timestamp('last_failure_at')->nullable();
            $table->timestamp('last_success_at')->nullable();
            $table->json('events')->nullable(); // e.g. ["transaction.successful", "transaction.failed"] or null = all
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });

        // Webhook delivery logs
        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('webhook_endpoint_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 100); // transaction.successful, transaction.failed, etc.
            $table->json('payload');
            $table->integer('response_status')->nullable();
            $table->text('response_body')->nullable();
            $table->integer('attempts')->default(0);
            $table->string('status', 20)->default('pending')->index(); // pending, delivered, failed, retrying
            $table->timestamps();

            $table->index(['webhook_endpoint_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('webhook_endpoints');
        Schema::table('api_keys', function (Blueprint $table) {
            if (Schema::hasColumn('api_keys', 'is_sandbox')) {
                $table->dropColumn('is_sandbox');
            }
        });
    }
};
