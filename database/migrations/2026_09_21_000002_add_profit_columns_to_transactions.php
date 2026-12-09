<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('vendor_cost', 15, 2)->nullable()->after('total_debited')->comment('Actual cost charged by vendor');
            $table->decimal('selling_price', 15, 2)->nullable()->after('vendor_cost')->comment('Price charged to user (amount)');
            $table->decimal('profit', 15, 2)->nullable()->after('selling_price')->comment('selling_price - vendor_cost');
            $table->string('provider_slug', 60)->nullable()->after('profit')->comment('Vendor provider slug that fulfilled');
            $table->decimal('gateway_fee_amount', 15, 2)->nullable()->after('provider_slug')->comment('Fee amount deducted by gateway');

            $table->index(['provider_slug']);
            $table->index(['profit']);
            $table->index(['created_at', 'service_type']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['provider_slug']);
            $table->dropIndex(['profit']);
            $table->dropIndex(['created_at', 'service_type']);
            $table->dropColumn(['vendor_cost', 'selling_price', 'profit', 'provider_slug', 'gateway_fee_amount']);
        });
    }
};
