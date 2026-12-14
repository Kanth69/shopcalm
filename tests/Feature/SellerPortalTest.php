<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderFulfillment;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function createSeller(string $email, string $profileStatus = 'approved'): array
    {
        $user = User::factory()->create([
            'role_id' => User::ROLE_SELLER,
            'status' => 'Active',
            'email' => $email,
        ]);

        $profile = SellerProfile::create([
            'user_id' => $user->id,
            'legal_business_name' => 'Legal ' . $user->id,
            'shop_name' => 'Shop ' . $user->id,
            'slug' => 'shop-' . $user->id,
            'status' => $profileStatus,
        ]);

        return [$user, $profile];
    }

    public function test_unauthenticated_seller_redirects_to_login(): void
    {
        $this->get('https://seller.localhost/seller/dashboard')->assertRedirect();
    }

    public function test_approved_seller_can_access_portal_pages(): void
    {
        [$seller] = $this->createSeller('seller1@shopcalm.com', 'approved');

        $this->actingAs($seller, 'seller')->get('https://seller.localhost/seller/dashboard')->assertStatus(200);
        $this->actingAs($seller, 'seller')->get('https://seller.localhost/seller/products')->assertStatus(200);
        $this->actingAs($seller, 'seller')->get('https://seller.localhost/seller/orders')->assertStatus(200);
        $this->actingAs($seller, 'seller')->get('https://seller.localhost/seller/settlements')->assertStatus(200);
        $this->actingAs($seller, 'seller')->get('https://seller.localhost/seller/reports')->assertStatus(200);
    }

    public function test_pending_seller_is_redirected_to_status_page(): void
    {
        [$pendingSeller] = $this->createSeller('pending@shopcalm.com', 'pending_approval');

        $this->actingAs($pendingSeller, 'seller')
            ->get('https://seller.localhost/seller/dashboard')
            ->assertRedirect(route('seller.status'));
    }

    public function test_seller_cannot_edit_another_sellers_product(): void
    {
        [$sellerA, $profileA] = $this->createSeller('sellera@shopcalm.com');
        [$sellerB, $profileB] = $this->createSeller('sellerb@shopcalm.com');

        $category = Category::create(['name' => 'Electronics', 'slug' => 'elec-' . uniqid(), 'status' => 'Active']);
        $brand = Brand::create(['name' => 'BrandB', 'slug' => 'brandb-' . uniqid(), 'category_id' => $category->id, 'status' => true]);

        $productB = Product::create([
            'name' => 'Seller B Product',
            'slug' => 'seller-b-prod-' . uniqid(),
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'seller_id' => $profileB->id,
            'sku' => 'SKU-B-' . uniqid(),
            'price' => 999,
            'stock' => 10,
            'status' => 'Active',
            'is_approved' => true,
        ]);

        $this->actingAs($sellerA, 'seller')
            ->get("https://seller.localhost/seller/products/{$productB->id}/edit")
            ->assertStatus(403);
    }

    public function test_seller_cannot_access_another_sellers_order_fulfillment(): void
    {
        [$sellerA] = $this->createSeller('sellera_ord@shopcalm.com');
        [$sellerB, $profileB] = $this->createSeller('sellerb_ord@shopcalm.com');

        $customer = User::factory()->create(['status' => 'Active']);
        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'SC-SEL-' . uniqid(),
            'subtotal_amount' => 500,
            'total_amount' => 500,
            'status' => 'confirmed',
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'shipping_name' => 'Customer',
            'shipping_phone' => '9876543210',
            'shipping_address' => '123 Main',
            'shipping_city' => 'Hyderabad',
            'shipping_state' => 'Telangana',
            'shipping_zip' => '500001',
            'shipping_country' => 'India',
        ]);

        $fulfillmentB = OrderFulfillment::create([
            'order_id' => $order->id,
            'seller_id' => $profileB->id,
            'sub_order_number' => 'SUB-' . uniqid(),
            'status' => 'pending',
        ]);

        $this->actingAs($sellerA, 'seller')
            ->get("https://seller.localhost/seller/orders/{$fulfillmentB->id}")
            ->assertStatus(403);
    }

    public function test_seller_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('https://seller.localhost/seller/login', [
                'login' => 'nonexistent@shopcalm.com',
                'password' => 'wrongpass',
            ])->assertStatus(302);
        }

        $this->post('https://seller.localhost/seller/login', [
            'login' => 'nonexistent@shopcalm.com',
            'password' => 'wrongpass',
        ])->assertStatus(429);
    }
}
