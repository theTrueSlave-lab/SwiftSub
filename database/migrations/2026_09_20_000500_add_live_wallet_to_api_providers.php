<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_providers', function (Blueprint $table) {
            $table->decimal('wallet_balance', 12, 2)->nullable()->after('is_sandbox')
                ->comment('Live balance extracted from vendor API response after purchase');
            $table->timestamp('wallet_balance_updated_at')->nullable()->after('wallet_balance');
            $table->json('last_api_response')->nullable()->after('wallet_balance_updated_at')
                ->comment('Last raw response that contained balance for debugging');
        });
    }

    public function down(): void
    {
        Schema::table('api_providers', function (Blueprint $table) {
            $table->dropColumn(['wallet_balance', 'wallet_balance_updated_at', 'last_api_response']);
        });
    }
};
