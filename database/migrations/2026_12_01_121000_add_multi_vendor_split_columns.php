<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add non-unique index on order_id first so MySQL FK constraint remains satisfied when dropping unique index
        Schema::table('order_fulfillments', function (Blueprint $table) {
            $table->index('order_id', 'order_fulfillments_order_id_idx');
        });

        try {
            Schema::table('order_fulfillments', function (Blueprint $table) {
                $table->dropUnique(['order_id']);
            });
        } catch (\Throwable $e) {
            // Unique index might already be dropped
        }

        // 2. Expand order_fulfillments for multi-vendor sub-shipments
        Schema::table('order_fulfillments', function (Blueprint $table) {
            if (!Schema::hasColumn('order_fulfillments', 'seller_id')) {
                $table->foreignId('seller_id')->nullable()->after('order_id')->constrained('seller_profiles')->nullOnDelete();
            }
            if (!Schema::hasColumn('order_fulfillments', 'sub_order_number')) {
                $table->string('sub_order_number', 60)->nullable()->unique()->after('seller_id');
            }
            if (!Schema::hasColumn('order_fulfillments', 'seller_status')) {
                $table->string('seller_status', 30)->default('pending_pack')->index()->after('status');
            }
            if (!Schema::hasColumn('order_fulfillments', 'subtotal_amount')) {
                $table->decimal('subtotal_amount', 10, 2)->default(0.00)->after('seller_status');
            }
            if (!Schema::hasColumn('order_fulfillments', 'collectible_amount')) {
                $table->decimal('collectible_amount', 10, 2)->default(0.00)->after('subtotal_amount');
            }
            if (!Schema::hasColumn('order_fulfillments', 'packed_at')) {
                $table->timestamp('packed_at')->nullable()->after('assigned_at');
            }
            if (!Schema::hasColumn('order_fulfillments', 'picked_up_at')) {
                $table->timestamp('picked_up_at')->nullable()->after('packed_at');
            }
        });

        // 3. Link order_items directly to their sub-shipment (fulfillment)
        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'fulfillment_id')) {
                $table->foreignId('fulfillment_id')->nullable()->after('order_id')->constrained('order_fulfillments')->nullOnDelete();
            }
        });

        // 4. Backfill existing fulfillments & order_items safely
        $existingFulfillments = DB::table('order_fulfillments')->get();
        foreach ($existingFulfillments as $fulf) {
            $order = DB::table('orders')->where('id', $fulf->order_id)->first();
            if ($order) {
                $subNumber = $order->order_number . '-A';
                $isCollectible = in_array(strtolower((string) $order->payment_method), ['cod', 'cash', 'doorstep_upi'])
                    && strtolower((string) $order->payment_status) !== 'paid';

                DB::table('order_fulfillments')
                    ->where('id', $fulf->id)
                    ->update([
                        'sub_order_number'   => $fulf->sub_order_number ?: $subNumber,
                        'seller_status'      => in_array($fulf->status, ['dispatched', 'in_transit', 'out_for_delivery', 'delivered']) ? 'picked_up' : 'pending_pack',
                        'subtotal_amount'    => $order->subtotal_amount ?? $order->total_amount,
                        'collectible_amount' => $isCollectible ? $order->total_amount : 0.00,
                    ]);

                DB::table('order_items')
                    ->where('order_id', $order->id)
                    ->whereNull('fulfillment_id')
                    ->update(['fulfillment_id' => $fulf->id]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'fulfillment_id')) {
                $table->dropForeign(['fulfillment_id']);
                $table->dropColumn('fulfillment_id');
            }
        });

        Schema::table('order_fulfillments', function (Blueprint $table) {
            if (Schema::hasColumn('order_fulfillments', 'seller_id')) {
                $table->dropForeign(['seller_id']);
            }
            $cols = array_filter([
                Schema::hasColumn('order_fulfillments', 'seller_id') ? 'seller_id' : null,
                Schema::hasColumn('order_fulfillments', 'sub_order_number') ? 'sub_order_number' : null,
                Schema::hasColumn('order_fulfillments', 'seller_status') ? 'seller_status' : null,
                Schema::hasColumn('order_fulfillments', 'subtotal_amount') ? 'subtotal_amount' : null,
                Schema::hasColumn('order_fulfillments', 'collectible_amount') ? 'collectible_amount' : null,
                Schema::hasColumn('order_fulfillments', 'packed_at') ? 'packed_at' : null,
                Schema::hasColumn('order_fulfillments', 'picked_up_at') ? 'picked_up_at' : null,
            ]);
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
