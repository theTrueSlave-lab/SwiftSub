<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Saved purchase beneficiaries ("quick-select" numbers).
     * Education is excluded — exam pins have no recurring recipient number.
     * Capped at 20 per user per category (Beneficiary::MAX_PER_CATEGORY).
     */
    public function up(): void
    {
        Schema::create('beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('category', ['data', 'airtime', 'cable', 'electricity'])->index();
            $table->string('label', 60);                    // e.g. "Mum"
            $table->string('value', 30);                    // phone / meter / IUC number
            $table->string('network_or_provider', 40)->nullable(); // MTN, IKEJA_ELECTRIC, DSTV …
            $table->timestamps();

            $table->unique(['user_id', 'category', 'value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beneficiaries');
    }
};
