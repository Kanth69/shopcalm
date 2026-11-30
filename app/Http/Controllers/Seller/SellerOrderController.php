<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SellerOrderController extends Controller
{
    protected function getSellerProfile()
    {
        $user = Auth::guard('seller')->user();
        return $user->sellerProfile;
    }

    /**
     * Display orders containing seller's products.
     */
    public function index(Request $request): View
    {
        $profile = $this->getSellerProfile();
        $sellerId = $profile->id;

        $query = Order::whereHas('items.product', fn($q) => $q->where('seller_id', $sellerId))
            ->with(['items' => fn($q) => $q->whereHas('product', fn($pq) => $pq->where('seller_id', $sellerId)), 'customerAddress']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('shipping_name', 'like', "%{$search}%")
                  ->orWhere('shipping_phone', 'like', "%{$search}%");
            });
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        return view('seller.orders.index', compact('orders', 'profile'));
    }

    /**
     * Display seller-specific order details.
     */
    public function show(Order $order): View
    {
        $profile = $this->getSellerProfile();
        $sellerId = $profile->id;

        // Verify order contains at least one item from this seller
        $hasItems = $order->items()->whereHas('product', fn($q) => $q->where('seller_id', $sellerId))->exists();
        if (!$hasItems) {
            abort(403, 'Unauthorized access to this order.');
        }

        // Only load items belonging to THIS seller
        $sellerItems = $order->items()
            ->whereHas('product', fn($q) => $q->where('seller_id', $sellerId))
            ->with('product')
            ->get();

        $order->load(['customerAddress']);

        return view('seller.orders.show', compact('order', 'sellerItems', 'profile'));
    }
}
