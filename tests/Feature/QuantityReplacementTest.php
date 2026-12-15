<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReplacement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuantityReplacementTest extends TestCase
{
    use RefreshDatabase;

    private function createDeliveredOrderWithQty(int $qty = 6): array
    {
        $user = User::factory()->create();
        $category = Category::create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true,
        ]);
        $product = Product::create([
            'name' => 'Smart Bulb',
            'slug' => 'smart-bulb',
            'sku' => 'SKU-SB-001',
            'category_id' => $category->id,
            'price' => 500,
            'stock' => 50,
            'is_active' => true,
            'is_replaceable' => true,
            'replacement_window_days' => 7,
        ]);
        $order = Order::create([
            'user_id' => $user->id,
            'order_number' => 'ORD-QTY-001',
            'status' => 'delivered',
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'subtotal_amount' => 500 * $qty,
            'total_amount' => 500 * $qty,
            'shipping_name' => $user->name,
            'shipping_phone' => '9999999999',
            'shipping_address' => '123 Main St',
            'shipping_city' => 'Hyderabad',
            'shipping_state' => 'Telangana',
            'shipping_zip' => '500001',
            'shipping_country' => 'India',
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => $qty,
            'original_price' => 500,
            'unit_price' => 500,
            'total_price' => 500 * $qty,
        ]);

        return [$user, $order, $item];
    }

    public function test_customer_can_request_partial_quantity_replacement_and_remaining_units_stay_eligible(): void
    {
        [$user, $order, $item] = $this->createDeliveredOrderWithQty(6);

        // 1. Check initial config
        $configRes = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/account/orders/{$order->id}/items/{$item->id}/replacement-config");

        $configRes->assertOk()
            ->assertJsonPath('data.is_eligible', true)
            ->assertJsonPath('data.item_quantity', 6)
            ->assertJsonPath('data.remaining_replaceable_qty', 6);

        // 2. Reject quantity > item quantity
        $tooManyRes = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/account/orders/{$order->id}/items/{$item->id}/replacement", [
                'reason' => 'defective_not_working',
                'quantity' => 7,
            ]);
        $tooManyRes->assertStatus(422);

        // 3. Request replacement for 1 out of 6 units
        $claimRes = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/account/orders/{$order->id}/items/{$item->id}/replacement", [
                'reason' => 'defective_not_working',
                'quantity' => 1,
                'customer_notes' => '1 bulb flickering',
            ]);
        $claimRes->assertOk()
            ->assertJsonPath('data.quantity', 1);

        $replacementId = $claimRes->json('data.replacement_id');

        // 4. Concurrent open request blocked while first is still requested
        $concurrentRes = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/account/orders/{$order->id}/items/{$item->id}/replacement", [
                'reason' => 'defective_not_working',
                'quantity' => 1,
            ]);
        $concurrentRes->assertStatus(422);

        // 5. After completing first replacement, remaining 5 units can still be claimed
        OrderReplacement::whereKey($replacementId)->update(['status' => 'completed']);

        $configAfter = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/account/orders/{$order->id}/items/{$item->id}/replacement-config");
        $configAfter->assertOk()
            ->assertJsonPath('data.is_eligible', true)
            ->assertJsonPath('data.already_claimed_qty', 1)
            ->assertJsonPath('data.remaining_replaceable_qty', 5);
    }

    public function test_customer_can_cancel_pending_replacement_on_api_and_web_and_gets_notified(): void
    {
        [$user, $order, $item] = $this->createDeliveredOrderWithQty(4);

        // API submit & cancel
        $claimRes = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/account/orders/{$order->id}/items/{$item->id}/replacement", [
                'reason' => 'defective_not_working',
                'quantity' => 2,
            ]);
        $claimRes->assertOk();
        $repId = $claimRes->json('data.replacement_id');

        $cancelRes = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/account/replacements/{$repId}/cancel");
        $cancelRes->assertOk()->assertJsonPath('data.status', 'cancelled');

        // Remaining qty restored to 4
        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/account/orders/{$order->id}/items/{$item->id}/replacement-config")
            ->assertJsonPath('data.remaining_replaceable_qty', 4);

        // Web submit & cancel
        $this->actingAs($user, 'customer')
            ->post("/account/orders/{$order->id}/items/{$item->id}/replacement", [
                'reason' => 'wrong_item',
                'quantity' => 1,
            ])
            ->assertRedirect();

        $webRep = OrderReplacement::where('order_item_id', $item->id)->where('status', 'requested')->firstOrFail();
        $this->assertSame(1, $webRep->quantity);

        $this->actingAs($user, 'customer')
            ->post("/account/replacements/{$webRep->id}/cancel")
            ->assertRedirect();

        $this->assertSame('cancelled', $webRep->fresh()->status);

        // Rejecting a replacement notifies the customer in-app
        $webRep->update(['status' => 'requested']);
        $staff = User::factory()->create(['role_id' => User::ROLE_ORDER_MANAGER, 'status' => 'Active']);
        $this->actingAs($staff, 'order_manager')
            ->post("https://hub.localhost/order-manager/replacements/{$webRep->id}/reject", [
                'rejection_reason' => 'Packaging seal intact',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $user->id,
            'title' => "Replacement Update (#{$webRep->replacement_number})",
        ]);
    }
}
