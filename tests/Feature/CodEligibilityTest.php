<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderCancellation;
use App\Models\Pincode;
use App\Models\Setting;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CodEligibilityTest extends TestCase
{
    protected User $customer;
    protected CheckoutService $checkoutService;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('role_id')->default(3);
            $table->string('name');
            $table->string('email')->nullable()->unique();
            $table->string('mobile_number')->nullable();
            $table->string('password')->nullable();
            $table->string('status')->default('Active');
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->nullable();
            $table->timestamps();
        });

        Schema::create('pincodes', function (Blueprint $table) {
            $table->id();
            $table->string('pincode', 10)->unique();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->boolean('is_serviceable')->default(true);
            $table->boolean('is_cod_available')->default(true);
            $table->decimal('delivery_charge', 10, 2)->default(0);
            $table->decimal('free_shipping_min', 10, 2)->nullable();
            $table->decimal('cod_fee', 10, 2)->default(40);
            $table->integer('delivery_days')->default(2);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('order_number')->unique();
            $table->decimal('subtotal_amount', 10, 2)->default(0);
            $table->decimal('shipping_charge', 10, 2)->default(0);
            $table->decimal('cod_fee', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->string('status')->default('pending');
            $table->string('payment_method')->default('cod');
            $table->string('payment_status')->default('pending');
            $table->string('shipping_name')->nullable();
            $table->string('shipping_phone')->nullable();
            $table->string('shipping_address')->nullable();
            $table->string('shipping_city')->nullable();
            $table->string('shipping_state')->nullable();
            $table->string('shipping_zip')->nullable();
            $table->timestamps();
        });

        Schema::create('order_cancellations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('reason_category')->nullable();
            $table->text('reason_text')->nullable();
            $table->string('cancelled_by_type')->default('customer');
            $table->unsignedBigInteger('cancelled_by_id')->nullable();
            $table->timestamps();
        });

        $this->customer = User::create([
            'name' => 'COD Test Customer',
            'email' => 'codtest@example.com',
            'mobile_number' => '9876543211',
            'password' => bcrypt('secret123'),
            'status' => 'Active',
        ]);

        Pincode::create([
            'pincode' => '500001',
            'city' => 'Hyderabad',
            'state' => 'Telangana',
            'is_serviceable' => true,
            'is_cod_available' => true,
            'delivery_charge' => 0,
            'cod_fee' => 40,
            'delivery_days' => 2,
        ]);

        Setting::set('enable_cod', '1');
        Setting::set('cod_block_active_order', '1');
        Setting::set('cod_max_consecutive_cancellations', '3');

        $this->checkoutService = app(CheckoutService::class);
    }

    protected function createOrderForCustomer(array $overrides = []): Order
    {
        static $seq = 100;
        $seq++;

        return Order::create(array_merge([
            'user_id' => $this->customer->id,
            'order_number' => 'SC-TEST-' . $seq,
            'subtotal_amount' => 500,
            'shipping_charge' => 0,
            'cod_fee' => 40,
            'total_amount' => 540,
            'status' => 'confirmed',
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'shipping_name' => 'COD Test Customer',
            'shipping_phone' => '9876543211',
            'shipping_address' => '123 Main St',
            'shipping_city' => 'Hyderabad',
            'shipping_state' => 'Telangana',
            'shipping_zip' => '500001',
        ], $overrides));
    }

    public function test_active_cod_order_blocks_second_cod_and_unlocks_when_delivered(): void
    {
        $activeOrder = $this->createOrderForCustomer(['status' => 'shipped', 'payment_method' => 'cod']);

        $result = $this->checkoutService->evaluateCodEligibility($this->customer, [
            'is_serviceable' => true,
            'is_cod_available' => true,
        ]);

        $this->assertFalse($result['is_cod_allowed']);
        $this->assertSame('ACTIVE_COD_EXISTS', $result['cod_block_code']);
        $this->assertStringContainsString($activeOrder->order_number, $result['cod_block_message']);

        $activeOrder->update(['status' => 'delivered', 'payment_status' => 'paid']);

        $unlocked = $this->checkoutService->evaluateCodEligibility($this->customer, [
            'is_serviceable' => true,
            'is_cod_available' => true,
        ]);

        $this->assertTrue($unlocked['is_cod_allowed']);
        $this->assertNull($unlocked['cod_block_code']);
    }

    public function test_three_consecutive_customer_cancellations_block_cod_and_prepaid_order_unlocks_it(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $order = $this->createOrderForCustomer(['status' => 'cancelled']);
            OrderCancellation::create([
                'order_id' => $order->id,
                'user_id' => $this->customer->id,
                'reason_category' => 'changed_mind',
                'reason_text' => 'Changed mind',
                'cancelled_by_type' => 'customer',
                'cancelled_by_id' => $this->customer->id,
            ]);
        }

        $blocked = $this->checkoutService->evaluateCodEligibility($this->customer, [
            'is_serviceable' => true,
            'is_cod_available' => true,
        ]);

        $this->assertFalse($blocked['is_cod_allowed']);
        $this->assertSame('CONSECUTIVE_CANCELLATIONS', $blocked['cod_block_code']);

        // Completing 1 prepaid order breaks the 3-cancel streak and unlocks COD
        $this->createOrderForCustomer([
            'payment_method' => 'online',
            'payment_status' => 'paid',
            'status' => 'confirmed',
            'cod_fee' => 0,
            'total_amount' => 500,
        ]);

        $unlocked = $this->checkoutService->evaluateCodEligibility($this->customer, [
            'is_serviceable' => true,
            'is_cod_available' => true,
        ]);

        $this->assertTrue($unlocked['is_cod_allowed']);
        $this->assertNull($unlocked['cod_block_code']);
    }

    public function test_admin_cancelled_orders_do_not_trigger_consecutive_cancellation_block(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $order = $this->createOrderForCustomer(['status' => 'cancelled']);
            OrderCancellation::create([
                'order_id' => $order->id,
                'user_id' => $this->customer->id,
                'reason_category' => 'out_of_stock',
                'reason_text' => 'Out of stock',
                'cancelled_by_type' => 'admin',
                'cancelled_by_id' => 1,
            ]);
        }

        $result = $this->checkoutService->evaluateCodEligibility($this->customer, [
            'is_serviceable' => true,
            'is_cod_available' => true,
        ]);

        $this->assertTrue($result['is_cod_allowed']);
    }

    public function test_admin_settings_can_disable_cod_guardrails(): void
    {
        $this->createOrderForCustomer(['status' => 'confirmed', 'payment_method' => 'cod']);

        Setting::set('cod_block_active_order', '0');

        $result = $this->checkoutService->evaluateCodEligibility($this->customer, [
            'is_serviceable' => true,
            'is_cod_available' => true,
        ]);

        $this->assertTrue($result['is_cod_allowed']);
    }

    public function test_pincode_api_exposes_user_cod_block_status(): void
    {
        $this->createOrderForCustomer(['status' => 'processing', 'payment_method' => 'cod']);

        $response = $this->actingAs($this->customer, 'sanctum')
            ->postJson('/api/v1/delivery/check-pincode', ['pincode' => '500001']);

        $response->assertOk()
            ->assertJsonPath('data.is_serviceable', true)
            ->assertJsonPath('data.is_cod_allowed', false)
            ->assertJsonPath('data.cod_block_code', 'ACTIVE_COD_EXISTS');
    }
}
