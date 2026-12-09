<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_service_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('api_provider_id')->constrained()->cascadeOnDelete();
            $table->string('provider_plan_code');
            $table->string('provider_service_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['service_id', 'api_provider_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_service_codes');
    }
};
