@extends('customer.account.layout')

@section('title', 'My Orders — ' . \App\Models\Setting::get('store_name', 'ShopCalm'))

@section('account_content')

{{-- ── Hero Banner Header ──────────────────────────────────── --}}
<div class="rounded-4 mb-3 mb-md-4 overflow-hidden position-relative shadow-xs"
     style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 60%, #312e81 100%); color: #ffffff;">
    <div class="position-absolute w-100 h-100"
         style="background-image: radial-gradient(circle, rgba(255,255,255,0.06) 1px, transparent 1px); background-size: 20px 20px; top: 0; left: 0; pointer-events: none;"></div>
    
    {{-- Desktop Layout (>= 768px): Spacious Banner with icon + title on left, stats on right --}}
    <div class="position-relative p-4 d-none d-md-flex align-items-center justify-content-between gap-4">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                 style="width: 50px; height: 50px; background: rgba(99,102,241,0.25); border: 1.5px solid rgba(99,102,241,0.5);">
                <i class="bi bi-box-seam-fill text-white fs-4"></i>
            </div>
            <div class="min-w-0">
                <h5 class="fw-bold text-white mb-0.5 text-truncate" style="font-size: clamp(1.05rem, 3vw, 1.25rem);">My Orders</h5>
                <p class="text-white-50 small mb-0 text-truncate" style="font-size: 0.76rem;">Track your shipments, receipts &amp; delivery status</p>
            </div>
        </div>
        
        {{-- Stats Badges --}}
        <div class="d-flex gap-2 flex-wrap ms-auto">
            <div class="text-center px-3 py-1.5 rounded-3" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.12); min-width: 56px;">
                <div class="fw-bold text-white font-monospace" style="font-size: 0.95rem;">{{ $totalCount }}</div>
                <div class="text-white-50" style="font-size: 0.65rem; margin-top: 1px;">Total</div>
            </div>
            <div class="text-center px-3 py-1.5 rounded-3" style="background: rgba(16,185,129,0.15); border: 1px solid rgba(16,185,129,0.3); min-width: 56px;">
                <div class="fw-bold font-monospace" style="color: #6ee7b7; font-size: 0.95rem;">{{ $deliveredCount }}</div>
                <div style="font-size: 0.65rem; color: #6ee7b7; margin-top: 1px;">Delivered</div>
            </div>
            <div class="text-center px-3 py-1.5 rounded-3" style="background: rgba(251,191,36,0.15); border: 1px solid rgba(251,191,36,0.3); min-width: 56px;">
                <div class="fw-bold font-monospace" style="color: #fcd34d; font-size: 0.95rem;">{{ $activeCount }}</div>
                <div style="font-size: 0.65rem; color: #fcd34d; margin-top: 1px;">Active</div>
            </div>
        </div>
    </div>

    {{-- Mobile Layout (< 768px): Slim Compact Header (No bulky stats grid) --}}
    <div class="position-relative px-3.5 py-3 d-flex d-md-none align-items-center justify-content-between gap-2 w-100">
        <div class="d-flex align-items-center gap-2.5 min-w-0">
            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                 style="width:36px; height:36px; background:rgba(99,102,241,0.28); border:1.5px solid rgba(99,102,241,0.55);">
                <i class="bi bi-box-seam-fill text-white fs-6"></i>
            </div>
            <h5 class="fw-bold text-white mb-0 text-truncate" style="font-size: 1.05rem; letter-spacing: -0.01em;">My Orders</h5>
        </div>

        <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
            <span class="badge rounded-pill px-2.5 py-1 fw-semibold"
                  style="background:rgba(255,255,255,0.12); color:#e2e8f0; border:1px solid rgba(255,255,255,0.18); font-size:0.72rem;">
                {{ $totalCount }} Total
            </span>
            @if($activeCount > 0)
            <span class="badge rounded-pill px-2.5 py-1 fw-semibold"
                  style="background:rgba(251,191,36,0.18); color:#fcd34d; border:1px solid rgba(251,191,36,0.35); font-size:0.72rem;">
                {{ $activeCount }} Active
            </span>
            @endif
        </div>
    </div>
</div>

{{-- ── Status Filter Chips (Horizontal Swipe on Mobile) ─────── --}}
<div class="mb-3">
    <div class="d-flex align-items-center gap-2 overflow-x-auto py-1 px-0.5 text-nowrap no-scrollbar" style="scrollbar-width: none; -ms-overflow-style: none; -webkit-overflow-scrolling: touch;">
        @php
            $tabs = [
                ''                 => ['label'=>'All Orders',        'icon'=>'bi-grid-3x3-gap'],
                'pending'          => ['label'=>'Pending',           'icon'=>'bi-clock'],
                'confirmed'        => ['label'=>'Confirmed',         'icon'=>'bi-check2-square'],
                'packed'           => ['label'=>'Packed',            'icon'=>'bi-box-seam'],
                'shipped'          => ['label'=>'Shipped',           'icon'=>'bi-truck'],
                'out_for_delivery' => ['label'=>'Out for Delivery',  'icon'=>'bi-bicycle'],
                'delivered'        => ['label'=>'Delivered',         'icon'=>'bi-check-circle-fill'],
                'cancelled'        => ['label'=>'Cancelled',         'icon'=>'bi-x-circle-fill'],
            ];
            $activeTab = request('status', '');
        @endphp
        @foreach($tabs as $val => $tab)
        <a href="{{ route('account.orders.index', array_merge(request()->only('search'), $val ? ['status'=>$val] : [])) }}"
           class="btn btn-sm rounded-pill fw-semibold px-3 py-1.5 text-decoration-none d-inline-flex align-items-center gap-2 {{ $activeTab === $val ? 'text-white shadow-xs' : 'bg-white border text-dark shadow-xs' }}"
           style="font-size: 0.8rem; transition: all 0.2s;
                  {{ $activeTab === $val
                    ? 'background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); border: none;'
                    : 'border-color: #e2e8f0 !important;' }}">
            <i class="bi {{ $tab['icon'] }} me-1 {{ $activeTab === $val ? 'text-white' : 'text-secondary' }}" style="font-size: 0.82rem;"></i>
            <span>{{ $tab['label'] }}</span>
        </a>
        @endforeach
    </div>
</div>

{{-- ── Search Bar ──────────────────────────────────────────── --}}
<div class="card border-0 shadow-xs rounded-4 mb-3 mb-md-4" style="background: #ffffff; border: 1px solid #e2e8f0 !important;">
    <div class="card-body p-2.5 p-md-3">
        <form method="GET" action="{{ route('account.orders.index') }}" class="d-flex gap-2 align-items-center">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="input-group flex-grow-1 min-w-0">
                <span class="input-group-text bg-white border-end-0 text-muted"
                      style="border-radius: 999px 0 0 999px; border-color: #e2e8f0; font-size: 0.85rem;">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text" name="search"
                       class="form-control border-start-0 ps-1 min-w-0"
                       placeholder="Search order #..."
                       value="{{ request('search') }}"
                       style="border-radius: 0 999px 999px 0; border-color: #e2e8f0; font-size: 0.85rem;">
            </div>
            <button type="submit" class="btn btn-primary rounded-pill px-3 py-1.5 fw-semibold shadow-xs flex-shrink-0 d-inline-flex align-items-center gap-1.5" style="font-size: 0.82rem; background: #4f46e5; border: none;">
                <i class="bi bi-search"></i> <span class="d-none d-sm-inline">Search</span>
            </button>
            @if(request('search'))
            <a href="{{ route('account.orders.index', request('status') ? ['status'=>request('status')] : []) }}"
               class="btn btn-light border rounded-pill px-2.5 py-1.5" style="font-size: 0.82rem;" title="Clear Search">
                <i class="bi bi-x-lg"></i>
            </a>
            @endif
        </form>
    </div>
</div>

{{-- ── Orders Stream ───────────────────────────────────────── --}}
@if($orders->isNotEmpty())

<div class="d-flex align-items-center justify-content-between mb-2.5 px-1">
    <span class="text-muted small" style="font-size: 0.78rem;">
        Showing <strong class="text-dark">{{ $orders->firstItem() }}–{{ $orders->lastItem() }}</strong> of <strong class="text-dark">{{ $orders->total() }}</strong> orders
    </span>
</div>

<div class="d-flex flex-column gap-3">
@foreach($orders as $order)
@php
    $s = strtolower(str_replace([' ', '-'], '_', $order->status));
    $map = [
        'delivered'        => ['bg'=>'#d1fae5','color'=>'#065f46','border'=>'#6ee7b7','stripe'=>'#10b981','icon'=>'bi-check-circle-fill','label'=>'Delivered'],
        'out_for_delivery' => ['bg'=>'#fef3c7','color'=>'#b45309','border'=>'#fcd34d','stripe'=>'#f59e0b','icon'=>'bi-bicycle','label'=>'Out for Delivery'],
        'shipped'          => ['bg'=>'#f3e8ff','color'=>'#6b21a8','border'=>'#c4b5fd','stripe'=>'#8b5cf6','icon'=>'bi-truck','label'=>'Shipped'],
        'packed'           => ['bg'=>'#dbeafe','color'=>'#1e40af','border'=>'#93c5fd','stripe'=>'#3b82f6','icon'=>'bi-box-seam-fill','label'=>'Packed'],
        'confirmed'        => ['bg'=>'#dbeafe','color'=>'#1e40af','border'=>'#93c5fd','stripe'=>'#3b82f6','icon'=>'bi-check2-square','label'=>'Confirmed'],
        'processing'       => ['bg'=>'#dbeafe','color'=>'#1e40af','border'=>'#93c5fd','stripe'=>'#3b82f6','icon'=>'bi-gear-fill','label'=>'Processing'],
        'cancelled'        => ['bg'=>'#fee2e2','color'=>'#991b1b','border'=>'#fca5a5','stripe'=>'#ef4444','icon'=>'bi-x-circle-fill','label'=>'Cancelled'],
        'pending'          => ['bg'=>'#fef3c7','color'=>'#92400e','border'=>'#fde68a','stripe'=>'#f59e0b','icon'=>'bi-clock-fill','label'=>'Pending'],
    ];
    $st = $map[$s] ?? $map['pending'];

    $stageList = [
        ['key' => 'pending',          'label' => 'Placed'],
        ['key' => 'confirmed',        'label' => 'Confirmed'],
        ['key' => 'packed',           'label' => 'Packed'],
        ['key' => 'shipped',          'label' => 'Shipped'],
        ['key' => 'out_for_delivery', 'label' => 'Out for Delivery'],
        ['key' => 'delivered',        'label' => 'Delivered'],
    ];

    $stageRankMap = [
        'pending'          => 0,
        'placed'           => 0,
        'confirmed'        => 1,
        'processing'       => 1,
        'packed'           => 2,
        'shipped'          => 3,
        'out_for_delivery' => 4,
        'delivered'        => 5,
    ];

    $stepIdx = $stageRankMap[$s] ?? false;

    // First 3 product images
    $thumbs = $order->items->take(3)->map(fn($i) => $i->display_image ?? $i->product?->main_image)->filter();
    $extraCount = max(0, $order->items->count() - 3);
@endphp

<div class="card border-0 shadow-xs rounded-4 overflow-hidden order-row"
     style="background: #ffffff; border: 1px solid #e2e8f0 !important; transition: all 0.2s ease;">

    {{-- Left accent stripe --}}
    <div class="d-flex">
        <div class="flex-shrink-0" style="width: 4px; background: {{ $st['stripe'] }};"></div>

        {{-- Mobile Slim 2-Line Clickable Card (< 768px) --}}
        <a href="{{ route('account.orders.show', $order) }}" class="flex-grow-1 p-3 d-flex d-md-none align-items-center gap-2.5 text-decoration-none min-w-0">
            <div class="rounded-3 border overflow-hidden flex-shrink-0 bg-white d-flex align-items-center justify-content-center"
                 style="width: 46px; height: 46px;">
                @if($thumbs->isNotEmpty())
                    <img src="{{ str_starts_with($thumbs->first(), 'http') ? $thumbs->first() : \App\Support\Media::url($thumbs->first()) }}" alt="product"
                         style="width: 100%; height: 100%; object-fit: contain;">
                @else
                    <i class="bi bi-bag text-muted fs-5"></i>
                @endif
            </div>
            <div class="flex-grow-1 min-w-0">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                    <span class="fw-bold text-dark font-monospace text-truncate" style="font-size: 0.84rem;">#{{ $order->order_number }}</span>
                    <span class="badge rounded-pill fw-semibold px-2 py-0.5 flex-shrink-0"
                          style="background: {{ $st['bg'] }}; color: {{ $st['color'] }}; border: 1px solid {{ $st['border'] }}; font-size: 0.66rem;">
                        {{ $st['label'] ?? ucfirst($order->status) }}
                    </span>
                </div>
                <div class="d-flex align-items-center justify-content-between gap-2 text-muted" style="font-size: 0.75rem;">
                    <span class="text-truncate">{{ $order->created_at ? $order->created_at->format('d M') : '—' }} · {{ $order->items->count() }} item{{ $order->items->count() !== 1 ? 's' : '' }}</span>
                    <span class="fw-bold text-dark font-monospace flex-shrink-0">₹{{ number_format($order->total_amount, 2) }} <i class="bi bi-chevron-right text-muted ms-0.5" style="font-size: 0.7rem;"></i></span>
                </div>
            </div>
        </a>

        {{-- Desktop Card (>= 768px) --}}
        <div class="flex-grow-1 p-3 p-md-4 d-none d-md-block">
            {{-- Top row --}}
            <div class="d-flex flex-column flex-md-row align-items-stretch align-items-md-center justify-content-between gap-2.5">

                {{-- Product thumbnails + order info --}}
                <div class="d-flex align-items-center gap-2.5 gap-md-3 min-w-0 flex-grow-1">
                    {{-- Stacked product thumbs --}}
                    <div class="d-flex align-items-center position-relative flex-shrink-0" style="height: 48px;">
                        @forelse($thumbs as $ti => $img)
                        <div class="rounded-3 border border-2 border-white overflow-hidden flex-shrink-0"
                             style="width: 46px; height: 46px; margin-left: {{ $ti > 0 ? '-12px' : '0' }}; z-index: {{ 10 - $ti }}; position: relative; box-shadow: 0 1px 4px rgba(0,0,0,0.1); background: #ffffff;">
                            <img src="{{ str_starts_with($img, 'http') ? $img : \App\Support\Media::url($img) }}" alt="product"
                                 style="width: 100%; height: 100%; object-fit: contain;">
                        </div>
                        @empty
                        <div class="rounded-3 d-flex align-items-center justify-content-center"
                             style="width: 46px; height: 46px; background: #f1f5f9; border: 1.5px solid #e2e8f0;">
                            <i class="bi bi-bag text-muted fs-5"></i>
                        </div>
                        @endforelse
                        @if($extraCount > 0)
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 46px; height: 46px; background: #e2e8f0; margin-left: -12px; z-index: 1; position: relative; font-size: 0.68rem; font-weight: 700; color: #64748b; border: 2px solid white;">
                            +{{ $extraCount }}
                        </div>
                        @endif
                    </div>

                    {{-- Order meta --}}
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2 mb-1.5 flex-wrap">
                            <span class="fw-bold text-dark font-monospace" style="font-size: 0.88rem;">#{{ $order->order_number }}</span>
                            <span class="badge rounded-pill fw-semibold px-2.5 py-1 d-inline-flex align-items-center"
                                  style="background: {{ $st['bg'] }}; color: {{ $st['color'] }}; border: 1px solid {{ $st['border'] }}; font-size: 0.7rem;">
                                <i class="bi {{ $st['icon'] }} me-1.5"></i> <span>{{ $st['label'] ?? ucfirst($order->status) }}</span>
                            </span>
                            @if($order->payment_status === 'failed' || ($order->status === 'pending' && $order->payment_method === 'online'))
                                <span class="badge rounded-pill px-2.5 py-1 fw-bold font-monospace shadow-xs bg-warning text-dark border border-warning d-inline-flex align-items-center" style="font-size: 0.7rem;">
                                    <i class="bi bi-exclamation-triangle-fill text-dark me-1.5"></i> <span>Payment Incomplete</span>
                                </span>
                            @endif
                            @if($order->rider_name && in_array(strtolower($order->status), ['out for delivery', 'out_for_delivery']))
                                <span class="badge rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center bg-success bg-opacity-10 text-success border border-success-subtle" style="font-size: 0.7rem;">
                                    <i class="bi bi-bicycle me-1.5"></i> <span>Delivery Partner: {{ $order->rider_name }}</span>
                                </span>
                            @endif
                        </div>
                        <div class="d-flex align-items-center gap-2 text-muted small flex-wrap" style="font-size: 0.76rem;">
                            <span class="d-inline-flex align-items-center"><i class="bi bi-calendar3 me-1.5 opacity-75"></i>{{ $order->created_at ? $order->created_at->format('d M, Y') : '—' }}</span>
                            <span>•</span>
                            <span class="d-inline-flex align-items-center"><i class="bi bi-bag-check me-1.5 opacity-75"></i>{{ $order->items->count() }} item{{ $order->items->count() !== 1 ? 's' : '' }}</span>
                        </div>
                    </div>
                </div>

                {{-- Amount + CTA --}}
                <div class="d-flex align-items-center justify-content-between justify-content-md-end gap-3 flex-shrink-0 pt-2 pt-md-0 mt-1 mt-md-0 border-top border-md-0">
                    <div class="text-start text-sm-end">
                        <div class="fw-bold text-dark font-monospace" style="font-size:1.05rem;">₹{{ number_format($order->total_amount, 2) }}</div>
                        <div class="text-muted" style="font-size:0.72rem;">
                            @if($order->payment_status === 'paid')
                                Total paid
                            @elseif($order->payment_method === 'cod')
                                Payable on Delivery
                            @else
                                Amount Unpaid
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('account.orders.show', $order) }}"
                       class="btn btn-sm fw-semibold rounded-pill px-3.5 py-2 text-decoration-none d-inline-flex align-items-center gap-1.5 text-white shadow-xs"
                       style="background:linear-gradient(135deg,#4f46e5 0%,#7c3aed 100%); border:none; font-size:0.82rem; white-space:nowrap; box-shadow:0 2px 8px rgba(99,102,241,0.25);">
                        <span>Check Details</span> <i class="bi bi-arrow-right"></i>
                    </a>
                </div>

            </div>

        </div>
    </div>
</div>
@endforeach
</div>

{{-- Pagination --}}
@if($orders->hasPages())
<div class="mt-4">
    {{ $orders->links('pagination::bootstrap-5') }}
</div>
@endif

@else
    @include('customer.account.components.empty-state', [
        'sticker'     => \App\Support\Media::stickerUrl('shopcalm-no-orders.webp'),
        'icon'        => 'bi-box-seam',
        'title'       => 'No Orders Yet',
        'message'     => 'Your parcel box is waiting — place your first order!',
        'button_text' => 'Start Shopping',
        'button_url'  => route('shop')
    ])
@endif

@push('styles')
<style>
.order-row:hover {
    box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08) !important;
    transform: translateY(-1px);
}
</style>
@endpush

@endsection

@if(isset($recommendedProducts) && count($recommendedProducts) > 0)
@section('full_width_account_content')
@include('customer.account.components.recommended-products', ['recommendedProducts' => $recommendedProducts])
@endsection
@endif
