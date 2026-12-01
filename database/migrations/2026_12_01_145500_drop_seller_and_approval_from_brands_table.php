<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            if (Schema::hasColumn('brands', 'seller_id')) {
                $table->dropConstrainedForeignId('seller_id');
            }
            if (Schema::hasColumn('brands', 'rejection_reason')) {
                $table->dropColumn('rejection_reason');
            }
            if (Schema::hasColumn('brands', 'approval_status')) {
                $table->dropColumn('approval_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            if (!Schema::hasColumn('brands', 'seller_id')) {
                $table->foreignId('seller_id')
                    ->nullable()
                    ->after('category_id')
                    ->constrained('seller_profiles')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('brands', 'approval_status')) {
                $table->string('approval_status', 30)
                    ->default('approved')
                    ->after('status');
            }
            if (!Schema::hasColumn('brands', 'rejection_reason')) {
                $table->text('rejection_reason')
                    ->nullable()
                    ->after('approval_status');
            }
        });
    }
};
