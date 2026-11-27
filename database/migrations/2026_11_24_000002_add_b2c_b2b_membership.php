<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::table('frontend_users', function (Blueprint $table) {
            $table->string('account_type', 3)->default('b2c')->index();
            $table->string('username', 80)->nullable()->unique();
            $table->text('shipping_address')->nullable();
        });
        if (Schema::hasColumn('frontend_users','address')) DB::table('frontend_users')->whereNull('shipping_address')->update(['shipping_address'=>DB::raw('address')]);
        Schema::create('frontend_business_profiles', function(Blueprint $table){
            $table->id();$table->foreignId('frontend_user_id')->unique()->constrained('frontend_users')->cascadeOnDelete();
            foreach(['company_name','shop_name','owner_name','contact_name'] as $field)$table->string($field,255)->nullable();
            $table->string('owner_phone',50)->nullable();$table->string('contact_phone',50)->nullable();
            $table->text('company_address')->nullable();$table->timestamps();
        });
        Schema::create('frontend_business_documents',function(Blueprint $table){
            $table->id();$table->foreignId('frontend_user_id')->constrained('frontend_users')->cascadeOnDelete();
            $table->string('kind',20);$table->string('path');$table->string('original_name');$table->string('mime',100);$table->unsignedBigInteger('size');$table->timestamps();
            $table->index(['frontend_user_id','kind']);
        });
        Schema::create('product_wholesale_prices',function(Blueprint $table){
            $table->id();$table->foreignId('product_id')->unique()->constrained('products')->restrictOnDelete();
            $table->decimal('amount',15,2);$table->boolean('is_active')->default(true);$table->unsignedBigInteger('updated_by')->nullable();$table->timestamps();
        });
    }
    public function down():void{
        Schema::dropIfExists('product_wholesale_prices');Schema::dropIfExists('frontend_business_documents');Schema::dropIfExists('frontend_business_profiles');
        Schema::table('frontend_users',function(Blueprint $table){$table->dropUnique(['username']);$table->dropIndex(['account_type']);$table->dropColumn(['account_type','username','shipping_address']);});
    }
};