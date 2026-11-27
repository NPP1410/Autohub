<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('product_catalog_details', function (Blueprint $table) {
            // Existing TR Cloud products keep their current retail prices, including confirmed zero prices.
            $table->boolean('retail_price_available')->default(true);
            $table->text('source_description')->nullable();
            $table->json('source_references')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('product_catalog_details', fn (Blueprint $table) => $table->dropColumn([
            'retail_price_available','source_description','source_references',
        ]));
    }
};
