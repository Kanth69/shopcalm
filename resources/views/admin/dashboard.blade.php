@extends('admin.layouts.app')

@section('header', 'Dashboard')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
@endsection

@section('content')

@if(!($is_super_admin ?? true))
    @include('admin.partials.manager_dashboard')
@else

{{-- Period Filter --}}
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <p class="text-muted mb-0" style="font-size:0.82rem;">Here's what's happening in your store.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @foreach(['today' => 'Today', 'last_7_days' => 'Last 7 Days', 'last_30_days' => 'Last 30 Days', 'this_month' => 'This Month', 'this_year' => 'This Year', 'all' => 'All Time'] as $value => $label)
        <a href="{{ route('admin.dashboard', ['period' => $value]) }}"
            class="btn btn-sm {{ request('period', 'last_7_days') === $value ? 'btn-primary' : 'btn-light' }}"
            style="{{ request('period', 'last_7_days') === $value ? '' : 'border:1px solid #e2e8f0;' }}">
            {{ $label }}
        </a>
        @endforeach
    </div>
</div>

{{-- KPI Stat Cards --}}
<div class="row g-3 mb-4" id="dashboard-stats-container">
    @php
        $kpis = [
            ['label' => 'Total Revenue',    'value' => '₹'.number_format($stats['total_revenue'],2),      'data' => 'total_revenue',    'icon' => 'bi-currency-rupee', 'color' => '#6366f1', 'bg' => '#ede9fe'],
            ['label' => 'Total Orders',     'value' => number_format($stats['total_orders']),              'data' => 'total_orders',     'icon' => 'bi-cart-check',     'color' => '#10b981', 'bg' => '#d1fae5'],
            ['label' => 'New Customers',    'value' => number_format($stats['new_customers']),             'data' => 'new_customers',    'icon' => 'bi-people',         'color' => '#06b6d4', 'bg' => '#cffafe'],
            ['label' => 'Avg Order Value',  'value' => '₹'.number_format($stats['avg_order_value'] ?? 0,2),'data' => 'avg_order_value',  'icon' => 'bi-graph-up-arrow', 'color' => '#f59e0b', 'bg' => '#fef3c7'],
        ];
    @endphp
    @foreach($kpis as $kpi)
    <div class="col-6 col-lg-3">
        <div class="card h-100" style="border-left: 4px solid {{ $kpi['color'] }} !important; border-radius:14px !important;">
            <div class="card-body py-3 px-4">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <p class="mb-0 text-uppercase fw-bold" style="font-size:0.68rem; letter-spacing:0.07em; color:{{ $kpi['color'] }};">{{ $kpi['label'] }}</p>
                    <div style="width:36px;height:36px;border-radius:10px;background:{{ $kpi['bg'] }};display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="bi {{ $kpi['icon'] }}" style="font-size:1rem;color:{{ $kpi['color'] }};"></i>
                    </div>
                </div>
                <h3 class="mb-0 fw-bolder" data-stat="{{ $kpi['data'] }}" style="font-size:1.6rem;letter-spacing:-0.5px;color:#0f172a;">{{ $kpi['value'] }}</h3>
            </div>
        </div>
    </div>
    @endforeach
</div>

{{-- Secondary Stats Row --}}
<div class="row g-3 mb-4">
    @php
        $secondaries = [
            ['label' => 'Pending Orders',     'value' => $stats['pending_orders'],      'color' => '#f59e0b', 'bg' => '#fffbeb', 'link' => route('admin.orders.index', ['status' => 'pending'])],
            ['label' => 'Delivered Orders',   'value' => $stats['delivered_orders'],    'color' => '#10b981', 'bg' => '#f0fdf4', 'link' => route('admin.orders.index', ['status' => 'delivered'])],
            ['label' => 'Cancelled Orders',   'value' => $stats['cancelled_orders'],    'color' => '#ef4444', 'bg' => '#fef2f2', 'link' => route('admin.orders.index', ['status' => 'cancelled'])],
            ['label' => 'Pending Approvals',  'value' => $stats['pending_products'] ?? 0, 'color' => '#d97706', 'bg' => '#fef3c7', 'link' => route('admin.products.index', ['status' => 'Pending_Approval'])],
            ['label' => 'Low Stock',          'value' => $stats['low_stock_products'],  'color' => '#f97316', 'bg' => '#fff7ed', 'link' => route('admin.stock.dashboard')],
            ['label' => 'Pending Reviews',    'value' => $stats['pending_reviews'],    'color' => '#8b5cf6', 'bg' => '#ede9fe', 'link' => route('admin.reviews.index')],
        ];
    @endphp
    @foreach($secondaries as $s)
    <div class="col-6 col-md-4 col-lg-2">
        <a href="{{ $s['link'] }}" class="text-decoration-none">
            <div class="card text-center h-100 transition-all hover-shadow" style="border-radius:12px !important; cursor:pointer;">
                <div class="card-body py-3 px-2">
                    <div class="mx-auto mb-2" style="width:36px;height:36px;border-radius:10px;background:{{ $s['bg'] }};display:flex;align-items:center;justify-content:center;">
                        <span style="font-size:1.1rem;font-weight:700;color:{{ $s['color'] }};">{{ number_format($s['value']) }}</span>
                    </div>
                    <p class="mb-0 text-muted" style="font-size:0.7rem;font-weight:600;text-transform:uppercase;letter-spacing:0.05em;">{{ $s['label'] }}</p>
                </div>
            </div>
        </a>
    </div>
    @endforeach
</div>

{{-- Marketplace Partners & Payouts Summary Strip --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <a href="{{ route('admin.sellers.index') }}" class="text-decoration-none d-block h-100">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-bold text-uppercase" style="font-size:0.68rem;">Active Sellers</span>
                    <i class="bi bi-shop text-primary"></i>
                </div>
                <h4 class="fw-bold text-dark mb-0">{{ number_format($stats['approved_sellers'] ?? 0) }} <span class="text-muted fw-normal fs-6">/ {{ number_format($stats['total_sellers'] ?? 0) }}</span></h4>
                <span class="text-muted" style="font-size:0.72rem;">Marketplace Partners</span>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('admin.sellers.index', ['status' => 'pending_approval']) }}" class="text-decoration-none d-block h-100">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-bold text-uppercase" style="font-size:0.68rem;">Pending Sellers</span>
                    <i class="bi bi-person-check text-warning"></i>
                </div>
                <h4 class="fw-bold text-warning mb-0">{{ number_format($stats['pending_sellers'] ?? 0) }}</h4>
                <span class="text-muted" style="font-size:0.72rem;">Awaiting Verification</span>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('admin.sellers.settlements', ['status' => 'ready_for_payout']) }}" class="text-decoration-none d-block h-100">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-bold text-uppercase" style="font-size:0.68rem;">Ready for Payout</span>
                    <i class="bi bi-wallet2 text-info"></i>
                </div>
                <h4 class="fw-bold text-info mb-0">&#8377;{{ number_format($stats['ready_payout_amount'] ?? 0, 2) }}</h4>
                <span class="text-muted" style="font-size:0.72rem;">{{ $stats['ready_payout_count'] ?? 0 }} settlement(s) due</span>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('admin.sellers.settlements') }}" class="text-decoration-none d-block h-100">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-bold text-uppercase" style="font-size:0.68rem;">3P Commission</span>
                    <i class="bi bi-percent text-success"></i>
                </div>
                <h4 class="fw-bold text-success mb-0">&#8377;{{ number_format($stats['commission_earned'] ?? 0, 2) }}</h4>
                <span class="text-muted" style="font-size:0.72rem;">Marketplace Commission Earned</span>
            </div>
        </a>
    </div>
</div>

{{-- Pending Product Approvals Queue Card --}}
@if(($stats['pending_products'] ?? 0) > 0)
<div class="card mb-4 border-0 shadow-sm rounded-4 overflow-hidden" style="background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%); border: 1px solid #fde68a !important;">
    <div class="card-header bg-white bg-opacity-75 py-3 px-4 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-warning text-dark rounded-pill px-2.5 py-1 fw-bold">
                <i class="bi bi-hourglass-split me-1"></i> Action Needed
            </span>
            <h6 class="mb-0 fw-bold text-dark fs-6">Pending Product Approvals ({{ $stats['pending_products'] }})</h6>
        </div>
        <a href="{{ route('admin.products.index', ['status' => 'Pending_Approval']) }}" class="btn btn-sm btn-outline-warning text-dark fw-bold rounded-pill px-3">
            View All Pending Queue →
        </a>
    </div>
    <div class="card-body p-3">
        <div class="row g-3">
            @foreach($pendingProducts as $p)
                <div class="col-md-6 col-xl-4">
                    <div class="p-3 bg-white rounded-3 border shadow-xs d-flex align-items-center justify-content-between gap-3 h-100">
                        <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                            @if($p->main_image)
                                <img src="{{ \App\Support\Media::url($p->main_image) }}" class="rounded-2 border flex-shrink-0" style="width: 44px; height: 44px; object-fit: cover;">
                            @else
                                <div class="rounded-2 bg-light d-flex align-items-center justify-content-center text-muted border flex-shrink-0" style="width: 44px; height: 44px;">
                                    <i class="bi bi-box-seam fs-5"></i>
                                </div>
                            @endif
                            <div class="overflow-hidden">
                                <a href="{{ route('admin.products.show', $p) }}" class="fw-bold text-dark text-decoration-none small text-truncate d-block mb-0.5">
                                    {{ $p->name }}
                                </a>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    ₹{{ number_format($p->price, 2) }} &bull; <span class="text-primary">{{ $p->category?->name ?? 'Category' }}</span>
                                </div>
                                <div class="text-muted" style="font-size: 0.68rem;">
                                    By: {{ $p->submitter->name ?? 'Product Manager' }}
                                </div>
                            </div>
                        </div>
                        <div class="d-flex flex-column gap-1 flex-shrink-0">
                            <a href="{{ route('admin.products.show', $p) }}" class="btn btn-sm btn-primary rounded-pill px-2.5 py-1" style="font-size: 0.72rem;">
                                <i class="bi bi-check2-circle me-1"></i>Review
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- Charts Row --}}
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card h-100" style="border-radius:14px !important;">
            <div class="card-header d-flex align-items-center justify-content-between" style="background:#fff;border-bottom:1px solid #f1f5f9;padding:1rem 1.25rem;">
                <div>
                    <h6 class="mb-0 fw-bold" style="font-size:0.9rem;">Revenue & Orders Trend</h6>
                    <p class="mb-0 text-muted" style="font-size:0.72rem;">{{ request('period', 'last_7_days') === 'last_7_days' ? 'Last 7 days' : ucwords(str_replace('_', ' ', request('period', 'last_7_days'))) }}</p>
                </div>
                <div class="d-flex gap-3" style="font-size:0.72rem;">
                    <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#6366f1;margin-right:4px;"></span>Revenue</span>
                    <span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#10b981;margin-right:4px;"></span>Orders</span>
                </div>
            </div>
            <div class="card-body" style="padding:1.25rem;">
                <canvas id="revenueOrdersChart" height="280"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100" style="border-radius:14px !important;">
            <div class="card-header" style="background:#fff;border-bottom:1px solid #f1f5f9;padding:1rem 1.25rem;">
                <h6 class="mb-0 fw-bold" style="font-size:0.9rem;">Order Status</h6>
                <p class="mb-0 text-muted" style="font-size:0.72rem;">Distribution breakdown</p>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center" style="padding:1.25rem;">
                <canvas id="orderStatusChart"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- Latest Orders + Low Stock --}}
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card" style="border-radius:14px !important;">
            <div class="card-header d-flex align-items-center justify-content-between" style="background:#fff;border-bottom:1px solid #f1f5f9;padding:1rem 1.25rem;">
                <h6 class="mb-0 fw-bold" style="font-size:0.9rem;">Latest Orders</h6>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-light" style="font-size:0.75rem;border:1px solid #e2e8f0;">View All →</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Order</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th class="pe-4 text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($latestOrders as $order)
                        <tr>
                            <td class="ps-4">
                                <a href="{{ route('admin.orders.show', $order) }}" class="fw-bold text-decoration-none" style="color:#6366f1;font-size:0.82rem;">{{ $order->order_number }}</a>
                                <div style="font-size:0.7rem;color:#94a3b8;">{{ $order->created_at->diffForHumans() }}</div>
                            </td>
                            <td style="font-size:0.82rem;">{{ $order->user->name ?? '—' }}</td>
                            <td class="fw-semibold" style="font-size:0.82rem;">₹{{ number_format($order->total_amount, 2) }}</td>
                            <td class="pe-4 text-end">
                                @include('customer.components.order-status-badge', ['status' => $order->status])
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center py-4 text-muted">No recent orders.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card" style="border-radius:14px !important;">
            <div class="card-header d-flex align-items-center justify-content-between" style="background:#fff;border-bottom:1px solid #f1f5f9;padding:1rem 1.25rem;">
                <h6 class="mb-0 fw-bold" style="font-size:0.9rem;">⚠️ Low Stock Alert</h6>
                <a href="{{ route('admin.stock.dashboard') }}" class="btn btn-sm btn-light" style="font-size:0.75rem;border:1px solid #e2e8f0;">Manage Stock →</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Product</th>
                            <th class="pe-4 text-end">Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lowStockProducts as $product)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold" style="font-size:0.82rem;color:#0f172a;">{{ Str::limit($product->name, 28) }}</div>
                                <div style="font-size:0.7rem;color:#94a3b8;">{{ $product->sku }}</div>
                            </td>
                            <td class="pe-4 text-end">
                                <span class="badge" style="background:#fee2e2;color:#dc2626;border-radius:999px;font-size:0.7rem;padding:0.28em 0.75em;">
                                    {{ $product->stock }} left
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="2" class="text-center py-4 text-muted">All products well stocked ✅</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Latest Customers + Pending Reviews --}}
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card" style="border-radius:14px !important;">
            <div class="card-header d-flex align-items-center justify-content-between" style="background:#fff;border-bottom:1px solid #f1f5f9;padding:1rem 1.25rem;">
                <h6 class="mb-0 fw-bold" style="font-size:0.9rem;">New Customers</h6>
                <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-light" style="font-size:0.75rem;border:1px solid #e2e8f0;">View All →</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th class="ps-4">Customer</th><th class="pe-4 text-end">Joined</th></tr></thead>
                    <tbody>
                        @forelse($latestCustomers as $customer)
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-2">
                                    <div style="width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#8b5cf6);display:flex;align-items:center;justify-content:center;font-size:0.7rem;font-weight:700;color:#fff;flex-shrink:0;">
                                        {{ strtoupper(substr($customer->name,0,1)) }}
                                    </div>
                                    <div>
                                        <div class="fw-semibold" style="font-size:0.82rem;">{{ $customer->name }}</div>
                                        <div style="font-size:0.7rem;color:#94a3b8;">{{ $customer->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="pe-4 text-end" style="font-size:0.75rem;color:#94a3b8;">{{ $customer->created_at->diffForHumans() }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="2" class="text-center py-4 text-muted">No new customers.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card" style="border-radius:14px !important;">
            <div class="card-header d-flex align-items-center justify-content-between" style="background:#fff;border-bottom:1px solid #f1f5f9;padding:1rem 1.25rem;">
                <h6 class="mb-0 fw-bold" style="font-size:0.9rem;">Pending Reviews</h6>
                <a href="{{ route('admin.reviews.index') }}" class="btn btn-sm btn-light" style="font-size:0.75rem;border:1px solid #e2e8f0;">Manage →</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th class="ps-4">Review</th><th class="pe-4 text-end">Rating</th></tr></thead>
                    <tbody>
                        @forelse($pendingReviews as $review)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold" style="font-size:0.82rem;">{{ Str::limit($review->product->name ?? '—', 24) }}</div>
                                <div style="font-size:0.7rem;color:#94a3b8;">by {{ $review->user->name ?? '—' }} · {{ $review->created_at->diffForHumans() }}</div>
                            </td>
                            <td class="pe-4 text-end">
                                <span style="color:#f59e0b;font-size:0.8rem;">
                                    @for($i=1;$i<=5;$i++){{ $i <= $review->rating ? '★' : '☆' }}@endfor
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="2" class="text-center py-4 text-muted">No pending reviews ✅</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@endif
@endsection

@if($is_super_admin ?? true)
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chartData = @json($charts);

    // ── Revenue & Orders Chart ──
    const revenueCtx = document.getElementById('revenueOrdersChart');
    if (revenueCtx) {
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: chartData.order_trend.labels.map(d => {
                    if (typeof d === 'string' && d.length === 7) {
                        const parts = d.split('-');
                        const dt = new Date(parseInt(parts[0]), parseInt(parts[1]) - 1, 1);
                        return dt.toLocaleDateString('en-IN', { month: 'short', year: '2-digit' });
                    }
                    const dt = new Date(d + 'T00:00:00');
                    return isNaN(dt.getTime()) ? d : dt.toLocaleDateString('en-IN', { day: 'numeric', month: 'short' });
                }),
                datasets: [
                    {
                        label: 'Revenue (₹)',
                        data: chartData.revenue_trend.values,
                        borderColor: '#6366f1',
                        backgroundColor: 'rgba(99,102,241,0.08)',
                        borderWidth: 2.5,
                        pointRadius: 4,
                        pointBackgroundColor: '#6366f1',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        tension: 0.4,
                        fill: true,
                        yAxisID: 'y1',
                    },
                    {
                        label: 'Orders',
                        data: chartData.order_trend.values,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16,185,129,0.07)',
                        borderWidth: 2.5,
                        pointRadius: 4,
                        pointBackgroundColor: '#10b981',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        tension: 0.4,
                        fill: true,
                        yAxisID: 'y',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#94a3b8',
                        bodyColor: '#fff',
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            label: (ctx) => ctx.dataset.label === 'Revenue (₹)'
                                ? ` ₹${parseFloat(ctx.raw).toLocaleString('en-IN')}`
                                : ` ${ctx.raw} orders`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: '#f1f5f9', drawBorder: false },
                        ticks: { color: '#94a3b8', font: { size: 11 } }
                    },
                    y: {
                        position: 'left',
                        grid: { color: '#f8fafc', drawBorder: false },
                        ticks: { color: '#10b981', font: { size: 11 }, stepSize: 1 },
                        title: { display: false }
                    },
                    y1: {
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        ticks: {
                            color: '#6366f1', font: { size: 11 },
                            callback: v => '₹' + Number(v).toLocaleString('en-IN')
                        }
                    }
                }
            }
        });
    }

    // ── Order Status Doughnut ──
    const statusCtx = document.getElementById('orderStatusChart');
    if (statusCtx) {
        const statusColors = {
            pending:           '#f59e0b',
            confirmed:         '#6366f1',
            packed:            '#06b6d4',
            shipped:           '#8b5cf6',
            'out for delivery':'#f97316',
            delivered:         '#10b981',
            cancelled:         '#ef4444',
        };
        const labels  = Object.keys(chartData.order_status_distribution);
        const values  = Object.values(chartData.order_status_distribution);
        const colors  = labels.map(l => statusColors[l] ?? '#94a3b8');

        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: labels.map(l => l.charAt(0).toUpperCase() + l.slice(1)),
                datasets: [{ data: values, backgroundColor: colors, borderWidth: 2, borderColor: '#fff', hoverOffset: 6 }]
            },
            options: {
                responsive: true,
                cutout: '68%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { font: { size: 11 }, padding: 12, color: '#64748b', boxWidth: 10, usePointStyle: true }
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#94a3b8',
                        bodyColor: '#fff',
                        padding: 10,
                        cornerRadius: 8,
                    }
                }
            }
        });
    }
});
</script>
@endpush
@endif
