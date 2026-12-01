<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (!Schema::hasColumn('products', 'seller_sku')) {
                    $table->string('seller_sku', 100)->nullable()->after('sku');
                }
                if (!Schema::hasColumn('products', 'approved_by')) {
                    $table->foreignId('approved_by')
                        ->nullable()
                        ->after('submitted_by')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('products', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable()->after('approved_by');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (Schema::hasColumn('products', 'approved_by')) {
                    $table->dropForeign(['approved_by']);
                    $table->dropColumn('approved_by');
                }
                if (Schema::hasColumn('products', 'approved_at')) {
                    $table->dropColumn('approved_at');
                }
                if (Schema::hasColumn('products', 'seller_sku')) {
                    $table->dropColumn('seller_sku');
                }
            });
        }
    }
};
