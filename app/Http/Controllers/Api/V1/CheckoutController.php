<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Order;
use App\Models\Pincode;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\CouponService;
use App\Services\LocationiqService;
use App\Services\OrderService;
use App\Services\RazorpayService;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Exception;

class CheckoutController extends BaseApiController
{
    protected CheckoutService $checkoutService;
    protected OrderService $orderService;
    protected CartService $cartService;
    protected CouponService $couponService;
    protected WalletService $walletService;
    protected RazorpayService $razorpayService;

    public function __construct(
        CheckoutService $checkoutService,
        OrderService $orderService,
        CartService $cartService,
        CouponService $couponService,
        WalletService $walletService,
        RazorpayService $razorpayService
    ) {
        $this->checkoutService = $checkoutService;
        $this->orderService = $orderService;
        $this->cartService = $cartService;
        $this->couponService = $couponService;
        $this->walletService = $walletService;
        $this->razorpayService = $razorpayService;
    }

    /**
     * Map configuration and keys from DB / .env (with Multi-Key Pool support & Delivery Time Slots)
     */
    public function getMapConfig(): JsonResponse
    {
        $activeKey = LocationiqService::getActiveKey() ?: Setting::get('locationiq_api_key', config('services.locationiq.key', env('LOCATIONIQ_API_KEY', '')));
        $allActiveKeys = LocationiqService::getActiveKeys();

        return $this->sendResponse([
            'locationiq_key'      => $activeKey,
            'locationiq_keys'     => !empty($allActiveKeys) ? $allActiveKeys : (!empty($activeKey) ? [$activeKey] : []),
            'default_lat'         => 12.971599,
            'default_lng'         => 77.594566,
            'delivery_time_slots' => [
                'home' => [
                    'badge'        => 'Home Delivery',
                    'window'       => '7:00 AM – 9:00 PM (All Days & Evenings)',
                    'default_slot' => 'Anytime (7 AM - 9 PM)',
                    'slots'        => [
                        'Anytime (7 AM - 9 PM)',
                        'Morning (7 AM - 12 PM)',
                        'Afternoon (12 PM - 5 PM)',
                        'Evening (5 PM - 9 PM)',
                    ],
                ],
                'work' => [
                    'badge'        => 'Office Delivery',
                    'window'       => '10:00 AM – 6:00 PM (Mon – Sat)',
                    'default_slot' => 'Office Hours (10 AM - 6 PM)',
                    'slots'        => [
                        'Office Hours (10 AM - 6 PM)',
                        'First Half (10 AM - 2 PM)',
                        'Second Half (2 PM - 6 PM)',
                    ],
                ],
                'other' => [
                    'badge'        => 'Other Location',
                    'window'       => '9:00 AM – 8:00 PM',
                    'default_slot' => 'Anytime (9 AM - 8 PM)',
                    'slots'        => [
                        'Anytime (9 AM - 8 PM)',
                        'Morning / Day (9 AM - 2 PM)',
                        'Afternoon / Evening (2 PM - 8 PM)',
                    ],
                ],
            ],
        ], 'Map and delivery configuration loaded successfully.');
    }

    /**
     * Pincode Serviceability & COD Fee Checker Endpoint.
     */
    public function checkPincode(Request $request): JsonResponse
    {
        $request->validate([
            'pincode' => 'required|string|size:6',
        ]);

        $deliveryService = app(\App\Services\DeliveryService::class);
        $result = $deliveryService->checkServiceability($request->pincode);

        if (!$result['is_serviceable']) {
            return $this->sendResponse([
                'is_serviceable' => false,
                'pincode'        => $request->pincode,
                'city'           => $result['city'] ?? null,
                'state'          => $result['state'] ?? null,
                'message'        => $result['message'] ?? 'Sorry, delivery is currently unavailable to this PIN code.',
            ], $result['message'] ?? 'Sorry, delivery is currently unavailable to this PIN code.');
        }

        $estimatedText = $result['estimated_delivery'] ?? (($result['delivery_days'] ?? 3) . ' Business Days');
        $codEligibility = $this->checkoutService->evaluateCodEligibility($request->user(), $result);
        $isCodAllowed = (bool) $codEligibility['is_cod_allowed'];

        return $this->sendResponse([
            'is_serviceable'     => true,
            'pincode'            => $result['pincode'],
            'city'               => $result['city'],
            'state'              => $result['state'],
            'location_text'      => $result['location_text'],
            'is_cod_allowed'     => $isCodAllowed,
            'is_cod_available'   => $isCodAllowed,
            'cod_block_code'     => $codEligibility['cod_block_code'],
            'cod_block_message'  => $codEligibility['cod_block_message'],
            'cod_fee'            => $isCodAllowed ? (float) $result['cod_fee'] : 0.00,
            'delivery_charge'    => (float) $result['delivery_charge'],
            'free_shipping_min'  => (float) $result['free_shipping_min'],
            'delivery_days'      => (int) $result['delivery_days'],
            'estimated_delivery' => $estimatedText,
            'estimated_days'     => $estimatedText,
            'message'            => $result['message'],
        ], $result['message'] ?? 'PIN code is serviceable.');
    }

    /**
     * Validate Checkout Summary & Apply Coupon / Wallet.
     */
    public function validateCheckout(Request $request): JsonResponse
    {
        $user = $request->user();
        $cart = $this->cartService->getSelectedCart();

        if ($cart->items->isEmpty()) {
            return $this->sendError('Your cart has no items selected for checkout.', [], 400);
        }

        $stockValidation = $this->cartService->validateSelectedItemsStock();
        if (!$stockValidation['valid']) {
            return $this->sendError($stockValidation['message'], $stockValidation, 422);
        }

        $subtotal = (float) $this->cartService->subtotal();
        $freeShippingMin = (float) Setting::get('free_shipping_min', 499);
        $pincode = $request->input('shipping_pincode') ?: $request->input('shipping_zip');

        $isGlobalCodEnabled = (Setting::get('enable_cod', '1') === '1');
        $deliveryCharge = 0.00;
        $codFee = 0.00;
        $isServiceable = false;
        $isCodAllowed = $isGlobalCodEnabled;
        $estimatedDelivery = null;
        $deliveryDays = null;
        $pincodeCity = null;
        $pincodeState = null;
        $pincodeMessage = null;

        $pinCheck = null;
        if ($pincode) {
            $deliveryService = app(\App\Services\DeliveryService::class);
            $pinCheck = $deliveryService->checkServiceability((string) $pincode);
            $isServiceable = (bool) ($pinCheck['is_serviceable'] ?? false);
            $pincodeCity = $pinCheck['city'] ?? null;
            $pincodeState = $pinCheck['state'] ?? null;
            $pincodeMessage = $pinCheck['message'] ?? null;

            if ($isServiceable) {
                $freeShippingMin = (float) ($pinCheck['free_shipping_min'] ?? $freeShippingMin);
                $rawDeliveryCharge = (float) ($pinCheck['delivery_charge'] ?? 0.00);
                $deliveryCharge = ($subtotal >= $freeShippingMin) ? 0.00 : $rawDeliveryCharge;
                $estimatedDelivery = $pinCheck['estimated_delivery'] ?? null;
                $deliveryDays = isset($pinCheck['delivery_days']) ? (int) $pinCheck['delivery_days'] : null;
            }
        }

        $codEligibility = $this->checkoutService->evaluateCodEligibility($user, $pinCheck);
        $isCodAllowed = (bool) $codEligibility['is_cod_allowed'];
        $codFee = ($isCodAllowed && $pinCheck) ? (float) ($pinCheck['cod_fee'] ?? 0.00) : 0.00;

        // Coupon Handling
        $couponCode = $request->input('coupon_code');
        $couponDiscount = 0.00;
        $couponMessage = null;

        if ($couponCode) {
            try {
                $coupon = $this->couponService->validateCoupon($couponCode, $user, $subtotal);
                $couponDiscount = (float) $this->couponService->calculateDiscount($coupon, $subtotal);
                $couponMessage = "Coupon '{$couponCode}' applied successfully (-₹{$couponDiscount}).";
            } catch (Exception $e) {
                return $this->sendError($e->getMessage(), [], 422);
            }
        }

        // Wallet Balance
        $wallet = $this->walletService->getOrCreateWallet($user);
        $isWalletFrozen = ($wallet && $wallet->status === 'frozen');
        $walletBalance = ($wallet && !$isWalletFrozen) ? (float) $wallet->balance : 0.00;
        $useWallet = (!$isWalletFrozen) && (bool) $request->input('use_wallet', false);

        $netSubtotal = max(0, $subtotal - $couponDiscount);
        $walletUsed = 0.00;

        if ($useWallet && $walletBalance > 0) {
            $walletUsed = WalletService::calculateUsableWalletAmount($walletBalance, $netSubtotal);
        }

        $grandTotal = max(0, $netSubtotal - $walletUsed) + $deliveryCharge;

        // Calculate Total MRP, Offer Discount, and Total Savings (matching Web CheckoutController)
        $totalMrp = 0.00;
        $totalDiscount = 0.00;
        foreach ($cart->items as $item) {
            $product = $item->product;
            $unitPrice = (float) $item->unit_price;
            $originalPrice = (float) ($product ? $product->price : $unitPrice);
            if ($originalPrice < $unitPrice) {
                $originalPrice = $unitPrice;
            }
            $mrp = (float) ($product && $product->mrp && (float) $product->mrp > 0
                ? $product->mrp
                : ($originalPrice > 0 ? $originalPrice : ($unitPrice > 0 ? round($unitPrice * 1.25, 2) : 0)));
            if ($mrp < $unitPrice) {
                $mrp = $unitPrice;
            }
            $totalMrp += round($mrp * $item->quantity, 2);
            if ($mrp > $unitPrice) {
                $totalDiscount += ($mrp - $unitPrice) * $item->quantity;
            }
        }
        $totalDiscount = round($totalDiscount, 2);
        $totalSavings = round($totalDiscount + $couponDiscount + $walletUsed, 2);

        // Fetch Active Available Coupons with Eligibility & Savings (matching Web CheckoutController)
        $availableCoupons = \App\Models\Coupon::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()->startOfDay());
            })
            ->get()
            ->map(function ($c) use ($user, $subtotal, $cart) {
                $discType = is_object($c->discount_type) ? $c->discount_type->value : (string) $c->discount_type;
                try {
                    $this->couponService->validateCoupon($c->code, $user, $subtotal, $cart);
                    $isEligible = true;
                    $reason = null;
                    $calcDiscount = (float) $this->couponService->calculateDiscount($c, $subtotal);
                } catch (Exception $e) {
                    $isEligible = false;
                    $reason = $e->getMessage();
                    $calcDiscount = 0.0;
                }

                return [
                    'id'                      => $c->id,
                    'code'                    => $c->code,
                    'name'                    => $c->name,
                    'description'             => $c->description,
                    'discount_type'           => $discType,
                    'discount_value'          => (float) $c->discount_value,
                    'minimum_order_amount'    => (float) $c->minimum_order_amount,
                    'maximum_discount_amount' => $c->maximum_discount_amount ? (float) $c->maximum_discount_amount : null,
                    'is_eligible'             => $isEligible,
                    'ineligibility_reason'    => $reason,
                    'calculated_discount'     => round($calcDiscount, 2),
                ];
            })
            ->values();

        return $this->sendResponse([
            'total_mrp'               => round($totalMrp, 2),
            'total_discount'          => round($totalDiscount, 2),
            'offer_discount'          => round($totalDiscount, 2),
            'total_savings'           => round($totalSavings, 2),
            'subtotal'                => round($subtotal, 2),
            'coupon_code'             => $couponCode,
            'coupon_discount'         => round($couponDiscount, 2),
            'coupon_message'          => $couponMessage,
            'is_serviceable'          => $isServiceable,
            'pincode'                 => $pincode,
            'city'                    => $pincodeCity,
            'state'                   => $pincodeState,
            'pincode_message'         => $pincodeMessage,
            'is_cod_allowed'          => $isCodAllowed,
            'cod_block_code'          => $codEligibility['cod_block_code'],
            'cod_block_message'       => $codEligibility['cod_block_message'],
            'estimated_delivery'      => $estimatedDelivery,
            'estimated_days'          => $estimatedDelivery,
            'delivery_days'           => $deliveryDays,
            'free_shipping_min'       => $freeShippingMin,
            'delivery_charge'         => round($deliveryCharge, 2),
            'cod_fee'                 => round($codFee, 2),
            'is_wallet_frozen'        => $isWalletFrozen,
            'wallet_balance'          => round($walletBalance, 2),
            'wallet_max_usage_percentage' => WalletService::getMaxUsagePercentage(),
            'wallet_amount_used'      => round($walletUsed, 2),
            'grand_total'             => round($grandTotal, 2),
            'grand_total_with_cod'    => round($grandTotal + $codFee, 2),
            'item_count'              => $cart->items->count(),
            'available_coupons'       => $availableCoupons,
        ], 'Checkout validation successful.');
    }

    /**
     * Apply Coupon Code Endpoint.
     */
    public function applyCoupon(Request $request): JsonResponse
    {
        $request->validate([
            'coupon_code' => 'required|string|max:50',
        ]);

        $user = $request->user();
        $cart = $this->cartService->getCart();
        $subtotal = (float) $this->cartService->subtotal();

        $primaryAddress = $user ? $user->addresses()->first() : null;
        $shippingData = [
            'shipping_phone'   => $request->shipping_phone ?? ($user?->mobile_number ?? null),
            'shipping_address' => $request->shipping_address ?? ($primaryAddress?->address ?? null),
            'shipping_zip'     => $request->shipping_zip ?? ($primaryAddress?->zip ?? null),
        ];

        try {
            $coupon = $this->couponService->validateCoupon($request->coupon_code, $user, $subtotal, $cart, $shippingData);
            $discount = (float) $this->couponService->calculateDiscount($coupon, $subtotal);

            return $this->sendResponse([
                'code'            => $coupon->code,
                'discount_amount' => round($discount, 2),
                'discount_type'   => $coupon->discount_type,
                'discount_value'  => (float) $coupon->discount_value,
            ], "Coupon '{$coupon->code}' applied successfully!");
        } catch (\Illuminate\Database\QueryException | \PDOException $e) {
            \Log::error('Payment verification DB error: ' . $e->getMessage());
            return $this->sendError('Unable to verify payment right now. Please try again.', [], 500);
        } catch (Exception $e) {
            \Log::warning('Payment verification failed: ' . $e->getMessage());
            $msg = str_contains($e->getMessage(), 'SQLSTATE') ? 'Unable to verify payment right now. Please try again.' : $e->getMessage();
            return $this->sendError($msg, [], 422);
        }
    }

    /**
     * Place Order Endpoint (Handles both COD and Online Razorpay checkout).
     */
    public function placeOrder(Request $request): JsonResponse
    {
        $user = $request->user();

        // Normalize inputs from mobile Flutter app
        $request->merge([
            'payment_method'   => strtolower($request->input('payment_method', 'cod')),
            'shipping_pincode' => $request->input('shipping_pincode') ?: $request->input('shipping_zip'),
        ]);

        $validated = $request->validate([
            'shipping_name'       => 'required|string|max:255',
            'shipping_phone'      => 'required|string|max:15',
            'shipping_email'      => 'nullable|email|max:255',
            'shipping_address'    => 'required|string|max:500',
            'shipping_city'       => 'required|string|max:100',
            'shipping_state'      => 'required|string|max:100',
            'shipping_pincode'    => 'required|string|size:6',
            'payment_method'      => 'required|string|in:cod,online',
            'use_wallet'          => 'nullable|boolean',
            'coupon_code'         => 'nullable|string',
            'notes'               => 'nullable|string|max:500',
            'preferred_time_slot' => 'nullable|string|max:100',
        ]);

        // Auto-merge preferred_time_slot into notes if passed separately by Mobile app
        $timeSlot = trim((string) $request->input('preferred_time_slot'));
        $rawNotes = trim((string) ($validated['notes'] ?? ''));
        if (!empty($timeSlot)) {
            $slotPrefix = "[Time: {$timeSlot}]";
            if (!empty($rawNotes) && !str_starts_with($rawNotes, '[Time:')) {
                $validated['notes'] = "{$slotPrefix} {$rawNotes}";
            } elseif (empty($rawNotes)) {
                $validated['notes'] = $slotPrefix;
            }
        }

        // Standardize shipping PIN code for checkout service
        $validated['shipping_zip'] = $validated['shipping_pincode'];
        $validated['shipping_country'] = $request->input('shipping_country', 'India');
        $validated['shipping_email'] = !empty($validated['shipping_email'])
            ? $validated['shipping_email']
            : ($user->email ?? 'customer@shopcalm.in');

        $checkoutLock = Cache::lock("checkout_lock:user:{$user->id}", 15);
        if (!$checkoutLock->get()) {
            return $this->sendError('Your order is already being processed. Please wait a moment.', [], 429);
        }

        try {
            // Auto-retire any stale uncompleted pending order so checkout is 100% seamless without 422 traps
            $pendingOrder = $this->checkoutService->getActivePendingOrder($user);
            if ($pendingOrder && $pendingOrder->payment_status !== 'paid') {
                $this->checkoutService->cancelStalePendingOrder($pendingOrder, 'Superseded by new mobile checkout attempt.');
            }

            if ($validated['payment_method'] === 'cod') {
                $pincodeCheck = app(\App\Services\DeliveryService::class)->checkServiceability($validated['shipping_zip']);
                if (!$pincodeCheck['is_serviceable']) {
                    return $this->sendError($pincodeCheck['message'] ?? "Delivery is currently unavailable to PIN code {$validated['shipping_zip']}.", [], 422);
                }
                $codEligibility = $this->checkoutService->evaluateCodEligibility($user, $pincodeCheck);
                if (!$codEligibility['is_cod_allowed']) {
                    return $this->sendError(
                        $codEligibility['cod_block_message'] ?? "Cash on Delivery (COD) is unavailable. Please select Online Payment.",
                        ['cod_block_code' => $codEligibility['cod_block_code']],
                        422
                    );
                }

                // Cash on Delivery Direct Confirmation
                $order = $this->checkoutService->placeOrder($validated);

                return $this->sendResponse([
                    'order'          => $order,
                    'order_id'       => (int) $order->id,
                    'order_number'   => $order->order_number,
                    'status'         => $order->status,
                    'total_amount'   => (float) $order->total_amount,
                    'payment_method' => $order->payment_method,
                    'payment_status' => $order->payment_status,
                    'created_at'     => $order->created_at->format('Y-m-d H:i:s'),
                ], 'Order placed successfully via Cash on Delivery.', 201);

            } else {
                // Check if ShopCalm Wallet covers 100% of the order amount
                $cart = $this->cartService->getSelectedCart();
                if ($cart->items->isEmpty()) {
                    return $this->sendError('Your cart has no items selected for checkout.', [], 422);
                }

                $subtotalAmount = (float) $this->cartService->subtotal();
                $discountAmount = 0.0;
                if (!empty($validated['coupon_code'])) {
                    $coupon = $this->couponService->validateCoupon($validated['coupon_code'], $user, $subtotalAmount);
                    $discountAmount = (float) $this->couponService->calculateDiscount($coupon, $subtotalAmount);
                }
                $offerDiscount = (float) app(\App\Services\OfferService::class)->calculateCheckoutOfferDiscount($cart);
                $pincodeCheck = app(\App\Services\DeliveryService::class)->checkServiceability($validated['shipping_zip']);
                if (!$pincodeCheck['is_serviceable']) {
                    return $this->sendError($pincodeCheck['message'] ?? "Delivery is currently unavailable to PIN code {$validated['shipping_zip']}.", [], 422);
                }
                $freeShippingMin = (float) Setting::get('free_shipping_min', 499);
                $shippingFee = ($subtotalAmount >= $freeShippingMin) ? 0.00 : (float) ($pincodeCheck['delivery_charge'] ?? 0.00);
                $netSubtotalAmount = max(0, $subtotalAmount - $discountAmount - $offerDiscount);
                $useWallet = !empty($validated['use_wallet']);
                $userWallet = $this->walletService->getOrCreateWallet($user);
                $walletBalance = ($userWallet && $userWallet->status === 'active') ? (float) $userWallet->balance : 0.00;
                $usableWallet = ($useWallet && $walletBalance > 0)
                    ? WalletService::calculateUsableWalletAmount($walletBalance, $netSubtotalAmount)
                    : 0.00;
                $finalPayableAmount = max(0, $netSubtotalAmount - $usableWallet) + $shippingFee;

                if ($finalPayableAmount <= 0.00) {
                    $order = $this->checkoutService->placeOrder($validated);

                    return $this->sendResponse([
                        'order'          => $order,
                        'order_id'       => (int) $order->id,
                        'order_number'   => $order->order_number,
                        'status'         => $order->status,
                        'total_amount'   => 0.0,
                        'payment_method' => 'wallet',
                        'payment_status' => 'paid',
                        'created_at'     => $order->created_at->format('Y-m-d H:i:s'),
                    ], 'Order paid via ShopCalm Wallet and confirmed!', 201);
                }

                // Online Payment Flow: Create PaymentIntent + Razorpay Gateway Order (ZERO DB rows in `orders` until paid)
                $intent = $this->checkoutService->createOnlinePaymentIntent($validated, $user);

                try {
                    $rzpOrder = $this->razorpayService->createRazorpayOrder(
                        $intent->intent_reference,
                        (float) $intent->amount,
                        [
                            'intent_id' => (string) $intent->id,
                            'customer'  => $user->name ?? $validated['shipping_name'],
                        ]
                    );
                } catch (Exception $e) {
                    $intent->update([
                        'status'         => 'failed',
                        'failure_reason' => $e->getMessage(),
                    ]);
                    throw $e;
                }

                $intent->update([
                    'razorpay_order_id' => $rzpOrder['razorpay_order_id'] ?? null,
                ]);

                return $this->sendResponse([
                    'intent_id'         => (int) $intent->id,
                    'order_id'          => null,
                    'order_number'      => $intent->intent_reference,
                    'status'            => 'pending',
                    'total_amount'      => (float) $intent->amount,
                    'payment_method'    => 'online',
                    'payment_status'    => 'pending',
                    'razorpay'          => [
                        'key_id'            => $this->razorpayService->getKeyId(),
                        'razorpay_order_id' => $rzpOrder['razorpay_order_id'] ?? null,
                        'amount'            => $rzpOrder['amount'] ?? ((int) round($intent->amount * 100)),
                        'currency'          => 'INR',
                        'name'              => Setting::get('store_name', 'ShopCalm'),
                        'description'       => "Checkout #{$intent->intent_reference}",
                        'prefill'           => [
                            'name'    => $user->name ?? $validated['shipping_name'],
                            'email'   => $user->email ?? $validated['shipping_email'],
                            'contact' => $validated['shipping_phone'],
                        ],
                    ],
                ], 'Razorpay payment initialized. Proceed to native checkout sheet.', 201);
            }
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), [], 400);
        } catch (\RuntimeException $e) {
            $code = in_array($e->getCode(), [400, 401, 500], true) ? $e->getCode() : 500;
            return $this->sendError($e->getMessage(), [], $code);
        } catch (\Illuminate\Database\QueryException | \PDOException $e) {
            \Log::error('Payment verification DB error: ' . $e->getMessage());
            return $this->sendError('Unable to verify payment right now. Please try again.', [], 500);
        } catch (Exception $e) {
            \Log::warning('Payment verification failed: ' . $e->getMessage());
            $msg = str_contains($e->getMessage(), 'SQLSTATE') ? 'Unable to verify payment right now. Please try again.' : $e->getMessage();
            return $this->sendError($msg, [], 422);
        } finally {
            $checkoutLock->release();
        }
    }

    /**
     * Standard Create Order Endpoint: POST /api/create-order
     * Expects { amount (paise >= 100), currency, receipt }
     */
    public function createRazorpayOrder(Request $request): JsonResponse
    {
        $amount = $request->input('amount');
        if ($amount === null || !is_numeric($amount) || (int) $amount < 100) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid amount. Minimum order amount is 100 paise (INR 1.00).',
            ], 400);
        }

        $currency = (string) $request->input('currency', 'INR');
        $receipt = (string) $request->input('receipt', 'rcpt_' . uniqid());
        $notes = is_array($request->input('notes')) ? $request->input('notes') : [];

        try {
            $rzpOrder = $this->razorpayService->createOrderFromPaise(
                (int) $amount,
                $currency,
                $receipt,
                $notes
            );

            return response()->json([
                'success'           => true,
                'order_id'          => $rzpOrder['order_id'],
                'razorpay_order_id' => $rzpOrder['razorpay_order_id'],
                'amount'            => $rzpOrder['amount'],
                'currency'          => $rzpOrder['currency'],
                'receipt'           => $rzpOrder['receipt'],
                'key_id'            => $this->razorpayService->getKeyId(),
            ], 200);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        } catch (\RuntimeException $e) {
            $status = in_array($e->getCode(), [400, 401, 500], true) ? $e->getCode() : 500;
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);
        } catch (Exception $e) {
            \Log::error('Razorpay order creation failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Unable to start payment right now. Please try again.',
            ], 500);
        }
    }

    /**
     * Verify Razorpay Payment Signature Endpoint: POST /api/verify-payment & POST /api/v1/checkout/verify-payment
     * Algorithm: HMAC-SHA256(order_id + "|" + payment_id, KEY_SECRET)
     */
    public function verifyPayment(Request $request): JsonResponse
    {
        $razorpayOrderId = (string) $request->input('razorpay_order_id', '');
        $razorpayPaymentId = (string) $request->input('razorpay_payment_id', '');
        $razorpaySignature = (string) $request->input('razorpay_signature', '');

        if ($razorpayOrderId === '' || $razorpayPaymentId === '' || $razorpaySignature === '') {
            return $this->sendError('Missing required payment verification fields (razorpay_order_id, razorpay_payment_id, razorpay_signature).', [], 400);
        }

        // Verify cryptographic signature first (do NOT mark as paid on mismatch)
        $isValid = $this->razorpayService->verifyPaymentSignature(
            $razorpayOrderId,
            $razorpayPaymentId,
            $razorpaySignature
        );

        if (!$isValid) {
            return $this->sendError('Payment signature verification failed.', [], 400);
        }

        $paymentData = [
            'gateway'              => 'razorpay',
            'gateway_order_id'     => $razorpayOrderId,
            'gateway_payment_id'   => $razorpayPaymentId,
            'payment_method_group' => 'online',
            'bank_reference'       => $razorpayPaymentId,
            'payment_time'         => now(),
            'gateway_message'      => 'Payment Verified Successfully via Razorpay Standard Checkout',
        ];

        // 1. New PaymentIntent flow (Order created ONLY after payment verified)
        $intent = $request->filled('intent_id') && is_numeric($request->input('intent_id'))
            ? \App\Models\PaymentIntent::find((int) $request->input('intent_id'))
            : \App\Models\PaymentIntent::where('razorpay_order_id', $razorpayOrderId)->first();

        if ($intent) {
            if ($request->user() && (int) $intent->user_id !== (int) $request->user()->id) {
                return $this->sendError('Unauthorized access to this payment intent.', [], 403);
            }

            try {
                $confirmedOrder = $this->checkoutService->finalizePaidOnlineIntent($intent, $paymentData);

                return $this->sendResponse([
                    'verified'       => true,
                    'order_id'       => (int) $confirmedOrder->id,
                    'order_number'   => $confirmedOrder->order_number,
                    'status'         => $confirmedOrder->status,
                    'payment_status' => $confirmedOrder->payment_status,
                    'total_amount'   => (float) $confirmedOrder->total_amount,
                    'confirmed_at'   => now()->format('Y-m-d H:i:s'),
                ], 'Payment verified successfully! Your order is confirmed.');
            } catch (Exception $e) {
                return $this->sendError($e->getMessage(), [], 422);
            }
        }

        // 2. Fallback for legacy / retryPayment existing Orders
        $order = null;
        if ($request->filled('order_id') && is_numeric($request->input('order_id'))) {
            $order = Order::find((int) $request->input('order_id'));
        }
        if (!$order) {
            $paymentRecord = \App\Models\Payment::where('gateway_order_id', $razorpayOrderId)->latest()->first();
            if ($paymentRecord) {
                $order = $paymentRecord->order;
            }
        }

        if (!$order) {
            return $this->sendResponse([
                'verified'            => true,
                'razorpay_order_id'   => $razorpayOrderId,
                'razorpay_payment_id' => $razorpayPaymentId,
            ], 'Payment signature verified successfully.');
        }

        $user = $request->user() ?? $order->user;
        if ($request->user() && (int) $order->user_id !== (int) $request->user()->id) {
            return $this->sendError('Unauthorized access to this order.', [], 403);
        }

        try {
            $confirmedOrder = $this->checkoutService->markOrderPaid($order, $paymentData, $user);

            return $this->sendResponse([
                'verified'       => true,
                'order_id'       => (int) $confirmedOrder->id,
                'order_number'   => $confirmedOrder->order_number,
                'status'         => $confirmedOrder->status,
                'payment_status' => $confirmedOrder->payment_status,
                'total_amount'   => (float) $confirmedOrder->total_amount,
                'confirmed_at'   => now()->format('Y-m-d H:i:s'),
            ], 'Payment verified successfully! Your order is confirmed.');
        } catch (\Illuminate\Database\QueryException | \PDOException $e) {
            \Log::error('Payment verification DB error: ' . $e->getMessage());
            return $this->sendError('Unable to verify payment right now. Please try again.', [], 500);
        } catch (Exception $e) {
            \Log::warning('Payment verification failed: ' . $e->getMessage());
            $msg = str_contains($e->getMessage(), 'SQLSTATE') ? 'Unable to verify payment right now. Please try again.' : $e->getMessage();
            return $this->sendError($msg, [], 422);
        }
    }

    /**
     * Switch Failed Online Payment Order to COD.
     */
    public function switchToCod(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();

        if ((int)$order->user_id !== (int)$user->id) {
            return $this->sendError('Unauthorized access to this order.', [], 403);
        }

        if (!in_array($order->payment_status, ['failed', 'pending'])) {
            return $this->sendError('This order cannot be switched to COD.', [], 400);
        }

        if (Setting::get('enable_cod', '1') !== '1') {
            return $this->sendError("Cash on Delivery (COD) is currently disabled by store management. Please select Online Payment.", [], 422);
        }

        $shippingZip = $order->shipping_zip ?? $order->shipping_pincode;
        if (!empty($shippingZip)) {
            $pincodeCheck = app(\App\Services\DeliveryService::class)->checkServiceability($shippingZip);
            if (empty($pincodeCheck['is_cod_available'])) {
                return $this->sendError("Cash on Delivery (COD) is not available for PIN code {$shippingZip}.", [], 422);
            }
        }

        try {
            $confirmedOrder = $this->checkoutService->switchToCod($order, $user);

            return $this->sendResponse([
                'order_id'       => (int) $confirmedOrder->id,
                'order_number'   => $confirmedOrder->order_number,
                'status'         => $confirmedOrder->status,
                'payment_method' => 'cod',
                'total_amount'   => (float) $confirmedOrder->total_amount,
            ], 'Order switched to Cash on Delivery & confirmed.');
        } catch (\Illuminate\Database\QueryException | \PDOException $e) {
            \Log::error('Payment verification DB error: ' . $e->getMessage());
            return $this->sendError('Unable to verify payment right now. Please try again.', [], 500);
        } catch (Exception $e) {
            \Log::warning('Payment verification failed: ' . $e->getMessage());
            $msg = str_contains($e->getMessage(), 'SQLSTATE') ? 'Unable to verify payment right now. Please try again.' : $e->getMessage();
            return $this->sendError($msg, [], 422);
        }
    }

    /**
     * Retry an unpaid/failed online order.
     * Generates a fresh gateway order reference via Razorpay for the EXACT same order.
     */
    public function retryPayment(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();

        if ((int)$order->user_id !== (int)$user->id) {
            return $this->sendError('Unauthorized access to this order.', [], 403);
        }

        if ($order->status === 'cancelled') {
            return $this->sendError('This order has been cancelled and cannot be retried.', [], 422);
        }

        if ($order->payment_status === 'paid') {
            return $this->sendResponse([
                'order_id'       => (int) $order->id,
                'order_number'   => $order->order_number,
                'status'         => $order->status,
                'payment_status' => 'paid',
                'already_paid'   => true,
            ], 'Order is already paid.');
        }

        try {
            $rzpOrder = $this->razorpayService->createRazorpayOrder(
                $order->order_number,
                (float) $order->total_amount,
                [
                    'user_id'  => (string) $user->id,
                    'order_id' => (string) $order->id,
                    'customer' => $user->name ?? $order->shipping_name,
                ]
            );

            $rzpOrderId = $rzpOrder['razorpay_order_id'] ?? $rzpOrder['id'] ?? null;

            Payment::create([
                'order_id'             => $order->id,
                'user_id'              => $user->id,
                'order_number'         => $order->order_number,
                'gateway'              => 'razorpay',
                'gateway_order_id'     => $rzpOrderId,
                'amount'               => (float) $order->total_amount,
                'currency'             => 'INR',
                'status'               => 'PENDING',
                'payment_method_group' => 'online',
                'gateway_message'      => 'Payment retry initiated via Razorpay.',
            ]);

            return $this->sendResponse([
                'order_id'          => (int) $order->id,
                'order_number'      => $order->order_number,
                'status'            => $order->status,
                'total_amount'      => (float) $order->total_amount,
                'payment_method'    => 'online',
                'payment_status'    => 'pending',
                'razorpay'          => [
                    'key_id'            => $this->razorpayService->getKeyId(),
                    'razorpay_order_id' => $rzpOrderId,
                    'amount'            => $rzpOrder['amount'] ?? ((int) round($order->total_amount * 100)),
                    'currency'          => 'INR',
                    'name'              => Setting::get('store_name', 'ShopCalm'),
                    'description'       => "Order #{$order->order_number}",
                    'prefill'           => [
                        'name'    => $user->name ?? $order->shipping_name,
                        'email'   => $user->email ?? $order->shipping_email,
                        'contact' => $order->shipping_phone,
                    ],
                ],
            ], 'Razorpay payment retry initialized.');
        } catch (\Illuminate\Database\QueryException | \PDOException $e) {
            \Log::error('Payment verification DB error: ' . $e->getMessage());
            return $this->sendError('Unable to verify payment right now. Please try again.', [], 500);
        } catch (Exception $e) {
            \Log::warning('Payment verification failed: ' . $e->getMessage());
            $msg = str_contains($e->getMessage(), 'SQLSTATE') ? 'Unable to verify payment right now. Please try again.' : $e->getMessage();
            return $this->sendError($msg, [], 422);
        }
    }
}
