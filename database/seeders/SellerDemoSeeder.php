<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderFulfillment;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\SellerSettlement;
use App\Models\User;
use Illuminate\Database\Seeder;

class SellerDemoSeeder extends Seeder
{
    /**
     * Seed realistic marketplace products, split fulfillments, and settlements
     * for the first seeded seller ('Indiranagar Craft Studio', id=17) cleanly & idempotently.
     */
    public function run(): void
    {
        $seller = SellerProfile::find(17) ?? SellerProfile::where('status', 'approved')->first();
        if (!$seller) {
            $this->command?->warn('No approved SellerProfile found. Skipping SellerDemoSeeder.');
            return;
        }

        $sellerUser = $seller->user;
        $adminReviewer = $seller->assignedAdmin ?? User::where('role_id', User::ROLE_SUPER_ADMIN)->first();
        $category = Category::where('status', 'Active')->first() ?? Category::first();
        $customer = User::where('role_id', User::ROLE_CUSTOMER)->first() ?? User::first();

        if (!$category || !$sellerUser || !$customer) {
            $this->command?->warn('Missing Category, Seller User, or Customer for SellerDemoSeeder.');
            return;
        }

        // Reuse existing valid storage images so thumbnails render cleanly
        $imgMain1 = 'products/dXzYQPvNvbecKS0eLnPUBdbInzZzcsnBxO9CreZ2.jpg';
        $imgMain2 = 'products/R6exg0zbjPhTJT5MYk1Y1tk6yO9mswYguK7f3YWS.jpg';
        $imgMain3 = 'products/1HrYpnDwT3EeOdbhra2GTb8agOtx30qIXmYHUiQz.webp';
        $imgMain4 = 'products/9bCTukMFhLZ4bg1uhtl7Ebu2j7LFh6oGnbVlbUvW.webp';
        $gallerySamples = [
            'products/gallery/M4HAORFavmnDYbGvcRHFwYr74t5nqseJSjOWYAG4.jpg',
            'products/gallery/rJbP4Gs0Wvil8wm6Jem2LQhS1Z4Bz9L80IcwblkM.jpg',
        ];

        $p1 = Product::updateOrCreate(
            ['sku' => 'SC-ICS-1001'],
            [
                'seller_id'               => $seller->id,
                'submitted_by'            => $sellerUser->id,
                'approved_by'             => $adminReviewer?->id,
                'approved_at'             => now()->subDays(3),
                'category_id'             => $category->id,
                'brand_id'                => null,
                'name'                    => 'Handcrafted Channapatna Wooden Decor Set',
                'slug'                    => 'handcrafted-channapatna-wooden-decor-set',
                'seller_sku'              => 'ICS-WOOD-01',
                'short_description'       => 'Natural vegetable-dyed handcrafted wooden tabletop decor from Karnataka artisans.',
                'description'             => 'Authentic Channapatna lacquerware craft finished with organic vegetable dyes and beeswax polish. Safe, eco-friendly, and hand-turned by Indiranagar Craft Studio artisans.',
                'mrp'                     => 1699.00,
                'price'                   => 1299.00,
                'cost_price'              => null,
                'stock'                   => 35,
                'main_image'              => $imgMain1,
                'weight'                  => 0.65,
                'length'                  => 20.00,
                'width'                   => 14.00,
                'height'                  => 8.00,
                'hsn_code'                => '4420',
                'tax_rate'                => 12.00,
                'status'                  => 'Active',
                'is_replaceable'          => true,
                'replacement_window_days' => 7,
                'has_options'             => true,
                'option_type'             => 'color',
                'option_stocks'           => ['Teal' => 15, 'Mustard' => 10, 'Crimson' => 10],
            ]
        );

        if ($p1->galleryImages()->count() === 0) {
            foreach ($gallerySamples as $gPath) {
                $p1->galleryImages()->create(['image' => $gPath]);
            }
        }

        Product::updateOrCreate(
            ['sku' => 'SC-ICS-1002'],
            [
                'seller_id'               => $seller->id,
                'submitted_by'            => $sellerUser->id,
                'category_id'             => $category->id,
                'name'                    => 'Artisan Handloom Cotton Table Runner',
                'slug'                    => 'artisan-handloom-cotton-table-runner',
                'seller_sku'              => 'ICS-TEX-02',
                'short_description'       => '100% pure handwoven cotton dining runner in classic Bengaluru stripes.',
                'description'             => 'Handloom woven 6-seater cotton table runner with tasseled edges. Pre-washed and fade-resistant.',
                'mrp'                     => 1199.00,
                'price'                   => 899.00,
                'cost_price'              => null,
                'stock'                   => 45,
                'main_image'              => $imgMain2,
                'weight'                  => 0.45,
                'length'                  => 28.00,
                'width'                   => 20.00,
                'height'                  => 3.00,
                'hsn_code'                => '6304',
                'tax_rate'                => 5.00,
                'status'                  => 'Pending_Approval',
                'is_replaceable'          => true,
                'replacement_window_days' => 7,
                'has_options'             => true,
                'option_type'             => 'size',
                'option_stocks'           => ['S' => 10, 'M' => 15, 'L' => 12, 'XL' => 8],
            ]
        );

        $p3 = Product::updateOrCreate(
            ['sku' => 'SC-ICS-1003'],
            [
                'seller_id'               => $seller->id,
                'submitted_by'            => $adminReviewer?->id ?? $sellerUser->id,
                'approved_by'             => $adminReviewer?->id,
                'approved_at'             => now()->subDays(2),
                'category_id'             => $category->id,
                'name'                    => 'Antique Brass Temple Urli Bowl',
                'slug'                    => 'antique-brass-temple-urli-bowl',
                'seller_sku'              => 'ICS-BRS-03',
                'short_description'       => 'Hand-cast traditional solid brass urli for floating flowers and festive entrances.',
                'description'             => 'Heavy-gauge solid brass urli handcrafted in heritage South Indian finish. Ideal for living rooms and festive gifting.',
                'mrp'                     => 2499.00,
                'price'                   => 1899.00,
                'cost_price'              => null,
                'stock'                   => 18,
                'main_image'              => $imgMain3,
                'weight'                  => 1.40,
                'length'                  => 26.00,
                'width'                   => 26.00,
                'height'                  => 10.00,
                'hsn_code'                => '8306',
                'tax_rate'                => 12.00,
                'status'                  => 'Active',
                'is_replaceable'          => true,
                'replacement_window_days' => 7,
                'has_options'             => false,
            ]
        );

        Product::updateOrCreate(
            ['sku' => 'SC-ICS-1004'],
            [
                'seller_id'               => $seller->id,
                'submitted_by'            => $sellerUser->id,
                'category_id'             => $category->id,
                'name'                    => 'Terracotta Painted Incense Holder Pair',
                'slug'                    => 'terracotta-painted-incense-holder-pair',
                'seller_sku'              => 'ICS-TER-04',
                'short_description'       => 'Hand-painted clay incense holders crafted for zero-ash cleanup.',
                'description'             => 'Pair of kiln-fired terracotta holders with protective matte coat.',
                'mrp'                     => 599.00,
                'price'                   => 449.00,
                'cost_price'              => null,
                'stock'                   => 22,
                'main_image'              => $imgMain4,
                'weight'                  => 0.35,
                'hsn_code'                => '6913',
                'tax_rate'                => 12.00,
                'status'                  => 'Rejected',
                'rejection_reason'        => 'Please upload 2-3 clear lifestyle gallery angles showing dimensions next to the product.',
                'is_replaceable'          => false,
                'replacement_window_days' => 0,
                'has_options'             => false,
            ]
        );

        // Order 1: Confirmed COD split sub-order awaiting Seller Pack & Label print
        $orderPending = Order::firstOrCreate(
            ['order_number' => 'SC-DEMO-9001'],
            [
                'user_id'          => $customer->id,
                'subtotal_amount'  => 1299.00,
                'shipping_charge'  => 0.00,
                'total_amount'     => 1299.00,
                'status'           => 'confirmed',
                'payment_method'   => 'cod',
                'payment_status'   => 'pending',
                'shipping_name'    => 'Ananya Deshmukh',
                'shipping_email'   => 'ananya.demo@example.com',
                'shipping_phone'   => '9845011223',
                'shipping_address' => 'Flat 302, Greenview Residency, 12th Main, HAL 2nd Stage',
                'shipping_city'    => 'Bengaluru',
                'shipping_state'   => 'Karnataka',
                'shipping_zip'     => '560008',
                'shipping_country' => 'India',
            ]
        );

        $fulPending = OrderFulfillment::firstOrCreate(
            ['order_id' => $orderPending->id, 'seller_id' => $seller->id],
            [
                'sub_order_number'   => 'SC-DEMO-9001-B',
                'type'               => 'local_fleet',
                'status'             => 'pending',
                'seller_status'      => 'pending_pack',
                'subtotal_amount'    => 1299.00,
                'collectible_amount' => 1299.00,
                'delivery_slot'      => '12:00 PM - 04:00 PM',
            ]
        );

        OrderItem::firstOrCreate(
            ['order_id' => $orderPending->id, 'product_id' => $p1->id],
            [
                'fulfillment_id'  => $fulPending->id,
                'product_name'    => $p1->name,
                'original_price'  => 1699.00,
                'offer_discount'  => 400.00,
                'unit_price'      => 1299.00,
                'quantity'        => 1,
                'total_price'     => 1299.00,
                'tax_rate'        => 12.00,
                'tax_amount'      => 139.18,
                'selected_option' => 'Teal',
            ]
        );

        // Order 2: Delivered Prepaid order with SellerSettlement Ready for Payout
        $orderDelivered = Order::firstOrCreate(
            ['order_number' => 'SC-DEMO-9002'],
            [
                'user_id'          => $customer->id,
                'subtotal_amount'  => 1899.00,
                'shipping_charge'  => 0.00,
                'total_amount'     => 1899.00,
                'status'           => 'delivered',
                'payment_method'   => 'online',
                'payment_status'   => 'paid',
                'shipping_name'    => 'Karthik Subramanian',
                'shipping_email'   => 'karthik.demo@example.com',
                'shipping_phone'   => '9880199887',
                'shipping_address' => 'No. 48, 4th Cross, Koramangala 6th Block',
                'shipping_city'    => 'Bengaluru',
                'shipping_state'   => 'Karnataka',
                'shipping_zip'     => '560095',
                'shipping_country' => 'India',
            ]
        );

        $fulDelivered = OrderFulfillment::firstOrCreate(
            ['order_id' => $orderDelivered->id, 'seller_id' => $seller->id],
            [
                'sub_order_number'   => 'SC-DEMO-9002-A',
                'type'               => 'local_fleet',
                'status'             => 'delivered',
                'seller_status'      => 'delivered',
                'subtotal_amount'    => 1899.00,
                'collectible_amount' => 0.00,
                'packed_at'          => now()->subDays(9),
                'picked_up_at'       => now()->subDays(9)->addHour(),
                'delivered_at'       => now()->subDays(8),
            ]
        );

        $itemDelivered = OrderItem::firstOrCreate(
            ['order_id' => $orderDelivered->id, 'product_id' => $p3->id],
            [
                'fulfillment_id' => $fulDelivered->id,
                'product_name'   => $p3->name,
                'original_price' => 2499.00,
                'offer_discount' => 600.00,
                'unit_price'     => 1899.00,
                'quantity'       => 1,
                'total_price'    => 1899.00,
                'tax_rate'       => 12.00,
                'tax_amount'     => 203.46,
            ]
        );

        $commPct = $seller->getEffectiveCommissionPercentage();
        $commAmt = round((1899.00 * $commPct) / 100, 2);
        SellerSettlement::firstOrCreate(
            ['order_id' => $orderDelivered->id, 'order_item_id' => $itemDelivered->id],
            [
                'seller_id'             => $seller->id,
                'gross_amount'          => 1899.00,
                'commission_percentage' => $commPct,
                'commission_amount'     => $commAmt,
                'gateway_fee'           => 0.00,
                'shipping_fee'          => 0.00,
                'net_payable'           => round(1899.00 - $commAmt, 2),
                'status'                => 'ready_for_payout',
            ]
        );

        $this->command?->info("SellerDemoSeeder completed for {$seller->shop_name} (ID={$seller->id}).");
    }
}
