<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('owner_name')->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('email')->nullable();
            $t->string('city', 80)->nullable();
            $t->string('address')->nullable();
            $t->string('logo')->nullable();
            $t->boolean('auto_approve')->default(false);
            $t->boolean('is_active')->default(true);
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::table('users', fn (Blueprint $t) => $t->foreignId('shop_id')->nullable()->after('role_id')->constrained()->nullOnDelete());
        Schema::table('products', function (Blueprint $t) {
            $t->foreignId('shop_id')->nullable()->after('brand_id')->constrained()->nullOnDelete();
            $t->string('approval_status', 20)->default('approved')->after('is_active');
        });
        Schema::table('order_items', function (Blueprint $t) {
            $t->foreignId('shop_id')->nullable()->after('product_variant_id')->constrained()->nullOnDelete();
            $t->string('shop_status', 20)->default('new')->after('shop_id');
        });

        // The "Shop partner" role is created on first use by Admin\\ShopController.
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $t) {
            $t->dropConstrainedForeignId('shop_id');
            $t->dropColumn('shop_status');
        });
        Schema::table('products', function (Blueprint $t) {
            $t->dropConstrainedForeignId('shop_id');
            $t->dropColumn('approval_status');
        });
        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('shop_id'));
        Schema::dropIfExists('shops');
    }
};
