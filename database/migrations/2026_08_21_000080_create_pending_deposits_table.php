<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reference')->unique()->index();
            $table->string('gateway_slug')->default('paymentpoint');
            $table->decimal('expected_amount', 12, 2);
            $table->decimal('settled_amount', 12, 2)->nullable();
            $table->enum('status', ['pending', 'completed', 'expired'])->default('pending')->index();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_deposits');
    }
};
