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
        // 1. Insert Seller role into roles table
        DB::table('roles')->updateOrInsert(
            ['id' => 9],
            ['name' => 'Seller', 'created_at' => now(), 'updated_at' => now()]
        );

        // 2. Create seller_profiles master table
        Schema::create('seller_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->onDelete('cascade');
            $table->string('legal_business_name');
            $table->string('shop_name')->index();
            $table->string('slug')->unique();
            $table->string('business_type', 50)->default('proprietorship'); // proprietorship, partnership, pvt_ltd, individual
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            
            $table->string('logo')->nullable();
            $table->string('banner')->nullable();
            $table->text('about_shop')->nullable();

            // Tax & Compliance
            $table->string('gstin', 20)->nullable()->index();
            $table->string('pan_number', 15)->nullable()->index();
            $table->string('gst_certificate_file')->nullable();
            $table->string('pan_card_file')->nullable();
            $table->boolean('is_gst_verified')->default(false);

            // Bank & Payouts
            $table->string('bank_account_holder_name')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_ifsc_code', 20)->nullable();
            $table->string('bank_cheque_file')->nullable();
            $table->boolean('is_bank_verified')->default(false);

            // Pickup & Warehouse Address
            $table->string('pickup_contact_person')->nullable();
            $table->string('pickup_mobile', 20)->nullable();
            $table->string('pickup_address_line1')->nullable();
            $table->string('pickup_address_line2')->nullable();
            $table->string('pickup_city', 100)->nullable();
            $table->string('pickup_state', 100)->nullable();
            $table->string('pickup_pincode', 10)->nullable()->index();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();

            // Commercials
            $table->decimal('custom_commission_percentage', 5, 2)->nullable();
            $table->unsignedInteger('payout_cycle_days')->default(7);

            // Verification & Audit
            $table->string('status', 30)->default('pending_approval')->index(); // pending_approval, approved, rejected, suspended
            $table->text('rejection_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('suspended_reason')->nullable();

            // Performance Metrics
            $table->decimal('rating', 3, 2)->default(5.00);
            $table->unsignedInteger('total_orders_fulfilled')->default(0);

            $table->timestamps();
            $table->softDeletes();
        });

        // 3. Create seller_settlements table
        Schema::create('seller_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('seller_profiles')->onDelete('cascade');
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            
            $table->decimal('gross_amount', 10, 2);
            $table->decimal('commission_percentage', 5, 2);
            $table->decimal('commission_amount', 10, 2);
            $table->decimal('gateway_fee', 10, 2)->default(0.00);
            $table->decimal('shipping_fee', 10, 2)->default(0.00);
            $table->decimal('net_payable', 10, 2);

            $table->string('status', 30)->default('pending_return_window')->index(); // pending_return_window, ready_for_payout, paid, failed, on_hold
            $table->string('payout_reference_id')->nullable();
            $table->text('payout_notes')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();

            $table->timestamps();
        });

        // 4. Add seller_id to products table
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'seller_id')) {
                $table->foreignId('seller_id')->nullable()->after('brand_id')->constrained('seller_profiles')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'seller_id')) {
                $table->dropForeign(['seller_id']);
                $table->dropColumn('seller_id');
            }
        });

        Schema::dropIfExists('seller_settlements');
        Schema::dropIfExists('seller_profiles');
    }
};
