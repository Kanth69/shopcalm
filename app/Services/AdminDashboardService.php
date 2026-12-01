<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderFulfillment;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\SellerProfile;
use App\Models\SellerSettlement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardService
{
    public function getDashboardData(Request $request, bool $statsOnly = false)
    {
        $adminUser = auth('admin')->user() ?? auth()->user();
        if ($adminUser && !$adminUser->isSuperAdmin()) {
            return $this->getManagerDashboardData($adminUser, $statsOnly);
        }

        $period = $request->input('period', 'last_7_days');
        [$startDate, $endDate] = $this->parseDateRange($period, $request);

        $data = [];
        $data['is_super_admin'] = true;

        // Stats
        $data['stats'] = $this->getStats($startDate, $endDate);

        if ($statsOnly) {
            return $data['stats'];
        }

        // Charts
        $data['charts'] = $this->getChartData($startDate, $endDate);

        // Latest Activity
        $data['latestOrders'] = Order::with('user')->latest()->take(5)->get();
        // Updated to use the correct Customer role ID (3)
        $data['latestCustomers'] = User::where('role_id', 3)->latest()->take(5)->get();
        $data['lowStockProducts'] = Product::where('stock', '<=', 5)->where('stock', '>', 0)->orderBy('stock', 'asc')->take(5)->get();
        $data['pendingReviews'] = ProductReview::with('product', 'user')->where('status', 'Pending')->latest()->take(5)->get();
        $data['pendingProducts'] = Product::with(['submitter', 'category'])->where('status', 'Pending_Approval')->latest()->take(6)->get();

        return $data;
    }

    /**
     * Scoped Dashboard payload for Assigned Account Manager Admins (ROLE_ADMIN).
     */
    private function getManagerDashboardData(User $adminUser, bool $statsOnly = false): array
    {
        $sellerQuery = SellerProfile::visibleToAdmin($adminUser);
        $productQuery = Product::whereHas('seller', fn($sq) => $sq->visibleToAdmin($adminUser));
        $settlementQuery = SellerSettlement::whereHas('seller', fn($sq) => $sq->visibleToAdmin($adminUser));
        $fulfillmentQuery = OrderFulfillment::whereHas('seller', fn($sq) => $sq->visibleToAdmin($adminUser));

        $stats = [
            'assigned_sellers'        => (clone $sellerQuery)->count(),
            'approved_sellers'        => (clone $sellerQuery)->where('status', 'approved')->count(),
            'kyc_verified_sellers'    => (clone $sellerQuery)->where('is_bank_verified', true)->count(),
            'kyc_pending_sellers'     => (clone $sellerQuery)->where('status', 'approved')->where('is_bank_verified', false)->count(),
            'total_products'          => (clone $productQuery)->count(),
            'active_products'         => (clone $productQuery)->where('status', 'Active')->count(),
            'pending_products'        => (clone $productQuery)->where('status', 'Pending_Approval')->count(),
            'rejected_products'       => (clone $productQuery)->where('status', 'Rejected')->count(),
            'low_stock_products'      => (clone $productQuery)->where('stock', '<=', 5)->count(),
            'pending_return_window'   => (float) (clone $settlementQuery)->where('status', 'pending_return_window')->sum('net_payable'),
            'ready_payout_amount'     => (float) (clone $settlementQuery)->where('status', 'ready_for_payout')->sum('net_payable'),
            'paid_payout_amount'      => (float) (clone $settlementQuery)->where('status', 'paid')->sum('net_payable'),
            'sub_shipments_total'     => (clone $fulfillmentQuery)->count(),
            'sub_shipments_to_pack'   => (clone $fulfillmentQuery)->whereIn('seller_status', ['pending_pack', 'ready_for_pickup'])->count(),
        ];

        if ($statsOnly) {
            return $stats;
        }

        return [
            'is_super_admin'   => false,
            'manager'          => $adminUser,
            'stats'            => $stats,
            'assignedSellers'  => (clone $sellerQuery)->with(['category'])->withCount('products')->latest()->take(10)->get(),
            'pendingProducts'  => (clone $productQuery)->with(['seller', 'category', 'submitter'])->where('status', 'Pending_Approval')->latest()->take(8)->get(),
            'lowStockProducts' => (clone $productQuery)->with(['seller'])->where('stock', '<=', 5)->orderBy('stock', 'asc')->take(8)->get(),
            'recentSubOrders'  => (clone $fulfillmentQuery)->with(['order', 'seller'])->latest()->take(8)->get(),
        ];
    }

    private function parseDateRange(string $period, Request $request): array
    {
        switch ($period) {
            case 'today':
                return [Carbon::today(), Carbon::today()->endOfDay()];
            case 'yesterday':
                return [Carbon::yesterday(), Carbon::yesterday()->endOfDay()];
            case 'last_7_days':
                return [Carbon::today()->subDays(6), Carbon::today()->endOfDay()];
            case 'last_30_days':
                return [Carbon::today()->subDays(29), Carbon::today()->endOfDay()];
            case 'this_month':
                return [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()];
            case 'last_month':
                return [Carbon::now()->subMonth()->startOfMonth(), Carbon::now()->subMonth()->endOfMonth()];
            case 'this_year':
                return [Carbon::now()->startOfYear(), Carbon::now()->endOfYear()];
            case 'all':
                $earliestOrder = Order::oldest()->first();
                $start = $earliestOrder ? $earliestOrder->created_at->startOfDay() : Carbon::now()->startOfYear();
                return [$start, Carbon::now()->endOfDay()];
            default:
                return [Carbon::today()->subDays(6), Carbon::today()->endOfDay()];
        }
    }

    private function getStats(Carbon $startDate, Carbon $endDate): array
    {
        $validOrdersQuery = Order::whereIn('status', Order::INCOME_STATUSES)->whereBetween('created_at', [$startDate, $endDate]);

        return [
            'total_customers' => User::where('role_id', 3)->count(),
            'new_customers' => User::where('role_id', 3)->whereBetween('created_at', [$startDate, $endDate])->count(),
            'total_orders' => Order::whereBetween('created_at', [$startDate, $endDate])->count(),
            'pending_orders' => Order::where('status', 'pending')->whereBetween('created_at', [$startDate, $endDate])->count(),
            'processing_orders' => Order::whereIn('status', ['processing', 'confirmed', 'packed'])->whereBetween('created_at', [$startDate, $endDate])->count(),
            'delivered_orders' => Order::where('status', 'delivered')->whereBetween('created_at', [$startDate, $endDate])->count(),
            'cancelled_orders' => Order::where('status', 'cancelled')->whereBetween('created_at', [$startDate, $endDate])->count(),
            'total_revenue' => (float) $validOrdersQuery->sum('total_amount'),
            'avg_order_value' => (float) ($validOrdersQuery->avg('total_amount') ?? 0),
            'total_products' => Product::count(),
            'active_products' => Product::where('status', 'Active')->count(),
            'pending_products' => Product::where('status', 'Pending_Approval')->count(),
            'low_stock_products' => Product::where('stock', '<=', 5)->where('stock', '>', 0)->count(),
            'out_of_stock_products' => Product::where('stock', '=', 0)->count(),
            'pending_reviews' => ProductReview::where('status', 'Pending')->count(),
            'total_sellers' => SellerProfile::count(),
            'approved_sellers' => SellerProfile::where('status', 'approved')->count(),
            'pending_sellers' => SellerProfile::where('status', 'pending_approval')->count(),
            'ready_payout_count' => SellerSettlement::where('status', 'ready_for_payout')->count(),
            'ready_payout_amount' => (float) SellerSettlement::where('status', 'ready_for_payout')->sum('net_payable'),
            'commission_earned' => (float) SellerSettlement::whereIn('status', ['pending_return_window', 'ready_for_payout', 'paid'])->sum('commission_amount'),
        ];
    }

    private function getChartData(Carbon $startDate, Carbon $endDate): array
    {
        $isMonthly = $startDate->diffInDays($endDate) > 60;

        if ($isMonthly) {
            $dateFormat = "%Y-%m";
            $dbSelect = DB::raw("DATE_FORMAT(created_at, '%Y-%m') as date");
        } else {
            $dateFormat = "%Y-%m-%d";
            $dbSelect = DB::raw("DATE(created_at) as date");
        }

        $orderTrend = Order::select($dbSelect, DB::raw('count(*) as count'))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->pluck('count', 'date');

        $revenueTrend = Order::select($dbSelect, DB::raw('sum(total_amount) as total'))
            ->whereIn('status', Order::INCOME_STATUSES)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->pluck('total', 'date');

        $customerTrend = User::select($dbSelect, DB::raw('count(*) as count'))
            ->where('role_id', 3)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->pluck('count', 'date');

        $orderStatusDistribution = Order::select('status', DB::raw('count(*) as count'))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('status')
            ->pluck('count', 'status');

        return [
            'order_trend' => $this->prepareChartData($orderTrend, $startDate, $endDate, $isMonthly),
            'revenue_trend' => $this->prepareChartData($revenueTrend, $startDate, $endDate, $isMonthly),
            'customer_trend' => $this->prepareChartData($customerTrend, $startDate, $endDate, $isMonthly),
            'order_status_distribution' => $orderStatusDistribution,
        ];
    }

    private function prepareChartData($data, Carbon $startDate, Carbon $endDate, bool $isMonthly = false): array
    {
        $labels = [];
        $values = [];

        if ($isMonthly) {
            $current = $startDate->copy()->startOfMonth();
            $end = $endDate->copy()->endOfMonth();
            while ($current <= $end) {
                $key = $current->format('Y-m');
                $labels[] = $key;
                $values[] = (float) ($data[$key] ?? 0);
                $current->addMonth();
            }
        } else {
            for ($date = $startDate->copy(); $date <= $endDate; $date->addDay()) {
                $key = $date->format('Y-m-d');
                $labels[] = $key;
                $values[] = (float) ($data[$key] ?? 0);
            }
        }

        return ['labels' => $labels, 'values' => $values];
    }
}
