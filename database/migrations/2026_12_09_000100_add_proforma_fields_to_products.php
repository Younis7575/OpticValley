<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            // eyewear | contact_lens | accessory — decides which proforma fields the product has
            $t->string('product_type', 20)->default('eyewear')->after('sku')->index();
            $t->string('model_number', 80)->nullable()->after('product_type');
            $t->json('details')->nullable()->after('specifications');
        });

        // Existing products: set the type from their category.
        $typeFor = ['contact-lenses' => 'contact_lens', 'accessories' => 'accessory'];
        foreach ($typeFor as $slug => $type) {
            $root = DB::table('categories')->where('slug', $slug)->value('id');
            if (! $root) {
                continue;
            }
            $ids = [$root];
            for ($level = DB::table('categories')->where('parent_id', $root)->pluck('id')->all(); $level; $level = DB::table('categories')->whereIn('parent_id', $level)->pluck('id')->all()) {
                $ids = array_merge($ids, $level);
            }
            DB::table('products')->whereIn('category_id', $ids)->update(['product_type' => $type]);
        }
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['product_type', 'model_number', 'details']));
    }
};
