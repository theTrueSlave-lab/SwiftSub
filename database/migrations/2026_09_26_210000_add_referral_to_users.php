<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 20)->nullable()->unique()->after('phone');
            $table->foreignId('referred_by')->nullable()->after('referral_code')->constrained('users')->nullOnDelete();
            $table->timestamp('first_funded_at')->nullable()->after('referred_by');
        });
        
        // Generate referral codes for existing users
        \App\Models\User::whereNull('referral_code')->each(function($user) {
            $code = strtoupper(substr($user->name, 0, 3)) . $user->id . strtoupper(\Illuminate\Support\Str::random(3));
            $code = preg_replace('/[^A-Z0-9]/', '', $code);
            $code = substr($code, 0, 12);
            // Ensure unique
            while (\App\Models\User::where('referral_code', $code)->exists()) {
                $code = strtoupper(\Illuminate\Support\Str::random(8));
            }
            $user->update(['referral_code' => $code]);
        });
    }
    public function down(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['referred_by']);
            $table->dropColumn(['referral_code','referred_by','first_funded_at']);
        });
    }
};
