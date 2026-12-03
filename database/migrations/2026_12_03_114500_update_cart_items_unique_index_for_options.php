<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ensure standalone FK indexes exist before dropping the old composite unique index
        $indexes = collect(DB::select('SHOW INDEX FROM cart_items'))->pluck('Key_name')->unique()->all();

        Schema::table('cart_items', function (Blueprint $table) use ($indexes) {
            if (!in_array('cart_items_cart_id_index', $indexes, true)) {
                $table->index('cart_id', 'cart_items_cart_id_index');
            }
            if (!in_array('cart_items_product_id_index', $indexes, true)) {
                $table->index('product_id', 'cart_items_product_id_index');
            }
        });

        Schema::table('cart_items', function (Blueprint $table) use ($indexes) {
            if (in_array('cart_items_cart_id_product_id_unique', $indexes, true)) {
                $table->dropUnique('cart_items_cart_id_product_id_unique');
            }
            if (!in_array('cart_items_cart_product_option_unique', $indexes, true)) {
                $table->unique(['cart_id', 'product_id', 'selected_option'], 'cart_items_cart_product_option_unique');
            }
        });
    }

    public function down(): void
    {
        $indexes = collect(DB::select('SHOW INDEX FROM cart_items'))->pluck('Key_name')->unique()->all();

        Schema::table('cart_items', function (Blueprint $table) use ($indexes) {
            if (in_array('cart_items_cart_product_option_unique', $indexes, true)) {
                $table->dropUnique('cart_items_cart_product_option_unique');
            }
            if (!in_array('cart_items_cart_id_product_id_unique', $indexes, true)) {
                $table->unique(['cart_id', 'product_id'], 'cart_items_cart_id_product_id_unique');
            }
        });
    }
};
