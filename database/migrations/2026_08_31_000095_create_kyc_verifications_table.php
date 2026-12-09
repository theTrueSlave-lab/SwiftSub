<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * KYC verification AUDIT records. Deliberately stores NO raw BVN/NIN —
     * only provider name, provider reference, identity type and timestamps.
     */
    public function up(): void
    {
        Schema::create('kyc_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('requested_tier');
            $table->string('provider', 40);               // sandbox | prembly | youverify …
            $table->string('provider_reference', 100);
            $table->string('identity_type', 10);          // BVN | NIN
            $table->enum('status', ['verified', 'rejected'])->default('verified');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_verifications');
    }
};
