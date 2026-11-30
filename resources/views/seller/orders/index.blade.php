@extends('seller.layouts.app')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold text-dark mb-1">Orders & Fulfillment</h2>
            <p class="text-muted small mb-0">View customer orders containing your products and print parcel packing slips</p>
        </div>
    </div>

    <!-- Filter & Search Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="{{ route('seller.orders.index') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search by Order # or Customer..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Fulfillment Statuses</option>
                        <option value="Processing" {{ request('status') === 'Processing' ? 'selected' : '' }}>Processing / Packing</option>
                        <option value="Shipped" {{ request('status') === 'Shipped' ? 'selected' : '' }}>Shipped / In Transit</option>
                        <option value="Delivered" {{ request('status') === 'Delivered' ? 'selected' : '' }}>Delivered</option>
                        <option value="Cancelled" {{ request('status') === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-auto ms-auto">
                    @if(request('search') || request('status'))
                        <a href="{{ route('seller.orders.index') }}" class="btn btn-sm btn-outline-secondary">Clear Filters</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            @if($orders->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-inbox text-muted fs-1 mb-2 d-block"></i>
                    <h5 class="text-muted fw-bold mb-1">No orders found</h5>
                    <p class="text-muted small">Customer orders for your approved products will appear here in real time.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Order #</th>
                                <th>Order Date</th>
                                <th>Destination</th>
                                <th>Items Ordered</th>
                                <th>Your Share Total</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach($orders as $order)
                                @php
                                    $sellerSubTotal = $order->items->sum('total_price');
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('seller.orders.show', $order) }}" class="fw-bold text-primary text-decoration-none">
                                            {{ $order->order_number ?? '#' . $order->id }}
                                        </a>
                                    </td>
                                    <td>
                                        <span class="text-dark d-block">{{ $order->created_at->format('d M Y') }}</span>
                                        <span class="text-muted" style="font-size: 0.75rem;">{{ $order->created_at->format('h:i A') }}</span>
                                    </td>
                                    <td>
                                        <strong class="text-dark d-block">{{ $order->shipping_city ?? 'Local' }}</strong>
                                        <span class="text-muted" style="font-size: 0.75rem;">PIN: {{ $order->shipping_pincode ?? 'N/A' }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border px-2 py-1">
                                            {{ $order->items->count() }} {{ Str::plural('item', $order->items->count()) }} ({{ $order->items->sum('quantity') }} units)
                                        </span>
                                    </td>
                                    <td>
                                        <strong class="text-dark fs-6">&#8377;{{ number_format($sellerSubTotal, 2) }}</strong>
                                        <span class="d-block text-muted" style="font-size: 0.72rem;">{{ $order->payment_method ?? 'COD' }}</span>
                                    </td>
                                    <td>
                                        @if(in_array($order->status, ['Delivered', 'Completed']))
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                                <i class="bi bi-check-circle me-1"></i> Delivered
                                            </span>
                                        @elseif(in_array($order->status, ['Shipped', 'Out_For_Delivery']))
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1">
                                                <i class="bi bi-truck me-1"></i> Shipped
                                            </span>
                                        @elseif(in_array($order->status, ['Cancelled', 'Rejected']))
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
                                                Cancelled
                                            </span>
                                        @else
                                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1">
                                                {{ $order->status ?? 'Processing' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('seller.orders.show', $order) }}" class="btn btn-sm btn-outline-primary py-1 px-3">
                                            View & Pack <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($orders->hasPages())
                    <div class="p-3 border-top d-flex justify-content-center">
                        {{ $orders->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
