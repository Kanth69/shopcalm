@extends('seller.layouts.app')

@section('title', 'Quick Stock Manager - Seller Hub')
@section('header-title', 'Quick Stock Manager')

@section('content')
<div class="container-fluid px-0">
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Catalog Items</div>
                    <div class="fs-4 fw-bold text-dark mt-1">{{ $products->total() }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-warning border-4">
                <div class="card-body">
                    <div class="text-muted small">Low Stock (1 - 5 units)</div>
                    <div class="fs-4 fw-bold text-warning mt-1">{{ $lowStockCount }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-danger border-4">
                <div class="card-body">
                    <div class="text-muted small">Out of Stock (0 units)</div>
                    <div class="fs-4 fw-bold text-danger mt-1">{{ $outOfStockCount }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-boxes text-primary me-2"></i>Inline Inventory Update</h6>
            <form method="GET" action="{{ route('seller.stock.index') }}" class="d-flex gap-2 flex-wrap">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search name or SKU..." style="width: 200px;">
                <select name="filter" class="form-select form-select-sm" style="width: 150px;" onchange="this.form.submit()">
                    <option value="">All Stock</option>
                    <option value="low" {{ request('filter') === 'low' ? 'selected' : '' }}>Low Stock (&le; 5)</option>
                    <option value="out" {{ request('filter') === 'out' ? 'selected' : '' }}>Out of Stock (0)</option>
                </select>
                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                @if(request()->hasAny(['search', 'filter']))
                    <a href="{{ route('seller.stock.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Product</th>
                        <th>SKU</th>
                        <th>Category / Brand</th>
                        <th>Status</th>
                        <th>Current Stock</th>
                        <th class="text-end pe-3">Update Stock</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr>
                            <td class="ps-3">
                                <strong class="text-dark d-block">{{ $product->name }}</strong>
                                <span class="text-muted">&#8377;{{ number_format((float) $product->price, 2) }}</span>
                            </td>
                            <td class="font-monospace text-muted">{{ $product->sku ?? '-' }}</td>
                            <td>
                                <span class="d-block">{{ $product->category?->name ?? '-' }}</span>
                                <span class="text-muted" style="font-size: 0.75rem;">{{ $product->brand?->name ?? 'Own Store Label' }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $product->status === 'Active' ? 'bg-success' : 'bg-secondary' }}">{{ str_replace('_', ' ', $product->status) }}</span>
                            </td>
                            <td>
                                @if($product->stock <= 0)
                                    <span class="badge bg-danger">Out of Stock (0)</span>
                                @elseif($product->stock <= 5)
                                    <span class="badge bg-warning text-dark">Low ({{ $product->stock }})</span>
                                @else
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">{{ $product->stock }} units</span>
                                @endif
                            </td>
                            <td class="text-end pe-3" style="min-width: 210px;">
                                @if($product->has_options)
                                    <a href="{{ route('seller.products.edit', $product) }}" class="btn btn-sm btn-outline-primary">
                                        Edit Variant Stock
                                    </a>
                                @else
                                    <form action="{{ route('seller.stock.update', $product) }}" method="POST" class="d-inline-flex align-items-center gap-1 justify-content-end">
                                        @csrf
                                        <input type="number" name="stock" min="0" max="100000" value="{{ $product->stock }}" class="form-control form-control-sm" style="width: 85px;" required>
                                        <button type="submit" class="btn btn-sm btn-primary">Save</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No products found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="card-footer bg-white d-flex justify-content-center">
                {{ $products->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</div>
@endsection
