<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffPortalsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed basic roles if not present
        $roles = [
            1 => 'Super Admin',
            2 => 'Admin',
            3 => 'Customer',
            4 => 'Product Manager',
            5 => 'Order Manager',
            6 => 'Customer Support',
            7 => 'Delivery Partner',
        ];

        foreach ($roles as $id => $name) {
            Role::firstOrCreate(['id' => $id], ['name' => $name, 'slug' => strtolower(str_replace(' ', '_', $name))]);
        }
    }

    /** 1. Super Admin Portal Access */
    public function test_super_admin_can_access_admin_dashboard_and_modules(): void
    {
        $superAdmin = User::factory()->create([
            'role_id' => User::ROLE_SUPER_ADMIN,
            'email' => 'superadmin@shopcalm.com',
        ]);

        $this->actingAs($superAdmin, 'admin')->get('https://hub.localhost/admin')->assertStatus(200);
        $this->actingAs($superAdmin, 'admin')->get('https://hub.localhost/admin/products')->assertStatus(200);
        $this->actingAs($superAdmin, 'admin')->get('https://hub.localhost/admin/orders')->assertStatus(200);
        $this->actingAs($superAdmin, 'admin')->get('https://hub.localhost/admin/categories')->assertStatus(200);
        $this->actingAs($superAdmin, 'admin')->get('https://hub.localhost/admin/coupons')->assertStatus(200);
        $this->actingAs($superAdmin, 'admin')->get('https://hub.localhost/admin/wallets')->assertStatus(200);
        $this->actingAs($superAdmin, 'admin')->get('https://hub.localhost/admin/settings')->assertStatus(200);
        $this->actingAs($superAdmin, 'admin')->get('https://hub.localhost/admin/integrations')->assertStatus(200);
    }

    /** 2. Admin Portal Access */
    public function test_admin_can_access_admin_dashboard_and_orders(): void
    {
        $admin = User::factory()->create([
            'role_id' => User::ROLE_ADMIN,
            'email' => 'admin@shopcalm.com',
        ]);

        $this->actingAs($admin, 'admin')->get('https://hub.localhost/admin')->assertStatus(200);
        $this->actingAs($admin, 'admin')->get('https://hub.localhost/admin/orders')->assertStatus(200);
        $this->actingAs($admin, 'admin')->get('https://hub.localhost/admin/products')->assertStatus(200);
    }

    /** 4. Order Manager Portal Access */
    public function test_order_manager_can_access_order_manager_portal(): void
    {
        $om = User::factory()->create([
            'role_id' => User::ROLE_ORDER_MANAGER,
            'email' => 'om@shopcalm.com',
        ]);

        $this->actingAs($om, 'order_manager')->get('https://hub.localhost/order-manager/dashboard')->assertStatus(200);
        $this->actingAs($om, 'order_manager')->get('https://hub.localhost/order-manager/orders')->assertStatus(200);
        $this->actingAs($om, 'order_manager')->get('https://hub.localhost/order-manager/alerts')->assertStatus(200);
        $this->actingAs($om, 'order_manager')->get('https://hub.localhost/order-manager/rider-performance')->assertStatus(200);
        $this->actingAs($om, 'order_manager')->get('https://hub.localhost/order-manager/settlements')->assertStatus(200);
    }

    /** 5. Customer Support Portal Access */
    public function test_customer_support_can_access_support_portal(): void
    {
        $support = User::factory()->create([
            'role_id' => User::ROLE_SUPPORT,
            'email' => 'support@shopcalm.com',
        ]);

        $this->actingAs($support, 'support')->get('https://hub.localhost/support/dashboard')->assertStatus(200);
        $this->actingAs($support, 'support')->get('https://hub.localhost/support/enquiries')->assertStatus(200);
        $this->actingAs($support, 'support')->get('https://hub.localhost/support/customers')->assertStatus(200);
        $this->actingAs($support, 'support')->get('https://hub.localhost/support/subscribers')->assertStatus(200);
    }

    /** 6. Delivery Partner / Rider Portal Access */
    public function test_delivery_partner_can_access_delivery_portal(): void
    {
        $rider = User::factory()->create([
            'role_id' => User::ROLE_DELIVERY_PARTNER,
            'email' => 'rider@shopcalm.com',
        ]);

        $this->actingAs($rider, 'delivery_partner')->get('https://hub.localhost/delivery/dashboard')->assertStatus(200);
        $this->actingAs($rider, 'delivery_partner')->get('https://hub.localhost/delivery/completed')->assertStatus(200);
        $this->actingAs($rider, 'delivery_partner')->get('https://hub.localhost/delivery/settlements')->assertStatus(200);
    }

    /** 7. Unauthenticated Access Control Redirects */
    public function test_unauthenticated_staff_redirects_to_login(): void
    {
        $this->get('https://hub.localhost/admin')->assertRedirect();
        $this->get('https://hub.localhost/order-manager/dashboard')->assertRedirect();
        $this->get('https://hub.localhost/support/dashboard')->assertRedirect();
        $this->get('https://hub.localhost/delivery/dashboard')->assertRedirect();
    }

    /** 8. Super Admin Can Block and Unblock Staff */
    public function test_super_admin_can_block_and_unblock_staff(): void
    {
        $superAdmin = User::factory()->create([
            'role_id' => User::ROLE_SUPER_ADMIN,
            'status' => 'Active',
            'email' => 'super@shopcalm.com',
        ]);

        $staff = User::factory()->create([
            'role_id' => User::ROLE_ADMIN,
            'status' => 'Active',
            'email' => 'staff1@shopcalm.com',
        ]);

        // Toggle status: Active -> Blocked
        $response = $this->actingAs($superAdmin, 'admin')
            ->post("https://hub.localhost/admin/roles/{$staff->id}/toggle-status");
        $response->assertRedirect(route('admin.roles.index'));

        $this->assertEquals('Blocked', $staff->fresh()->status);

        // Blocked staff cannot access admin dashboard
        $response = $this->actingAs($staff->fresh(), 'admin')
            ->get('https://hub.localhost/admin');
        $response->assertStatus(403);

        // Toggle status: Blocked -> Active
        $response = $this->actingAs($superAdmin, 'admin')
            ->post("https://hub.localhost/admin/roles/{$staff->id}/toggle-status");
        $response->assertRedirect(route('admin.roles.index'));

        $this->assertEquals('Active', $staff->fresh()->status);
    }

    /** 9. Super Admin Cannot Block Self or Last Super Admin */
    public function test_super_admin_cannot_block_self_or_last_super_admin(): void
    {
        $superAdmin = User::factory()->create([
            'role_id' => User::ROLE_SUPER_ADMIN,
            'status' => 'Active',
            'email' => 'sole_super@shopcalm.com',
        ]);

        // Attempt self-block
        $response = $this->actingAs($superAdmin, 'admin')
            ->post("https://hub.localhost/admin/roles/{$superAdmin->id}/toggle-status");
        $this->assertEquals('Active', $superAdmin->fresh()->status);
    }

    /** 10. Super Admin Can Delete Staff Member */
    public function test_super_admin_can_delete_staff_member(): void
    {
        $superAdmin = User::factory()->create([
            'role_id' => User::ROLE_SUPER_ADMIN,
            'status' => 'Active',
            'email' => 'super2@shopcalm.com',
        ]);

        $staff = User::factory()->create([
            'role_id' => User::ROLE_SUPPORT,
            'status' => 'Active',
            'email' => 'support_del@shopcalm.com',
        ]);

        $response = $this->actingAs($superAdmin, 'admin')
            ->delete("https://hub.localhost/admin/roles/{$staff->id}");
        $response->assertRedirect(route('admin.roles.index'));

        // Should no longer exist as active in users table
        $deleted = User::find($staff->id);
        $this->assertTrue($deleted === null || $deleted->status === 'Deleted');
    }

    /** 11. Super Admin Cannot Delete Self */
    public function test_super_admin_cannot_delete_self(): void
    {
        $superAdmin = User::factory()->create([
            'role_id' => User::ROLE_SUPER_ADMIN,
            'status' => 'Active',
            'email' => 'super_preserve@shopcalm.com',
        ]);

        $response = $this->actingAs($superAdmin, 'admin')
            ->delete("https://hub.localhost/admin/roles/{$superAdmin->id}");

        $this->assertNotNull(User::find($superAdmin->id));
    }

    /** 12. Regular Admin Cannot Access Super-Admin-Only Modules or Unassigned Sellers */
    public function test_regular_admin_cannot_access_super_admin_modules_or_unassigned_sellers(): void
    {
        $adminA = User::factory()->create([
            'role_id' => User::ROLE_ADMIN,
            'status' => 'Active',
            'email' => 'admin_a@shopcalm.com',
        ]);

        $adminB = User::factory()->create([
            'role_id' => User::ROLE_ADMIN,
            'status' => 'Active',
            'email' => 'admin_b@shopcalm.com',
        ]);

        // Super-Admin-only modules must return 403 for ROLE_ADMIN
        $this->actingAs($adminA, 'admin')->get('https://hub.localhost/admin/roles')->assertStatus(403);
        $this->actingAs($adminA, 'admin')->get('https://hub.localhost/admin/finance')->assertStatus(403);
        $this->actingAs($adminA, 'admin')->get('https://hub.localhost/admin/settings')->assertStatus(403);
        $this->actingAs($adminA, 'admin')->post('https://hub.localhost/admin/sellers/invite', [
            'email' => 'new@seller.com',
        ])->assertStatus(403);

        // Seller assigned to Admin B cannot be viewed by Admin A
        $sellerUser = User::factory()->create([
            'role_id' => User::ROLE_SELLER,
            'status' => 'Active',
            'email' => 'scoped_seller@shopcalm.com',
        ]);

        $sellerProfile = \App\Models\SellerProfile::create([
            'user_id' => $sellerUser->id,
            'assigned_admin_id' => $adminB->id,
            'legal_business_name' => 'Scoped Legal',
            'shop_name' => 'Scoped Shop',
            'slug' => 'scoped-shop-' . uniqid(),
            'status' => 'approved',
        ]);

        $this->actingAs($adminA, 'admin')
            ->get("https://hub.localhost/admin/sellers/{$sellerProfile->id}")
            ->assertStatus(403);
    }

    /** 13. Marketing Staff Portal Access & Unauthenticated Redirect */
    public function test_marketing_staff_can_access_marketing_portal(): void
    {
        $this->get('https://hub.localhost/marketing/dashboard')->assertRedirect();

        $marketing = User::factory()->create([
            'role_id' => User::ROLE_MARKETING,
            'status' => 'Active',
            'email' => 'marketing@shopcalm.com',
        ]);

        $this->actingAs($marketing, 'marketing')
            ->get('https://hub.localhost/marketing/dashboard')
            ->assertStatus(200);
    }

    /** 14. Delivery Partner Cannot Access Another Rider's Assigned Order */
    public function test_delivery_partner_cannot_access_another_riders_order(): void
    {
        $riderA = User::factory()->create([
            'role_id' => User::ROLE_DELIVERY_PARTNER,
            'status' => 'Active',
            'email' => 'rider_a@shopcalm.com',
        ]);
        $riderB = User::factory()->create([
            'role_id' => User::ROLE_DELIVERY_PARTNER,
            'status' => 'Active',
            'email' => 'rider_b@shopcalm.com',
        ]);
        $customer = User::factory()->create(['status' => 'Active']);

        $order = \App\Models\Order::create([
            'user_id' => $customer->id,
            'rider_id' => $riderB->id,
            'order_number' => 'SC-RDR-1001',
            'subtotal_amount' => 500,
            'total_amount' => 500,
            'status' => 'out for delivery',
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

        $this->actingAs($riderA, 'delivery_partner')
            ->get("https://hub.localhost/delivery/orders/{$order->id}")
            ->assertStatus(403);
    }
}
