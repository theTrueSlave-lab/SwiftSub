<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tier-upgrade KYC queue: users submit BVN/NIN → request lands PENDING
     * (tier NOT changed) → an admin approves (tier granted + audit row +
     * DVA re-provision) or rejects with a reason. Raw BVN/NIN values are
     * never stored — same privacy invariant as kyc_verifications.
     */
    public function up(): void
    {
        Schema::create('kyc_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('requested_tier');           // 2|3
            $table->string('identity_type', 10);                     // BVN | NIN
            $table->string('provider', 40)->default('sandbox');
            $table->string('provider_reference', 100)->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->string('rejection_reason', 190)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_requests');
    }
};
