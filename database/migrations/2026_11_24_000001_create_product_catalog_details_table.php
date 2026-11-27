<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_catalog_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained('products')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('kind', 20); // tire or charger; independent of TR Cloud's legacy category text
            $table->string('tire_size', 100)->nullable();
            $table->json('specifications')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->index(['is_published', 'kind']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('product_catalog_details');
    }
};