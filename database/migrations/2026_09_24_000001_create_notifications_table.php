<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('body', 1000);
            $table->string('type', 20)->default('info')->index()->comment('info|success|warning|urgent');
            $table->string('audience', 20)->default('all')->index()->comment('all|tier_1|tier_2|tier_3|specific_user');
            $table->foreignId('target_user_id')->nullable()->constrained('users')->cascadeOnDelete()
                ->comment('only when audience = specific_user');
            $table->boolean('is_active')->default(true)->index();
            $table->dateTime('starts_at')->index();
            $table->dateTime('expires_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['audience', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
