@extends('seller.layouts.app')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold text-dark mb-1">My Products</h2>
            <p class="text-muted small mb-0">Manage your catalog, stock availability, and review submission status</p>
        </div>
        @if($profile->hasCompletedKyc())
            <a href="{{ route('seller.products.create') }}" class="btn btn-primary d-flex align-items-center gap-2" style="background-color: var(--primary); border-color: var(--primary);">
                <i class="bi bi-plus-lg"></i> Add New Product
            </a>
        @else
            <a href="{{ route('seller.profile') }}" class="btn btn-warning text-dark fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-lock-fill"></i> Complete Setup to Add Products
            </a>
        @endif
    </div>

    <!-- Filter Tabs -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('seller.products.index') }}" class="btn btn-sm {{ !request('status') ? 'btn-dark text-white' : 'btn-light border text-muted' }}">
                        All ({{ $totalCount }})
                    </a>
                    <a href="{{ route('seller.products.index', ['status' => 'Active']) }}" class="btn btn-sm {{ request('status') === 'Active' ? 'btn-success text-white' : 'btn-light border text-success' }}">
                        <i class="bi bi-check-circle me-1"></i> Live ({{ $activeCount }})
                    </a>
                    <a href="{{ route('seller.products.index', ['status' => 'Pending_Approval']) }}" class="btn btn-sm {{ request('status') === 'Pending_Approval' ? 'btn-warning text-dark' : 'btn-light border text-warning' }}">
                        <i class="bi bi-hourglass-split me-1"></i> Under Review ({{ $pendingCount }})
                    </a>
                    <a href="{{ route('seller.products.index', ['status' => 'Rejected']) }}" class="btn btn-sm {{ request('status') === 'Rejected' ? 'btn-danger text-white' : 'btn-light border text-danger' }}">
                        <i class="bi bi-exclamation-triangle me-1"></i> Action Needed ({{ $rejectedCount }})
                    </a>
                    <a href="{{ route('seller.products.index', ['status' => 'low_stock']) }}" class="btn btn-sm {{ request('status') === 'low_stock' ? 'btn-secondary text-white' : 'btn-light border text-secondary' }}">
                        <i class="bi bi-box me-1"></i> Low Stock (&le; 5)
                    </a>
                </div>

                <form action="{{ route('seller.products.index') }}" method="GET" class="d-flex gap-2" style="min-width: 250px;">
                    @if(request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    <div class="input-group input-group-sm">
                        <input type="text" name="search" class="form-control" placeholder="Search by name or SKU..." value="{{ request('search') }}">
                        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Products Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            @if($products->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-box2 text-muted fs-1 mb-2 d-block"></i>
                    <h5 class="text-muted fw-bold mb-1">No products found</h5>
                    <p class="text-muted small">No products match your current filters.</p>
                    @if($profile->hasCompletedKyc())
                        <a href="{{ route('seller.products.create') }}" class="btn btn-sm btn-primary" style="background-color: var(--primary); border-color: var(--primary);">
                            Add Product Now
                        </a>
                    @else
                        <a href="{{ route('seller.profile') }}" class="btn btn-sm btn-warning text-dark fw-semibold">
                            <i class="bi bi-lock-fill me-1"></i> Complete Shop Setup First
                        </a>
                    @endif
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th style="width: 60px;">Image</th>
                                <th>Product Details</th>
                                <th>Category</th>
                                <th>MRP</th>
                                <th>Selling Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach($products as $prod)
                                <tr>
                                    <td>
                                        @if($prod->main_image)
                                            <img src="{{ \App\Support\Media::url($prod->main_image) }}" class="rounded border" style="width: 44px; height: 44px; object-fit: cover;">
                                        @else
                                            <div class="rounded bg-light border d-flex align-items-center justify-content-center text-muted" style="width: 44px; height: 44px;">
                                                <i class="bi bi-image"></i>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div style="max-width: 260px;">
                                            <strong class="text-dark d-block text-truncate">{{ $prod->name }}</strong>
                                            <span class="text-muted d-block" style="font-size: 0.75rem;">
                                                SKU: {{ $prod->sku }}
                                                @if($prod->seller_sku)
                                                    &bull; Shop SKU: <strong>{{ $prod->seller_sku }}</strong>
                                                @endif
                                            </span>
                                            @if($prod->has_options && is_array($prod->option_stocks))
                                                <div class="d-flex flex-wrap gap-1 mt-1">
                                                    @foreach($prod->option_stocks as $optKey => $optQty)
                                                        <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">{{ $optKey }}: {{ $optQty }}</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                    <td>{{ $prod->category->name ?? 'N/A' }}</td>
                                    <td class="text-muted">&#8377;{{ number_format($prod->mrp, 2) }}</td>
                                    <td>
                                        <strong class="text-dark">&#8377;{{ number_format($prod->price, 2) }}</strong>
                                        @if($prod->mrp > $prod->price)
                                            @php $discPct = round((($prod->mrp - $prod->price) / $prod->mrp) * 100); @endphp
                                            <span class="badge bg-success bg-opacity-10 text-success ms-1 small">{{ $discPct }}% OFF</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $prod->stock > 5 ? 'bg-light text-dark border' : 'bg-danger text-white' }} px-2 py-1">
                                            {{ $prod->stock }} units
                                        </span>
                                    </td>
                                    <td>
                                        @if($prod->status === 'Active')
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                                <i class="bi bi-check-circle me-1"></i> Live
                                            </span>
                                        @elseif($prod->status === 'Pending_Approval')
                                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1">
                                                <i class="bi bi-hourglass-split me-1"></i> Under Review
                                            </span>
                                        @elseif($prod->status === 'Rejected')
                                            <div>
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1 d-block mb-1">
                                                    <i class="bi bi-exclamation-triangle me-1"></i> Rejected
                                                </span>
                                                @if($prod->rejection_reason)
                                                    <button type="button" class="btn btn-sm btn-link text-danger p-0 text-decoration-none" style="font-size: 0.75rem;" data-bs-toggle="collapse" data-bs-target="#reason-{{ $prod->id }}">
                                                        View reason <i class="bi bi-chevron-down"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        @else
                                            <span class="badge bg-secondary">{{ $prod->status }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <a href="{{ route('seller.products.edit', $prod) }}" class="btn btn-sm btn-outline-primary py-1 px-2" title="Edit Product">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="{{ route('seller.products.destroy', $prod) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Delete Product">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @if($prod->status === 'Rejected' && $prod->rejection_reason)
                                    <tr class="collapse bg-light" id="reason-{{ $prod->id }}">
                                        <td colspan="8" class="p-3 border-bottom">
                                            <div class="alert alert-danger mb-0 py-2 px-3 small border-0">
                                                <strong class="d-block text-danger"><i class="bi bi-info-circle me-1"></i> Reviewer Feedback:</strong>
                                                <p class="mb-2 text-dark mt-1">{{ $prod->rejection_reason }}</p>
                                                <a href="{{ route('seller.products.edit', $prod) }}" class="btn btn-sm btn-danger py-0 px-2" style="font-size: 0.75rem;">
                                                    <i class="bi bi-pencil-square me-1"></i> Click to Fix & Re-Submit
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($products->hasPages())
                    <div class="p-3 border-top d-flex justify-content-center">
                        {{ $products->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
