@extends('seller.layouts.app')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold text-dark mb-1">My Shipments & Orders</h2>
            <p class="text-muted small mb-0">Pack your customer orders and click <strong>Ready for Pickup</strong> — our Bengaluru Rider collects from your shop.</p>
        </div>
        <div class="d-flex gap-2">
            <span class="badge bg-warning bg-opacity-10 text-dark border border-warning px-3 py-2">Pending Pack: <strong>{{ $pendingPackCount }}</strong></span>
            <span class="badge bg-info bg-opacity-10 text-info border border-info px-3 py-2">Ready for Pickup: <strong>{{ $readyPickupCount }}</strong></span>
            <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-2">Picked / Dispatched: <strong>{{ $pickedUpCount }}</strong></span>
        </div>
    </div>

    <!-- Filter & Search Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="{{ route('seller.orders.index') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search by Sub-Order #, Order #, or City..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="seller_status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Pack Statuses</option>
                        <option value="pending_pack" {{ request('seller_status') === 'pending_pack' ? 'selected' : '' }}>Pending Pack</option>
                        <option value="ready_for_pickup" {{ request('seller_status') === 'ready_for_pickup' ? 'selected' : '' }}>Ready for Pickup</option>
                        <option value="picked_up" {{ request('seller_status') === 'picked_up' ? 'selected' : '' }}>Picked Up by Rider</option>
                    </select>
                </div>
                <div class="col-md-auto ms-auto">
                    @if(request('search') || request('seller_status'))
                        <a href="{{ route('seller.orders.index') }}" class="btn btn-sm btn-outline-secondary">Clear Filters</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Shipments Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            @if($fulfillments->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-inbox text-muted fs-1 mb-2 d-block"></i>
                    <h5 class="text-muted fw-bold mb-1">No shipments found</h5>
                    <p class="text-muted small">Orders placed for your approved products will appear here as split shipments.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Sub-Order #</th>
                                <th>Date</th>
                                <th>Destination</th>
                                <th>Your Items</th>
                                <th>Your Parcel Value</th>
                                <th>Pack / Pickup Status</th>
                                <th>Delivery Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach($fulfillments as $fulf)
                                @php $order = $fulf->order; @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('seller.orders.show', $fulf->id) }}" class="fw-bold text-primary text-decoration-none d-block">
                                            {{ $fulf->sub_order_number ?? $order?->order_number }}
                                        </a>
                                        <span class="text-muted" style="font-size: 0.72rem;">Order: {{ $order?->order_number }}</span>
                                    </td>
                                    <td>
                                        <span class="text-dark d-block">{{ $fulf->created_at->format('d M Y') }}</span>
                                        <span class="text-muted" style="font-size: 0.75rem;">{{ $fulf->created_at->format('h:i A') }}</span>
                                    </td>
                                    <td>
                                        <strong class="text-dark d-block">{{ $order?->shipping_city ?? 'Bengaluru' }}</strong>
                                        <span class="text-muted" style="font-size: 0.75rem;">PIN: {{ $order?->shipping_zip ?? 'N/A' }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border px-2 py-1">
                                            {{ $fulf->items->count() }} {{ Str::plural('item', $fulf->items->count()) }} ({{ $fulf->items->sum('quantity') }} units)
                                        </span>
                                    </td>
                                    <td>
                                        <strong class="text-dark fs-6">&#8377;{{ number_format($fulf->subtotal_amount, 2) }}</strong>
                                        <span class="d-block text-muted" style="font-size: 0.72rem;">{{ strtoupper($order?->payment_method ?? 'COD') }}</span>
                                    </td>
                                    <td>
                                        @if($fulf->seller_status === 'pending_pack')
                                            <span class="badge bg-warning bg-opacity-10 text-dark border border-warning px-2 py-1">
                                                <i class="bi bi-box-seam me-1"></i> Pending Pack
                                            </span>
                                        @elseif($fulf->seller_status === 'ready_for_pickup')
                                            <span class="badge bg-info bg-opacity-10 text-info border border-info px-2 py-1">
                                                <i class="bi bi-check2-circle me-1"></i> Ready for Pickup
                                            </span>
                                        @elseif($fulf->seller_status === 'picked_up')
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success px-2 py-1">
                                                <i class="bi bi-bicycle me-1"></i> Picked Up
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border text-capitalize">{{ str_replace('_', ' ', $fulf->status) }}</span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            @if($fulf->seller_status === 'pending_pack')
                                                <form action="{{ route('seller.orders.ready-pickup', $fulf) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success py-1 px-2" title="Mark Packed & Ready for Pickup">
                                                        <i class="bi bi-check2-all me-1"></i> Ready for Pickup
                                                    </button>
                                                </form>
                                            @endif
                                            <a href="{{ route('seller.orders.show', $fulf->id) }}" class="btn btn-sm btn-outline-primary py-1 px-2">
                                                Pack Slip <i class="bi bi-arrow-right ms-1"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($fulfillments->hasPages())
                    <div class="p-3 border-top d-flex justify-content-center">
                        {{ $fulfillments->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
