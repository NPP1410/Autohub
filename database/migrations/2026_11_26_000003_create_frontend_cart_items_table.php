<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('frontend_cart_items', function(Blueprint $table) {
            $table->id();
            $table->foreignId('frontend_user_id')->constrained('frontend_users')->cascadeOnDelete();
            $table->string('sku',100);
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['frontend_user_id','sku']);
        });
    }
    public function down(): void { Schema::dropIfExists('frontend_cart_items'); }
};
