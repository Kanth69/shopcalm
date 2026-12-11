@extends('admin.layouts.app')

@section('header', 'Products')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Products</li>
@endsection

@section('actions')
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary fw-semibold px-3" style="border-radius: 10px; font-size:0.875rem;">
        <i class="bi bi-plus-lg me-1"></i> Add Product
    </a>
@endsection

@push('styles')
<style>
    .action-btn-circle {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid transparent;
        transition: all 0.2s cubic-bezier(.4,0,.2,1);
        text-decoration: none;
        font-size: 0.85rem;
    }
    .action-btn-circle:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
    }
    .action-btn-view {
        background: #f1f5f9;
        color: #475569;
        border-color: #e2e8f0;
    }
    .action-btn-view:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .action-btn-edit {
        background: #ede9fe;
        color: #6366f1;
        border-color: #ddd6fe;
    }
    .action-btn-edit:hover {
        background: #ddd6fe;
        color: #4f46e5;
    }
    .action-btn-delete {
        background: #fee2e2;
        color: #ef4444;
        border-color: #fecaca;
    }
    .action-btn-delete:hover {
        background: #fecaca;
        color: #dc2626;
    }
</style>
@endpush

@section('content')

{{-- Super Admin / Account Manager Catalog KPI Strip --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3 col-lg">
        <a href="{{ route('admin.products.index') }}" class="text-decoration-none d-block h-100">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold" style="font-size: 0.68rem;">{{ ($isSuperAdmin ?? true) ? 'All Catalog SKUs' : 'My Assigned Catalog' }}</span>
                <h4 class="fw-bold text-dark my-1 mb-0">{{ number_format($totalCount) }}</h4>
                <span class="text-success small" style="font-size: 0.72rem;">{{ $activeCount }} Live Active</span>
            </div>
        </a>
    </div>
    @if($isSuperAdmin ?? true)
        <div class="col-6 col-md-3 col-lg">
            <a href="{{ route('admin.products.index', ['owner_type' => 'in_house']) }}" class="text-decoration-none d-block h-100">
                <div class="card border-0 shadow-sm p-3 h-100">
                    <span class="text-muted small text-uppercase fw-semibold" style="font-size: 0.68rem;">ShopCalm 1P Store</span>
                    <h4 class="fw-bold text-primary my-1 mb-0">{{ number_format($inHouseCount ?? 0) }}</h4>
                    <span class="text-muted small" style="font-size: 0.72rem;">Direct In-House</span>
                </div>
            </a>
        </div>
    @endif
    <div class="col-6 col-md-3 col-lg">
        <a href="{{ route('admin.products.index', ['owner_type' => 'marketplace']) }}" class="text-decoration-none d-block h-100">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold" style="font-size: 0.68rem;">{{ ($isSuperAdmin ?? true) ? 'Marketplace 3P' : 'My Sellers SKUs' }}</span>
                <h4 class="fw-bold text-info my-1 mb-0">{{ number_format($marketplaceCount ?? 0) }}</h4>
                <span class="text-muted small" style="font-size: 0.72rem;">{{ $sellerSubmittedCount ?? 0 }} Seller | {{ $adminCreatedCount ?? 0 }} Staff</span>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3 col-lg">
        <a href="{{ route('admin.products.index', ['status' => 'Pending_Approval']) }}" class="text-decoration-none d-block h-100">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold" style="font-size: 0.68rem;">Pending Approval</span>
                <h4 class="fw-bold text-warning my-1 mb-0">{{ number_format($pendingCount) }}</h4>
                <span class="text-muted small" style="font-size: 0.72rem;">Needs QC Review</span>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3 col-lg">
        <a href="{{ route('admin.products.index', ['stock_filter' => 'low']) }}" class="text-decoration-none d-block h-100">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold" style="font-size: 0.68rem;">Low / Out Stock</span>
                <h4 class="fw-bold text-danger my-1 mb-0">{{ number_format($lowStockCount ?? 0) }}</h4>
                <span class="text-muted small" style="font-size: 0.72rem;">Stock &lt;= 5 Units</span>
            </div>
        </a>
    </div>
</div>

@if($pendingCount > 0)
    <div class="alert border-0 shadow-sm rounded-4 p-3.5 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-3" 
        style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-left: 5px solid #d97706 !important;">
        <div class="d-flex align-items-center gap-3">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(217, 119, 6, 0.15); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i class="bi bi-hourglass-split text-warning fs-4" style="color: #b45309 !important;"></i>
            </div>
            <div>
                <h6 class="fw-bold mb-0.5" style="color: #92400e; font-size: 0.95rem;">
                    {{ $pendingCount }} {{ Str::plural('Product Submission', $pendingCount) }} Awaiting Your Review & Approval
                </h6>
                <p class="mb-0 text-muted small" style="font-size: 0.78rem;">
                    Marketplace sellers have submitted new or revised products for quality review and storefront publication.
                </p>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.products.index', ['status' => 'Pending_Approval']) }}" class="btn btn-warning text-dark fw-bold rounded-pill px-3.5 py-1.5 shadow-sm" style="font-size: 0.82rem;">
                <i class="bi bi-eye me-1"></i> Filter Pending Items ({{ $pendingCount }})
            </a>
        </div>
    </div>
@endif

{{-- Quick Status Filter Tabs --}}
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('admin.products.index') }}" class="btn btn-sm rounded-pill px-3 py-1.5 fw-bold shadow-xs {{ !request('status') ? 'btn-dark text-white' : 'btn-outline-secondary bg-white text-dark' }}">
        All Products <span class="badge {{ !request('status') ? 'bg-white text-dark' : 'bg-secondary text-white' }} ms-1">{{ $totalCount }}</span>
    </a>
    <a href="{{ route('admin.products.index', ['status' => 'Pending_Approval']) }}" class="btn btn-sm rounded-pill px-3 py-1.5 fw-bold shadow-xs {{ request('status') === 'Pending_Approval' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark bg-white' }}">
        <i class="bi bi-hourglass-split me-1 text-warning"></i> Pending Approvals 
        @if($pendingCount > 0)
            <span class="badge bg-danger text-white ms-1">{{ $pendingCount }}</span>
        @else
            <span class="badge bg-light text-muted ms-1">0</span>
        @endif
    </a>
    <a href="{{ route('admin.products.index', ['status' => 'Active']) }}" class="btn btn-sm rounded-pill px-3 py-1.5 fw-bold shadow-xs {{ request('status') === 'Active' ? 'btn-success text-white' : 'btn-outline-success text-success bg-white' }}">
        <i class="bi bi-check-circle me-1"></i> Live & Active <span class="badge {{ request('status') === 'Active' ? 'bg-white text-success' : 'bg-success text-white' }} ms-1">{{ $activeCount }}</span>
    </a>
    <a href="{{ route('admin.products.index', ['status' => 'Rejected']) }}" class="btn btn-sm rounded-pill px-3 py-1.5 fw-bold shadow-xs {{ request('status') === 'Rejected' ? 'btn-danger text-white' : 'btn-outline-danger text-danger bg-white' }}">
        <i class="bi bi-x-circle me-1"></i> Rejected <span class="badge {{ request('status') === 'Rejected' ? 'bg-white text-danger' : 'bg-danger text-white' }} ms-1">{{ $rejectedCount }}</span>
    </a>
    <a href="{{ route('admin.products.index', ['status' => 'Inactive']) }}" class="btn btn-sm rounded-pill px-3 py-1.5 fw-bold shadow-xs {{ request('status') === 'Inactive' ? 'btn-secondary text-white' : 'btn-outline-secondary bg-white text-dark' }}">
        Inactive <span class="badge {{ request('status') === 'Inactive' ? 'bg-white text-dark' : 'bg-secondary text-white' }} ms-1">{{ $inactiveCount }}</span>
    </a>
</div>

{{-- Filters Card --}}
<div class="card mb-4" style="border-radius: 14px !important;">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('admin.products.index') }}">
            <div class="row g-2 align-items-center">
                <div class="col-md-3">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted" style="border-radius: 10px 0 0 10px; border-color: #cbd5e1;">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" name="search" class="form-control border-start-0 ps-0" 
                            placeholder="Search product name or SKU..." 
                            value="{{ request('search') }}"
                            style="border-radius: 0 10px 10px 0; border-color: #cbd5e1; font-size: 0.85rem;">
                    </div>
                </div>
                <div class="col-md-2">
                    <select name="category_id" class="form-select" style="border-radius: 10px; border-color: #cbd5e1; font-size: 0.85rem;" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="brand_id" class="form-select" style="border-radius: 10px; border-color: #cbd5e1; font-size: 0.85rem;" onchange="this.form.submit()">
                        <option value="">All Brands</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}" {{ request('brand_id') == $brand->id ? 'selected' : '' }}>
                                {{ $brand->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select" style="border-radius: 10px; border-color: #cbd5e1; font-size: 0.85rem;" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="Active" {{ request('status') == 'Active' ? 'selected' : '' }}>Active</option>
                        <option value="Pending_Approval" {{ request('status') == 'Pending_Approval' ? 'selected' : '' }}>Pending Approval</option>
                        <option value="Rejected" {{ request('status') == 'Rejected' ? 'selected' : '' }}>Rejected</option>
                        <option value="Inactive" {{ request('status') == 'Inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="seller_filter" class="form-select" style="border-radius: 10px; border-color: #cbd5e1; font-size: 0.85rem;" onchange="this.form.submit()">
                        <option value="">{{ ($isSuperAdmin ?? true) ? 'All Product Owners' : 'All Assigned Sellers' }}</option>
                        @if($isSuperAdmin ?? true)
                            <option value="in_house" {{ request('seller_filter') == 'in_house' ? 'selected' : '' }}>ShopCalm (In-House 1P)</option>
                        @endif
                        @if(isset($sellers))
                            @foreach($sellers as $sel)
                                <option value="{{ $sel->id }}" {{ request('seller_filter') == $sel->id ? 'selected' : '' }}>Seller: {{ $sel->shop_name }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="creator_type" class="form-select" style="border-radius: 10px; border-color: #cbd5e1; font-size: 0.85rem;" onchange="this.form.submit()">
                        <option value="">Created By: Anyone</option>
                        <option value="seller" {{ request('creator_type') === 'seller' ? 'selected' : '' }}>Created By Seller</option>
                        <option value="admin" {{ request('creator_type') === 'admin' ? 'selected' : '' }}>Created By Admin</option>
                        @if($isSuperAdmin ?? true)
                            <option value="super_admin" {{ request('creator_type') === 'super_admin' ? 'selected' : '' }}>Created By Super Admin</option>
                        @endif
                    </select>
                </div>
                @if(($isSuperAdmin ?? true) && isset($adminManagers))
                    <div class="col-md-2">
                        <select name="assigned_admin_id" class="form-select" style="border-radius: 10px; border-color: #cbd5e1; font-size: 0.85rem;" onchange="this.form.submit()">
                            <option value="">Account Manager: All</option>
                            <option value="unassigned" {{ request('assigned_admin_id') === 'unassigned' ? 'selected' : '' }}>Unassigned Seller</option>
                            @foreach($adminManagers as $mgr)
                                <option value="{{ $mgr->id }}" {{ (string) request('assigned_admin_id') === (string) $mgr->id ? 'selected' : '' }}>
                                    Mgr: {{ $mgr->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-md-2">
                    <select name="sort" class="form-select" style="border-radius: 10px; border-color: #cbd5e1; font-size: 0.85rem;" onchange="this.form.submit()">
                        <option value="latest" {{ request('sort') == 'latest' ? 'selected' : '' }}>Sort: Latest</option>
                        <option value="oldest" {{ request('sort') == 'oldest' ? 'selected' : '' }}>Sort: Oldest</option>
                        <option value="price_low" {{ request('sort') == 'price_low' ? 'selected' : '' }}>Price: Low to High</option>
                        <option value="price_high" {{ request('sort') == 'price_high' ? 'selected' : '' }}>Price: High to Low</option>
                    </select>
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100 fw-semibold" style="border-radius: 10px; font-size: 0.82rem;" title="Apply Filter">
                        <i class="bi bi-funnel"></i>
                    </button>
                    @if(request()->hasAny(['search', 'category_id', 'brand_id', 'status', 'seller_filter', 'owner_type', 'assigned_admin_id', 'creator_type', 'stock_filter', 'sort']))
                        <a href="{{ route('admin.products.index') }}" class="btn btn-light" style="border-radius: 10px; border: 1px solid #e2e8f0; font-size: 0.82rem;" title="Reset Filters">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Products Table Card --}}
<div class="card" style="border-radius: 14px !important;">
    <div class="card-header d-flex align-items-center justify-content-between py-3" style="background:#fff; border-bottom: 1px solid #f1f5f9; border-radius: 14px 14px 0 0;">
        <h6 class="mb-0 fw-bold text-dark" style="font-size:0.95rem;">
            <i class="bi bi-box-seam text-primary me-2"></i>Product Catalog
        </h6>
        <span class="badge bg-light text-dark border fw-normal px-2.5 py-1.5" style="font-size:0.75rem; border-radius: 8px;">
            Total: {{ $products->total() }} products
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background:#f8fafc; border-bottom: 1px solid #e2e8f0;">
                    <tr>
                        <th class="ps-4 text-uppercase text-muted fw-bold" style="font-size: 0.7rem; letter-spacing: 0.05em;">Product</th>
                        <th class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem; letter-spacing: 0.05em;">Category & Brand</th>
                        <th class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem; letter-spacing: 0.05em;">Ownership &amp; Audit</th>
                        <th class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem; letter-spacing: 0.05em;">Price & Margin</th>
                        <th class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem; letter-spacing: 0.05em;">Approval Status</th>
                        <th class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem; letter-spacing: 0.05em;">Policy & Badges</th>
                        <th class="pe-4 text-end text-uppercase text-muted fw-bold" style="font-size: 0.7rem; letter-spacing: 0.05em;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                    <tr id="product-row-{{ $product->id }}">
                        <td class="ps-4">
                            <div class="d-flex align-items-center">
                                @if($product->main_image)
                                    <img loading="lazy" src="{{ \App\Support\Media::url($product->main_image) }}" alt="{{ $product->name }}" 
                                        style="width: 44px; height: 44px; object-fit: cover; border-radius: 10px; border: 1px solid #e2e8f0;" class="me-3">
                                @else
                                    <div class="bg-light d-flex align-items-center justify-content-center me-3" 
                                        style="width: 44px; height: 44px; border-radius: 10px; border: 1px solid #e2e8f0; color:#94a3b8;">
                                        <i class="bi bi-image" style="font-size:1.1rem;"></i>
                                    </div>
                                @endif
                                <div>
                                    <a href="{{ route('admin.products.show', $product) }}" class="fw-bold text-dark text-decoration-none" style="font-size:0.875rem;">
                                        {{ Str::limit($product->name, 35) }}
                                    </a>
                                    <div style="font-size:0.72rem; color:#94a3b8;">
                                        SKU: {{ $product->sku }}
                                        @if($product->seller_sku)
                                            &bull; Shop SKU: <strong class="text-secondary">{{ $product->seller_sku }}</strong>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="fw-medium text-dark" style="font-size:0.83rem;">{{ $product->category->name ?? '—' }}</div>
                            <div style="font-size:0.72rem; color:#94a3b8;">{{ $product->brand->name ?? '—' }}</div>
                        </td>
                        <td>
                            @if($product->seller)
                                <a href="{{ route('admin.sellers.show', $product->seller) }}" class="badge bg-info bg-opacity-10 text-dark border border-info border-opacity-25 rounded-pill px-2.5 py-1 text-decoration-none d-inline-block" style="font-size: 0.72rem;">
                                    <i class="bi bi-shop me-1 text-primary"></i> {{ Str::limit($product->seller->shop_name, 20) }}
                                </a>
                                <div class="text-muted mt-1" style="font-size: 0.7rem;">
                                    Mgr: <strong>{{ $product->seller->assignedAdmin?->name ?? 'Unassigned' }}</strong>
                                </div>
                            @else
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-2.5 py-1" style="font-size: 0.72rem;">
                                    <i class="bi bi-shield-check me-1"></i> ShopCalm 1P Retail
                                </span>
                            @endif

                            @if($product->submitter)
                                <div class="text-secondary mt-1" style="font-size: 0.7rem;">
                                    Created by: <strong>{{ $product->submitter->name }}</strong> ({{ $product->submitter->role_name }})
                                </div>
                            @endif

                            @if($product->approvedBy)
                                <div class="text-success" style="font-size: 0.68rem;">
                                    Approved by: {{ $product->approvedBy->name }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-bold text-dark" style="font-size:0.88rem;">
                                Selling: ₹{{ number_format($product->price, 2) }}
                            </div>
                            @if($product->mrp && $product->mrp > $product->price)
                                <div class="text-muted text-decoration-line-through small" style="font-size:0.72rem;">
                                    MRP: ₹{{ number_format($product->mrp, 2) }} (-{{ $product->discount_percentage }}%)
                                </div>
                            @endif
                            @if($product->cost_price)
                                <div class="text-secondary small" style="font-size:0.70rem;">
                                    Wholesale CP: ₹{{ number_format($product->cost_price, 2) }}
                                    @if($product->price > $product->cost_price)
                                        <span class="text-success fw-bold">(Margin: ₹{{ number_format($product->price - $product->cost_price, 2) }})</span>
                                    @endif
                                </div>
                            @endif
                            <div class="small {{ $product->stock <= 5 ? 'text-danger fw-bold' : 'text-muted' }}" style="font-size: 0.72rem;">Stock: {{ $product->stock }}</div>
                        </td>
                        <td>
                            @if($product->status == 'Active')
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2.5 py-1">
                                    <i class="bi bi-check-circle me-1"></i> Live & Active
                                </span>
                            @elseif($product->status == 'Pending_Approval')
                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 rounded-pill px-2.5 py-1 text-dark">
                                    <i class="bi bi-hourglass-split me-1 text-warning"></i> Pending Approval
                                </span>
                            @elseif($product->status == 'Rejected')
                                <div>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 rounded-pill px-2.5 py-1">
                                        <i class="bi bi-x-circle me-1"></i> Rejected
                                    </span>
                                    @if($product->rejection_reason)
                                        <button type="button" class="btn btn-link btn-sm p-0 d-block text-danger small text-decoration-underline mt-1" 
                                            onclick="showRejectionReason('{{ addslashes($product->rejection_reason) }}')" style="font-size: 0.7rem;">
                                            View Reason
                                        </button>
                                    @endif
                                </div>
                            @else
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-2.5 py-1">
                                    Inactive
                                </span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-column align-items-start">
                                @if($product->is_replaceable)
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-2 py-0.5" style="font-size: 0.68rem;">
                                        <i class="bi bi-arrow-repeat me-1"></i> {{ $product->replacement_window_days ?? 7 }}D Replace
                                    </span>
                                @else
                                    <span class="badge bg-secondary bg-opacity-10 text-muted border border-secondary border-opacity-25 rounded-pill px-2 py-0.5" style="font-size: 0.68rem;">
                                        <i class="bi bi-shield-x me-1"></i> Non-Replaceable
                                    </span>
                                @endif
                                <div class="d-flex gap-1 flex-wrap mt-0.5">
                                    @if($product->featured)
                                        <span class="badge" style="background:#fef3c7; color:#92400e; border-radius:6px; font-size:0.65rem; padding:0.2em 0.45em;"><i class="bi bi-star-fill me-1"></i>Featured</span>
                                    @endif
                                    @if($product->trending)
                                        <span class="badge" style="background:#e0e7ff; color:#3730a3; border-radius:6px; font-size:0.65rem; padding:0.2em 0.45em;"><i class="bi bi-graph-up-arrow me-1"></i>Trending</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="pe-4 text-end">
                            <div class="d-flex align-items-center justify-content-end gap-1.5 flex-nowrap">
                                @if($product->status === 'Pending_Approval')
                                    <button type="button" class="btn btn-sm btn-success rounded-pill px-2.5 py-1 fw-bold shadow-xs d-inline-flex align-items-center gap-1" title="Review, Set Selling Price & Approve" data-bs-toggle="modal" data-bs-target="#modalApproveProduct_{{ $product->id }}" style="font-size: 0.72rem;">
                                        <i class="bi bi-check-circle-fill"></i> Approve
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1 shadow-xs d-inline-flex align-items-center gap-1 bg-white" title="Reject with Feedback" 
                                        onclick="promptRejectProduct('{{ route('admin.products.reject', $product) }}', '{{ addslashes($product->name) }}')" style="font-size: 0.72rem;">
                                        <i class="bi bi-x-circle-fill"></i> Reject
                                    </button>

                                    {{-- Modal for Admin to Review, Set Selling Price & Approve --}}
                                    <div class="modal fade text-start" id="modalApproveProduct_{{ $product->id }}" tabindex="-1" aria-labelledby="modalApproveTitle_{{ $product->id }}" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                                                <div class="modal-header bg-dark text-white py-3 px-4">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="bg-success bg-opacity-25 text-success p-2 rounded-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                                            <i class="bi bi-check2-circle fs-5 text-white"></i>
                                                        </div>
                                                        <div>
                                                            <h6 class="modal-title fw-bold text-white mb-0" id="modalApproveTitle_{{ $product->id }}">Review & Approve Product</h6>
                                                            <span class="text-white-50 small" style="font-size: 0.75rem;">Set ShopCalm Storefront Selling Price</span>
                                                        </div>
                                                    </div>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <form action="{{ route('admin.products.approve', $product) }}" method="POST">
                                                    @csrf
                                                    <div class="modal-body p-4">
                                                        <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 mb-3 border">
                                                            @if($product->main_image)
                                                                <img src="{{ Storage::url($product->main_image) }}" class="rounded-2 border object-fit-cover" width="48" height="48" alt="{{ $product->name }}">
                                                            @else
                                                                <div class="rounded-2 border bg-white d-flex align-items-center justify-content-center text-muted" style="width:48px;height:48px;">
                                                                    <i class="bi bi-image"></i>
                                                                </div>
                                                            @endif
                                                            <div class="min-w-0 flex-grow-1">
                                                                <h6 class="fw-bold text-dark mb-0 text-truncate" style="font-size: 0.9rem;">{{ $product->name }}</h6>
                                                                <span class="text-muted small">SKU: {{ $product->sku }} | Category: {{ $product->category?->name ?? 'General' }}</span>
                                                            </div>
                                                        </div>

                                @if($product->seller)
                                    @php
                                        $sellerComm = $product->seller->getEffectiveCommissionPercentage();
                                        $estCommAmt = round(($product->price * $sellerComm) / 100, 2);
                                    @endphp
                                    <div class="alert alert-info border-0 bg-info bg-opacity-10 p-2.5 mb-3 small">
                                        <i class="bi bi-shop me-1 text-primary"></i>
                                        Marketplace Seller: <strong>{{ $product->seller->shop_name }}</strong> ({{ $sellerComm }}% Commission)
                                    </div>
                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <div class="p-2.5 rounded-3 bg-light border text-center">
                                                <span class="d-block text-muted small fw-semibold" style="font-size: 0.72rem;">M.R.P.</span>
                                                <span class="fw-bold text-muted fs-6 text-decoration-line-through">₹{{ number_format($product->mrp ?? $product->price, 2) }}</span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-2.5 rounded-3 bg-light border text-center">
                                                <span class="d-block text-muted small fw-semibold" style="font-size: 0.72rem;">Seller Price ({{ $sellerComm }}% Comm.)</span>
                                                <span class="fw-bold text-success fs-6">₹{{ number_format($product->price, 2) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="p-3 rounded-3 border bg-success bg-opacity-10 mb-2">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="small fw-semibold text-dark" style="font-size: 0.78rem;">ShopCalm Commission ({{ $sellerComm }}%):</span>
                                            <span class="fw-bold text-success fs-6">₹{{ number_format($estCommAmt, 2) }}</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="small fw-semibold text-muted" style="font-size: 0.75rem;">Seller Payout Per Unit:</span>
                                            <span class="fw-bold text-dark small">₹{{ number_format($product->price - $estCommAmt, 2) }}</span>
                                        </div>
                                    </div>
                                @else
                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <label class="form-label fw-bold text-dark small">Cost Price (CP) (₹) <span class="text-danger">*</span></label>
                                            <input type="number" name="cost_price" step="0.01" min="0.01" class="form-control fw-bold" value="{{ old('cost_price', $product->cost_price) }}" required>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-2.5 rounded-3 bg-light border text-center h-100 d-flex flex-column justify-content-center">
                                                <span class="d-block text-muted small fw-semibold" style="font-size: 0.72rem;">M.R.P. (Package)</span>
                                                <span class="fw-bold text-muted fs-6 text-decoration-line-through">₹{{ number_format($product->mrp ?? ($product->price * 1.5), 2) }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-bold text-dark small">ShopCalm Storefront Selling Price (₹) <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white fw-bold">₹</span>
                                            <input type="number" name="price" step="0.01" min="0" 
                                                class="form-control form-control-lg fw-bold text-success border-success approve-price-input" 
                                                data-product-id="{{ $product->id }}"
                                                data-cost="{{ $product->cost_price ?? $product->price }}"
                                                data-mrp="{{ $product->mrp ?? ($product->price * 1.5) }}"
                                                value="{{ old('price', $product->price > 0 ? $product->price : ($product->cost_price ?? 0)) }}" 
                                                required>
                                        </div>
                                        <div class="form-text text-muted" style="font-size: 0.75rem;">This is the active price customers will pay on ShopCalm.</div>
                                    </div>

                                    {{-- Live Margin & Discount Preview Box --}}
                                    <div class="p-3 rounded-3 border bg-success bg-opacity-10" id="margin_preview_{{ $product->id }}">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="small fw-semibold text-dark" style="font-size: 0.78rem;">Platform Gross Margin:</span>
                                            <span class="fw-bold text-success fs-6" id="margin_amount_{{ $product->id }}">--</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="small fw-semibold text-muted" style="font-size: 0.75rem;">Customer Discount vs M.R.P.:</span>
                                            <span class="fw-bold text-primary small" id="discount_rate_{{ $product->id }}">--</span>
                                        </div>
                                    </div>
                                @endif
                                                    </div>
                                                    <div class="modal-footer bg-light px-4 py-2.5 d-flex justify-content-between">
                                                        <button type="button" class="btn btn-outline-secondary rounded-pill px-3 py-1.5" data-bs-dismiss="modal" style="font-size: 0.82rem;">Cancel</button>
                                                        <button type="submit" class="btn btn-success rounded-pill px-4 py-1.5 fw-bold shadow-sm d-inline-flex align-items-center gap-1.5" style="font-size: 0.82rem;">
                                                            <i class="bi bi-check2-circle"></i> Confirm Price & Publish Live
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <a href="{{ route('admin.products.show', $product) }}" class="action-btn-circle action-btn-view" title="Inspect & Review">
                                    <i class="bi bi-eye-fill"></i>
                                </a>
                                <a href="{{ route('admin.products.edit', $product) }}" class="action-btn-circle action-btn-edit" title="Edit Product">
                                    <i class="bi bi-pencil-fill"></i>
                                </a>
                                <button type="button" class="action-btn-circle action-btn-delete" 
                                    onclick="confirmDelete({{ $product->id }}, '{{ route('admin.products.destroy', $product) }}', this)" title="Delete Product">
                                    <i class="bi bi-trash3-fill"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <div class="py-4">
                                <i class="bi bi-box-seam text-muted opacity-50 display-6 mb-3 d-block"></i>
                                <h6 class="fw-bold text-dark mb-1">No Products Found</h6>
                                <p class="text-muted mb-0" style="font-size:0.82rem;">Try adjusting your filters or add a new product.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="px-4 py-3 border-top" style="background:#fff; border-radius: 0 0 14px 14px;">
                {{ $products->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
function confirmDelete(id, deleteUrl, btnElement) {
    Swal.fire({
        title: 'Delete Product?',
        text: "This action cannot be undone!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Delete',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            btnElement.disabled = true;
            fetch(deleteUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-HTTP-Method-Override': 'DELETE',
                    'Accept': 'application/json'
                }
            })
            .then(async res => {
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Failed to delete product.');
                }
                return data;
            })
            .then(data => {
                const row = document.getElementById('product-row-' + id);
                if (row) {
                    row.style.transition = 'all 0.3s ease';
                    row.style.opacity = '0';
                    setTimeout(() => row.remove(), 300);
                }
                Swal.fire({
                    icon: 'success',
                    title: 'Deleted!',
                    text: data.message || 'Product deleted successfully.',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            })
            .catch(err => {
                btnElement.disabled = false;
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: err.message || 'Failed to delete product.',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000
                });
            });
        }
    });
}

function promptRejectProduct(rejectUrl, productName) {
    Swal.fire({
        title: 'Reject Product?',
        html: `Provide reason for rejecting <b>${productName}</b>:`,
        input: 'textarea',
        inputPlaceholder: 'e.g. Please update product description and upload higher quality image...',
        inputAttributes: {
            'aria-label': 'Rejection reason',
            'rows': 3
        },
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Reject Product',
        cancelButtonText: 'Cancel',
        inputValidator: (value) => {
            if (!value || value.trim().length < 5) {
                return 'Please enter a valid rejection reason (min 5 characters).';
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = rejectUrl;

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = '{{ csrf_token() }}';
            form.appendChild(csrfInput);

            const reasonInput = document.createElement('input');
            reasonInput.type = 'hidden';
            reasonInput.name = 'rejection_reason';
            reasonInput.value = result.value;
            form.appendChild(reasonInput);

            document.body.appendChild(form);
            form.submit();
        }
    });
}

function showRejectionReason(reason) {
    Swal.fire({
        title: 'Rejection Feedback',
        text: reason,
        icon: 'info',
        confirmButtonColor: '#3b82f6',
        confirmButtonText: 'Close'
    });
}

function updateApproveModalMargin(input) {
    const productId = input.dataset.productId;
    const cost = parseFloat(input.dataset.cost) || 0;
    const mrp = parseFloat(input.dataset.mrp) || 0;
    const price = parseFloat(input.value) || 0;

    const marginAmtEl = document.getElementById('margin_amount_' + productId);
    const discountEl = document.getElementById('discount_rate_' + productId);

    if (marginAmtEl && discountEl) {
        const margin = price - cost;
        const marginPct = price > 0 ? ((margin / price) * 100).toFixed(1) : '0';
        marginAmtEl.textContent = '₹' + margin.toFixed(2) + ' (' + marginPct + '%)';
        marginAmtEl.className = margin >= 0 ? 'fw-bold text-success fs-6' : 'fw-bold text-danger fs-6';

        if (mrp > price && mrp > 0) {
            const discPct = Math.round(((mrp - price) / mrp) * 100);
            discountEl.textContent = discPct + '% OFF (Save ₹' + (mrp - price).toFixed(2) + ')';
        } else {
            discountEl.textContent = '0% (At or above MRP)';
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.approve-price-input').forEach(function(input) {
        updateApproveModalMargin(input);
        input.addEventListener('input', function() {
            updateApproveModalMargin(this);
        });
    });
});
</script>
@endpush

@endsection

