<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_fulfillments')) {
            DB::statement("ALTER TABLE order_fulfillments MODIFY COLUMN status ENUM('pending','assigned','dispatched','in_transit','out_for_delivery','delivered','failed','returned','cancelled') NOT NULL DEFAULT 'pending'");
            DB::table('order_fulfillments')->where('status', '')->update(['status' => 'cancelled']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('order_fulfillments')) {
            DB::table('order_fulfillments')->where('status', 'cancelled')->update(['status' => 'failed']);
            DB::statement("ALTER TABLE order_fulfillments MODIFY COLUMN status ENUM('pending','assigned','dispatched','in_transit','out_for_delivery','delivered','failed','returned') NOT NULL DEFAULT 'pending'");
        }
    }
};
