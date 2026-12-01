<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('seller_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('seller_profiles', 'has_gst')) {
                $table->boolean('has_gst')->default(false)->after('about_shop');
            }
            if (!Schema::hasColumn('seller_profiles', 'kyc_submitted_at')) {
                $table->timestamp('kyc_submitted_at')->nullable()->after('is_bank_verified');
            }
            if (!Schema::hasColumn('seller_profiles', 'setup_token')) {
                $table->string('setup_token', 100)->nullable()->unique()->after('kyc_submitted_at');
            }
            if (!Schema::hasColumn('seller_profiles', 'setup_token_expires_at')) {
                $table->timestamp('setup_token_expires_at')->nullable()->after('setup_token');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seller_profiles', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('seller_profiles', 'has_gst') ? 'has_gst' : null,
                Schema::hasColumn('seller_profiles', 'kyc_submitted_at') ? 'kyc_submitted_at' : null,
                Schema::hasColumn('seller_profiles', 'setup_token') ? 'setup_token' : null,
                Schema::hasColumn('seller_profiles', 'setup_token_expires_at') ? 'setup_token_expires_at' : null,
            ]);
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
