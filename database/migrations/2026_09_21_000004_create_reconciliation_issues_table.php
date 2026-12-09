<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reconciliation_issues', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30)->index()->comment('paid_not_credited|debited_vendor_failed|negative_balance|large_refund|profit_mismatch');
            $table->string('reference', 100)->nullable()->index();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 15, 2)->nullable();
            $table->string('provider', 60)->nullable();
            $table->text('description');
            $table->json('meta')->nullable();
            $table->enum('status', ['open', 'resolved', 'ignored'])->default('open')->index();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_issues');
    }
};
