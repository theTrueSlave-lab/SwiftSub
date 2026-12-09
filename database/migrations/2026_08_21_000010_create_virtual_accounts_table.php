<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('virtual_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider')->default('paymentpoint')->index();
            $table->string('account_number')->index();
            $table->string('account_name');
            $table->string('bank_name');
            $table->string('bank_code')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();

            // A user holds exactly one ACTIVE dedicated account per provider.
            $table->unique(['provider', 'account_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('virtual_accounts');
    }
};
