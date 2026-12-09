<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-mapping VENDOR cost — the number price-comparison routing (and the
     * admin Data Routing view) compares across providers. Services.cost_price
     * stays the cost of the CURRENTLY-ACTIVE mapping; this column keeps each
     * provider's own price visible even when its mapping is inactive.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('provider_service_codes', 'vendor_cost')) {
            Schema::table('provider_service_codes', function (Blueprint $table) {
                $table->decimal('vendor_cost', 12, 2)->nullable()->after('provider_service_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('provider_service_codes', function (Blueprint $table) {
            $table->dropColumn('vendor_cost');
        });
    }
};
