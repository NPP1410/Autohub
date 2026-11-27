<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('frontend_users', function (Blueprint $table) {
            $table->text('shipping_address_line')->nullable();
            $table->string('shipping_province_code',2)->nullable();
            $table->string('shipping_district_code',4)->nullable();
            $table->string('shipping_subdistrict_code',6)->nullable();
            $table->string('shipping_postal_code',5)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('frontend_users', fn (Blueprint $table) => $table->dropColumn([
            'shipping_address_line','shipping_province_code','shipping_district_code','shipping_subdistrict_code','shipping_postal_code',
        ]));
    }
};
