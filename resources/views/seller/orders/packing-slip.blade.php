<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Packing Slip {{ $fulfillment->sub_order_number ?? $order->order_number }} - ShopCalm</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f1f5f9;
            color: #0f172a;
            padding: 24px 12px;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .slip-sheet {
            max-width: 780px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 28px;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .slip-sheet { border: none; padding: 10px; max-width: 100%; }
        }
    </style>
</head>
<body>
    @php
        $subNumber = $fulfillment->sub_order_number ?? $order->order_number;
        $collectible = (float) ($fulfillment->collectible_amount ?? 0);
        $isCod = strtolower((string) $order->payment_method) === 'cod' && $collectible > 0 && strtolower((string) $order->payment_status) !== 'paid';
    @endphp

    <div class="no-print d-flex justify-content-between align-items-center mb-3 mx-auto" style="max-width: 780px;">
        <button onclick="window.print()" class="btn btn-dark btn-sm fw-bold px-3 rounded-pill">Print Packing Slip</button>
        <button onclick="window.close()" class="btn btn-outline-secondary btn-sm px-3 rounded-pill bg-white">Close</button>
    </div>

    <div class="slip-sheet">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div>
                <span class="badge bg-dark mb-1 text-uppercase">ShopCalm Bengaluru Fulfillment</span>
                <h3 class="fw-bold mb-0">Seller Parcel Packing Slip</h3>
                <div class="text-muted small">Merchant: <strong>{{ $profile->shop_name }}</strong></div>
            </div>
            <div class="text-end">
                <div class="h5 fw-bold font-monospace mb-0">{{ $subNumber }}</div>
                <div class="text-muted small">Parent Order: {{ $order->order_number }}</div>
                <div class="text-muted small">Order Date: {{ $order->created_at->format('d M Y, h:i A') }}</div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-6">
                <div class="p-3 bg-light border rounded h-100 small">
                    <div class="text-uppercase text-muted fw-bold mb-1" style="font-size: 0.72rem;">Pickup From (Seller Shop)</div>
                    <strong class="d-block fs-6 text-dark">{{ $profile->shop_name }}</strong>
                    {{ $profile->pickup_address_line1 }}<br>
                    @if($profile->pickup_address_line2){{ $profile->pickup_address_line2 }}<br>@endif
                    {{ $profile->pickup_city }}, {{ $profile->pickup_state }} - <strong>{{ $profile->pickup_pincode }}</strong><br>
                    Contact: {{ $profile->pickup_contact_person }} ({{ $profile->pickup_mobile }})
                </div>
            </div>
            <div class="col-sm-6">
                <div class="p-3 bg-light border rounded h-100 small">
                    <div class="text-uppercase text-muted fw-bold mb-1" style="font-size: 0.72rem;">Deliver To (Customer)</div>
                    <strong class="d-block fs-6 text-dark">{{ $order->shipping_name }}</strong>
                    {{ trim(($order->shipping_house_no ?? '') . ' ' . ($order->shipping_street ?? '')) }}<br>
                    {{ $order->shipping_address }}<br>
                    {{ $order->shipping_city }}, {{ $order->shipping_state ?? 'Karnataka' }} - <strong>{{ $order->shipping_zip }}</strong><br>
                    Phone: {{ $order->shipping_phone }}
                </div>
            </div>
        </div>

        <div class="alert {{ $isCod ? 'alert-warning' : 'alert-light border' }} py-2 px-3 small mb-4 d-flex justify-content-between align-items-center">
            <span>
                <strong>Payment Type:</strong>
                {{ $isCod ? 'Cash on Delivery — Rider to collect Rs. ' . number_format($collectible, 2) : 'Prepaid / Online Settled (Zero Cash Collection)' }}
            </span>
            <span><strong>Rider:</strong> {{ $fulfillment->rider_name ?? 'Awaiting Dispatch Assign' }}</span>
        </div>

        <table class="table table-bordered align-middle mb-4 small">
            <thead class="table-light">
                <tr>
                    <th style="width: 45px;">#</th>
                    <th>Item Description</th>
                    <th>SKU</th>
                    <th class="text-center" style="width: 80px;">Qty</th>
                    <th class="text-end" style="width: 120px;">Line Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sellerItems as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <strong class="text-dark d-block">{{ $item->product_name }}</strong>
                            @if($item->selected_option)
                                <span class="text-muted">Option: {{ $item->selected_option }}</span>
                            @endif
                        </td>
                        <td class="font-monospace">{{ $item->product->sku ?? 'N/A' }}</td>
                        <td class="text-center fw-bold">{{ $item->quantity }}</td>
                        <td class="text-end fw-bold">Rs. {{ number_format($item->total_price, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="table-light">
                    <th colspan="4" class="text-end">Parcel Items Subtotal:</th>
                    <th class="text-end">Rs. {{ number_format($fulfillment->subtotal_amount ?? $sellerItems->sum('total_price'), 2) }}</th>
                </tr>
            </tfoot>
        </table>

        <div class="text-muted small border-top pt-2">
            Place this Packing Slip inside the box and stick the 4x6 Shipping Label (<strong>{{ $subNumber }}</strong>) on top before handing over to the ShopCalm Bengaluru Rider.
        </div>
    </div>
</body>
</html>
