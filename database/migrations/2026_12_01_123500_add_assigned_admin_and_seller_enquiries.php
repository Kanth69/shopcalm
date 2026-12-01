<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seller_profiles') && !Schema::hasColumn('seller_profiles', 'assigned_admin_id')) {
            Schema::table('seller_profiles', function (Blueprint $table) {
                $table->foreignId('assigned_admin_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('users')
                    ->nullOnDelete();
                $table->index('assigned_admin_id');
            });
        }

        if (!Schema::hasTable('seller_enquiries')) {
            Schema::create('seller_enquiries', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('mobile_number', 20);
                $table->string('email', 190);
                $table->string('shop_name', 200);
                $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
                $table->string('city', 100)->default('Bengaluru');
                $table->string('pincode', 12);
                $table->text('notes')->nullable();
                $table->enum('status', ['new', 'converted', 'closed'])->default('new');
                $table->foreignId('converted_seller_id')->nullable()->constrained('seller_profiles')->nullOnDelete();
                $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['status', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_enquiries');

        if (Schema::hasTable('seller_profiles') && Schema::hasColumn('seller_profiles', 'assigned_admin_id')) {
            Schema::table('seller_profiles', function (Blueprint $table) {
                $table->dropForeign(['assigned_admin_id']);
                $table->dropIndex(['assigned_admin_id']);
                $table->dropColumn('assigned_admin_id');
            });
        }
    }
};
