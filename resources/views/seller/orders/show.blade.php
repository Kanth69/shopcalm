@extends('seller.layouts.app')

@section('content')
<div class="container-fluid px-0" style="max-width: 900px;">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div>
            <a href="{{ route('seller.orders.index') }}" class="text-decoration-none text-muted small">
                <i class="bi bi-arrow-left"></i> Back to Shipments
            </a>
            <h2 class="h4 fw-bold text-dark mt-1 mb-0">Shipment: {{ $fulfillment->sub_order_number ?? $order->order_number }}</h2>
            <span class="text-muted small">Parent Order: {{ $order->order_number }}</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($fulfillment->seller_status === 'pending_pack')
                <form action="{{ route('seller.orders.ready-pickup', $fulfillment) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm d-flex align-items-center gap-1 fw-bold px-3">
                        <i class="bi bi-check2-all"></i> Mark Packed &amp; Ready for Pickup
                    </button>
                </form>
            @elseif($fulfillment->seller_status === 'ready_for_pickup')
                <span class="badge bg-info bg-opacity-10 text-info border border-info px-3 py-2 d-flex align-items-center gap-1">
                    <i class="bi bi-bicycle"></i> Awaiting Bengaluru Rider Pickup
                </span>
            @elseif($fulfillment->seller_status === 'picked_up')
                <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-2 d-flex align-items-center gap-1">
                    <i class="bi bi-check-circle-fill"></i> Picked Up by Rider
                </span>
            @endif
            <a href="{{ route('seller.orders.packing-slip', $fulfillment) }}" target="_blank" class="btn btn-outline-dark btn-sm d-flex align-items-center gap-1">
                <i class="bi bi-printer"></i> Packing Slip
            </a>
            <a href="{{ route('seller.orders.shipping-label', $fulfillment) }}" target="_blank" class="btn btn-primary btn-sm d-flex align-items-center gap-1 fw-semibold">
                <i class="bi bi-tag-fill"></i> Label (4x6)
            </a>
        </div>
    </div>

    <!-- Printable Packing Slip Card -->
    <div class="card border-0 shadow-sm p-4 mb-4" id="printablePackingSlip">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div>
                <span class="badge bg-dark text-white px-2 py-1 mb-1 small text-uppercase">ShopCalm Bengaluru Fulfillment</span>
                <h4 class="fw-bold mb-0 text-dark">Merchant Packing Slip</h4>
                <span class="text-muted small">Seller: {{ $profile->shop_name }}</span>
            </div>
            <div class="text-end">
                <strong class="fs-5 text-dark d-block">{{ $fulfillment->sub_order_number ?? $order->order_number }}</strong>
                <span class="text-muted small">Order Date: {{ $order->created_at->format('d M Y, h:i A') }}</span>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-sm-6">
                <h6 class="text-uppercase text-muted fw-bold small mb-2"><i class="bi bi-geo-alt me-1"></i> Customer Delivery Address</h6>
                <div class="border rounded p-3 bg-light small">
                    <strong class="d-block text-dark fs-6 mb-1">{{ $order->shipping_name ?? 'Customer' }}</strong>
                    <div class="text-muted">
                        {{ $order->shipping_house_no }} {{ $order->shipping_street }}<br>
                        {{ $order->shipping_address }}<br>
                        {{ $order->shipping_city }}, {{ $order->shipping_state ?? 'Karnataka' }} - <strong>{{ $order->shipping_zip }}</strong><br>
                        Phone: {{ $order->shipping_phone ?? 'N/A' }}
                    </div>
                </div>
            </div>

            <div class="col-sm-6">
                <h6 class="text-uppercase text-muted fw-bold small mb-2"><i class="bi bi-building me-1"></i> Pickup Shop Location</h6>
                <div class="border rounded p-3 bg-light small">
                    <strong class="d-block text-dark fs-6 mb-1">{{ $profile->shop_name }}</strong>
                    <div class="text-muted">
                        {{ $profile->pickup_address_line1 }}<br>
                        @if($profile->pickup_address_line2){{ $profile->pickup_address_line2 }}<br>@endif
                        {{ $profile->pickup_city }}, {{ $profile->pickup_state }} - <strong>{{ $profile->pickup_pincode }}</strong><br>
                        Contact: {{ $profile->pickup_contact_person }} ({{ $profile->pickup_mobile }})
                    </div>
                </div>
            </div>
        </div>

        <!-- Assigned Rider Box (if assigned) -->
        @if($fulfillment->rider_name)
        <div class="alert alert-info border-0 bg-info bg-opacity-10 py-2 px-3 small mb-4 d-flex align-items-center justify-content-between">
            <div>
                <i class="bi bi-bicycle me-1 text-primary"></i>
                <strong>Assigned Bengaluru Rider:</strong> {{ $fulfillment->rider_name }} ({{ $fulfillment->rider_phone }})
            </div>
            <span class="badge bg-white text-dark border text-capitalize">{{ str_replace('_', ' ', $fulfillment->status) }}</span>
        </div>
        @endif

        <!-- Items to Pack -->
        <h6 class="text-uppercase text-muted fw-bold small mb-2"><i class="bi bi-box-seam me-1"></i> Items to Pack in this Parcel</h6>
        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Product & Specification</th>
                        <th>SKU</th>
                        <th class="text-center" style="width: 100px;">Quantity</th>
                        <th class="text-end" style="width: 130px;">Price</th>
                    </tr>
                </thead>
                <tbody class="small">
                    @php $sum = 0; @endphp
                    @foreach($sellerItems as $idx => $item)
                        @php $sum += $item->total_price; @endphp
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                <strong class="text-dark d-block">{{ $item->product_name }}</strong>
                                @if($item->selected_option)
                                    <span class="badge bg-secondary" style="font-size: 0.72rem;">Option: {{ $item->selected_option }}</span>
                                @endif
                            </td>
                            <td class="text-muted">{{ $item->product->sku ?? 'N/A' }}</td>
                            <td class="text-center"><span class="badge bg-light text-dark border fs-6 px-3 py-1">{{ $item->quantity }}</span></td>
                            <td class="text-end"><strong>&#8377;{{ number_format($item->total_price, 2) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <th colspan="4" class="text-end">Total Parcel Value:</th>
                        <th class="text-end text-success fs-6">&#8377;{{ number_format($sum, 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="alert alert-light border p-3 small mb-0 text-muted">
            <strong>Bengaluru Pickup Instructions:</strong>
            <ul class="mb-0 mt-1 ps-3">
                <li>Write or paste Sub-Order ID <strong>{{ $fulfillment->sub_order_number ?? $order->order_number }}</strong> clearly on top of the sealed parcel.</li>
                <li>Click <strong>Mark Packed &amp; Ready for Pickup</strong> so our Bengaluru Rider is notified immediately.</li>
                <li>ShopCalm delivers to the customer and handles COD/UPI collection on your behalf.</li>
            </ul>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
@media print {
    .seller-sidebar, .seller-header, .btn, nav {
        display: none !important;
    }
    .seller-main {
        margin-left: 0 !important;
        padding: 0 !important;
    }
    .seller-content {
        padding: 0 !important;
    }
    #printablePackingSlip {
        box-shadow: none !important;
        border: 1px solid #000 !important;
    }
}
</style>
@endpush
