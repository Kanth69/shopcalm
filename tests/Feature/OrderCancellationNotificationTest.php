<?php

namespace Tests\Feature;

use App\Models\MarketingAutomation;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCancellationNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cancel_sends_compulsory_notification_while_customer_cod_cancel_does_not(): void
    {
        $customer = User::factory()->create(['status' => 'Active']);
        $admin = User::factory()->create(['role_id' => User::ROLE_SUPER_ADMIN, 'status' => 'Active']);

        $codOrder = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-CUST-CANCEL-1',
            'status' => 'confirmed',
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'subtotal_amount' => 500,
            'total_amount' => 500,
            'shipping_name' => $customer->name,
            'shipping_phone' => '9999999999',
            'shipping_address' => '123 St',
            'shipping_city' => 'Hyderabad',
            'shipping_state' => 'Telangana',
            'shipping_zip' => '500001',
            'shipping_country' => 'India',
        ]);

        $adminOrder = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-ADM-CANCEL-1',
            'status' => 'confirmed',
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'subtotal_amount' => 700,
            'total_amount' => 700,
            'shipping_name' => $customer->name,
            'shipping_phone' => '9999999999',
            'shipping_address' => '123 St',
            'shipping_city' => 'Hyderabad',
            'shipping_state' => 'Telangana',
            'shipping_zip' => '500001',
            'shipping_country' => 'India',
        ]);

        $service = app(OrderService::class);

        // Customer cancels COD order -> no cancellation notification
        $this->actingAs($customer);
        $service->cancelCodOrderFree($codOrder, 'Changed my mind');
        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $customer->id,
            'title' => "Order Cancelled (#{$codOrder->order_number})",
        ]);

        // Admin cancels order -> compulsory notification saved in user_notifications
        $this->actingAs($admin, 'admin');
        $service->cancelOrderByAdmin($adminOrder, 'Out of stock');
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $customer->id,
            'title' => "Order Cancelled (#{$adminOrder->order_number})",
        ]);
    }

    public function test_super_admin_controls_order_lifecycle_automations_and_marketing_cannot(): void
    {
        $superAdmin = User::factory()->create(['role_id' => User::ROLE_SUPER_ADMIN, 'status' => 'Active']);
        $marketing = User::factory()->create(['role_id' => User::ROLE_MARKETING, 'status' => 'Active']);

        $orderAuto = MarketingAutomation::where('category', 'order')->first();
        if (!$orderAuto) {
            $orderAuto = MarketingAutomation::create([
                'key' => 'order_shipped',
                'name' => 'Order Shipped',
                'category' => 'order',
                'is_active' => true,
                'title_template' => ['default' => 'Shipped'],
                'body_template' => ['default' => 'On the way'],
            ]);
        }

        // Marketing cannot toggle order lifecycle automation
        $this->actingAs($marketing, 'marketing')
            ->postJson("https://hub.localhost/marketing/automations/{$orderAuto->id}/toggle")
            ->assertStatus(403);

        // Super Admin can view and toggle order lifecycle automation
        $this->actingAs($superAdmin, 'admin')
            ->get('https://hub.localhost/admin/notifications')
            ->assertOk()
            ->assertSee('Admin Order Cancellation');

        $this->actingAs($superAdmin, 'admin')
            ->postJson("https://hub.localhost/admin/notifications/automations/{$orderAuto->id}/toggle")
            ->assertOk()
            ->assertJsonPath('success', true);
    }
}
