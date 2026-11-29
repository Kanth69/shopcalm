<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Ensure product_review_request automation playbook exists
        $exists = DB::table('marketing_automations')->where('key', 'product_review_request')->exists();
        if (!$exists) {
            DB::table('marketing_automations')->insert([
                'key'                => 'product_review_request',
                'name'               => 'Post-Delivery 48-Hour Product Review',
                'category'           => 'order',
                'trigger_event'      => 'order.status:delivered + 48 hours',
                'is_active'          => true,
                'delay_minutes'      => 2880,
                'reward_type'        => 'none',
                'reward_amount'      => null,
                'reward_expiry_days' => null,
                'min_order_value'    => null,
                'title_template'     => json_encode([
                    'en' => 'Enjoying your {product_name}?',
                    'te' => '{product_name} taste ela undhi?',
                    'hi' => '{product_name} ka taste kaisa laga?',
                    'kn' => '{product_name} taste hegidhe?',
                ]),
                'body_template'      => json_encode([
                    'en' => 'Tell us how fresh it is. Tap to share your quick rating and review.',
                    'te' => 'Freshness mariyu quality ela undo cheppandi. Rating ivvadaniki tap cheyandi.',
                    'hi' => 'Freshness aur quality kaisi lagi batayein. Rating dene ke liye tap karein.',
                    'kn' => 'Freshness mathu quality hegidhe antha thilisi. Rating kodoke tap maadi.',
                ]),
                'supported_tags'     => json_encode(['{customer_name}', '{product_name}', '{order_id}']),
                'total_sent'         => 0,
                'created_at'         => now(),
                'updated_at'         => now(),
            ]);
        }

        // 2. Separate order_delivered to be purely delivery-partner focused (no emojis)
        DB::table('marketing_automations')->where('key', 'order_delivered')->update([
            'name'           => 'Order Delivered & Delivery Partner Feedback',
            'title_template' => json_encode([
                'en' => 'Package Delivered',
                'te' => 'Package Delivered',
                'hi' => 'Package Delivered',
            ]),
            'body_template'  => json_encode([
                'en' => 'Your order #{order_id} has been safely delivered by our delivery partner. Tap to rate your delivery experience.',
                'te' => 'Mee order #{order_id} delivery partner dwara deliver aypoyindhi. Delivery experience ki rating ivvandi.',
                'hi' => 'Aapka order #{order_id} deliver ho chuka hai. Delivery partner ko rate karein.',
            ]),
            'updated_at'     => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('marketing_automations')->where('key', 'product_review_request')->delete();
    }
};
