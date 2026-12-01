<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    protected $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    protected function getAdminUser()
    {
        return auth('admin')->user() ?? auth()->user();
    }

    protected function scopedOrdersQuery()
    {
        $adminUser = $this->getAdminUser();
        $query = Order::query();
        if ($adminUser && !$adminUser->isSuperAdmin()) {
            $query->whereHas('fulfillments.seller', fn($sq) => $sq->visibleToAdmin($adminUser));
        }
        return $query;
    }

    protected function authorizeOrderAccess(Order $order): void
    {
        $adminUser = $this->getAdminUser();
        if ($adminUser && $adminUser->isSuperAdmin()) {
            return;
        }
        $allowed = $adminUser && $order->fulfillments()
            ->whereHas('seller', fn($sq) => $sq->visibleToAdmin($adminUser))
            ->exists();
        if (!$allowed) {
            abort(403, 'Unauthorized. This order does not involve any seller assigned to you.');
        }
    }

    public function index(Request $request)
    {
        $adminUser = $this->getAdminUser();
        $isSuperAdmin = (bool) $adminUser?->isSuperAdmin();
        $orders = $this->orderService->getAdminOrders($request, $adminUser);

        $baseQuery = $this->scopedOrdersQuery();

        $stats = [
            'total_orders'     => (clone $baseQuery)->count(),
            'total_revenue'    => (clone $baseQuery)->whereIn('status', Order::INCOME_STATUSES)->sum('total_amount'),
            'pending_count'    => (clone $baseQuery)->where('status', 'pending')->count(),
            'processing_count' => (clone $baseQuery)->whereIn('status', ['confirmed', 'packed', 'shipped', 'out for delivery'])->count(),
            'delivered_count'  => (clone $baseQuery)->where('status', 'delivered')->count(),
            'cancelled_count'  => (clone $baseQuery)->where('status', 'cancelled')->count(),
        ];

        $statusCounts = (clone $baseQuery)->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        return view('admin.orders.index', compact('orders', 'stats', 'statusCounts', 'isSuperAdmin'));
    }

    public function show(Order $order)
    {
        $this->authorizeOrderAccess($order);
        $order->load(['items.product', 'user', 'coupon', 'fulfillments.seller', 'fulfillments.rider', 'fulfillments.items']);
        return view('admin.orders.show', compact('order'));
    }

    public function cancelOrder(Request $request, Order $order)
    {
        $adminUser = $this->getAdminUser();
        if (!$adminUser || !$adminUser->isSuperAdmin()) {
            abort(403, 'Unauthorized. Only Super Admin can cancel orders store-wide.');
        }

        $request->validate([
            'cancellation_reason' => 'required|string|max:255',
            'refund_method'       => 'nullable|string|in:wallet,bank,original_source,dual,none,auto',
            'admin_notes'         => 'nullable|string|max:1000',
        ]);

        try {
            $refundMethod = $request->input('refund_method') ?: 'auto';
            $cancellation = $this->orderService->cancelOrderByAdmin(
                $order,
                $request->cancellation_reason,
                $refundMethod,
                $request->admin_notes
            );

            return back()->with('toast', [
                'type'    => 'success',
                'title'   => 'Order Cancelled',
                'message' => "Order #{$order->order_number} has been cancelled by store admin. 100% refund credited & inventory restocked.",
            ]);
        } catch (\Exception $e) {
            return back()->with('toast', [
                'type'    => 'error',
                'title'   => 'Cancellation Failed',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function invoice(Order $order)
    {
        $this->authorizeOrderAccess($order);
        $order->load(['user', 'items.product', 'coupon']);
        return view('order-manager.orders.invoice', compact('order'));
    }

    public function packingSlip(Order $order)
    {
        $this->authorizeOrderAccess($order);
        $order->load(['user', 'items.product']);
        return view('order-manager.orders.packing-slip', compact('order'));
    }

    /**
     * Scoped Replacements Oversight for Super Admin (All) & Assigned Admin (Assigned Sellers Only).
     */
    public function replacements(Request $request)
    {
        $adminUser = $this->getAdminUser();
        $isSuperAdmin = (bool) $adminUser?->isSuperAdmin();

        $baseQuery = \App\Models\OrderReplacement::query();
        if ($adminUser && !$isSuperAdmin) {
            $baseQuery->whereHas('product.seller', fn($sq) => $sq->visibleToAdmin($adminUser));
        }

        $query = (clone $baseQuery)
            ->with(['order', 'orderItem', 'product.seller', 'user'])
            ->latest();

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function ($q) use ($term) {
                $q->where('replacement_number', 'like', "%{$term}%")
                  ->orWhereHas('order', fn($oq) => $oq->where('order_number', 'like', "%{$term}%"))
                  ->orWhereHas('product', fn($pq) => $pq->where('name', 'like', "%{$term}%"));
            });
        }

        $replacements = $query->paginate(20)->withQueryString();
        $openCount = (clone $baseQuery)->whereIn('status', ['requested', 'approved', 'pickup_assigned', 'picked_up'])->count();
        $completedCount = (clone $baseQuery)->where('status', 'completed')->count();
        $rejectedCount = (clone $baseQuery)->where('status', 'rejected')->count();

        return view('admin.replacements.index', compact(
            'replacements',
            'openCount',
            'completedCount',
            'rejectedCount',
            'isSuperAdmin'
        ));
    }
}
