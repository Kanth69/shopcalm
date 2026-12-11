<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Cart;
use App\Models\Product;
use App\Models\Setting;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends BaseApiController
{
    protected CartService $cartService;

    public function __construct(CartService $cartService)
    {
        $this->cartService = $cartService;
    }

    /**
     * Helper to format database Cart model into standardized mobile API response.
     */
    protected function formatCartResponse(Cart $cart): array
    {
        $cart->load(['items.product.brand']);

        $items = [];
        $subtotal = 0.00;
        $totalMrp = 0.00;
        $totalSavings = 0.00;
        $outOfStockCount = 0;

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
            $itemTotal = round($unitPrice * $item->quantity, 2);

            $imgPath = $product ? ($product->main_image ?? $product->featured_image ?? null) : null;
            $maxAvail = $product ? $product->getOptionStock($item->selected_option) : 0;
            $inStock = $product ? ($maxAvail > 0 && $product->status === 'Active') : false;

            if (!$inStock) {
                $outOfStockCount++;
            }

            if ($item->is_selected && $inStock) {
                $subtotal += $itemTotal;
                $totalMrp += round($mrp * $item->quantity, 2);
                if ($mrp > $unitPrice) {
                    $totalSavings += ($mrp - $unitPrice) * $item->quantity;
                }
            }

            $discountPct = ($mrp > $unitPrice && $mrp > 0)
                ? (int) round((($mrp - $unitPrice) / $mrp) * 100)
                : 0;

            $isReplaceable = (bool) ($product ? $product->is_replaceable : false);
            $replacementDays = (int) ($product ? $product->replacement_window_days : 0);
            $policyBadge = $isReplaceable ? "{$replacementDays}D Replacement" : "Non-Returnable";
            $policyDesc = $isReplaceable
                ? "Eligible for replacement within {$replacementDays} days for verified defect or transit damage."
                : "Zero return policy. Standard non-returnable non-refundable sale.";

            $items[] = [
                'id'                       => (int) $item->id,
                'cart_item_id'             => (int) $item->id,
                'product_id'               => (int) $item->product_id,
                'name'                     => $product ? $product->name : 'Product',
                'product_name'             => $product ? $product->name : 'Product',
                'slug'                     => $product ? $product->slug : '',
                'brand_name'               => ($product && $product->brand) ? $product->brand->name : null,
                'quantity'                 => (int) $item->quantity,
                'price'                    => $unitPrice,
                'unit_price'               => $unitPrice,
                'selling_price'            => $unitPrice,
                'mrp'                      => $mrp,
                'original_price'           => $mrp,
                'discount_percentage'      => $discountPct,
                'you_save_amount'          => round(max(0, $mrp - $unitPrice), 2),
                'total_item_savings'       => round(max(0, $mrp - $unitPrice) * $item->quantity, 2),
                'image_url'                => $imgPath ? (str_starts_with($imgPath, 'http') ? $imgPath : \App\Support\Media::url($imgPath)) : null,
                'selected_option'          => $item->selected_option,
                'is_selected'              => (bool) ($item->is_selected && $inStock),
                'total'                    => $itemTotal,
                'subtotal'                 => $itemTotal,
                'in_stock'                 => $inStock,
                'max_available'            => $maxAvail,
                'stock_status'             => !$inStock ? 'out_of_stock' : ($maxAvail <= 5 ? 'limited_stock' : 'in_stock'),
                'stock_message'            => !$inStock ? 'Currently out of stock' : ($maxAvail <= 5 ? "Only {$maxAvail} left in stock" : null),
                'is_replaceable'           => $isReplaceable,
                'replacement_window_days'  => $replacementDays,
                'replacement_policy_badge' => $policyBadge,
                'policy_description'       => $policyDesc,
            ];
        }

        $freeShippingMin = (float) Setting::get('free_shipping_min', 499);
        $defaultShippingFee = (float) Setting::get('default_shipping_fee', 40.00);
        $selectedCount = count(array_filter($items, fn($i) => $i['is_selected']));
        $deliveryCharge = ($subtotal >= $freeShippingMin || $selectedCount === 0) ? 0.00 : $defaultShippingFee;
        $grandTotal = $subtotal;

        return [
            'cart_id'                 => (int) $cart->id,
            'items'                   => $items,
            'item_count'              => count($items),
            'total_quantity'          => array_sum(array_column($items, 'quantity')),
            'selected_items_count'    => $selectedCount,
            'has_out_of_stock'        => $outOfStockCount > 0,
            'out_of_stock_count'      => $outOfStockCount,
            'total_mrp'               => round($totalMrp, 2),
            'subtotal'                => round($subtotal, 2),
            'total_savings'           => round($totalSavings, 2),
            'delivery_charge'         => round($deliveryCharge, 2),
            'free_shipping_min'       => $freeShippingMin,
            'qualifies_free_shipping' => ($selectedCount > 0 && $subtotal >= $freeShippingMin),
            'grand_total'             => round($grandTotal, 2),
        ];
    }

    /**
     * Get Current Cart Contents & Summary.
     */
    public function index(Request $request): JsonResponse
    {
        $cart = $this->cartService->getCart();
        return $this->sendResponse($this->formatCartResponse($cart), 'Cart retrieved successfully.');
    }

    /**
     * Add Product Item to Cart.
     */
    public function add(Request $request): JsonResponse
    {
        $request->validate([
            'product_id'      => 'required|exists:products,id',
            'quantity'        => 'required|integer|min:1|max:10',
            'selected_option' => 'nullable|string',
            'is_buy_now'      => 'nullable|boolean',
        ]);

        $result = $this->cartService->addProduct(
            (int) $request->product_id,
            (int) $request->quantity,
            $request->selected_option,
            (bool) $request->input('is_buy_now', false)
        );

        if (!($result['success'] ?? false)) {
            return $this->sendError($result['message'] ?? 'Unable to add product to cart.', [], 400);
        }

        $cart = $this->cartService->getCart();
        return $this->sendResponse(
            $this->formatCartResponse($cart),
            $result['message'] ?? 'Product added to bag.'
        );
    }

    /**
     * Update Quantity of a Cart Item.
     */
    public function update(Request $request, int $itemId): JsonResponse
    {
        $request->validate([
            'quantity' => 'required|integer|min:0|max:10',
        ]);

        $result = $this->cartService->updateQuantity($itemId, (int) $request->quantity);

        if (!($result['success'] ?? false)) {
            return $this->sendError($result['message'] ?? 'Unable to update cart quantity.', [], 400);
        }

        $cart = $this->cartService->getCart();
        return $this->sendResponse(
            $this->formatCartResponse($cart),
            $result['message'] ?? 'Cart updated successfully.'
        );
    }

    /**
     * Remove an Item from Cart.
     */
    public function remove(int $itemId): JsonResponse
    {
        $removed = $this->cartService->removeItem($itemId);

        $cart = $this->cartService->getCart();
        return $this->sendResponse(
            $this->formatCartResponse($cart),
            $removed ? 'Item removed from bag.' : 'Item not found in bag.'
        );
    }

    /**
     * Clear Entire Cart.
     */
    public function clear(): JsonResponse
    {
        $this->cartService->clearCart();
        $cart = $this->cartService->getCart();
        return $this->sendResponse(
            $this->formatCartResponse($cart),
            'Cart cleared successfully.'
        );
    }

    /**
     * Toggle Item Selection Checkbox (for selective checkout in mobile apps).
     */
    public function toggleSelect(Request $request, int $itemId): JsonResponse
    {
        $request->validate([
            'is_selected' => 'nullable|boolean',
        ]);

        $this->cartService->toggleSelect($itemId, $request->has('is_selected') ? (bool) $request->is_selected : null);
        $cart = $this->cartService->getCart();

        return $this->sendResponse(
            $this->formatCartResponse($cart),
            'Cart selection updated.'
        );
    }

    /**
     * Toggle Select All / Deselect All Cart Items.
     */
    public function toggleSelectAll(Request $request): JsonResponse
    {
        $request->validate([
            'is_selected' => 'required|boolean',
        ]);

        $this->cartService->toggleSelectAll((bool) $request->is_selected);
        $cart = $this->cartService->getCart();

        return $this->sendResponse(
            $this->formatCartResponse($cart),
            'All cart items selection updated.'
        );
    }

    /**
     * Real-time Live Stock Validation for Selected Items.
     * Prevents checkout if any item is out of stock or quantity exceeds availability.
     */
    public function validateStock(): JsonResponse
    {
        $validation = $this->cartService->validateSelectedItemsStock();
        if (!$validation['valid']) {
            return $this->sendError($validation['message'], $validation, 422);
        }

        return $this->sendResponse($validation, 'All selected items are available in stock.');
    }
}
