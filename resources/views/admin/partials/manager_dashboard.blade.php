<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <h5 class="fw-bold text-dark mb-0">Account Manager Overview: {{ $manager->name ?? 'Admin' }}</h5>
        <p class="text-muted small mb-0">Scoped strictly to sellers assigned to you by Super Admin.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.sellers.index') }}" class="btn btn-sm btn-outline-primary fw-semibold">My Assigned Sellers</a>
        <a href="{{ route('admin.products.index', ['status' => 'Pending_Approval']) }}" class="btn btn-sm btn-primary fw-semibold">Review Pending Products</a>
    </div>
</div>

{{-- Primary KPI Strip --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <a href="{{ route('admin.sellers.index') }}" class="text-decoration-none d-block h-100">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #0d9488 !important;">
                <div class="card-body py-3 px-4">
                    <p class="mb-1 text-uppercase fw-bold small" style="font-size: 0.7rem; color: #0d9488;">Assigned Sellers</p>
                    <h3 class="mb-0 fw-bolder text-dark">{{ number_format($stats['assigned_sellers']) }}</h3>
                    <span class="text-muted small" style="font-size: 0.74rem;">{{ $stats['approved_sellers'] }} Approved | {{ $stats['kyc_verified_sellers'] }} KYC Verified</span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('admin.products.index') }}" class="text-decoration-none d-block h-100">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #4f46e5 !important;">
                <div class="card-body py-3 px-4">
                    <p class="mb-1 text-uppercase fw-bold small" style="font-size: 0.7rem; color: #4f46e5;">Sellers' Products</p>
                    <h3 class="mb-0 fw-bolder text-dark">{{ number_format($stats['total_products']) }}</h3>
                    <span class="text-muted small" style="font-size: 0.74rem;">{{ $stats['active_products'] }} Live Active</span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('admin.products.index', ['status' => 'Pending_Approval']) }}" class="text-decoration-none d-block h-100">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #d97706 !important;">
                <div class="card-body py-3 px-4">
                    <p class="mb-1 text-uppercase fw-bold small" style="font-size: 0.7rem; color: #d97706;">Pending QC Approvals</p>
                    <h3 class="mb-0 fw-bolder text-dark">{{ number_format($stats['pending_products']) }}</h3>
                    <span class="text-muted small" style="font-size: 0.74rem;">{{ $stats['rejected_products'] }} Rejected</span>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('admin.sellers.settlements') }}" class="text-decoration-none d-block h-100">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #0284c7 !important;">
                <div class="card-body py-3 px-4">
                    <p class="mb-1 text-uppercase fw-bold small" style="font-size: 0.7rem; color: #0284c7;">Active Shipments</p>
                    <h3 class="mb-0 fw-bolder text-dark">{{ number_format($stats['sub_shipments_to_pack']) }}</h3>
                    <span class="text-muted small" style="font-size: 0.74rem;">{{ $stats['sub_shipments_total'] }} Total Sub-Orders</span>
                </div>
            </div>
        </a>
    </div>
</div>

{{-- Payout Read-Only Strip + Alert Metrics --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <span class="text-muted small text-uppercase fw-semibold" style="font-size: 0.7rem;">Sellers Payouts: In Return Window</span>
            <h5 class="fw-bold text-warning my-1 mb-0">Rs. {{ number_format($stats['pending_return_window'], 2) }}</h5>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <span class="text-muted small text-uppercase fw-semibold" style="font-size: 0.7rem;">Sellers Payouts: Ready for Super Admin Pay</span>
            <h5 class="fw-bold text-info my-1 mb-0">Rs. {{ number_format($stats['ready_payout_amount'], 2) }}</h5>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3">
            <span class="text-muted small text-uppercase fw-semibold" style="font-size: 0.7rem;">Sellers Payouts: Settled (Paid)</span>
            <h5 class="fw-bold text-success my-1 mb-0">Rs. {{ number_format($stats['paid_payout_amount'], 2) }}</h5>
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- Assigned Sellers Table --}}
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark">My Assigned Sellers</h6>
                <a href="{{ route('admin.sellers.index') }}" class="small text-primary text-decoration-none fw-semibold">View All</a>
            </div>
            <div class="card-body p-0">
                @if($assignedSellers->isEmpty())
                    <div class="text-center py-4 text-muted small">No sellers assigned to you yet.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light text-muted">
                                <tr>
                                    <th>Seller Shop</th>
                                    <th>Pickup Hub</th>
                                    <th>Products</th>
                                    <th>KYC</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($assignedSellers as $sel)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.sellers.show', $sel) }}" class="fw-bold text-dark text-decoration-none">{{ $sel->shop_name }}</a>
                                        </td>
                                        <td>{{ $sel->pickup_city }} ({{ $sel->pickup_pincode }})</td>
                                        <td><strong>{{ $sel->products_count }}</strong></td>
                                        <td>
                                            @if($sel->is_bank_verified)
                                                <span class="badge bg-success bg-opacity-10 text-success">Verified</span>
                                            @elseif($sel->hasCompletedKyc())
                                                <span class="badge bg-info bg-opacity-10 text-info">Submitted</span>
                                            @else
                                                <span class="badge bg-warning bg-opacity-15 text-dark">Stage 2 Pending</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Pending Product Approvals Queue --}}
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark">Products Awaiting Your Approval</h6>
                <a href="{{ route('admin.products.index', ['status' => 'Pending_Approval']) }}" class="small text-primary text-decoration-none fw-semibold">Review All</a>
            </div>
            <div class="card-body p-0">
                @if($pendingProducts->isEmpty())
                    <div class="text-center py-4 text-muted small">All assigned seller products have been reviewed.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light text-muted">
                                <tr>
                                    <th>Product</th>
                                    <th>Seller</th>
                                    <th>Price</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pendingProducts as $prod)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.products.show', $prod) }}" class="fw-bold text-dark text-decoration-none d-block">{{ Str::limit($prod->name, 28) }}</a>
                                            <span class="text-muted" style="font-size: 0.72rem;">{{ $prod->category->name ?? '-' }}</span>
                                        </td>
                                        <td>{{ $prod->seller->shop_name ?? '-' }}</td>
                                        <td>Rs. {{ number_format($prod->price, 2) }}</td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.products.show', $prod) }}" class="btn btn-sm btn-outline-primary py-0 px-2">Review</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Low Stock Alert & Recent Shipments --}}
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark">Low Stock Products (&lt;= 5 Units)</h6>
                <a href="{{ route('admin.products.index', ['stock_filter' => 'low']) }}" class="small text-danger text-decoration-none fw-semibold">View All</a>
            </div>
            <div class="card-body p-0">
                @if($lowStockProducts->isEmpty())
                    <div class="text-center py-4 text-muted small">No low-stock items among your assigned sellers.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light text-muted">
                                <tr>
                                    <th>Product</th>
                                    <th>Seller</th>
                                    <th class="text-end">Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($lowStockProducts as $lp)
                                    <tr>
                                        <td><a href="{{ route('admin.products.show', $lp) }}" class="text-dark fw-semibold text-decoration-none">{{ Str::limit($lp->name, 30) }}</a></td>
                                        <td>{{ $lp->seller->shop_name ?? '-' }}</td>
                                        <td class="text-end"><span class="badge bg-danger bg-opacity-10 text-danger fw-bold">{{ $lp->stock }} left</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-dark">Recent Assigned Seller Shipments</h6>
            </div>
            <div class="card-body p-0">
                @if($recentSubOrders->isEmpty())
                    <div class="text-center py-4 text-muted small">No sub-orders generated yet for your assigned sellers.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light text-muted">
                                <tr>
                                    <th>Sub-Order</th>
                                    <th>Seller</th>
                                    <th>Seller Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentSubOrders as $sub)
                                    <tr>
                                        <td><strong class="font-monospace text-dark">{{ $sub->sub_order_number ?? $sub->order?->order_number }}</strong></td>
                                        <td>{{ $sub->seller->shop_name ?? '-' }}</td>
                                        <td><span class="badge bg-light text-dark border text-capitalize">{{ str_replace('_', ' ', $sub->seller_status) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
