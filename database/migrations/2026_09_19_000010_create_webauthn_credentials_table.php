<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Drop if partially created from failed previous attempt
        Schema::dropIfExists('webauthn_credentials');

        Schema::create('webauthn_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('credential_id', 255)->unique(); // 255 max for utf8mb4 unique index (was 1024 -> 3072 bytes error)
            $table->text('public_key'); // PEM format
            $table->string('aaguid', 100)->nullable();
            $table->unsignedInteger('counter')->default(0);
            $table->string('device_name')->nullable();
            $table->string('device_type')->default('platform');
            $table->timestamps();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webauthn_credentials');
    }
};
