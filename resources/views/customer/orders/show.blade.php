@extends('customer.account.layout')

@section('title', 'Order Details - ' . $order->order_number)

@section('account_content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Order Details</h5>
            <a href="{{ route('account.orders.index') }}" class="btn btn-sm btn-outline-secondary">Back to Orders</a>
        </div>
        <div class="card-body">
            @include('customer.components.order-timeline', ['order' => $order])
            <hr>
            <div class="row mb-4">
                <div class="col-md-6">
                    <h6>Shipping Address</h6>
                    <address>
                        <strong>{{ $order->shipping_name }}</strong><br>
                        {{ $order->shipping_address }}<br>
                        {{ $order->shipping_city }}, {{ $order->shipping_state }} {{ $order->shipping_zip }}<br>
                        <abbr title="Phone">P:</abbr> {{ $order->shipping_phone }}
                    </address>
                </div>
                <div class="col-md-6 text-md-end">
                    <h6>Order Summary</h6>
                    <p class="mb-1"><strong>Order #:</strong> {{ $order->order_number }}</p>
                    <p class="mb-1"><strong>Date:</strong> {{ $order->created_at->format('d M, Y') }}</p>
                    <p class="mb-1"><strong>Total:</strong> ₹{{ number_format($order->total_amount, 2) }}</p>
                </div>
            </div>

            <h6>Order Items</h6>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                            <tr>
                                <th>Product</th>
                                <th class="text-end">Original Price</th>
                                <th class="text-end">Offer</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                            @php
                                $thumb = $item->display_image ?? $item->product?->main_image;
                                $itemImg = $thumb ? (str_starts_with($thumb, 'http') ? $thumb : \App\Support\Media::url($thumb)) : null;
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2.5">
                                        <div class="rounded-3 border overflow-hidden flex-shrink-0 d-flex align-items-center justify-content-center bg-white" style="width: 44px; height: 44px;">
                                            @if($itemImg)
                                                <img src="{{ $itemImg }}" alt="{{ $item->product_name }}" class="w-100 h-100 object-fit-contain">
                                            @else
                                                <i class="bi bi-image text-muted opacity-50"></i>
                                            @endif
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-bold">{{ $item->product_name }}</h6>
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                @if($item->selected_option)
                                                    <span class="badge bg-light text-secondary border rounded-pill px-2 py-0.5" style="font-size: 0.7rem;">{{ $item->selected_option }}</span>
                                                @endif
                                                @if($item->product?->seller)
                                                    @if($item->product->seller->slug && $item->product->seller->status === 'approved')
                                                        <a href="{{ route('store.show', $item->product->seller->slug) }}" class="badge bg-light text-primary border rounded-pill px-2 py-0.5 text-decoration-none" style="font-size: 0.7rem;">
                                                            Sold by: {{ $item->product->seller->shop_name }}
                                                        </a>
                                                    @else
                                                        <span class="badge bg-light text-dark border rounded-pill px-2 py-0.5" style="font-size: 0.7rem;">
                                                            Sold by: {{ $item->product->seller->shop_name }}
                                                        </span>
                                                    @endif
                                                @endif
                                                @if($item->fulfillment?->sub_order_number)
                                                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2 py-0.5" style="font-size: 0.7rem;">
                                                        Shipment: {{ $item->fulfillment->sub_order_number }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end text-muted text-decoration-line-through">₹{{ number_format($item->original_price, 2) }}</td>
                                <td class="text-end text-success">-₹{{ number_format($item->offer_discount, 2) }}</td>
                                <td class="text-end">₹{{ number_format($item->unit_price, 2) }}</td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-end fw-bold">₹{{ number_format($item->total_price, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
