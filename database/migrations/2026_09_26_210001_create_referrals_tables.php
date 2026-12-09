<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referred_id')->constrained('users')->cascadeOnDelete();
            $table->string('referral_code', 20);
            $table->boolean('signup_bonus_credited')->default(false);
            $table->timestamp('signup_bonus_credited_at')->nullable();
            $table->boolean('monthly_bonus_credited')->default(false);
            $table->timestamp('monthly_bonus_credited_at')->nullable();
            $table->decimal('total_funded_first_30_days', 15, 2)->default(0);
            $table->decimal('monthly_bonus_amount', 15, 2)->default(0);
            $table->timestamp('eligible_for_monthly_at')->nullable(); // created_at + 30 days
            $table->timestamps();
            
            $table->unique(['referrer_id', 'referred_id']);
            $table->index('eligible_for_monthly_at');
        });

        Schema::create('referral_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->comment('referrer')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referred_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referral_id')->nullable()->constrained('referrals')->nullOnDelete();
            $table->string('type', 20); // signup_bonus, monthly_volume
            $table->decimal('amount', 15, 2);
            $table->string('description')->nullable();
            $table->string('reference')->unique();
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('referral_earnings');
        Schema::dropIfExists('referrals');
    }
};
