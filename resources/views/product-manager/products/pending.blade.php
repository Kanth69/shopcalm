@extends('product-manager.layouts.app')

@section('title', 'Pending Approvals')
@section('header', 'Pending Quality Review')
@section('subheader', 'Verify seller-submitted and catalog products before making them live on the storefront')

@section('content')
<div class="card bg-white border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
        <div>
            <h6 class="mb-0 fw-bold text-dark">Catalog Review Queue ({{ $products->total() }})</h6>
            <small class="text-muted" style="font-size: 0.75rem;">Products remain hidden from customer app until approved by Product Manager.</small>
        </div>
        <a href="{{ route('product-manager.products.create') }}" class="btn btn-sm btn-pm-primary rounded-pill px-3">
            <i class="bi bi-plus-lg me-1"></i> Add In-House Product
        </a>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4" style="font-size: 0.72rem;">Product Details</th>
                        <th style="font-size: 0.72rem;">Source / Seller</th>
                        <th style="font-size: 0.72rem;">Category</th>
                        <th style="font-size: 0.72rem;">Pricing (MRP & Selling)</th>
                        <th style="font-size: 0.72rem;">Stock</th>
                        <th style="font-size: 0.72rem;">Submitted</th>
                        <th class="pe-4 text-end" style="font-size: 0.72rem;">Decision</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $prod)
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center gap-3">
                                @if($prod->main_image)
                                    <img src="{{ asset('storage/' . $prod->main_image) }}" class="rounded-3 border" style="width: 44px; height: 44px; object-fit: cover;">
                                @else
                                    <div class="rounded-3 bg-light d-flex align-items-center justify-content-center text-muted border" style="width: 44px; height: 44px;">
                                        <i class="bi bi-image"></i>
                                    </div>
                                @endif
                                <div>
                                    <div class="fw-bold text-dark">{{ $prod->name }}</div>
                                    <div class="text-muted small" style="font-size: 0.72rem;">SKU: {{ $prod->sku }}</div>
                                    @if($prod->has_options && is_array($prod->option_stocks))
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            @foreach($prod->option_stocks as $optKey => $optQty)
                                                <span class="badge bg-light text-secondary border" style="font-size: 0.65rem;">{{ $optKey }}: {{ $optQty }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($prod->seller)
                                <strong class="text-dark d-block small">{{ $prod->seller->shop_name }}</strong>
                                <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25" style="font-size: 0.68rem;">Marketplace Partner</span>
                            @else
                                <strong class="text-dark d-block small">ShopCalm Retail</strong>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary" style="font-size: 0.68rem;">In-House 1P</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-medium text-dark small">{{ $prod->category->name ?? '—' }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $prod->brand->name ?? 'No Brand' }}</div>
                        </td>
                        <td>
                            <div class="d-flex flex-column">
                                <span class="fw-bold text-dark" style="font-size: 0.88rem;">
                                    ₹{{ number_format($prod->price, 2) }}
                                </span>
                                @if($prod->mrp && $prod->mrp > $prod->price)
                                    <span class="text-muted small" style="font-size: 0.74rem;">
                                        M.R.P.: <span class="text-decoration-line-through">₹{{ number_format($prod->mrp, 2) }}</span>
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <span class="small fw-semibold text-dark">{{ $prod->stock }} units</span>
                        </td>
                        <td>
                            <span class="text-muted small" style="font-size: 0.75rem;">
                                <i class="bi bi-calendar3 me-1"></i>{{ $prod->created_at->format('d M Y') }}
                            </span>
                            <div class="text-muted" style="font-size: 0.70rem;">{{ $prod->created_at->diffForHumans() }}</div>
                        </td>
                        <td class="pe-4 text-end">
                            <div class="d-flex justify-content-end gap-1">
                                <!-- Approve Form -->
                                <form action="{{ route('product-manager.products.approve', $prod) }}" method="POST" class="d-inline" onsubmit="return confirm('Approve this product and make it live on the storefront?');">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-3" title="Approve & Publish">
                                        <i class="bi bi-check-lg me-1"></i> Approve
                                    </button>
                                </form>

                                <!-- Reject Button (Triggers Modal) -->
                                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2" data-bs-toggle="modal" data-bs-target="#rejectModal-{{ $prod->id }}" title="Reject with Reason">
                                    <i class="bi bi-x-lg"></i>
                                </button>

                                <a href="{{ route('product-manager.products.edit', $prod) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-2" title="Inspect / Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            </div>

                            <!-- Rejection Modal -->
                            <div class="modal fade text-start" id="rejectModal-{{ $prod->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content border-0 shadow">
                                        <div class="modal-header bg-danger text-white">
                                            <h6 class="modal-title fw-bold">Reject Product: {{ $prod->name }}</h6>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form action="{{ route('product-manager.products.reject', $prod) }}" method="POST">
                                            @csrf
                                            <div class="modal-body p-3">
                                                <label class="form-label small fw-semibold text-dark">Quality Rejection Reason <span class="text-danger">*</span></label>
                                                <textarea name="rejection_reason" rows="3" class="form-control" placeholder="e.g. Blurry photo, misleading title, or incorrect fabric description..." required></textarea>
                                                <div class="form-text small text-muted">This reason will be displayed to the seller so they can fix it and re-submit.</div>
                                            </div>
                                            <div class="modal-footer bg-light py-2">
                                                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-sm btn-danger px-3">Confirm Rejection</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-check2-circle text-success fs-2 mb-2 d-block opacity-50"></i>
                            <div class="fw-bold text-dark mb-1">Queue is Empty</div>
                            <small class="text-muted">No pending submissions awaiting review.</small>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="px-4 py-3 border-top bg-white">
                {{ $products->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</div>
@endsection
