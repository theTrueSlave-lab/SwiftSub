<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reference')->unique()->index();
            $table->string('external_reference')->nullable()->index();
            $table->string('service_type')->index()->comment('deposit|data|airtime|cable|electricity|education');
            $table->decimal('amount', 12, 2);
            $table->decimal('fee', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total_debited', 12, 2);
            // `processing` = indeterminate vendor outcome (see 2026_09_24_000003)
            $table->enum('status', ['pending', 'processing', 'successful', 'failed', 'refunded'])->default('pending')->index();
            $table->json('recipient_details')->nullable();
            $table->json('vendor_response_payload')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
