@extends('seller.layouts.app')

@section('content')
<div class="container-fluid px-0">
    <!-- Welcome Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold text-dark mb-1">Welcome back, {{ $profile->shop_name }}</h2>
            <p class="text-muted small mb-0">Merchant ID: SC-SEL-{{ str_pad($profile->id, 4, '0', STR_PAD_LEFT) }} | Primary Category: {{ $profile->category->name ?? 'General Marketplace' }}</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-light text-dark border px-3 py-2 small">
                <i class="bi bi-percent text-success me-1"></i> Commission: <strong>{{ $profile->getEffectiveCommissionPercentage() }}%</strong>
            </span>
            @if($profile->hasCompletedKyc())
                <a href="{{ route('seller.products.create') }}" class="btn btn-primary d-flex align-items-center gap-1" style="background-color: var(--primary); border-color: var(--primary);">
                    <i class="bi bi-plus-circle"></i> Add New Product
                </a>
            @else
                <a href="{{ route('seller.profile') }}" class="btn btn-warning text-dark fw-semibold d-flex align-items-center gap-1">
                    <i class="bi bi-lock-fill"></i> Unlock Product Upload
                </a>
            @endif
        </div>
    </div>

    @if(!$profile->hasCompletedKyc())
    <!-- Stage 2 Setup Prompt Banner -->
    <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-left: 5px solid #f59e0b !important;">
        <div class="card-body p-3 p-md-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-warning text-dark fw-bold">Step 2 Setup ({{ $profile->kycCompletionPercentage() }}% Done)</span>
                    <strong class="text-dark">Complete Pickup Address, Bank Account & PAN</strong>
                </div>
                <p class="text-muted small mb-0">
                    Your account is approved! Add your exact shop pickup address (for our riders) and bank details (for weekly payouts) so your products can go live. GST is optional.
                </p>
            </div>
            <a href="{{ route('seller.profile') }}" class="btn btn-warning fw-bold text-dark flex-shrink-0 px-4">
                Complete Shop Setup <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
    @endif

    <!-- Metrics Cards -->
    <div class="row g-3 mb-4">
        <!-- Live Products -->
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-muted small text-uppercase fw-semibold">Live on Store</span>
                        <h3 class="fw-bold text-dark my-1">{{ $liveProducts }}</h3>
                        <span class="badge bg-success bg-opacity-10 text-success small">Active & Selling</span>
                    </div>
                    <div class="rounded-3 bg-success bg-opacity-10 text-success p-2 fs-4">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Review -->
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-muted small text-uppercase fw-semibold">Under Review</span>
                        <h3 class="fw-bold text-dark my-1">{{ $pendingProducts }}</h3>
                        <span class="badge bg-warning bg-opacity-10 text-warning small">Pending Approval</span>
                    </div>
                    <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-2 fs-4">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rejected / Action Required -->
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-muted small text-uppercase fw-semibold">Action Required</span>
                        <h3 class="fw-bold text-dark my-1">{{ $rejectedProducts }}</h3>
                        <span class="badge bg-danger bg-opacity-10 text-danger small">{{ $rejectedProducts > 0 ? 'Needs Update' : 'All Clear' }}</span>
                    </div>
                    <div class="rounded-3 bg-danger bg-opacity-10 text-danger p-2 fs-4">
                        <i class="bi bi-exclamation-octagon"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Low Stock Alert -->
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="text-muted small text-uppercase fw-semibold">Low Stock Items</span>
                        <h3 class="fw-bold text-dark my-1">{{ $lowStockProducts }}</h3>
                        <span class="badge bg-secondary bg-opacity-10 text-secondary small">&le; 5 units left</span>
                    </div>
                    <div class="rounded-3 bg-secondary bg-opacity-10 text-secondary p-2 fs-4">
                        <i class="bi bi-boxes"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payouts Quick Summary Strip -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div class="d-flex flex-wrap gap-4 align-items-center">
                <div>
                    <span class="text-muted small d-block">Pending Settlement Balance</span>
                    <strong class="fs-5 text-warning">&#8377;{{ number_format($pendingPayout, 2) }}</strong>
                </div>
                <div class="vr d-none d-sm-block"></div>
                <div>
                    <span class="text-muted small d-block">Total Paid to Your Bank</span>
                    <strong class="fs-5 text-success">&#8377;{{ number_format($totalPaidOut, 2) }}</strong>
                </div>
            </div>
            <a href="{{ route('seller.settlements.index') }}" class="btn btn-sm btn-outline-primary">
                View Commission &amp; Payouts <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>

    <!-- Recent Products & Recent Orders Split Grid -->
    <div class="row g-4">
        <!-- Recent Products -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-box-seam me-2 text-primary"></i> Recently Submitted Products</h5>
                    <a href="{{ route('seller.products.index') }}" class="btn btn-sm btn-link text-decoration-none p-0 text-primary fw-semibold">View All <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="card-body p-0">
                    @if($recentProducts->isEmpty())
                        <div class="text-center py-5">
                            <i class="bi bi-box2 text-muted fs-1 mb-2 d-block"></i>
                            <h6 class="text-muted mb-2">No products added yet</h6>
                            @if($profile->hasCompletedKyc())
                                <a href="{{ route('seller.products.create') }}" class="btn btn-sm btn-outline-primary">Upload First Product</a>
                            @else
                                <a href="{{ route('seller.profile') }}" class="btn btn-sm btn-outline-warning text-dark fw-semibold"><i class="bi bi-lock-fill me-1"></i> Complete Shop Setup to Upload</a>
                            @endif
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light small text-muted">
                                    <tr>
                                        <th>Product</th>
                                        <th>Selling Price</th>
                                        <th>Stock</th>
                                        <th>Status</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="small">
                                    @foreach($recentProducts as $prod)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    @if($prod->main_image)
                                                        <img src="{{ \App\Support\Media::url($prod->main_image) }}" class="rounded border" style="width: 38px; height: 38px; object-fit: cover;">
                                                    @else
                                                        <div class="rounded bg-light border d-flex align-items-center justify-content-center text-muted" style="width: 38px; height: 38px;">
                                                            <i class="bi bi-image"></i>
                                                        </div>
                                                    @endif
                                                    <div>
                                                        <span class="fw-semibold text-dark d-block text-truncate" style="max-width: 180px;">{{ $prod->name }}</span>
                                                        <span class="text-muted" style="font-size: 0.75rem;">SKU: {{ $prod->sku }}</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <strong class="text-dark">&#8377;{{ number_format($prod->price, 2) }}</strong>
                                                @if($prod->mrp > $prod->price)
                                                    <span class="text-muted text-decoration-line-through d-block" style="font-size: 0.75rem;">&#8377;{{ number_format($prod->mrp, 2) }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge {{ $prod->stock > 5 ? 'bg-light text-dark border' : 'bg-danger text-white' }} px-2 py-1">
                                                    {{ $prod->stock }} units
                                                </span>
                                            </td>
                                            <td>
                                                @if($prod->status === 'Active')
                                                    <span class="badge bg-success bg-opacity-10 text-success">Live</span>
                                                @elseif($prod->status === 'Pending_Approval')
                                                    <span class="badge bg-warning bg-opacity-10 text-warning">Reviewing</span>
                                                @elseif($prod->status === 'Rejected')
                                                    <span class="badge bg-danger bg-opacity-10 text-danger">Action Needed</span>
                                                @else
                                                    <span class="badge bg-secondary">{{ $prod->status }}</span>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route('seller.products.edit', $prod) }}" class="btn btn-sm btn-outline-secondary py-1 px-2">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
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

        <!-- Recent Customer Orders -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-bag-check me-2 text-primary"></i> Customer Orders</h5>
                    <a href="{{ route('seller.orders.index') }}" class="btn btn-sm btn-link text-decoration-none p-0 text-primary fw-semibold">View All <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="card-body p-0">
                    @if($recentOrderItems->isEmpty())
                        <div class="text-center py-5">
                            <i class="bi bi-cart-x text-muted fs-1 mb-2 d-block"></i>
                            <h6 class="text-muted mb-0">No orders received yet</h6>
                            <p class="text-muted small mt-1">Once products are approved and live, customer orders will appear here.</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light small text-muted">
                                    <tr>
                                        <th>Order #</th>
                                        <th>Item</th>
                                        <th>Qty</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody class="small">
                                    @foreach($recentOrderItems as $item)
                                        <tr>
                                            <td>
                                                <a href="{{ route('seller.orders.show', $item->fulfillment_id ?? $item->order_id) }}" class="fw-bold text-primary text-decoration-none">
                                                    {{ $item->fulfillment->sub_order_number ?? ($item->order->order_number ?? '#' . $item->order_id) }}
                                                </a>
                                                <span class="d-block text-muted" style="font-size: 0.72rem;">{{ $item->created_at->format('d M, h:i A') }}</span>
                                            </td>
                                            <td>
                                                <span class="d-block text-truncate fw-semibold text-dark" style="max-width: 140px;">{{ $item->product_name }}</span>
                                                @if($item->selected_option)
                                                    <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">{{ $item->selected_option }}</span>
                                                @endif
                                            </td>
                                            <td><strong>{{ $item->quantity }}</strong></td>
                                            <td>
                                                <span class="badge bg-light text-dark border">{{ $item->order->status ?? 'Processing' }}</span>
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
    </div>
</div>
@endsection
