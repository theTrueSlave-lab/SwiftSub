<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->enum('category', ['data', 'airtime', 'cable', 'electricity', 'education'])->index();
            // e.g. MTN, GLO, AIRTEL, 9MOBILE, DSTV, GOTV, STARTIMES, IKEJA_ELECTRIC …
            $table->string('network_or_provider')->index();
            // e.g. SME | Gifting | Daily | Weekly | Monthly | VTU | Share_Sell | Prepaid | Postpaid | WAEC …
            $table->string('type_or_subcategory')->nullable()->index();
            $table->string('name');
            $table->string('plan_code')->nullable();
            $table->decimal('face_value', 12, 2)->nullable()->comment('e.g. 1.5 = 1.5GB / 1000 = ₦1000 airtime face value');
            $table->string('face_value_unit', 12)->default('NGN')->comment('GB | MB | NGN | DAY | PIN');
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->decimal('selling_price', 12, 2);
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();

            $table->unique(['category', 'network_or_provider', 'type_or_subcategory', 'name'], 'services_unique_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
