<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('frontend_favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('frontend_user_id')->constrained('frontend_users')->cascadeOnDelete();
            // SKU survives catalogue refreshes; visibility and prices always come from the catalogue.
            $table->string('sku', 100);
            $table->timestamps();
            $table->unique(['frontend_user_id', 'sku']);
        });
    }
    public function down(): void { Schema::dropIfExists('frontend_favorites'); }
};
