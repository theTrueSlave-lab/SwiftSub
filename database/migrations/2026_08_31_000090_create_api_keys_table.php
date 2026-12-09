<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Inbound reseller API keys (custom lightweight token auth — chosen over
     * Sanctum to match the spec's table requirements exactly: hashed key,
     * revocable, last_used_at, per-key rate limiting).
     */
    public function up(): void
    {
        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);                 // e.g. "Kiosk app"
            $table->string('key_hash', 64);              // sha256 of the full key
            $table->string('key_prefix', 16);            // display: ss_live_ab12…
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable()->index();
            $table->timestamps();

            $table->index('key_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_keys');
    }
};
