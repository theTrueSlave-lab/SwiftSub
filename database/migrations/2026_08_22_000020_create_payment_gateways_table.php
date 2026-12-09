<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Admin-managed payment gateways (PaymentPoint first-class, extensible).
     * Credentials are encrypted at rest and resolved at runtime by
     * PaymentPointService — when a gateway row carries live keys and is not
     * in sandbox mode, real API calls are made.
     */
    public function up(): void
    {
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();               // paymentpoint | …
            $table->string('base_url');
            $table->text('api_key')->nullable()->comment('encrypted');
            $table->text('secret_key')->nullable()->comment('encrypted');
            $table->text('webhook_secret')->nullable()->comment('encrypted — HMAC for inbound webhooks');
            $table->string('business_id')->nullable();
            $table->string('bank_codes', 190)->nullable();  // comma separated preferred DVA banks
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_sandbox')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
    }
};
