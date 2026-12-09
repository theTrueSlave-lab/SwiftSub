<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_funding_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_provider_id')->constrained('api_providers')->cascadeOnDelete();
            $table->string('account_number', 20);
            $table->string('bank_code', 10);
            $table->string('account_name', 120)->nullable();
            $table->string('bank_name', 80)->nullable();
            $table->decimal('auto_fund_amount', 12, 2)->default(10000)->comment('Amount to fund when insufficient');
            $table->decimal('min_balance_threshold', 12, 2)->default(2000)->comment('Fund when vendor balance below this');
            $table->boolean('is_active')->default(true);
            $table->boolean('auto_fund_enabled')->default(true)->comment('Enable auto funding on insufficient');
            $table->timestamp('last_funded_at')->nullable();
            $table->decimal('last_funded_amount', 12, 2)->nullable();
            $table->string('last_transfer_reference')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['api_provider_id', 'account_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_funding_accounts');
    }
};
