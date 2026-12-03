<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class CartService
{
    protected ?Cart $cart = null;
    protected ?Cart $selectedCart = null;

    public function resetMemoizedCart(): void
    {
        $this->cart = null;
        $this->selectedCart = null;
    }

    public function getCart()
    {
        if ($this->cart !== null) {
            return $this->cart;
        }

        $userId = Auth::id() ?? (Auth::guard('sanctum')->id() ?? request()->user('sanctum')?->id);

        if ($userId) {
            if (request()->header('X-Device-Id')) {
                $this->mergeSessionCart(request()->header('X-Device-Id'));
            }
            $cart = Cart::with(['items.product.category', 'items.product.brand'])->firstOrCreate(['user_id' => $userId]);
        } else {
            $sessionId = request()->header('X-Device-Id') ?: Session::getId();
            $cart = Cart::with(['items.product.category', 'items.product.brand'])->firstOrCreate(['session_id' => $sessionId]);
        }

        $this->sanitizeCartQuantities($cart);
        $this->cart = $cart;
        return $this->cart;
    }

    public function sanitizeCartQuantities(Cart $cart): void
    {
        if (!$cart->relationLoaded('items')) {
            $cart->load('items.product');
        }

        foreach ($cart->items as $item) {
            $product = $item->product;
            if (!$product || $product->status !== 'Active') {
                if ($item->is_selected) {
                    $item->is_selected = false;
                    $item->save();
                }
                continue;
            }

            $maxStock = $product->getOptionStock($item->selected_option);

            if ($maxStock <= 0) {
                // Out of stock items must never remain selected for checkout
                if ($item->is_selected) {
                    $item->is_selected = false;
                    $item->save();
                }
            } elseif ($item->quantity > $maxStock) {
                // Limit quantity to available stock
                $item->quantity = $maxStock;
                $item->save();
            }

            // Sync unit_price with active live product price / offer
            $offerService = app(\App\Services\OfferService::class);
            $productWithOffer = $offerService->applyOfferDiscountsToProducts(collect([$product]))->first();
            $latestPrice = (float) ($productWithOffer->sale_price ?? $product->price);
            if (abs(((float) $item->unit_price) - $latestPrice) > 0.001) {
                $item->unit_price = $latestPrice;
                $item->save();
            }
        }
    }

    public function setBuyNowSession(int $productId, int $quantity = 1, ?string $selectedOption = null)
    {
        $product = Product::findOrFail($productId);

        if ($product->status !== 'Active') {
            return ['success' => false, 'type' => 'error', 'title' => 'Unavailable', 'message' => 'Product is currently inactive.'];
        }

        if ($product->has_options && !empty($product->option_stocks) && empty($selectedOption)) {
            return [
                'success' => false,
                'type'    => 'error',
                'title'   => 'Variant Required',
                'message' => 'Please select an available variant (size / color) before proceeding to checkout.'
            ];
        }

        $maxStock = $product->getOptionStock($selectedOption);

        if ($maxStock < 1) {
            return ['success' => false, 'type' => 'error', 'title' => 'Out of Stock', 'message' => 'Product is currently out of stock.'];
        }

        Session::put('buy_now_data', [
            'product_id'      => $productId,
            'quantity'        => min($quantity, $maxStock),
            'selected_option' => $selectedOption,
        ]);

        return ['success' => true, 'type' => 'success', 'title' => 'Instant Buy', 'message' => 'Proceeding to Checkout.'];
    }

    public function getSelectedCart()
    {
        if (Session::has('buy_now_data')) {
            $data = Session::get('buy_now_data');
            $product = Product::with(['category', 'brand'])->find($data['product_id']);
            if ($product && $product->status === 'Active') {
                $maxStock = $product->getOptionStock($data['selected_option']);
                if ($maxStock >= 1) {
                    $qty = min($data['quantity'], $maxStock);
                    $offerService = app(\App\Services\OfferService::class);
                    $productWithOffer = $offerService->applyOfferDiscountsToProducts(collect([$product]))->first();
                    $price = $productWithOffer->sale_price ?? $product->price;

                    $virtualItem = new \App\Models\CartItem([
                        'product_id'      => $product->id,
                        'quantity'        => $qty,
                        'unit_price'      => $price,
                        'selected_option' => $data['selected_option'],
                        'is_selected'     => true,
                    ]);
                    $virtualItem->id = 999999;
                    $virtualItem->setRelation('product', $productWithOffer);

                    $virtualCart = new Cart();
                    $virtualCart->setRelation('items', collect([$virtualItem]));
                    return $virtualCart;
                }
            }
            Session::forget('buy_now_data');
        }

        if ($this->selectedCart !== null) {
            return $this->selectedCart;
        }

        $cart = $this->getCart();

        // Create an isolated selectedCart instance so we NEVER mutate the main $this->cart
        $selectedCart = clone $cart;
        $selectedItems = $cart->items->filter(function ($item) {
            return (bool) $item->is_selected;
        })->values();
        $selectedCart->setRelation('items', $selectedItems);

        $this->selectedCart = $selectedCart;
        return $this->selectedCart;
    }

    public function addProduct(int $productId, int $quantity = 1, ?string $selectedOption = null, bool $isBuyNow = false)
    {
        $quantity = max(1, min(10, $quantity));
        $this->resetMemoizedCart();
        $cart = $this->getCart();
        $product = Product::findOrFail($productId);

        if ($product->status !== 'Active') {
            return ['success' => false, 'type' => 'error', 'title' => 'Unavailable', 'message' => 'Product is currently inactive.'];
        }

        if ($product->has_options && !empty($product->option_stocks) && empty($selectedOption)) {
            return [
                'success' => false,
                'type'    => 'error',
                'title'   => 'Variant Required',
                'message' => 'Please select an available variant (size / color) before adding to your bag.'
            ];
        }

        $maxStock = $product->getOptionStock($selectedOption);

        if ($maxStock < 1) {
            return ['success' => false, 'type' => 'error', 'title' => 'Out of Stock', 'message' => 'Product is currently out of stock.'];
        }

        if ($isBuyNow) {
            // Deselect all existing cart items so ONLY this product is checked out
            $cart->items()->update(['is_selected' => false]);
        }

        $query = $cart->items()->where('product_id', $productId);
        if ($selectedOption) {
            $query->where('selected_option', $selectedOption);
        } else {
            $query->whereNull('selected_option');
        }
        $cartItem = $query->first();

        if ($cartItem) {
            $newQuantity = $cartItem->quantity + $quantity;
            if ($newQuantity > $maxStock) {
                if ($cartItem->quantity >= $maxStock) {
                    $cartItem->update(['is_selected' => true]);
                    $this->resetMemoizedCart();
                    return [
                        'success' => true,
                        'type'    => 'warning',
                        'title'   => 'Stock Limit Reached',
                        'message' => "Selected maximum available stock ({$maxStock} items) for checkout."
                    ];
                }
                $cartItem->update(['quantity' => $maxStock, 'is_selected' => true]);
                $this->resetMemoizedCart();
                return [
                    'success' => true,
                    'type'    => 'warning',
                    'title'   => 'Quantity Adjusted',
                    'message' => "Cart quantity set to maximum available stock ({$maxStock} items available)."
                ];
            }
            $cartItem->increment('quantity', $quantity);
            $cartItem->update(['is_selected' => true]);
        } else {
            $finalQty = min($quantity, $maxStock);
            $offerService = app(\App\Services\OfferService::class);
            $productWithOffer = $offerService->applyOfferDiscountsToProducts(collect([$product]))->first();
            $price = $productWithOffer->sale_price ?? $product->price;
            $cart->items()->create([
                'product_id'      => $productId,
                'quantity'        => $finalQty,
                'unit_price'      => $price,
                'selected_option' => $selectedOption,
                'is_selected'     => true,
            ]);
        }

        $this->resetMemoizedCart();
        $optionLabel = $selectedOption ? " ({$selectedOption})" : "";
        return ['success' => true, 'type' => 'success', 'title' => 'Added to Bag', 'message' => "{$product->name}{$optionLabel} added to your cart."];
    }

    public function updateQuantity(int $itemId, int $quantity)
    {
        $this->resetMemoizedCart();
        $cart = $this->getCart();
        $cartItem = $cart->items()->findOrFail($itemId);
        $product = $cartItem->product;

        if ($quantity < 1) {
            $success = $this->removeItem($itemId);
            return ['success' => $success, 'type' => $success ? 'success' : 'error', 'title' => $success ? 'Removed' : 'Error', 'message' => $success ? 'Item removed from cart.' : 'Item not found.'];
        }

        $maxStock = $product->getOptionStock($cartItem->selected_option);

        if ($quantity > $maxStock) {
            return ['success' => false, 'type' => 'error', 'title' => 'Stock Limit Reached', 'message' => "Cannot update to more than available stock ({$maxStock} available)."];
        }

        $cartItem->update(['quantity' => $quantity]);
        $this->resetMemoizedCart();
        return ['success' => true, 'type' => 'success', 'title' => 'Updated', 'message' => 'Cart updated.'];
    }

    public function removeItem(int $itemId)
    {
        $this->resetMemoizedCart();
        $cart = $this->getCart();
        $result = $cart->items()->where('id', $itemId)->delete() > 0;
        $this->resetMemoizedCart();
        return $result;
    }

    public function clearCart()
    {
        $this->resetMemoizedCart();
        $cart = $this->getCart();
        $result = $cart->items()->delete() > 0;
        $this->resetMemoizedCart();
        return $result;
    }

    public function clearSelectedItems()
    {
        $this->resetMemoizedCart();
        if (Session::has('buy_now_data')) {
            Session::forget('buy_now_data');
            return true;
        }

        $cart = $this->getCart();
        $result = $cart->items()->where('is_selected', true)->delete() > 0;

        // Ensure any remaining unselected items in the cart are reset to is_selected = true
        // so they are ready and active for the customer's next checkout!
        $cart->items()->where('is_selected', false)->update(['is_selected' => true]);

        $this->resetMemoizedCart();
        return $result;
    }

    public function toggleSelect(int $itemId, ?bool $isSelected = null)
    {
        $this->resetMemoizedCart();
        $cart = $this->getCart();
        $cartItem = $cart->items()->find($itemId);
        if (!$cartItem) {
            return false;
        }

        $newVal = $isSelected !== null ? (bool) $isSelected : !$cartItem->is_selected;

        // If attempting to select, strictly ensure product is active and in stock
        if ($newVal) {
            $product = $cartItem->product;
            if (!$product || $product->status !== 'Active') {
                $cartItem->update(['is_selected' => false]);
                $this->resetMemoizedCart();
                return false;
            }
            $maxStock = $product->getOptionStock($cartItem->selected_option);
            if ($maxStock <= 0) {
                $cartItem->update(['is_selected' => false]);
                $this->resetMemoizedCart();
                return false;
            }
        }

        $cartItem->update(['is_selected' => $newVal]);
        $this->resetMemoizedCart();
        return true;
    }

    public function toggleSelectAll(bool $isSelected)
    {
        $this->resetMemoizedCart();
        $cart = $this->getCart();
        if ($isSelected) {
            // Only select items that are active and strictly in stock
            foreach ($cart->items as $item) {
                $product = $item->product;
                $maxStock = $product ? $product->getOptionStock($item->selected_option) : 0;
                $canSelect = ($product && $product->status === 'Active' && $maxStock > 0);
                $item->update(['is_selected' => $canSelect]);
            }
        } else {
            $cart->items()->update(['is_selected' => false]);
        }
        $this->resetMemoizedCart();
        return true;
    }

    /**
     * Real-time stock validation on selected cart items.
     * Prevents checkout if any item is out of stock or insufficient.
     */
    public function validateSelectedItemsStock(): array
    {
        $cart = $this->getSelectedCart();
        if ($cart->items->isEmpty()) {
            return [
                'valid'           => false,
                'empty'           => true,
                'has_stock_error' => false,
                'message'         => 'No available in-stock items are selected for checkout.',
            ];
        }

        foreach ($cart->items as $item) {
            $product = $item->product;
            if (!$product || $product->status !== 'Active') {
                $item->update(['is_selected' => false]);
                return [
                    'valid'           => false,
                    'empty'           => false,
                    'has_stock_error' => true,
                    'product_name'    => $product ? $product->name : 'Product',
                    'available_stock' => 0,
                    'message'         => ($product ? "Product '{$product->name}'" : 'An item') . ' is currently unavailable and has been unselected.',
                ];
            }

            $availStock = $product->getOptionStock($item->selected_option);
            if ($availStock <= 0) {
                $item->update(['is_selected' => false]);
                return [
                    'valid'           => false,
                    'empty'           => false,
                    'has_stock_error' => true,
                    'product_name'    => $product->name,
                    'available_stock' => 0,
                    'message'         => "Product '{$product->name}' is currently out of stock and has been unselected.",
                ];
            }

            if ($availStock < $item->quantity) {
                $item->update(['quantity' => $availStock]);
                return [
                    'valid'           => false,
                    'empty'           => false,
                    'has_stock_error' => true,
                    'product_name'    => $product->name,
                    'available_stock' => $availStock,
                    'message'         => "Only {$availStock} units of '{$product->name}' are currently available. Quantity in your bag was adjusted.",
                ];
            }
        }

        return [
            'valid'           => true,
            'empty'           => false,
            'has_stock_error' => false,
            'message'         => 'All selected items are available in stock.',
        ];
    }

    public function subtotal()
    {
        return $this->getSelectedCart()->items->sum(function ($item) {
            return $item->quantity * $item->unit_price;
        });
    }

    public function totalItems()
    {
        return $this->getSelectedCart()->items->sum('quantity');
    }

    public function allItemsCount()
    {
        return $this->getCart()->items->sum('quantity');
    }

    public function mergeSessionCart(?string $guestSessionId = null)
    {
        $userId = Auth::id() ?? (Auth::guard('sanctum')->id() ?? request()->user('sanctum')?->id);

        if ($userId) {
            $sessionId = $guestSessionId ?? (request()->header('X-Device-Id') ?: Session::getId());
            $sessionCart = Cart::where('session_id', $sessionId)->whereNull('user_id')->first();
            $userCart = Cart::firstOrCreate(['user_id' => $userId]);

            if ($sessionCart && $sessionCart->id !== $userCart->id) {
                foreach ($sessionCart->items as $sessionItem) {
                    $query = $userCart->items()->where('product_id', $sessionItem->product_id);
                    if ($sessionItem->selected_option) {
                        $query->where('selected_option', $sessionItem->selected_option);
                    } else {
                        $query->whereNull('selected_option');
                    }
                    $userItem = $query->first();

                    if ($userItem) {
                        $userItem->increment('quantity', $sessionItem->quantity);
                    } else {
                        $userCart->items()->create([
                            'product_id'      => $sessionItem->product_id,
                            'quantity'        => $sessionItem->quantity,
                            'unit_price'      => $sessionItem->unit_price,
                            'selected_option' => $sessionItem->selected_option,
                            'is_selected'     => $sessionItem->is_selected ?? true,
                        ]);
                    }
                }
                $sessionCart->items()->delete();
                $sessionCart->delete();
                $this->resetMemoizedCart();
            }
        }
    }
}
