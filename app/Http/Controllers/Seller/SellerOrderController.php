<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderFulfillment;
use App\Models\OrderItem;
use App\Models\OrderReplacement;
use App\Models\SellerSettlement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    /**
     * Seller marks fresh replacement unit ready for courier pickup once old item is picked up.
     */
    public function markReplacementReady(OrderReplacement $replacement): RedirectResponse
    {
        $profile = $this->getSellerProfile();
        $replacement->load('product');

        if (!$replacement->product || (int) $replacement->product->seller_id !== (int) $profile->id) {
            abort(403, 'Unauthorized replacement access.');
        }

        if ($replacement->status !== 'picked_up') {
            return back()->with('warning', 'Fresh unit can only be marked ready after the defective item has been picked up.');
        }

        $tag = '[Seller Fresh Unit Ready: ' . now()->format('d M Y, h:i A') . ']';
        $existingNotes = trim((string) $replacement->order_manager_notes);
        if (!str_contains($existingNotes, '[Seller Fresh Unit Ready:')) {
            $replacement->update([
                'order_manager_notes' => trim($existingNotes . "\n" . $tag),
            ]);
        }

        return back()->with('success', "Replacement #{$replacement->replacement_number} marked as Fresh Unit Ready for Pickup.");
    }

    /**
     * Export Seller Payout & Commission Statement as CSV.
     */
    public function exportSettlements(Request $request): StreamedResponse
    {
        $profile = $this->getSellerProfile();
        $sellerId = $profile->id;

        $query = SellerSettlement::where('seller_id', $sellerId)
            ->with(['order', 'orderItem'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $rows = $query->get();
        $filename = 'seller-settlements-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Order #',
                'Product',
                'Gross Amount (INR)',
                'Commission %',
                'Commission (INR)',
                'Net Payable (INR)',
                'Status',
                'UTR / Reference',
                'Paid At',
                'Recorded At',
            ]);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->order?->order_number ?? ('ORD-' . $row->order_id),
                    $row->orderItem?->product_name ?? 'Item #' . $row->order_item_id,
                    number_format((float) $row->gross_amount, 2, '.', ''),
                    $row->commission_percentage,
                    number_format((float) $row->commission_amount, 2, '.', ''),
                    number_format((float) $row->net_payable, 2, '.', ''),
                    $row->status,
                    $row->transaction_reference ?? '',
                    $row->paid_at ? $row->paid_at->format('Y-m-d H:i') : '',
                    $row->created_at ? $row->created_at->format('Y-m-d H:i') : '',
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Date-wise Seller Sales & Earnings Report.
     */
    public function reports(Request $request): View
    {
        $profile = $this->getSellerProfile();
        $sellerId = $profile->id;

        $from = $request->input('from', now()->subDays(30)->toDateString());
        $to = $request->input('to', now()->toDateString());

        $settlementBase = SellerSettlement::where('seller_id', $sellerId)
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to);

        $grossSales = (clone $settlementBase)->sum('gross_amount');
        $totalCommission = (clone $settlementBase)->sum('commission_amount');
        $netEarnings = (clone $settlementBase)->sum('net_payable');
        $paidEarnings = (clone $settlementBase)->where('status', 'paid')->sum('net_payable');

        $fulfillmentCount = OrderFulfillment::where('seller_id', $sellerId)
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->whereNotIn('seller_status', ['cancelled'])
            ->count();

        $productBreakdown = SellerSettlement::query()
            ->join('order_items', 'seller_settlements.order_item_id', '=', 'order_items.id')
            ->where('seller_settlements.seller_id', $sellerId)
            ->whereDate('seller_settlements.created_at', '>=', $from)
            ->whereDate('seller_settlements.created_at', '<=', $to)
            ->select(
                'order_items.product_id',
                'order_items.product_name',
                DB::raw('SUM(order_items.quantity) as units_sold'),
                DB::raw('SUM(seller_settlements.gross_amount) as gross_total'),
                DB::raw('SUM(seller_settlements.commission_amount) as commission_total'),
                DB::raw('SUM(seller_settlements.net_payable) as net_total')
            )
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('net_total')
            ->paginate(15)
            ->withQueryString();

        return view('seller.reports.index', compact(
            'profile',
            'from',
            'to',
            'grossSales',
            'totalCommission',
            'netEarnings',
            'paidEarnings',
            'fulfillmentCount',
            'productBreakdown'
        ));
    }
}
