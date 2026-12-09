<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->boolean('is_social')->default(false)->index()->after('status');
            $table->string('social_type')->nullable()->after('is_social')->comment('TIKTOK, INSTAGRAM, YOUTUBE, WHATSAPP, ALL_SOCIAL, MY-G, etc');
            $table->string('social_label')->nullable()->after('social_type')->comment('Human label like TikTok Only, YouTube/IG/TikTok');
            $table->string('social_badge')->nullable()->after('social_label')->comment('Badge text like TIKTOK ONLY');
            $table->text('social_description')->nullable()->after('social_badge')->comment('Works only on...');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['is_social', 'social_type', 'social_label', 'social_badge', 'social_description']);
        });
    }
};
