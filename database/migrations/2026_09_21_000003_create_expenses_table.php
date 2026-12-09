<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30)->index()->comment('gateway_fee|hosting|sms|other|vendor_funding');
            $table->decimal('amount', 15, 2);
            $table->string('provider', 60)->nullable()->comment('gateway slug or vendor slug');
            $table->string('reference', 100)->nullable()->unique()->comment('gateway reference or external ref');
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->comment('user who triggered fee, if applicable');
            $table->string('note', 500)->nullable();
            $table->json('meta')->nullable();
            $table->date('expense_date')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['category', 'expense_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
