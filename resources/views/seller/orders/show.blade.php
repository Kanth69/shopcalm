@extends('seller.layouts.app')

@section('content')
<div class="container-fluid px-0" style="max-width: 900px;">
    <!-- Breadcrumb & Actions -->
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
        <div>
            <a href="{{ route('seller.orders.index') }}" class="text-decoration-none text-muted small">
                <i class="bi bi-arrow-left"></i> Back to Orders
            </a>
            <h2 class="h4 fw-bold text-dark mt-1 mb-0">Order: {{ $order->order_number ?? '#' . $order->id }}</h2>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-dark btn-sm d-flex align-items-center gap-1">
                <i class="bi bi-printer"></i> Print Packing Slip
            </button>
        </div>
    </div>

    <!-- Printable Packing Slip Card -->
    <div class="card border-0 shadow-sm p-4 mb-4" id="printablePackingSlip">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div>
                <span class="badge bg-dark text-white px-2 py-1 mb-1 small text-uppercase">ShopCalm Marketplace</span>
                <h4 class="fw-bold mb-0 text-dark">Merchant Packing Slip</h4>
                <span class="text-muted small">Fulfillment Partner: {{ $profile->shop_name }}</span>
            </div>
            <div class="text-end">
                <strong class="fs-5 text-dark d-block">{{ $order->order_number ?? '#' . $order->id }}</strong>
                <span class="text-muted small">Date: {{ $order->created_at->format('d M Y, h:i A') }}</span>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-sm-6">
                <h6 class="text-uppercase text-muted fw-bold small mb-2"><i class="bi bi-geo-alt me-1"></i> Customer Shipping Destination</h6>
                <div class="border rounded p-3 bg-light small">
                    <strong class="d-block text-dark fs-6 mb-1">{{ $order->shipping_name ?? 'Customer' }}</strong>
                    <div class="text-muted">
                        {{ $order->shipping_address_line1 }}<br>
                        @if($order->shipping_address_line2)
                            {{ $order->shipping_address_line2 }}<br>
                        @endif
                        {{ $order->shipping_city }}, {{ $order->shipping_state ?? 'India' }} - <strong>{{ $order->shipping_pincode }}</strong><br>
                        Phone: {{ $order->shipping_phone ?? 'N/A' }}
                    </div>
                </div>
            </div>

            <div class="col-sm-6">
                <h6 class="text-uppercase text-muted fw-bold small mb-2"><i class="bi bi-building me-1"></i> Origin / Pickup Warehouse</h6>
                <div class="border rounded p-3 bg-light small">
                    <strong class="d-block text-dark fs-6 mb-1">{{ $profile->shop_name }}</strong>
                    <div class="text-muted">
                        {{ $profile->pickup_address_line1 }}<br>
                        {{ $profile->pickup_city }}, {{ $profile->pickup_state }} - <strong>{{ $profile->pickup_pincode }}</strong><br>
                        Dispatch Contact: {{ $profile->pickup_contact_person }} ({{ $profile->pickup_mobile }})
                    </div>
                </div>
            </div>
        </div>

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
                                    <span class="badge bg-secondary" style="font-size: 0.72rem;">Option / Size: {{ $item->selected_option }}</span>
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
            <strong>Packing Instructions:</strong>
            <ul class="mb-0 mt-1 ps-3">
                <li>Inspect item thoroughly before sealing in ShopCalm tamper-proof polybag.</li>
                <li>Ensure barcode / shipping label is affixed flat on top of the package.</li>
                <li>Hand over package to authorized ShopCalm Rider or Courier pickup associate.</li>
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
