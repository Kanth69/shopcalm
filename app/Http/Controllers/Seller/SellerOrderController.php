<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderFulfillment;
use App\Models\OrderReplacement;
use App\Models\SellerSettlement;
use Illuminate\Http\RedirectResponse;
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
     * Display seller-specific split shipments (sub-orders).
     */
    public function index(Request $request): View
    {
        $profile = $this->getSellerProfile();
        $sellerId = $profile->id;

        $query = OrderFulfillment::where('seller_id', $sellerId)
            ->with(['order', 'items.product']);

        if ($request->filled('seller_status')) {
            $query->where('seller_status', $request->seller_status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('sub_order_number', 'like', "%{$search}%")
                  ->orWhereHas('order', function ($oq) use ($search) {
                      $oq->where('order_number', 'like', "%{$search}%")
                         ->orWhere('shipping_name', 'like', "%{$search}%")
                         ->orWhere('shipping_city', 'like', "%{$search}%");
                  });
            });
        }

        $fulfillments = $query->latest()->paginate(15)->withQueryString();

        $pendingPackCount = OrderFulfillment::where('seller_id', $sellerId)->where('seller_status', 'pending_pack')->count();
        $readyPickupCount = OrderFulfillment::where('seller_id', $sellerId)->where('seller_status', 'ready_for_pickup')->count();
        $pickedUpCount = OrderFulfillment::where('seller_id', $sellerId)->where('seller_status', 'picked_up')->count();

        return view('seller.orders.index', compact(
            'fulfillments',
            'profile',
            'pendingPackCount',
            'readyPickupCount',
            'pickedUpCount'
        ));
    }

    /**
     * Display seller-specific sub-order & packing slip details.
     */
    public function show(string $orderOrFulfillment): View
    {
        $profile = $this->getSellerProfile();
        $sellerId = $profile->id;

        // Resolve by fulfillment ID, sub_order_number, parent order ID, or parent order_number
        $fulfillment = OrderFulfillment::where('seller_id', $sellerId)
            ->where(function ($q) use ($orderOrFulfillment) {
                $q->where('id', is_numeric($orderOrFulfillment) ? (int) $orderOrFulfillment : -1)
                  ->orWhere('sub_order_number', $orderOrFulfillment)
                  ->orWhere('order_id', is_numeric($orderOrFulfillment) ? (int) $orderOrFulfillment : -1)
                  ->orWhereHas('order', fn($oq) => $oq->where('order_number', $orderOrFulfillment));
            })
            ->with(['order', 'items.product', 'rider'])
            ->first();

        if (!$fulfillment) {
            abort(403, 'Unauthorized access or no shipment found for your store.');
        }

        $order = $fulfillment->order;
        $sellerItems = $fulfillment->items;
        if ($sellerItems->isEmpty() && $order) {
            $sellerItems = $order->items()->whereHas('product', fn($q) => $q->where('seller_id', $sellerId))->with('product')->get();
        }

        return view('seller.orders.show', compact('order', 'fulfillment', 'sellerItems', 'profile'));
    }

    /**
     * Resolve and authorize a seller-owned OrderFulfillment for printouts.
     */
    protected function loadOwnedFulfillment(OrderFulfillment $fulfillment): array
    {
        $profile = $this->getSellerProfile();
        if ((int) $fulfillment->seller_id !== (int) $profile->id) {
            abort(403, 'Unauthorized access to this shipment.');
        }

        $fulfillment->loadMissing(['order', 'items.product', 'rider']);
        $order = $fulfillment->order;
        $sellerItems = $fulfillment->items;
        if ($sellerItems->isEmpty() && $order) {
            $sellerItems = $order->items()
                ->whereHas('product', fn($q) => $q->where('seller_id', $profile->id))
                ->with('product')
                ->get();
        }

        return [$profile, $order, $sellerItems];
    }

    /**
     * Printable standalone Packing Slip for Seller sub-shipment.
     */
    public function packingSlip(OrderFulfillment $fulfillment): View
    {
        [$profile, $order, $sellerItems] = $this->loadOwnedFulfillment($fulfillment);
        return view('seller.orders.packing-slip', compact('profile', 'order', 'fulfillment', 'sellerItems'));
    }

    /**
     * Printable 4x6 Thermal Shipping Label with Sub-Order Barcode for Seller parcel.
     */
    public function shippingLabel(OrderFulfillment $fulfillment): View
    {
        [$profile, $order, $sellerItems] = $this->loadOwnedFulfillment($fulfillment);
        return view('seller.orders.shipping-label', compact('profile', 'order', 'fulfillment', 'sellerItems'));
    }

    /**
     * Mark parcel as Packed & Ready for ShopCalm Rider Pickup.
     */
    public function markReadyForPickup(OrderFulfillment $fulfillment): RedirectResponse
    {
        $profile = $this->getSellerProfile();
        if ($fulfillment->seller_id !== $profile->id) {
            abort(403, 'Unauthorized access to this shipment.');
        }

        if ($fulfillment->seller_status !== 'pending_pack') {
            return back()->with('info', 'This parcel is already marked as ready for pickup or dispatched.');
        }

        $fulfillment->update([
            'seller_status' => 'ready_for_pickup',
            'packed_at'     => now(),
        ]);

        if ($fulfillment->order) {
            $fulfillment->order->statusHistories()->create([
                'previous_status' => $fulfillment->order->status,
                'current_status'  => $fulfillment->order->status,
                'changed_by'      => Auth::guard('seller')->id(),
                'notes'           => "Shipment {$fulfillment->sub_order_number} packed by seller '{$profile->shop_name}' and marked Ready for Bengaluru Rider Pickup.",
            ]);
        }

        return back()->with('success', "Shipment {$fulfillment->sub_order_number} is marked Ready for Pickup! Our Bengaluru Rider will collect it from your shop.");
    }

    /**
     * View Seller Commission & Payout Settlements Ledger.
     */
    public function settlements(Request $request): View
    {
        $profile = $this->getSellerProfile();
        $sellerId = $profile->id;

        $query = SellerSettlement::where('seller_id', $sellerId)
            ->with(['order', 'orderItem']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $settlements = $query->latest()->paginate(20)->withQueryString();

        $totalEarned = SellerSettlement::where('seller_id', $sellerId)->sum('net_payable');
        $paidTotal = SellerSettlement::where('seller_id', $sellerId)->where('status', 'paid')->sum('net_payable');
        $pendingTotal = SellerSettlement::where('seller_id', $sellerId)->whereIn('status', ['pending_return_window', 'ready_for_payout'])->sum('net_payable');
        $commissionTotal = SellerSettlement::where('seller_id', $sellerId)->sum('commission_amount');

        return view('seller.settlements.index', compact(
            'profile',
            'settlements',
            'totalEarned',
            'paidTotal',
            'pendingTotal',
            'commissionTotal'
        ));
    }

    /**
     * View Seller Item Replacement Requests (only for is_replaceable products).
     */
    public function replacements(Request $request): View
    {
        $profile = $this->getSellerProfile();
        $sellerId = $profile->id;

        $baseQuery = OrderReplacement::whereHas('product', fn($q) => $q->where('seller_id', $sellerId));
        $query = (clone $baseQuery)->with(['order', 'orderItem.fulfillment', 'product', 'rider'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $replacements = $query->paginate(15)->withQueryString();
        $openCount = (clone $baseQuery)->whereIn('status', ['requested', 'approved', 'pickup_assigned', 'picked_up'])->count();
        $completedCount = (clone $baseQuery)->where('status', 'completed')->count();
        $rejectedCount = (clone $baseQuery)->where('status', 'rejected')->count();

        return view('seller.orders.replacements', compact(
            'profile',
            'replacements',
            'openCount',
            'completedCount',
            'rejectedCount'
        ));
    }
}
