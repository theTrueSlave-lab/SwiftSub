<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Provider integration typing + per-provider vendor config.
     *
     * `driver` identifies HOW VendorRouterService talks to the upstream:
     *   - 'generic' : the original /purchase contract (Authorization: Bearer,
     *                 X-Secret-Key) — unchanged behaviour for all providers.
     *   - 'alrahuz' : Alrahuz Data integration (alrahuzdata.com.ng) —
     *                 Authorization: Token {api_key}, POST /data/, /topup/.
     *
     * `meta` stores driver-specific settings. For alrahuz:
     *   { "network_ids": { "MTN": "1", "GLO": "2", "AIRTEL": "3", "9MOBILE": "4" } }
     *   (numeric network ids are per-network, shared across all plans — the
     *   per-plan numeric plan_id lives on provider_service_codes.provider_plan_code.)
     */
    public function up(): void
    {
        Schema::table('api_providers', function (Blueprint $table) {
            $table->string('driver', 40)->default('generic')->after('slug')->index();
            $table->json('meta')->nullable()->after('is_sandbox');
        });
    }

    public function down(): void
    {
        Schema::table('api_providers', function (Blueprint $table) {
            $table->dropColumn(['driver', 'meta']);
        });
    }
};
