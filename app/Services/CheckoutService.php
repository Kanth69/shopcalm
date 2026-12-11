<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Enums\StockSource;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentIntent;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Exception;

class CheckoutService
{
    protected $cartService;
    protected $orderService;
    protected $couponService;
    protected $fulfillmentService;

    public function __construct(
        CartService $cartService,
        OrderService $orderService,
        CouponService $couponService,
        FulfillmentService $fulfillmentService
    ) {
        $this->cartService = $cartService;
        $this->orderService = $orderService;
        $this->couponService = $couponService;
        $this->fulfillmentService = $fulfillmentService;
    }

    /**
     * Evaluate whether Cash on Delivery (COD) is allowed for a user and optional pincode check.
     * Enforces global toggle, active in-progress COD limit, consecutive customer cancellations, and pincode availability.
     */
    public function evaluateCodEligibility(?User $user, ?array $pincodeCheck = null): array
    {
        if (Setting::get('enable_cod', '1') !== '1') {
            return [
                'is_cod_allowed'    => false,
                'cod_block_code'    => 'GLOBAL_DISABLED',
                'cod_block_message' => 'Cash on Delivery (COD) is currently disabled by store management. Please choose Online Payment.',
            ];
        }

        if ($user) {
            if (Setting::get('cod_block_active_order', '1') === '1') {
                $activeCodOrder = Order::where('user_id', $user->id)
                    ->where('payment_method', 'cod')
                    ->whereNotIn('status', ['delivered', 'cancelled', 'returned', 'refunded'])
                    ->orderByDesc('id')
                    ->first(['id', 'order_number', 'status']);

                if ($activeCodOrder) {
                    return [
                        'is_cod_allowed'    => false,
                        'cod_block_code'    => 'ACTIVE_COD_EXISTS',
                        'cod_block_message' => "You already have an active COD order (#{$activeCodOrder->order_number}) in progress. Please pay online for this order.",
                    ];
                }
            }

            $maxConsecutiveCancels = max(0, (int) Setting::get('cod_max_consecutive_cancellations', '3'));
            if ($maxConsecutiveCancels > 0) {
                $recentOrders = Order::with('cancellation')
                    ->where('user_id', $user->id)
                    ->orderByDesc('id')
                    ->take($maxConsecutiveCancels)
                    ->get(['id', 'status']);

                if ($recentOrders->count() === $maxConsecutiveCancels) {
                    $allCustomerCancelled = $recentOrders->every(function (Order $order) {
                        if ($order->status !== 'cancelled') {
                            return false;
                        }
                        if (!$order->cancellation) {
                            return true;
                        }
                        return strtolower((string) $order->cancellation->cancelled_by_type) === 'customer';
                    });

                    if ($allCustomerCancelled) {
                        return [
                            'is_cod_allowed'    => false,
                            'cod_block_code'    => 'CONSECUTIVE_CANCELLATIONS',
                            'cod_block_message' => "Cash on Delivery is temporarily unavailable due to {$maxConsecutiveCancels} consecutive order cancellations. Please pay online to unlock COD again.",
                        ];
                    }
                }
            }
        }

        if ($pincodeCheck !== null && (empty($pincodeCheck['is_serviceable']) || empty($pincodeCheck['is_cod_available']))) {
            return [
                'is_cod_allowed'    => false,
                'cod_block_code'    => 'PINCODE_UNAVAILABLE',
                'cod_block_message' => 'Cash on Delivery (COD) is not available for this PIN code. Please choose Online Payment.',
            ];
        }

        return [
            'is_cod_allowed'    => true,
            'cod_block_code'    => null,
            'cod_block_message' => null,
        ];
    }

    /**
     * Retrieve any active pending/uncompleted order for the user.
     * A user cannot place a new order while they have a pending order until they
     * either cancel it or complete/proceed with it (Pay Online or Switch to COD).
     */
    public function getActivePendingOrder(?User $user): ?Order
    {
        if (!$user) {
            return null;
        }

        return Order::where('user_id', $user->id)
            ->where(function ($q) {
                $q->whereIn('status', ['pending', 'failed', ''])
                  ->orWhereNull('status');
            })
            ->with('items.product')
            ->latest()
            ->first();
    }

    /**
     * Silently cancel/retire an abandoned unpaid pending order when customer places a new checkout.
     * Guarantees zero friction, zero 422 errors, and restores any reserved wallet balance.
     */
    public function cancelStalePendingOrder(Order $order, string $reason = 'Superseded by new checkout attempt.'): void
    {
        DB::transaction(function () use ($order, $reason) {
            $this->markOrderPaymentFailed($order, $reason);
            $order->update([
                'status'         => 'cancelled',
                'payment_status' => 'failed',
            ]);
        }, 3);
    }

    /**
     * Place a standard Cash on Delivery (COD) Order.
     */
    public function placeOrder(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $user = Auth::guard('customer')->user() ?? (Auth::user() ?? (Auth::guard('sanctum')->user() ?? request()->user('sanctum')));
            $existingPending = $this->getActivePendingOrder($user);
            if ($existingPending && $existingPending->payment_status !== 'paid') {
                $this->cancelStalePendingOrder($existingPending, 'Customer placed new COD order.');
            }

            $cart = $this->cartService->getSelectedCart();
            if ($cart->items->isEmpty()) {
                throw new Exception("Shopping cart has no items selected for checkout.");
            }

            $stockValidation = $this->cartService->validateSelectedItemsStock();
            if (!$stockValidation['valid']) {
                throw new Exception($stockValidation['message']);
            }

            // Validate shipping PIN code serviceability
            $shippingZip = $data['shipping_zip'] ?? ($data['shipping_pincode'] ?? '');
            $deliveryService = app(\App\Services\DeliveryService::class);
            $pincodeCheck = $deliveryService->checkServiceability($shippingZip);
            if (!$pincodeCheck['is_serviceable']) {
                throw new Exception("Delivery is currently unavailable to PIN code {$shippingZip}. Please select a serviceable delivery address.");
            }

            $subtotalAmount = $this->cartService->subtotal();
            $discountAmount = 0;
            $couponId = null;

            // Handle Coupon with Anti-Fraud Validation
            $appliedCouponCode = $data['coupon_code'] ?? Session::get('applied_coupon');
            if ($appliedCouponCode) {
                $coupon = $this->couponService->validateCoupon($appliedCouponCode, $user, $subtotalAmount, $cart, $data);
                $discountAmount = $this->couponService->calculateDiscount($coupon, $subtotalAmount);
                $couponId = $coupon->id;
            }

            // Handle Shipping Fee & COD Handling Fee
            $freeShippingMin = (float) \App\Models\Setting::get('free_shipping_min', 499);
            $defaultShippingFee = (float) \App\Models\Setting::get('default_shipping_fee', 40.00);
            $baseDeliveryCharge = isset($pincodeCheck['delivery_charge']) ? (float) $pincodeCheck['delivery_charge'] : $defaultShippingFee;
            $shippingFee = ($subtotalAmount >= $freeShippingMin) ? 0.00 : $baseDeliveryCharge;
            $rawCodFee = (float) ($pincodeCheck['cod_fee'] ?? (float) Setting::get('cod_flat_fee', 40.00));

            // Handle Offer Discount
            $offerDiscount = app(\App\Services\OfferService::class)->calculateCheckoutOfferDiscount($cart);
            $netSubtotalAmount = max(0, $subtotalAmount - $discountAmount - $offerDiscount);

            // Handle Wallet Deduction (Capped to max usage % of Net Items Subtotal; never covers shipping or COD fee)
            $useWallet = !empty($data['use_wallet']) || Session::get('use_wallet', false);
            $walletAmountUsed = 0.00;
            if ($useWallet && $user) {
                $userWallet = app(\App\Services\WalletService::class)->getOrCreateWallet($user);
                if ($userWallet->status === 'active' && $userWallet->balance > 0) {
                    $walletAmountUsed = \App\Services\WalletService::calculateUsableWalletAmount((float) $userWallet->balance, $netSubtotalAmount);
                }
            }

            $itemsPayable = max(0, $netSubtotalAmount - $walletAmountUsed);
            $isZeroOrder = ($itemsPayable <= 0 && $shippingFee <= 0);
            $codFee = $isZeroOrder ? 0.00 : $rawCodFee;
            $totalAmount = $isZeroOrder ? 0.00 : round($itemsPayable + $shippingFee + $codFee, 2);
            $isFullyPaidByWallet = $isZeroOrder && ($walletAmountUsed > 0);
            $finalPaymentMethod = $isZeroOrder ? ($walletAmountUsed > 0 ? 'wallet' : 'coupon') : 'cod';
            $finalPaymentStatus = $isZeroOrder ? 'paid' : 'pending';

            if ($finalPaymentMethod === 'cod') {
                $codEligibility = $this->evaluateCodEligibility($user, $pincodeCheck);
                if (!$codEligibility['is_cod_allowed']) {
                    throw new Exception($codEligibility['cod_block_message'] ?? "Cash on Delivery (COD) is unavailable. Please choose Online Payment.");
                }
            }

            // Save address to user's address book if new
            if ($user) {
                $existingAddress = $user->addresses()
                    ->where('address', $data['shipping_address'])
                    ->where('zip', $data['shipping_zip'])
                    ->first();

                if (!$existingAddress) {
                    $user->addresses()->create([
                        'name'      => $data['shipping_name'],
                        'phone'     => $data['shipping_phone'],
                        'house_no'  => $data['shipping_house_no'] ?? ($data['house_no'] ?? null),
                        'street'    => $data['shipping_street'] ?? ($data['street'] ?? null),
                        'address'   => $data['shipping_address'],
                        'city'      => $data['shipping_city'],
                        'state'     => $data['shipping_state'],
                        'zip'       => $data['shipping_zip'],
                        'country'   => $data['shipping_country'] ?? 'India',
                        'latitude'  => $data['shipping_latitude'] ?? ($data['latitude'] ?? null),
                        'longitude' => $data['shipping_longitude'] ?? ($data['longitude'] ?? null),
                        'landmark'  => $data['shipping_landmark'] ?? ($data['landmark'] ?? null),
                    ]);
                }
            }

            $orderNumber = $this->generateOrderNumber();

            // 1. Create Order
            $order = Order::create([
                'user_id' => $user->id,
                'order_number' => $orderNumber,
                'subtotal_amount' => $subtotalAmount,
                'shipping_charge' => $shippingFee,
                'coupon_id' => $couponId,
                'coupon_discount_amount' => $discountAmount,
                'wallet_amount_used' => $walletAmountUsed,
                'cod_fee' => $codFee,
                'total_amount' => $totalAmount,
                'payment_method' => $finalPaymentMethod,
                'payment_status' => $finalPaymentStatus,
                'status' => 'confirmed',
                'shipping_name' => $data['shipping_name'],
                'shipping_email' => !empty($data['shipping_email']) ? $data['shipping_email'] : ($user->email ?? null),
                'shipping_phone' => $data['shipping_phone'],
                'shipping_house_no' => $data['shipping_house_no'] ?? ($data['house_no'] ?? null),
                'shipping_street'   => $data['shipping_street'] ?? ($data['street'] ?? null),
                'shipping_address' => $data['shipping_address'],
                'shipping_city' => $data['shipping_city'],
                'shipping_state' => $data['shipping_state'],
                'shipping_zip' => $data['shipping_zip'],
                'shipping_country' => $data['shipping_country'] ?? 'India',
                'shipping_latitude'  => $data['shipping_latitude'] ?? ($data['latitude'] ?? null),
                'shipping_longitude' => $data['shipping_longitude'] ?? ($data['longitude'] ?? null),
                'shipping_landmark'  => $data['shipping_landmark'] ?? ($data['landmark'] ?? null),
                'notes' => $data['notes'] ?? null,
            ]);

            // 1.1 Debit Wallet Balance if used
            if ($walletAmountUsed > 0 && $user) {
                app(\App\Services\WalletService::class)->redeemWalletForOrder($user, $order, $walletAmountUsed);
                Session::forget('use_wallet');
            }

            // 2. Create Payment Ledger Entry
            Payment::create([
                'order_id'             => $order->id,
                'user_id'              => $user->id,
                'order_number'         => $orderNumber,
                'gateway'              => $finalPaymentMethod,
                'amount'               => $totalAmount,
                'currency'             => 'INR',
                'status'               => $isFullyPaidByWallet ? 'SUCCESS' : 'PENDING',
                'payment_method_group' => $finalPaymentMethod,
                'gateway_message'      => $isFullyPaidByWallet ? '100% Covered by ShopCalm Wallet Balance' : 'Cash on Delivery (Pending collection by rider)',
            ]);

            // 3. Record Coupon Usage
            if ($couponId) {
                $this->couponService->recordUsage($couponId, $user, $order, $discountAmount);
            }

            // 4. Process Items, Tax and Stock
            $totalOrderTax = 0.00;
            foreach ($cart->items as $item) {
                $product = Product::where('id', $item->product_id)->lockForUpdate()->first();

                $availStock = $product ? $product->getOptionStock($item->selected_option) : 0;
                if (!$product || $availStock < $item->quantity) {
                    throw new Exception("Product {$item->product->name} has insufficient stock (Only {$availStock} available).");
                }

                $originalPrice = (float) $product->price;
                $unitPrice = (float) $item->unit_price;
                $offerDiscount = max(0, $originalPrice - $unitPrice);
                $itemTotalPrice = $unitPrice * $item->quantity;

                $taxRate = (float) ($product->tax_rate ?? 18.00);
                $taxableBase = $taxRate > 0 ? ($itemTotalPrice / (1 + ($taxRate / 100))) : $itemTotalPrice;
                $itemTaxAmount = round($itemTotalPrice - $taxableBase, 2);
                $totalOrderTax += $itemTaxAmount;

                $order->items()->create([
                    'product_id'      => $product->id,
                    'product_name'    => $product->name,
                    'original_price'  => $originalPrice,
                    'offer_discount'  => $offerDiscount,
                    'unit_price'      => $unitPrice,
                    'quantity'        => $item->quantity,
                    'total_price'     => $itemTotalPrice,
                    'tax_rate'        => $taxRate,
                    'tax_amount'      => $itemTaxAmount,
                    'selected_option' => $item->selected_option,
                ]);

                $stockBefore = $product->stock;
                $stockAfter = max(0, $stockBefore - $item->quantity);

                $order->stockMovements()->create([
                    'product_id'    => $product->id,
                    'movement_type' => MovementType::SALE,
                    'source'        => StockSource::ORDER,
                    'quantity'      => $item->quantity,
                    'stock_before'  => $stockBefore,
                    'stock_after'   => $stockAfter,
                    'notes'         => "Order #{$order->order_number} placed (COD)" . ($item->selected_option ? " [Option: {$item->selected_option}]" : "") . ".",
                    'created_by'    => null,
                ]);

                $product->reduceOptionStock($item->selected_option, $item->quantity);
            }

            $order->update(['tax_amount' => $totalOrderTax]);

            // 5. Fulfillment & Status
            $this->orderService->recordInitialStatus($order);
            $this->fulfillmentService->createInitialFulfillment($order);

            // 6. Clear Selected Cart Items
            $this->cartService->clearSelectedItems();

            return $order;
        }, 3);

        // Fast response: trigger notifications after transaction without blocking user
        $this->dispatchOrderConfirmationNotifications($order);

        return $order;
    }

    /**
     * Create a lightweight PaymentIntent before Razorpay gateway modal (ZERO rows in `orders` until paid).
     */
    public function createOnlinePaymentIntent(array $data, User $user): PaymentIntent
    {
        $cart = $this->cartService->getSelectedCart();
        if ($cart->items->isEmpty()) {
            throw new Exception("Shopping cart has no items selected for checkout.");
        }

        $stockValidation = $this->cartService->validateSelectedItemsStock();
        if (!$stockValidation['valid']) {
            throw new Exception($stockValidation['message']);
        }

        $shippingZip = $data['shipping_zip'] ?? ($data['shipping_pincode'] ?? '');
        $deliveryService = app(\App\Services\DeliveryService::class);
        $pincodeCheck = $deliveryService->checkServiceability($shippingZip);
        if (!$pincodeCheck['is_serviceable']) {
            throw new Exception("Delivery is currently unavailable to PIN code {$shippingZip}. Please select a serviceable delivery address.");
        }

        $subtotalAmount = $this->cartService->subtotal();
        $discountAmount = 0.00;
        $couponId = null;
        $appliedCouponCode = $data['coupon_code'] ?? Session::get('applied_coupon');
        if ($appliedCouponCode) {
            $coupon = $this->couponService->validateCoupon($appliedCouponCode, $user, $subtotalAmount, $cart, $data);
            $discountAmount = $this->couponService->calculateDiscount($coupon, $subtotalAmount);
            $couponId = $coupon->id;
        }

        $freeShippingMin = (float) Setting::get('free_shipping_min', 499);
        $defaultShippingFee = (float) Setting::get('default_shipping_fee', 40.00);
        $baseDeliveryCharge = isset($pincodeCheck['delivery_charge']) ? (float) $pincodeCheck['delivery_charge'] : $defaultShippingFee;
        $shippingFee = ($subtotalAmount >= $freeShippingMin) ? 0.00 : $baseDeliveryCharge;

        $offerDiscount = app(\App\Services\OfferService::class)->calculateCheckoutOfferDiscount($cart);
        $netSubtotalAmount = max(0, $subtotalAmount - $discountAmount - $offerDiscount);

        $useWallet = !empty($data['use_wallet']) || Session::get('use_wallet', false);
        $walletAmountUsed = 0.00;
        if ($useWallet) {
            $userWallet = app(\App\Services\WalletService::class)->getOrCreateWallet($user);
            if ($userWallet->status === 'active' && $userWallet->balance > 0) {
                $walletAmountUsed = \App\Services\WalletService::calculateUsableWalletAmount((float) $userWallet->balance, $netSubtotalAmount);
            }
        }

        $itemsPayable = max(0, $netSubtotalAmount - $walletAmountUsed);
        $totalAmount = round($itemsPayable + $shippingFee, 2);

        // Expire previous abandoned intents for this user (zero junk rows in `orders`)
        PaymentIntent::where('user_id', $user->id)
            ->where('status', 'pending')
            ->update(['status' => 'expired']);

        $cartItems = $cart->items->map(fn($it) => [
            'product_id'      => $it->product_id,
            'quantity'        => (int) $it->quantity,
            'unit_price'      => (float) $it->unit_price,
            'selected_option' => $it->selected_option,
        ])->values()->all();

        $payload = array_merge($data, [
            'subtotal_amount'  => $subtotalAmount,
            'shipping_charge'  => $shippingFee,
            'coupon_id'        => $couponId,
            'coupon_code'      => $appliedCouponCode,
            'coupon_discount'  => $discountAmount,
            'wallet_used'      => $walletAmountUsed,
            'total_amount'     => $totalAmount,
            'cart_items'       => $cartItems,
        ]);

        return PaymentIntent::create([
            'user_id'          => $user->id,
            'intent_reference' => 'INT-' . date('ym') . '-' . strtoupper(Str::random(8)),
            'amount'           => $totalAmount,
            'status'           => 'pending',
            'checkout_payload' => $payload,
            'expires_at'       => now()->addMinutes(30),
        ]);
    }

    /**
     * Atomically finalize a verified online PaymentIntent into a confirmed & paid Order.
     * Safe & idempotent across concurrent frontend verify and Razorpay webhook calls.
     */
    public function finalizePaidOnlineIntent(PaymentIntent $intent, array $paymentDetails): Order
    {
        $order = DB::transaction(function () use ($intent, $paymentDetails) {
            $lockedIntent = PaymentIntent::where('id', $intent->id)->lockForUpdate()->firstOrFail();

            if ($lockedIntent->status === 'paid' && $lockedIntent->order_id) {
                return Order::findOrFail($lockedIntent->order_id);
            }

            $user = User::findOrFail($lockedIntent->user_id);
            $payload = $lockedIntent->checkout_payload ?? [];
            $cartItems = $payload['cart_items'] ?? [];
            if (empty($cartItems)) {
                throw new Exception("Checkout payload has no items to finalize.");
            }

            // Re-validate wallet balance safely
            $walletAmountUsed = (float) ($payload['wallet_used'] ?? 0);
            if ($walletAmountUsed > 0) {
                $userWallet = app(\App\Services\WalletService::class)->getOrCreateWallet($user);
                if ($userWallet->status !== 'active' || (float) $userWallet->balance < $walletAmountUsed) {
                    $walletAmountUsed = 0.00;
                }
            }

            // Save address to user's address book if new
            $existingAddress = $user->addresses()
                ->where('address', $payload['shipping_address'] ?? '')
                ->where('zip', $payload['shipping_zip'] ?? '')
                ->first();
            if (!$existingAddress && !empty($payload['shipping_address']) && !empty($payload['shipping_zip'])) {
                $user->addresses()->create([
                    'name'      => $payload['shipping_name'] ?? $user->name,
                    'phone'     => $payload['shipping_phone'] ?? $user->mobile_number,
                    'house_no'  => $payload['shipping_house_no'] ?? null,
                    'street'    => $payload['shipping_street'] ?? null,
                    'address'   => $payload['shipping_address'],
                    'city'      => $payload['shipping_city'] ?? '',
                    'state'     => $payload['shipping_state'] ?? '',
                    'zip'       => $payload['shipping_zip'],
                    'country'   => $payload['shipping_country'] ?? 'India',
                    'latitude'  => $payload['shipping_latitude'] ?? null,
                    'longitude' => $payload['shipping_longitude'] ?? null,
                    'landmark'  => $payload['shipping_landmark'] ?? null,
                ]);
            }

            $orderNumber = $this->generateOrderNumber();

            $order = Order::create([
                'user_id'                => $user->id,
                'order_number'           => $orderNumber,
                'subtotal_amount'        => (float) ($payload['subtotal_amount'] ?? $lockedIntent->amount),
                'shipping_charge'        => (float) ($payload['shipping_charge'] ?? 0),
                'coupon_id'              => $payload['coupon_id'] ?? null,
                'coupon_discount_amount' => (float) ($payload['coupon_discount'] ?? 0),
                'wallet_amount_used'     => $walletAmountUsed,
                'cod_fee'                => 0.00,
                'total_amount'           => (float) $lockedIntent->amount,
                'payment_method'         => 'online',
                'payment_status'         => 'paid',
                'paid_at'                => now(),
                'status'                 => 'confirmed',
                'shipping_name'          => $payload['shipping_name'] ?? $user->name,
                'shipping_email'         => !empty($payload['shipping_email']) ? $payload['shipping_email'] : ($user->email ?? null),
                'shipping_phone'         => $payload['shipping_phone'] ?? $user->mobile_number,
                'shipping_house_no'      => $payload['shipping_house_no'] ?? null,
                'shipping_street'        => $payload['shipping_street'] ?? null,
                'shipping_address'       => $payload['shipping_address'] ?? '',
                'shipping_city'          => $payload['shipping_city'] ?? '',
                'shipping_state'         => $payload['shipping_state'] ?? '',
                'shipping_zip'           => $payload['shipping_zip'] ?? '',
                'shipping_country'       => $payload['shipping_country'] ?? 'India',
                'shipping_latitude'      => $payload['shipping_latitude'] ?? null,
                'shipping_longitude'     => $payload['shipping_longitude'] ?? null,
                'shipping_landmark'      => $payload['shipping_landmark'] ?? null,
                'notes'                  => $payload['notes'] ?? null,
            ]);

            if ($walletAmountUsed > 0) {
                app(\App\Services\WalletService::class)->redeemWalletForOrder($user, $order, $walletAmountUsed);
            }

            Payment::create([
                'order_id'             => $order->id,
                'user_id'              => $user->id,
                'order_number'         => $orderNumber,
                'gateway'              => 'razorpay',
                'gateway_order_id'     => $paymentDetails['gateway_order_id'] ?? $lockedIntent->razorpay_order_id,
                'gateway_payment_id'   => $paymentDetails['gateway_payment_id'] ?? null,
                'amount'               => (float) $lockedIntent->amount,
                'currency'             => 'INR',
                'status'               => 'SUCCESS',
                'payment_method_group' => $paymentDetails['payment_method_group'] ?? 'online',
                'bank_reference'       => $paymentDetails['bank_reference'] ?? ($paymentDetails['gateway_payment_id'] ?? null),
                'payment_time'         => $paymentDetails['payment_time'] ?? now(),
                'gateway_message'      => $paymentDetails['gateway_message'] ?? 'Razorpay Transaction Verified Successfully',
            ]);

            if (!empty($payload['coupon_id'])) {
                $this->couponService->recordUsage((int) $payload['coupon_id'], $user, $order, (float) ($payload['coupon_discount'] ?? 0));
            }

            $totalOrderTax = 0.00;
            foreach ($cartItems as $item) {
                $product = Product::where('id', $item['product_id'])->lockForUpdate()->first();
                $selectedOption = $item['selected_option'] ?? null;
                $qty = (int) $item['quantity'];

                $availStock = $product ? $product->getOptionStock($selectedOption) : 0;
                if (!$product || $availStock < $qty) {
                    throw new Exception("Product " . ($product?->name ?? '#' . $item['product_id']) . " has insufficient stock (Only {$availStock} available).");
                }

                $originalPrice = (float) $product->price;
                $unitPrice = (float) ($item['unit_price'] ?? $originalPrice);
                $offerDiscount = max(0, $originalPrice - $unitPrice);
                $itemTotalPrice = $unitPrice * $qty;

                $taxRate = (float) ($product->tax_rate ?? 18.00);
                $taxableBase = $taxRate > 0 ? ($itemTotalPrice / (1 + ($taxRate / 100))) : $itemTotalPrice;
                $itemTaxAmount = round($itemTotalPrice - $taxableBase, 2);
                $totalOrderTax += $itemTaxAmount;

                $order->items()->create([
                    'product_id'      => $product->id,
                    'product_name'    => $product->name,
                    'original_price'  => $originalPrice,
                    'offer_discount'  => $offerDiscount,
                    'unit_price'      => $unitPrice,
                    'quantity'        => $qty,
                    'total_price'     => $itemTotalPrice,
                    'tax_rate'        => $taxRate,
                    'tax_amount'      => $itemTaxAmount,
                    'selected_option' => $selectedOption,
                ]);

                $stockBefore = $product->stock;
                $stockAfter = max(0, $stockBefore - $qty);

                $order->stockMovements()->create([
                    'product_id'    => $product->id,
                    'movement_type' => MovementType::SALE,
                    'source'        => StockSource::ORDER,
                    'quantity'      => $qty,
                    'stock_before'  => $stockBefore,
                    'stock_after'   => $stockAfter,
                    'notes'         => "Order #{$order->order_number} placed (Online Paid)" . ($selectedOption ? " [Option: {$selectedOption}]" : "") . ".",
                    'created_by'    => null,
                ]);

                $product->reduceOptionStock($selectedOption, $qty);
            }

            $order->update(['tax_amount' => $totalOrderTax]);

            $this->orderService->recordInitialStatus($order);
            $this->fulfillmentService->createInitialFulfillment($order);

            // Clear user's selected cart items directly (works even in stateless webhook)
            $userCart = \App\Models\Cart::where('user_id', $user->id)->first();
            if ($userCart) {
                $userCart->items()->where('is_selected', true)->delete();
            }

            $lockedIntent->update([
                'status'              => 'paid',
                'razorpay_payment_id' => $paymentDetails['gateway_payment_id'] ?? $lockedIntent->razorpay_payment_id,
                'order_id'            => $order->id,
            ]);

            return $order;
        }, 3);

        Session::forget(['use_wallet', 'applied_coupon']);
        $this->dispatchOrderConfirmationNotifications($order);

        return $order;
    }

    /**
     */
    public function confirmOnlinePayment(Order $order, array $paymentData, ?User $user = null): Order
    {
        $resolvedUser = $user ?? $order->user ?? User::findOrFail($order->user_id);
        return $this->markOrderPaid($order, $paymentData, $resolvedUser);
    }

    /**
     * Mark an existing Order as PAID upon verified Razorpay payment callback/webhook.
     */
    public function markOrderPaid(Order $order, array $paymentData, User $user): Order
    {
        return DB::transaction(function () use ($order, $paymentData, $user) {
            // If already marked paid, return idempotent instance
            if ($order->payment_status === 'paid' && $order->status !== 'pending') {
                return $order;
            }

            // 1. Update Order Status
            $order->update([
                'payment_status' => 'paid',
                'status'         => 'confirmed',
            ]);

            // 2. Debit Wallet Balance if used (if not already debited at pending order creation)
            if ((float) $order->wallet_amount_used > 0) {
                $alreadyDebited = \App\Models\WalletTransaction::where('order_id', $order->id)
                    ->where('type', 'DEBIT')
                    ->exists();
                if (!$alreadyDebited) {
                    app(\App\Services\WalletService::class)->redeemWalletForOrder($user, $order, (float) $order->wallet_amount_used);
                }
                Session::forget('use_wallet');
            }

            // 3. Record Coupon Usage
            if ($order->coupon_id) {
                $this->couponService->recordUsage($order->coupon_id, $user, $order, (float) $order->coupon_discount_amount);
            }

            // 4. Update Payment Ledger Entry with Bank UTR & Gateway IDs
            Payment::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'user_id'                => $user->id,
                    'order_number'           => $order->order_number,
                    'gateway'                => $paymentData['gateway'] ?? 'razorpay',
                    'gateway_order_id'       => $paymentData['gateway_order_id'] ?? null,
                    'gateway_payment_id'     => $paymentData['gateway_payment_id'] ?? null,
                    'payment_session_id'     => $paymentData['payment_session_id'] ?? null,
                    'amount'                 => (float) $order->total_amount,
                    'currency'               => 'INR',
                    'status'                 => 'SUCCESS',
                    'payment_method_group'   => $paymentData['payment_method_group'] ?? 'upi',
                    'payment_method_details' => $paymentData['payment_method_details'] ?? null,
                    'bank_reference'         => $paymentData['bank_reference'] ?? null,
                    'payment_time'           => $paymentData['payment_time'] ?? now(),
                    'gateway_message'        => $paymentData['gateway_message'] ?? 'Transaction Successful',
                    'raw_response'           => $paymentData['raw_response'] ?? null,
                ]
            );

            // 5. Deduct Product Stock & Record Movements
            foreach ($order->items as $item) {
                $product = Product::where('id', $item->product_id)->lockForUpdate()->first();
                if ($product) {
                    $stockBefore = $product->stock;
                    $stockAfter = max(0, $stockBefore - $item->quantity);

                    $order->stockMovements()->create([
                        'product_id'    => $product->id,
                        'movement_type' => MovementType::SALE,
                        'source'        => StockSource::ORDER,
                        'quantity'      => $item->quantity,
                        'stock_before'  => $stockBefore,
                        'stock_after'   => $stockAfter,
                        'notes'         => "Prepaid Online Order #{$order->order_number} verified via Payment Gateway (Bank UTR: " . ($paymentData['bank_reference'] ?? 'N/A') . ").",
                        'created_by'    => null,
                    ]);

                    $product->reduceOptionStock($item->selected_option, $item->quantity);
                }
            }

            // 6. Initialize Fulfillment & Status History
            $this->orderService->recordInitialStatus($order);
            $this->fulfillmentService->createInitialFulfillment($order);

            $order->statusHistories()->create([
                'previous_status' => 'pending',
                'current_status'  => 'confirmed',
                'changed_by'      => $user->id,
                'notes'           => "Prepaid Online Order verified via Payment Gateway (Bank UTR: " . ($paymentData['bank_reference'] ?? 'N/A') . ").",
            ]);

            // 7. Clear Selected Cart Items
            $this->cartService->clearSelectedItems();

            return $order;
        }, 3);

        // Fast response: trigger notifications after transaction without blocking user
        $this->dispatchOrderConfirmationNotifications($order);

        return $order;
    }

    /**
     * Mark an online order payment as FAILED or DROPPED.
     */
    public function markOrderPaymentFailed(Order $order, string $reason = 'Payment incomplete or cancelled.'): Order
    {
        return DB::transaction(function () use ($order, $reason) {
            $prevStatus = $order->status;
            $order->update([
                'payment_status' => 'failed',
                'status'         => 'pending',
            ]);

            // Release/Refund wallet amount back to customer if it was debited for this failed order
            if ((float) $order->wallet_amount_used > 0) {
                $debitedTxn = \App\Models\WalletTransaction::where('order_id', $order->id)
                    ->where('type', 'DEBIT')
                    ->first();
                $alreadyRefunded = \App\Models\WalletTransaction::where('order_id', $order->id)
                    ->where('type', 'CREDIT')
                    ->where('source', 'ORDER_REFUND')
                    ->exists();

                if ($debitedTxn && !$alreadyRefunded) {
                    $user = $order->user ?? User::find($order->user_id);
                    if ($user) {
                        $userWallet = app(\App\Services\WalletService::class)->getOrCreateWallet($user);
                        $userWallet->credit(
                            (float) $order->wallet_amount_used,
                            'ORDER_REFUND',
                            "Wallet refund for uncompleted online Order #{$order->order_number}",
                            $order->id
                        );
                    }
                }
            }

            $payment = Payment::where('order_id', $order->id)->latest()->first();
            if ($payment) {
                $payment->update([
                    'status'          => 'FAILED',
                    'gateway_message' => $reason,
                ]);
            }

            $order->statusHistories()->create([
                'previous_status' => $prevStatus,
                'current_status'  => 'pending',
                'changed_by'      => $order->user_id,
                'notes'           => "Payment incomplete: {$reason}",
            ]);

            return $order;
        }, 3);
    }

    /**
     * Convert an unpaid/failed online order to Cash on Delivery (COD).
     */
    public function switchToCod(Order $order, User $user): Order
    {
        return DB::transaction(function () use ($order, $user) {
            if ($order->payment_status === 'paid') {
                throw new Exception("This order is already paid online.");
            }

            // 1. Check COD eligibility, PIN code serviceability & COD availability
            $deliveryService = app(\App\Services\DeliveryService::class);
            $pincodeCheck = $deliveryService->checkServiceability($order->shipping_zip ?? '');
            if (!$pincodeCheck['is_serviceable']) {
                throw new Exception("Delivery is currently unavailable to PIN code {$order->shipping_zip}.");
            }
            $codEligibility = $this->evaluateCodEligibility($user, $pincodeCheck);
            if (!$codEligibility['is_cod_allowed']) {
                throw new Exception($codEligibility['cod_block_message'] ?? "Cash on Delivery (COD) is unavailable. Please retry online payment.");
            }

            // 2. Resolve COD fee and update total amount if switching from prepaid (0.00)
            $newCodFee = (float) ($pincodeCheck['cod_fee'] ?? (float) Setting::get('cod_flat_fee', 40.00));
            $currentCodFee = (float) $order->cod_fee;

            $newTotalAmount = (float) $order->total_amount;
            if ($currentCodFee <= 0 && $newCodFee > 0) {
                $newTotalAmount += $newCodFee;
            }

            // 3. Update Order Mode & Status
            $order->update([
                'payment_method' => 'cod',
                'cod_fee'        => $newCodFee,
                'total_amount'   => $newTotalAmount,
                'payment_status' => 'pending',
                'status'         => 'confirmed',
            ]);

            // 3.1 Debit Wallet Balance if used and not currently debited (or if refunded on failure)
            if ((float) $order->wallet_amount_used > 0) {
                $debitedCount = \App\Models\WalletTransaction::where('order_id', $order->id)->where('type', 'DEBIT')->count();
                $refundedCount = \App\Models\WalletTransaction::where('order_id', $order->id)->where('type', 'CREDIT')->count();

                if ($debitedCount <= $refundedCount) {
                    app(\App\Services\WalletService::class)->redeemWalletForOrder($user, $order, (float) $order->wallet_amount_used);
                }
            }

            // 4. Update Payment Ledger
            Payment::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'user_id'              => $user->id,
                    'order_number'         => $order->order_number,
                    'gateway'              => 'cod',
                    'amount'               => $newTotalAmount,
                    'currency'             => 'INR',
                    'status'               => 'PENDING',
                    'payment_method_group' => 'cod',
                    'gateway_message'      => 'Switched to Cash on Delivery (Pending collection by rider)',
                ]
            );

            // 3. Validate & Deduct Product Stock & Option Stock & Record Movements
            foreach ($order->items as $item) {
                $product = Product::where('id', $item->product_id)->lockForUpdate()->first();
                if ($product) {
                    $availStock = $product->getOptionStock($item->selected_option);
                    if ($availStock < $item->quantity) {
                        throw new Exception("Product {$product->name} has insufficient stock (Only {$availStock} available).");
                    }

                    $stockBefore = $product->stock;
                    $stockAfter = max(0, $stockBefore - $item->quantity);

                    $order->stockMovements()->create([
                        'product_id'    => $product->id,
                        'movement_type' => MovementType::SALE,
                        'source'        => StockSource::ORDER,
                        'quantity'      => $item->quantity,
                        'stock_before'  => $stockBefore,
                        'stock_after'   => $stockAfter,
                        'notes'         => "Order #{$order->order_number} converted to Cash on Delivery (COD)" . ($item->selected_option ? " [Option: {$item->selected_option}]" : "") . ".",
                        'created_by'    => null,
                    ]);

                    $product->reduceOptionStock($item->selected_option, $item->quantity);
                }
            }

            // 4. Initialize Fulfillment
            $this->orderService->recordInitialStatus($order);
            $this->fulfillmentService->createInitialFulfillment($order);

            $order->statusHistories()->create([
                'previous_status' => 'pending',
                'current_status'  => 'confirmed',
                'changed_by'      => $user->id,
                'notes'           => "Customer switched payment method to Cash on Delivery (COD).",
            ]);

            // 5. Clear Selected Cart Items
            $this->cartService->clearSelectedItems();

            return $order;
        }, 3);

        // Fast response: trigger notifications after transaction without blocking user
        $this->dispatchOrderConfirmationNotifications($order);

        return $order;
    }

    public function generateOrderNumber(): string
    {
        return 'SC-' . date('ym') . '-' . strtoupper(bin2hex(random_bytes(2))) . '-' . strtoupper(bin2hex(random_bytes(2)));
    }

    /**
     * Dispatch order confirmation notifications to background queue without blocking checkout.
     */
    protected function dispatchOrderConfirmationNotifications(Order $order): void
    {
        \App\Jobs\SendOrderConfirmationNotificationsJob::dispatch((int) $order->id)->afterCommit();
    }
}