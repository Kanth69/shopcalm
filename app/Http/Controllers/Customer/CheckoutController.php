<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\PlaceOrderRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\CouponService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

class CheckoutController extends Controller
{
    protected $cartService;
    protected $checkoutService;
    protected $couponService;

    public function __construct(CartService $cartService, CheckoutService $checkoutService, CouponService $couponService)
    {
        $this->cartService = $cartService;
        $this->checkoutService = $checkoutService;
        $this->couponService = $couponService;
    }

    /**
     * Unified, Single-Source-of-Truth calculation for checkout totals.
     */
    private function calculateCheckoutTotals($cart, ?User $user, ?string $shippingZip = null): array
    {
        $subtotal = $this->cartService->subtotal();

        $totalMrp = $cart->items->sum(function ($item) {
            return $item->quantity * ($item->product->price ?? $item->unit_price);
        });
        $totalDiscount = max(0, $totalMrp - $subtotal);

        $couponCode = Session::get('applied_coupon');
        $discountAmount = 0;
        $couponError = null;

        if ($couponCode) {
            try {
                $coupon = $this->couponService->validateCoupon($couponCode, $user, $subtotal, $cart);
                $discountAmount = $this->couponService->calculateDiscount($coupon, $subtotal);
            } catch (\Exception $e) {
                Session::forget('applied_coupon');
                $couponError = $e->getMessage();
                $couponCode = null;
            }
        }

        $offerDiscount = app(\App\Services\OfferService::class)->calculateCheckoutOfferDiscount($cart);

        // Active Address Shipping Fee & COD Handling Fee
        $deliveryService = app(\App\Services\DeliveryService::class);
        $freeShippingMin = (float) \App\Models\Setting::get('free_shipping_min', 499);
        $defaultShippingFee = (float) \App\Models\Setting::get('default_shipping_fee', 40.00);
        $shippingFee = ($subtotal >= $freeShippingMin) ? 0.00 : $defaultShippingFee;
        $resolvedCodFee = (float) \App\Models\Setting::get('cod_flat_fee', 40.00);

        if ($shippingZip) {
            $pincodeCheck = $deliveryService->checkServiceability($shippingZip);
            if ($pincodeCheck['is_serviceable']) {
                $freeMin = (float) ($pincodeCheck['free_shipping_min'] ?? $freeShippingMin);
                $shippingFee = ($subtotal >= $freeMin) ? 0.00 : (float) ($pincodeCheck['delivery_charge'] ?? $defaultShippingFee);
                $resolvedCodFee = (float) ($pincodeCheck['cod_fee'] ?? $resolvedCodFee);
            }
        }

        $netSubtotal = max(0, $subtotal - $discountAmount - $offerDiscount);

        $userWallet = $user ? app(\App\Services\WalletService::class)->getOrCreateWallet($user) : null;
        $isWalletFrozen = ($userWallet && $userWallet->status === 'frozen');
        $useWallet = Session::get('use_wallet', false);

        if ($isWalletFrozen) {
            Session::forget('use_wallet');
            $useWallet = false;
        }

        $walletBalance = ($userWallet && !$isWalletFrozen) ? (float) $userWallet->balance : 0.00;
        $walletDiscount = 0.00;

        if ($useWallet && $walletBalance > 0) {
            $walletDiscount = \App\Services\WalletService::calculateUsableWalletAmount($walletBalance, $netSubtotal);
        }

        $grandTotal = max(0, $netSubtotal - $walletDiscount) + $shippingFee;
        $totalSavings = $totalDiscount + $discountAmount + $offerDiscount + $walletDiscount;

        return [
            'subtotal' => $subtotal,
            'totalMrp' => $totalMrp,
            'totalDiscount' => $totalDiscount,
            'couponCode' => $couponCode,
            'discountAmount' => $discountAmount,
            'couponError' => $couponError,
            'offerDiscount' => $offerDiscount,
            'shippingFee' => $shippingFee,
            'resolvedCodFee' => $resolvedCodFee,
            'userWallet' => $userWallet,
            'isWalletFrozen' => $isWalletFrozen,
            'useWallet' => $useWallet,
            'walletBalance' => $walletBalance,
            'walletDiscount' => $walletDiscount,
            'grandTotal' => $grandTotal,
            'totalSavings' => $totalSavings,
        ];
    }

    public function index()
    {
        $cart = $this->cartService->getSelectedCart();
        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('toast', ['type' => 'warning', 'title' => 'No items selected', 'message' => 'Please select at least one item to proceed to checkout.']);
        }

        $stockValidation = $this->cartService->validateSelectedItemsStock();
        if (!$stockValidation['valid']) {
            return redirect()->route('cart.index')->with('toast', [
                'type' => 'warning',
                'title' => 'Stock Availability Notice',
                'message' => $stockValidation['message'],
            ]);
        }

        $user = Auth::guard('customer')->user() ?? Auth::user();
        $addresses = $user ? $user->addresses()->latest()->get() : collect();
        $activeAddr = $addresses->count() > 0 ? ($addresses->firstWhere('is_default', true) ?? $addresses->first()) : null;
        $shippingZip = $activeAddr ? $activeAddr->zip : null;

        $totals = $this->calculateCheckoutTotals($cart, $user, $shippingZip);

        $availableCoupons = \App\Models\Coupon::where('is_active', true)
            ->where(function($q) {
                $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()->startOfDay());
            })
            ->get();

        foreach ($availableCoupons as $c) {
            try {
                $this->couponService->validateCoupon($c->code, $user, $totals['subtotal'], $cart);
                $c->is_eligible = true;
                $c->ineligibility_reason = null;
                $c->calculated_discount = $this->couponService->calculateDiscount($c, $totals['subtotal']);
            } catch (\Exception $e) {
                $c->is_eligible = false;
                $c->ineligibility_reason = $e->getMessage();
                $c->calculated_discount = 0;
            }
        }

        $pendingOrder = $this->checkoutService->getActivePendingOrder($user);
        $initialPincodeCheck = $shippingZip ? app(\App\Services\DeliveryService::class)->checkServiceability($shippingZip) : null;
        $codEligibility = $this->checkoutService->evaluateCodEligibility($user, $initialPincodeCheck);

        return view('customer.checkout.index', array_merge([
            'cart' => $cart,
            'addresses' => $addresses,
            'availableCoupons' => $availableCoupons,
            'pendingOrder' => $pendingOrder,
            'codEligibility' => $codEligibility,
        ], $totals));
    }

    /**
     * AJAX Endpoint to toggle wallet usage on checkout.
     */
    public function toggleWallet(Request $request)
    {
        $user = Auth::guard('customer')->user() ?? Auth::user();
        $userWallet = $user ? app(\App\Services\WalletService::class)->getOrCreateWallet($user) : null;

        if ($userWallet && $userWallet->status === 'frozen') {
            Session::forget('use_wallet');
            return response()->json([
                'success' => false,
                'is_frozen' => true,
                'message' => 'Your wallet is temporarily locked by admin for security. Balance is unavailable.'
            ], 422);
        }

        $enabled = (bool) $request->input('use_wallet', false);
        Session::put('use_wallet', $enabled);

        $cart = $this->cartService->getSelectedCart();
        $addresses = $user ? $user->addresses()->latest()->get() : collect();
        $activeAddr = $addresses->count() > 0 ? ($addresses->firstWhere('is_default', true) ?? $addresses->first()) : null;
        $shippingZip = $activeAddr ? $activeAddr->zip : null;

        $totals = $this->calculateCheckoutTotals($cart, $user, $shippingZip);

        return response()->json([
            'success' => true,
            'use_wallet' => $enabled,
            'wallet_discount' => number_format($totals['walletDiscount'], 2),
            'wallet_discount_raw' => $totals['walletDiscount'],
            'wallet_balance' => number_format($totals['walletBalance'], 2),
            'grand_total' => number_format($totals['grandTotal'], 2),
            'grand_total_raw' => $totals['grandTotal'],
            'total_savings' => number_format($totals['totalSavings'], 2),
            'message' => $enabled ? "Applied ₹" . number_format($totals['walletDiscount'], 2) . " from your ShopCalm Wallet!" : "Wallet balance removed from order."
        ]);
    }

    public function applyCoupon(Request $request)
    {
        $request->validate(['coupon_code' => 'required|string']);

        $cart = $this->cartService->getSelectedCart();
        $user = Auth::guard('customer')->user() ?? Auth::user();
        $subtotal = $this->cartService->subtotal();

        try {
            $coupon = $this->couponService->validateCoupon($request->coupon_code, $user, $subtotal, $cart);
            Session::put('applied_coupon', $coupon->code);

            $addresses = $user ? $user->addresses()->latest()->get() : collect();
            $activeAddr = $addresses->count() > 0 ? ($addresses->firstWhere('is_default', true) ?? $addresses->first()) : null;
            $shippingZip = $activeAddr ? $activeAddr->zip : null;

            $totals = $this->calculateCheckoutTotals($cart, $user, $shippingZip);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Coupon applied successfully!',
                    'coupon_code' => $coupon->code,
                    'discount_amount' => $totals['discountAmount'],
                    'formatted_discount' => number_format($totals['discountAmount'], 2),
                    'subtotal' => number_format($totals['subtotal'], 2),
                    'grand_total' => number_format($totals['grandTotal'], 2),
                    'grand_total_raw' => $totals['grandTotal'],
                    'wallet_discount' => number_format($totals['walletDiscount'], 2),
                    'wallet_discount_raw' => $totals['walletDiscount'],
                    'total_savings' => number_format($totals['totalSavings'], 2),
                ]);
            }

            return back()->with('toast', ['type' => 'success', 'title' => 'Success', 'message' => 'Coupon applied successfully!']);
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 422);
            }

            return back()->with('toast', ['type' => 'error', 'title' => 'Error', 'message' => $e->getMessage()]);
        }
    }

    public function removeCoupon(Request $request)
    {
        Session::forget('applied_coupon');
        $cart = $this->cartService->getSelectedCart();
        $user = Auth::guard('customer')->user() ?? Auth::user();

        $addresses = $user ? $user->addresses()->latest()->get() : collect();
        $activeAddr = $addresses->count() > 0 ? ($addresses->firstWhere('is_default', true) ?? $addresses->first()) : null;
        $shippingZip = $activeAddr ? $activeAddr->zip : null;

        $totals = $this->calculateCheckoutTotals($cart, $user, $shippingZip);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Coupon removed.',
                'subtotal' => number_format($totals['subtotal'], 2),
                'grand_total' => number_format($totals['grandTotal'], 2),
                'grand_total_raw' => $totals['grandTotal'],
                'wallet_discount' => number_format($totals['walletDiscount'], 2),
                'wallet_discount_raw' => $totals['walletDiscount'],
                'total_savings' => number_format($totals['totalSavings'], 2)
            ]);
        }

        return back()->with('toast', ['type' => 'success', 'title' => 'Removed', 'message' => 'Coupon removed.']);
    }

    public function saveAddress(Request $request)
    {
        $validated = $request->validate([
            'name'      => 'required|string|max:255',
            'phone'     => 'required|string|max:20',
            'house_no'  => 'nullable|string|max:255',
            'street'    => 'nullable|string|max:255',
            'address'   => 'nullable|string|max:500',
            'city'      => 'required|string|max:100',
            'state'     => 'required|string|max:100',
            'zip'       => 'required|string|max:20',
            'country'   => 'nullable|string|max:100',
            'latitude'  => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'landmark'  => 'nullable|string|max:255',
            'type'      => 'nullable|string|max:50',
        ]);

        $user = Auth::guard('customer')->user() ?? Auth::user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Please log in to save your address.'
            ], 401);
        }

        $addressText = $validated['address'] ?? null;
        if (empty($addressText)) {
            $parts = array_filter([$validated['house_no'] ?? null, $validated['street'] ?? null]);
            $addressText = !empty($parts) ? implode(', ', $parts) : ($validated['street'] ?? $validated['house_no'] ?? 'Address');
        }

        $newAddress = $user->addresses()->create([
            'name'      => $validated['name'],
            'phone'     => $validated['phone'],
            'house_no'  => $validated['house_no'] ?? null,
            'street'    => $validated['street'] ?? null,
            'address'   => $addressText,
            'city'      => $validated['city'],
            'state'     => $validated['state'],
            'zip'       => $validated['zip'],
            'country'   => $validated['country'] ?? 'India',
            'latitude'  => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'landmark'  => $validated['landmark'] ?? null,
            'type'      => $validated['type'] ?? 'home',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Address saved successfully!',
            'address' => $newAddress,
            'all_addresses' => $user->addresses()->latest()->get()
        ]);
    }

    public function placeOrder(PlaceOrderRequest $request)
    {
        try {
            $data = $request->validated();
            $paymentMethod = $request->input('payment_method', 'cod');
            $user = Auth::guard('customer')->user() ?? Auth::user();

            if (!$user) {
                return response()->json(['success' => false, 'message' => 'Please log in to place an order.'], 401);
            }

            $checkoutLock = Cache::lock("checkout_lock:user:{$user->id}", 15);
            if (!$checkoutLock->get()) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => 'Your order is already being processed. Please wait a moment.'], 429);
                }
                return back()->with('toast', ['type' => 'info', 'title' => 'Please Wait', 'message' => 'Your order is already being processed.']);
            }

            // Auto-retire any stale uncompleted pending order so customer checkout is 100% seamless
            $pendingOrder = $this->checkoutService->getActivePendingOrder($user);
            if ($pendingOrder && $pendingOrder->payment_status !== 'paid') {
                $this->checkoutService->cancelStalePendingOrder($pendingOrder, 'Superseded by new checkout attempt.');
            }

            // Check if wallet balance 100% covers the order (Zero remaining to pay)
            $cart = $this->cartService->getSelectedCart();
            if ($cart->items->isEmpty()) {
                throw new \Exception("No items selected in your cart for checkout.");
            }

            $subtotalAmount = $this->cartService->subtotal();
            $discountAmount = 0;
            $appliedCouponCode = Session::get('applied_coupon');
            if ($appliedCouponCode) {
                $coupon = $this->couponService->validateCoupon($appliedCouponCode, $user, $subtotalAmount);
                $discountAmount = $this->couponService->calculateDiscount($coupon, $subtotalAmount);
            }
            $offerDiscount = app(\App\Services\OfferService::class)->calculateCheckoutOfferDiscount($cart);

            $deliveryService = app(\App\Services\DeliveryService::class);
            $pincodeCheck = $deliveryService->checkServiceability($data['shipping_zip'] ?? '');
            $freeShippingMin = (float) \App\Models\Setting::get('free_shipping_min', 499);
            $defaultShippingFee = (float) \App\Models\Setting::get('default_shipping_fee', 40.00);
            $baseDeliveryCharge = isset($pincodeCheck['delivery_charge']) ? (float) $pincodeCheck['delivery_charge'] : $defaultShippingFee;
            $shippingFee = ($subtotalAmount >= $freeShippingMin) ? 0.00 : $baseDeliveryCharge;

            $netSubtotalAmount = max(0, $subtotalAmount - $discountAmount - $offerDiscount);
            $useWallet = !empty($data['use_wallet']) || Session::get('use_wallet', false);
            $userWallet = $user ? app(\App\Services\WalletService::class)->getOrCreateWallet($user) : null;
            $walletBalance = ($userWallet && $userWallet->status === 'active') ? (float) $userWallet->balance : 0.00;

            $usableWalletAmount = ($useWallet && $walletBalance > 0)
                ? \App\Services\WalletService::calculateUsableWalletAmount($walletBalance, $netSubtotalAmount)
                : 0.00;

            $payableRemaining = max(0, $netSubtotalAmount - $usableWalletAmount) + $shippingFee;
            $isZeroAmountOrder = ($payableRemaining <= 0);

            // IF 100% COVERED BY WALLET OR OFFERS: Bypass payment gateway (no 0.00 gateway error!), debit wallet & confirm order immediately!
            if ($isZeroAmountOrder) {
                $order = $this->checkoutService->placeOrder($data);
                Session::forget('applied_coupon');

                // Order confirmation notifications (Email if provided, WhatsApp compulsory) handled centrally in CheckoutService

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success'      => true,
                        'payment_mode' => 'wallet',
                        'redirect_url' => route('checkout.success', $order),
                    ]);
                }

                return redirect()->route('checkout.success', $order);
            }

            // 1. ONLINE PREPAID FLOW (Razorpay UPI / Cards / NetBanking)
            if ($paymentMethod === 'online' || $paymentMethod === 'online_razorpay') {
                // Check serviceability
                if (!$pincodeCheck['is_serviceable']) {
                    throw new \Exception("Delivery is currently unavailable to PIN code " . ($data['shipping_zip'] ?? '') . ".");
                }

                // Check stock
                foreach ($cart->items as $item) {
                    $availStock = $item->product ? $item->product->getOptionStock($item->selected_option) : 0;
                    if (!$item->product || $availStock < $item->quantity) {
                        throw new \Exception("Product {$item->product->name} has insufficient stock (Only {$availStock} available).");
                    }
                }

                // PAYMENT INTENT FIRST (Zero rows in `orders` until payment succeeds!)
                $intent = $this->checkoutService->createOnlinePaymentIntent($data, $user);

                // Call Razorpay Service to create Razorpay Order
                try {
                    $razorpay = app(\App\Services\RazorpayService::class);
                    $rzResult = $razorpay->createRazorpayOrder($intent->intent_reference, (float) $intent->amount, [
                        'shipping_name' => $data['shipping_name'] ?? $user->name,
                        'email'         => $data['shipping_email'] ?? $user->email,
                        'intent_id'     => $intent->id,
                    ]);
                } catch (\Exception $e) {
                    $intent->update([
                        'status'         => 'failed',
                        'failure_reason' => $e->getMessage(),
                    ]);
                    throw $e;
                }

                $intent->update([
                    'razorpay_order_id' => $rzResult['razorpay_order_id'] ?? null,
                ]);

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success'           => true,
                        'payment_mode'      => 'online',
                        'gateway'           => 'razorpay',
                        'razorpay_key_id'   => $razorpay->getKeyId(),
                        'razorpay_order_id' => $rzResult['razorpay_order_id'],
                        'amount_paise'      => $rzResult['amount'],
                        'currency'          => $rzResult['currency'],
                        'order_number'      => $intent->intent_reference,
                        'intent_id'         => $intent->id,
                        'order_id'          => null,
                        'failed_url'        => null,
                        'prefill'           => [
                            'name'    => $data['shipping_name'] ?? $user->name,
                            'email'   => $data['shipping_email'] ?? $user->email,
                            'contact' => $data['shipping_phone'] ?? $user->mobile_number,
                        ],
                    ]);
                }

                return redirect()->route('checkout.index')->with('toast', ['type' => 'info', 'title' => 'Complete Payment', 'message' => 'Please complete your Razorpay payment.']);
            }

            // 2. CASH ON DELIVERY (COD) FLOW
            if (!$pincodeCheck['is_serviceable']) {
                throw new \Exception("Delivery is currently unavailable to PIN code " . ($data['shipping_zip'] ?? '') . ".");
            }
            $codEligibility = $this->checkoutService->evaluateCodEligibility($user, $pincodeCheck);
            if (!$codEligibility['is_cod_allowed']) {
                throw new \Exception($codEligibility['cod_block_message'] ?? "Cash on Delivery (COD) is unavailable. Please select Online Payment.");
            }

            // Directly places the order, creates fulfillment, and clears cart
            $order = $this->checkoutService->placeOrder($data);
            Session::forget('applied_coupon');

            // Send HTML Email Confirmation (Only if customer provided an email address)
            // Order confirmation notifications (Email if provided, WhatsApp compulsory) handled centrally in CheckoutService

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'      => true,
                    'payment_mode' => 'cod',
                    'redirect_url' => route('checkout.success', $order),
                ]);
            }

            return redirect()->route('checkout.success', $order);
        } catch (\InvalidArgumentException $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'    => false,
                    'message'    => $e->getMessage(),
                    'failed_url' => isset($order) ? route('checkout.payment_failed', $order) : null,
                ], 400);
            }
            return back()->with('toast', ['type' => 'error', 'title' => 'Error', 'message' => $e->getMessage()]);
        } catch (\RuntimeException $e) {
            $status = in_array($e->getCode(), [400, 401, 500], true) ? $e->getCode() : 500;
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'    => false,
                    'message'    => $e->getMessage(),
                    'failed_url' => isset($order) ? route('checkout.payment_failed', $order) : null,
                ], $status);
            }
            return back()->with('toast', ['type' => 'error', 'title' => 'Error', 'message' => $e->getMessage()]);
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'    => false,
                    'message'    => $e->getMessage(),
                    'failed_url' => isset($order) ? route('checkout.payment_failed', $order) : null,
                ], 422);
            }
            return back()->with('toast', ['type' => 'error', 'title' => 'Error', 'message' => $e->getMessage()]);
        } finally {
            if (isset($checkoutLock)) {
                $checkoutLock->release();
            }
        }
    }

    /**
     * Render the dedicated Payment Failed & Recovery View.
     */
    public function paymentFailed(Order $order)
    {
        $user = Auth::guard('customer')->user() ?? Auth::user();
        if (!$user || (int) $order->user_id !== (int) $user->id) {
            abort(403);
        }

        if ($order->payment_status === 'paid') {
            return redirect()->route('checkout.success', $order);
        }

        $deliveryService = app(\App\Services\DeliveryService::class);
        $pincodeCheck = $deliveryService->checkServiceability($order->shipping_zip ?? '');
        $resolvedCodFee = ($pincodeCheck['is_serviceable'] && $pincodeCheck['is_cod_available'])
            ? (float) ($pincodeCheck['cod_fee'] ?? 40.00)
            : 0.00;
        $isCodAvailable = ($pincodeCheck['is_serviceable'] && $pincodeCheck['is_cod_available']);

        $order->load(['items.product', 'payments']);
        return view('customer.checkout.payment_failed', compact('order', 'resolvedCodFee', 'isCodAvailable'));
    }

    /**
     * Retry an online payment for an existing pending/failed order.
     * Generates a fresh gateway order reference via Razorpay.
     */
    public function retryPayment(Request $request, Order $order)
    {
        $user = Auth::guard('customer')->user() ?? Auth::user();
        if (!$user || (int) $order->user_id !== (int) $user->id) {
            abort(403);
        }

        if ($order->status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'This order has been cancelled and cannot be retried.',
            ], 422);
        }

        if ($order->payment_status === 'paid') {
            return response()->json([
                'success' => true,
                'message' => 'Order is already paid.',
                'redirect_url' => route('checkout.success', $order)
            ]);
        }

        try {
            $razorpay = app(\App\Services\RazorpayService::class);
            $rzpOrder = $razorpay->createRazorpayOrder($order->order_number, (float) $order->total_amount, [
                'user_id'  => $user->id,
                'order_id' => $order->id,
            ]);

            $rzpOrderId = $rzpOrder['razorpay_order_id'] ?? $rzpOrder['id'] ?? null;

            \App\Models\Payment::create([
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

            return response()->json([
                'success'           => true,
                'order_id'          => $order->id,
                'razorpay_order_id' => $rzpOrderId,
                'key_id'            => $razorpay->getKeyId(),
                'amount'            => $rzpOrder['amount'],
                'currency'          => 'INR',
                'name'              => config('app.name', 'ShopCalm'),
                'order_number'      => $order->order_number,
                'prefill'           => [
                    'name'    => $order->shipping_name,
                    'email'   => $order->shipping_email,
                    'contact' => $order->shipping_phone,
                ],
                'verify_url'        => route('checkout.razorpay.verify'),
                'callback_url'      => route('account.orders.show', $order),
            ]);
        } catch (\RuntimeException $e) {
            $status = in_array($e->getCode(), [400, 401, 500], true) ? $e->getCode() : 500;
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Switch an unpaid online order to Cash on Delivery (COD).
     */
    public function switchToCod(Order $order)
    {
        $user = Auth::guard('customer')->user() ?? Auth::user();
        if (!$user || (int) $order->user_id !== (int) $user->id) {
            abort(403);
        }

        if ($order->status === 'cancelled') {
            return back()->with('toast', ['type' => 'error', 'title' => 'Error', 'message' => 'This order has been cancelled and cannot be converted to COD.']);
        }

        try {
            $order = $this->checkoutService->switchToCod($order, $user);
            return redirect()->route('checkout.success', $order)->with('toast', [
                'type'    => 'success',
                'title'   => 'Switched to Cash on Delivery! 📦',
                'message' => 'Your order is confirmed. You can pay with cash or UPI QR upon doorstep delivery.',
            ]);
        } catch (\Exception $e) {
            return back()->with('toast', ['type' => 'error', 'title' => 'Error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * Verify Razorpay Payment Signature and Mark Order Paid.
     */
    public function verifyRazorpayPayment(Request $request)
    {
        $intentId = $request->input('intent_id');
        $orderId = $request->input('order_id');
        $razorpayOrderId = (string) $request->input('razorpay_order_id', '');
        $razorpayPaymentId = (string) $request->input('razorpay_payment_id', '');
        $razorpaySignature = (string) $request->input('razorpay_signature', '');

        if ((empty($intentId) && empty($orderId)) || $razorpayOrderId === '' || $razorpayPaymentId === '' || $razorpaySignature === '') {
            return response()->json([
                'success' => false,
                'message' => 'Missing required payment verification fields.',
            ], 400);
        }

        $razorpay = app(\App\Services\RazorpayService::class);
        $isValid = $razorpay->verifyPaymentSignature(
            $razorpayOrderId,
            $razorpayPaymentId,
            $razorpaySignature
        );

        if (!$isValid) {
            \Illuminate\Support\Facades\Log::warning("Razorpay Signature Verification Failed for RZP Order {$razorpayOrderId}");
            return response()->json([
                'success' => false,
                'message' => 'Payment verification failed due to invalid signature.',
            ], 400);
        }

        $paymentDetails = [
            'gateway'              => 'razorpay',
            'gateway_order_id'     => $razorpayOrderId,
            'gateway_payment_id'   => $razorpayPaymentId,
            'payment_method_group' => 'online',
            'bank_reference'       => $razorpayPaymentId,
            'payment_time'         => now(),
            'gateway_message'      => 'Razorpay Transaction Verified Successfully',
        ];

        // 1. New PaymentIntent flow (Order created ONLY after payment verified)
        $intent = !empty($intentId)
            ? \App\Models\PaymentIntent::find($intentId)
            : \App\Models\PaymentIntent::where('razorpay_order_id', $razorpayOrderId)->first();

        if ($intent) {
            $order = $this->checkoutService->finalizePaidOnlineIntent($intent, $paymentDetails);
            Session::forget('applied_coupon');

            return response()->json([
                'success'      => true,
                'redirect_url' => route('checkout.success', $order),
                'message'      => 'Payment verified successfully!',
            ]);
        }

        // 2. Fallback for legacy / retryPayment existing Orders
        $order = Order::find($orderId);
        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order or Payment Intent not found.',
            ], 400);
        }

        $user = Auth::guard('customer')->user() ?? Auth::user() ?? $order->user;
        $order = $this->checkoutService->markOrderPaid($order, $paymentDetails, $user);
        Session::forget('applied_coupon');

        return response()->json([
            'success'      => true,
            'redirect_url' => route('checkout.success', $order),
            'message'      => 'Payment verified successfully!',
        ]);
    }

    /**
     * Razorpay Asynchronous Webhook Handler.
     */
    public function razorpayWebhook(Request $request)
    {
        try {
            $data = $request->json()->all();
            $event = $data['event'] ?? '';
            $paymentEntity = $data['payload']['payment']['entity'] ?? [];
            $razorpayOrderId = $paymentEntity['order_id'] ?? null;

            if ($razorpayOrderId && in_array($event, ['payment.captured', 'order.paid'])) {
                $paymentDetails = [
                    'gateway'            => 'razorpay',
                    'gateway_order_id'   => $razorpayOrderId,
                    'gateway_payment_id' => $paymentEntity['id'] ?? '',
                    'bank_reference'     => $paymentEntity['acquirer_data']['rrn'] ?? $paymentEntity['id'] ?? '',
                    'payment_time'       => now(),
                    'gateway_message'    => 'Payment captured via Razorpay Webhook',
                ];

                $intent = \App\Models\PaymentIntent::where('razorpay_order_id', $razorpayOrderId)->first();
                if ($intent) {
                    $this->checkoutService->finalizePaidOnlineIntent($intent, $paymentDetails);
                } else {
                    $payment = \App\Models\Payment::where('gateway_order_id', $razorpayOrderId)->first();
                    if ($payment && $payment->order) {
                        $order = $payment->order;
                        $this->checkoutService->markOrderPaid($order, $paymentDetails, $order->user);
                    }
                }
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Razorpay Webhook error: " . $e->getMessage());
        }

        return response()->json(['status' => 'OK']);
    }

    public function success(Order $order)
    {
        $user = Auth::guard('customer')->user() ?? Auth::user();
        if (!$user || (int) $order->user_id !== (int) $user->id) {
            abort(403);
        }

        $order->load(['items.product', 'fulfillment', 'coupon', 'user', 'payments']);
        return view('customer.checkout.success', compact('order'));
    }
}
