<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->text('bvn')->nullable()->after('phone');
            $table->text('nin')->nullable()->after('bvn');
            $table->timestamp('bvn_verified_at')->nullable()->after('nin');
            $table->timestamp('nin_verified_at')->nullable()->after('bvn_verified_at');
        });
    }
    public function down(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['bvn','nin','bvn_verified_at','nin_verified_at']);
        });
    }
};
