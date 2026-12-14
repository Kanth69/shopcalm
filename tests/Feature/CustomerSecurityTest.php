<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_view_another_customers_order_success_page(): void
    {
        $owner = User::factory()->create(['status' => 'Active']);
        $other = User::factory()->create(['status' => 'Active']);

        $order = Order::create([
            'user_id' => $owner->id,
            'order_number' => 'SC-SEC-1001',
            'subtotal_amount' => 500,
            'total_amount' => 500,
            'status' => 'confirmed',
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'shipping_name' => 'Owner User',
            'shipping_phone' => '9876543210',
            'shipping_address' => 'Secret Address 123',
            'shipping_city' => 'Hyderabad',
            'shipping_state' => 'Telangana',
            'shipping_zip' => '500001',
            'shipping_country' => 'India',
        ]);

        // Another customer must get 403
        $this->actingAs($other, 'customer')
            ->get(route('checkout.success', $order))
            ->assertStatus(403);

        // Actual owner can view it
        $this->actingAs($owner, 'customer')
            ->get(route('checkout.success', $order))
            ->assertStatus(200);
    }

    public function test_sanctum_mobile_buyer_can_submit_product_review(): void
    {
        $buyer = User::factory()->create(['status' => 'Active']);
        $category = Category::create(['name' => 'Audio', 'slug' => 'audio-' . uniqid(), 'status' => 'Active']);
        $brand = Brand::create(['name' => 'SoundMax', 'slug' => 'soundmax-' . uniqid(), 'category_id' => $category->id, 'status' => true]);
        $product = Product::create([
            'name' => 'Test Speaker',
            'slug' => 'test-speaker-' . uniqid(),
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'sku' => 'SPK-' . uniqid(),
            'price' => 1200,
            'stock' => 10,
            'status' => 'Active',
            'is_approved' => true,
        ]);

        $order = Order::create([
            'user_id' => $buyer->id,
            'order_number' => 'SC-REV-1002',
            'subtotal_amount' => 1200,
            'total_amount' => 1200,
            'status' => 'delivered',
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'shipping_name' => 'Buyer',
            'shipping_phone' => '9876543210',
            'shipping_address' => '123 Road',
            'shipping_city' => 'Hyderabad',
            'shipping_state' => 'Telangana',
            'shipping_zip' => '500001',
            'shipping_country' => 'India',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'original_price' => 1200,
            'unit_price' => 1200,
            'total_price' => 1200,
        ]);

        $response = $this->actingAs($buyer, 'sanctum')
            ->postJson("/api/v1/products/{$product->id}/reviews", [
                'rating' => 5,
                'title' => 'Great sound',
                'review' => 'Works cleanly via mobile API.',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('product_reviews', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'rating' => 5,
        ]);
    }
}
