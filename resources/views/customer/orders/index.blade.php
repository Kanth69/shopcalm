@extends('customer.account.layout')

@section('title', 'My Orders')

@section('account_content')

{{-- ── Hero ──────────────────────────────────────────────── --}}
<div class="rounded-4 mb-3 mb-md-4 overflow-hidden position-relative shadow-xs"
     style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 60%, #312e81 100%);">
    <div class="position-absolute w-100 h-100"
         style="background-image:radial-gradient(circle,rgba(255,255,255,0.06) 1px,transparent 1px); background-size:20px 20px; top:0; left:0; pointer-events: none;"></div>
    
    {{-- Desktop Layout (>= 768px): Spacious Banner with icon + title on left, stats on right --}}
    <div class="position-relative p-4 d-none d-md-flex align-items-center justify-content-between gap-4">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                 style="width:54px; height:54px; background:rgba(99,102,241,0.25); border:1.5px solid rgba(99,102,241,0.5);">
                <i class="bi bi-box-seam-fill text-white fs-4"></i>
            </div>
            <div>
                <h5 class="fw-bold text-white mb-1">My Orders</h5>
                <p class="text-white-50 small mb-0">Track shipments, view receipts &amp; manage your purchases</p>
            </div>
        </div>
        <div class="d-flex gap-2.5 flex-wrap ms-auto">
            <div class="text-center px-3 py-2 rounded-3"
                 style="background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.15); min-width:60px;">
                <div class="fw-bold text-white fs-5 lh-1 font-monospace">{{ $totalCount }}</div>
                <div class="text-white-50" style="font-size:0.7rem; margin-top:2px;">Total</div>
            </div>
            <div class="text-center px-3 py-2 rounded-3"
                 style="background:rgba(16,185,129,0.15); border:1px solid rgba(16,185,129,0.3); min-width:60px;">
                <div class="fw-bold lh-1 font-monospace" style="color:#6ee7b7; font-size:1.15rem;">{{ $deliveredCount }}</div>
                <div style="font-size:0.7rem; color:#6ee7b7; margin-top:2px; opacity:0.9;">Delivered</div>
            </div>
            <div class="text-center px-3 py-2 rounded-3"
                 style="background:rgba(251,191,36,0.15); border:1px solid rgba(251,191,36,0.3); min-width:60px;">
                <div class="fw-bold lh-1 font-monospace" style="color:#fcd34d; font-size:1.15rem;">{{ $activeCount }}</div>
                <div style="font-size:0.7rem; color:#fcd34d; margin-top:2px; opacity:0.9;">Active</div>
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

{{-- ── Status Tab Pills (Single Swipe Row on Mobile) ──────── --}}
<div class="mb-3 d-flex align-items-center gap-2 flex-nowrap flex-md-wrap overflow-x-auto text-nowrap pb-1" style="scrollbar-width: none; -ms-overflow-style: none; -webkit-overflow-scrolling: touch;">
    @php
        $tabs = [
            ''                 => ['label'=>'All',               'icon'=>'bi-grid-3x3-gap'],
            'pending'          => ['label'=>'Pending',           'icon'=>'bi-clock'],
            'confirmed'        => ['label'=>'Confirmed',         'icon'=>'bi-check2'],
            'packed'           => ['label'=>'Packed',            'icon'=>'bi-box'],
            'shipped'          => ['label'=>'Shipped',           'icon'=>'bi-truck'],
            'out_for_delivery' => ['label'=>'Out for Delivery',  'icon'=>'bi-bicycle'],
            'delivered'        => ['label'=>'Delivered',         'icon'=>'bi-check-circle'],
            'cancelled'        => ['label'=>'Cancelled',         'icon'=>'bi-x-circle'],
        ];
        $activeTab = request('status', '');
    @endphp
    @foreach($tabs as $val => $tab)
    <a href="{{ route('account.orders.index', array_merge(request()->only('search'), $val ? ['status'=>$val] : [])) }}"
       class="btn btn-sm rounded-pill fw-semibold px-3"
       style="font-size:0.78rem; transition:all 0.2s;
              {{ $activeTab === $val
                ? 'background:linear-gradient(135deg,#6366f1,#8b5cf6); color:#fff; border:none; box-shadow:0 2px 8px rgba(99,102,241,0.35);'
                : 'background:#fff; color:#64748b; border:1px solid #e2e8f0;' }}">
        <i class="bi {{ $tab['icon'] }} me-1"></i>{{ $tab['label'] }}
    </a>
    @endforeach
</div>

{{-- ── Search Bar ───────────────────────────────────────── --}}
<div class="card border-0 shadow-sm rounded-4 mb-3 mb-md-4" style="border:1px solid #e2e8f0 !important;">
    <div class="card-body p-2.5 p-md-3">
        <form method="GET" action="{{ route('account.orders.index') }}" class="d-flex gap-2 align-items-center">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="input-group flex-grow-1 min-w-0">
                <span class="input-group-text bg-white border-end-0 text-muted"
                      style="border-radius:999px 0 0 999px; border-color:#e2e8f0;">
                    <i class="bi bi-search"></i>
                </span>
                <input type="text" name="search"
                       class="form-control border-start-0 ps-0 min-w-0"
                       placeholder="Search order #..."
                       value="{{ request('search') }}"
                       style="border-radius:0 999px 999px 0; border-color:#e2e8f0; font-size:0.85rem;">
            </div>
            <button type="submit" class="btn btn-primary rounded-pill px-3 px-sm-4 fw-semibold flex-shrink-0 d-inline-flex align-items-center gap-1.5"
                    style="font-size:0.85rem; white-space:nowrap;">
                <i class="bi bi-search"></i><span class="d-none d-sm-inline">Search</span>
            </button>
            @if(request('search'))
            <a href="{{ route('account.orders.index', request('status') ? ['status'=>request('status')] : []) }}"
               class="btn btn-light border rounded-pill px-3" style="font-size:0.85rem;" title="Clear">
                <i class="bi bi-x-lg"></i>
            </a>
            @endif
        </form>
    </div>
</div>

{{-- ── Orders ───────────────────────────────────────────── --}}
@if($orders->isNotEmpty())

<p class="text-muted small mb-3 px-1">
    Showing <strong class="text-dark">{{ $orders->firstItem() }}–{{ $orders->lastItem() }}</strong>
    of <strong class="text-dark">{{ $orders->total() }}</strong> order(s)
</p>

<div class="d-flex flex-column gap-3">
@foreach($orders as $order)
@php
    $s = strtolower(str_replace([' ', '-'], '_', $order->status));
    $map = [
        'delivered'        => ['bg'=>'#d1fae5','color'=>'#065f46','border'=>'#6ee7b7','stripe'=>'#10b981','icon'=>'bi-check-circle-fill','label'=>'Delivered'],
        'out_for_delivery' => ['bg'=>'#e0f2fe','color'=>'#0369a1','border'=>'#7dd3fc','stripe'=>'#0284c7','icon'=>'bi-bicycle','label'=>'Out for Delivery'],
        'shipped'          => ['bg'=>'#f3e8ff','color'=>'#6b21a8','border'=>'#c4b5fd','stripe'=>'#8b5cf6','icon'=>'bi-truck','label'=>'Shipped'],
        'packed'           => ['bg'=>'#dbeafe','color'=>'#1e40af','border'=>'#93c5fd','stripe'=>'#3b82f6','icon'=>'bi-box-seam-fill','label'=>'Packed'],
        'confirmed'        => ['bg'=>'#dbeafe','color'=>'#1e40af','border'=>'#93c5fd','stripe'=>'#3b82f6','icon'=>'bi-check2-square','label'=>'Confirmed'],
        'processing'       => ['bg'=>'#dbeafe','color'=>'#1e40af','border'=>'#93c5fd','stripe'=>'#3b82f6','icon'=>'bi-gear-fill','label'=>'Processing'],
        'cancelled'        => ['bg'=>'#fee2e2','color'=>'#991b1b','border'=>'#fca5a5','stripe'=>'#ef4444','icon'=>'bi-x-circle-fill','label'=>'Cancelled'],
        'failed'           => ['bg'=>'#fee2e2','color'=>'#991b1b','border'=>'#fca5a5','stripe'=>'#ef4444','icon'=>'bi-exclamation-octagon-fill','label'=>'Payment Failed'],
        'pending'          => ['bg'=>'#fef3c7','color'=>'#92400e','border'=>'#fde68a','stripe'=>'#f59e0b','icon'=>'bi-clock-fill','label'=>'Pending Payment'],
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

    $stepIdx = in_array($s, ['cancelled', 'failed']) ? false : ($stageRankMap[$s] ?? false);

    $thumbs     = $order->items->take(3)->map(fn($i) => $i->display_image ?? $i->product?->main_image)->filter();
    $extraCount = max(0, $order->items->count() - 3);
@endphp

<div class="card border-0 rounded-4 overflow-hidden order-row"
     style="box-shadow:0 1px 8px rgba(15,23,42,0.07); transition:box-shadow 0.2s,transform 0.2s; border:1.5px solid #f1f5f9 !important;">
    <div class="d-flex">
        {{-- Colored left accent --}}
        <div class="flex-shrink-0" style="width:4px; background:{{ $st['stripe'] }}; border-radius:16px 0 0 16px;"></div>

        {{-- Mobile Slim 2-Line Clickable Card (< 768px) --}}
        <a href="{{ route('account.orders.show', $order) }}" class="flex-grow-1 p-3 d-flex d-md-none align-items-center gap-2.5 text-decoration-none min-w-0">
            <div class="rounded-3 border overflow-hidden flex-shrink-0 bg-white d-flex align-items-center justify-content-center"
                 style="width:46px; height:46px;">
                @if($thumbs->isNotEmpty())
                    <img src="{{ str_starts_with($thumbs->first(), 'http') ? $thumbs->first() : \App\Support\Media::url($thumbs->first()) }}" alt="product"
                         style="width:100%; height:100%; object-fit:contain;">
                @else
                    <i class="bi bi-bag text-muted fs-5"></i>
                @endif
            </div>
            <div class="flex-grow-1 min-w-0">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                    <span class="fw-bold text-dark font-monospace text-truncate" style="font-size:0.84rem;">#{{ $order->order_number }}</span>
                    <span class="badge rounded-pill fw-semibold px-2 py-0.5 flex-shrink-0"
                          style="background:{{ $st['bg'] }}; color:{{ $st['color'] }}; border:1px solid {{ $st['border'] }}; font-size:0.66rem;">
                        {{ $st['label'] ?? ucfirst($order->status) }}
                    </span>
                </div>
                <div class="d-flex align-items-center justify-content-between gap-2 text-muted" style="font-size:0.75rem;">
                    <span class="text-truncate">{{ $order->created_at ? $order->created_at->format('d M') : '—' }} · {{ $order->items->count() }} item{{ $order->items->count() !== 1 ? 's' : '' }}</span>
                    <span class="fw-bold text-dark font-monospace flex-shrink-0">₹{{ number_format($order->total_amount, 2) }} <i class="bi bi-chevron-right text-muted ms-0.5" style="font-size:0.7rem;"></i></span>
                </div>
            </div>
        </a>

        {{-- Desktop Card (>= 768px) --}}
        <div class="flex-grow-1 p-3 p-md-4 d-none d-md-block">
            {{-- Top row --}}
            <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">

                {{-- Product thumbnails + order meta --}}
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    {{-- Stacked thumbs --}}
                    <div class="d-flex align-items-center" style="height:52px;">
                        @forelse($thumbs as $ti => $img)
                        <div class="rounded-3 border-2 border-white overflow-hidden flex-shrink-0"
                             style="width:50px; height:50px; margin-left:{{ $ti > 0 ? '-14px' : '0' }}; z-index:{{ 10-$ti }}; position:relative; border:2px solid white; box-shadow:0 1px 4px rgba(0,0,0,0.12);">
                            <img src="{{ str_starts_with($img, 'http') ? $img : \App\Support\Media::url($img) }}" alt="product"
                                 style="width:100%; height:100%; object-fit:cover;">
                        </div>
                        @empty
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:50px; height:50px; background:#f1f5f9; border:2px solid #e2e8f0;">
                            <i class="bi bi-bag text-muted fs-5"></i>
                        </div>
                        @endforelse
                        @if($extraCount > 0)
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:50px; height:50px; background:#e2e8f0; margin-left:-14px; z-index:1; position:relative; font-size:0.7rem; font-weight:700; color:#64748b; border:2px solid white;">
                            +{{ $extraCount }}
                        </div>
                        @endif
                    </div>

                    {{-- Order meta --}}
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                            <span class="fw-bold text-dark" style="font-size:0.9rem;">#{{ $order->order_number }}</span>
                            <span class="badge rounded-pill fw-semibold px-2.5 py-1"
                                  style="background:{{ $st['bg'] }}; color:{{ $st['color'] }}; border:1px solid {{ $st['border'] }}; font-size:0.72rem;">
                                <i class="bi {{ $st['icon'] }} me-1"></i>{{ $st['label'] ?? ucfirst($order->status) }}
                            </span>
                        </div>
                        <div class="d-flex align-items-center gap-3 flex-wrap" style="font-size:0.78rem; color:#64748b;">
                            <span><i class="bi bi-calendar3 me-1 opacity-75"></i>{{ $order->created_at ? $order->created_at->format('d M Y') : '—' }}</span>
                            <span><i class="bi bi-bag me-1 opacity-75"></i>{{ $order->items->count() }} item{{ $order->items->count() !== 1 ? 's' : '' }}</span>
                            @if($order->payment_method === 'wallet' || ($order->total_amount <= 0 && $order->wallet_amount_used > 0))
                            <span class="text-success fw-bold"><i class="bi bi-wallet2 me-1 opacity-75"></i>WALLET (100% PAID)</span>
                            @elseif($order->payment_method === 'doorstep_upi')
                            <span class="text-success fw-bold"><i class="bi bi-qr-code-scan me-1 opacity-75"></i>DOORSTEP UPI</span>
                            @elseif($order->payment_method === 'online')
                            <span class="text-primary fw-semibold"><i class="bi bi-credit-card me-1 opacity-75"></i>ONLINE (PREPAID)</span>
                            @elseif($order->payment_method === 'cod')
                            <span class="text-secondary"><i class="bi bi-cash me-1 opacity-75"></i>{{ $order->payment_status === 'paid' ? 'COD (PAID)' : 'CASH ON DELIVERY' }}</span>
                            @elseif($order->payment_method)
                            <span><i class="bi bi-credit-card me-1 opacity-75"></i>{{ strtoupper($order->payment_method) }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Amount + CTA --}}
                <div class="d-flex align-items-center justify-content-between justify-content-sm-end gap-3 ms-auto w-100 w-sm-auto mt-2 mt-sm-0 pt-2 pt-sm-0 border-top border-top-sm-0 flex-wrap">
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
                    @if($order->status === 'delivered')
                        <form action="{{ route('account.orders.reorder', $order) }}" method="POST" class="d-inline m-0 p-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center gap-1 shadow-xs" style="font-size:0.82rem; white-space:nowrap;">
                                <i class="bi bi-arrow-repeat"></i> <span>Buy Again</span>
                            </button>
                        </form>
                    @endif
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
    box-shadow: 0 8px 32px rgba(99,102,241,0.13) !important;
    transform: translateY(-2px);
}
</style>
@endpush

@endsection

<!-- ── Cancellation & Refund Modal ── -->
<div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-bottom py-3 px-4 bg-light">
                <h6 class="modal-title fw-bold text-dark" id="modalOrderTitle">
                    <i class="bi bi-x-circle-fill text-danger me-2"></i>Cancel Order #<span id="modalOrderNumber"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="text-center py-4" id="cancelModalLoader">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="small text-muted mt-2">Fetching cancellation details...</div>
                </div>

                <div id="cancelModalContent" style="display: none;">
                    <form id="cancelOrderForm" onsubmit="submitOrderCancellation(event)">
                        <input type="hidden" id="cancelOrderId" value="">

                        <!-- Reason Selection -->
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark small">Reason for Cancellation <span class="text-danger">*</span></label>
                            <select id="cancellationReasonSelect" class="form-select fw-semibold" required>
                                <option value="" selected disabled>Select a reason...</option>
                                <option value="Ordered by mistake">Ordered by mistake</option>
                                <option value="Changed my mind">Changed my mind</option>
                                <option value="Found lower price elsewhere">Found lower price elsewhere</option>
                                <option value="Delivery time is too long">Delivery time is too long</option>
                                <option value="Incorrect shipping address">Incorrect shipping address</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <!-- Financial Summary Box (For Prepaid) -->
                        <div id="prepaidFinancialSummaryBox" class="card border-0 bg-light rounded-3 p-3 mb-3" style="border: 1px solid #cbd5e1 !important;">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-secondary">Order Total Paid:</span>
                                <span class="fw-bold text-dark font-monospace" id="summaryTotalAmount">₹0.00</span>
                            </div>
                            <div class="d-flex justify-content-between small mb-1 text-danger">
                                <span>Non-Refundable GST Tax Fee:</span>
                                <span class="fw-bold font-monospace" id="summaryGstFee">-₹0.00</span>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between fw-bold" id="refundOrPayableRow">
                                <span id="refundOrPayableLabel" class="text-success">Net Refund Amount:</span>
                                <span id="refundOrPayableAmount" class="text-success font-monospace fs-6">₹0.00</span>
                            </div>
                        </div>

                        <!-- Prepaid Direct Refund & Wallet Breakdown Notice (Amazon Style) -->
                        <div id="refundDestinationsSection" class="mb-3" style="display: none;">
                            <div class="small fw-bold text-dark text-uppercase mb-2" style="font-size: 0.68rem; letter-spacing: 0.05em;">Refund Destination Breakdown:</div>
                            
                            <!-- Wallet Refund Box -->
                            <div id="walletRefundBox" class="p-2.5 rounded-3 mb-2 bg-success bg-opacity-10 border border-success border-opacity-25" style="display: none;">
                                <div class="d-flex justify-content-between align-items-center mb-0.5">
                                    <span class="fw-bold text-dark small"><i class="bi bi-wallet2 text-success me-1"></i> ShopCalm Wallet (100% Refund)</span>
                                    <span class="fw-bold text-success font-monospace" id="walletRefundText">₹0.00</span>
                                </div>
                                <div class="text-muted small" style="font-size: 0.72rem;"><i class="bi bi-lightning-charge-fill text-warning me-1"></i>Credited <strong>instantly</strong> back to your wallet balance</div>
                            </div>

                            <!-- Online Razorpay Refund Box -->
                            <div id="onlineRefundBox" class="p-2.5 rounded-3 bg-info bg-opacity-10 border border-info border-opacity-25" style="display: none;">
                                <div class="d-flex justify-content-between align-items-center mb-0.5">
                                    <span class="fw-bold text-dark small"><i class="bi bi-shield-check text-primary me-1"></i> Original Payment Instrument (Razorpay)</span>
                                    <span class="fw-bold text-primary font-monospace" id="onlineRefundText">₹0.00</span>
                                </div>
                                <div class="text-muted small" style="font-size: 0.72rem;"><i class="bi bi-clock-history text-info me-1"></i>Credited to UPI / Card / Bank within 3-5 business days</div>
                            </div>
                            
                            <input type="hidden" name="refund_method" id="refund_method_input" value="original_source">
                        </div>

                        <!-- COD Free Cancellation Notice -->
                        <div id="codNoticeSection" class="alert alert-success border-0 rounded-3 p-3 mb-3 shadow-xs" style="display: none; background: #ecfdf5; border: 1.5px solid #a7f3d0 !important;">
                            <div class="fw-bold text-emerald-900 small mb-1"><i class="bi bi-check-circle-fill text-success me-1"></i> Cash on Delivery Order</div>
                            <div class="text-secondary small" style="font-size: 0.78rem; line-height: 1.35;">
                                This COD order can be cancelled <strong>100% Free with ₹0 cancellation fee</strong>.
                            </div>
                        </div>

                        <div class="d-flex gap-2 justify-content-end mt-4 pt-3 border-top sticky-bottom bg-white" style="position: sticky; bottom: -1.5rem; margin: 1.5rem -1.5rem -1.5rem -1.5rem; padding: 1rem 1.5rem; z-index: 10; border-top: 1px solid #e2e8f0 !important; box-shadow: 0 -4px 12px rgba(0,0,0,0.04);">
                            <button type="button" class="btn btn-sm btn-light border rounded-pill px-4" data-bs-dismiss="modal">Keep Order</button>
                            <button type="submit" class="btn btn-sm btn-danger rounded-pill px-4 fw-bold" id="confirmCancelBtn">
                                Confirm Cancellation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<!-- SweetAlert2 JS CDN -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
let currentCancelOrderData = null;

function showAlert(icon, title, message, callback) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: icon,
            title: title,
            text: message,
            confirmButtonText: 'OK'
        }).then(() => {
            if (callback) callback();
        });
    } else {
        const fallback = document.createElement('div');
        fallback.className = 'alert alert-' + (type === 'error' ? 'danger' : type) + ' position-fixed top-0 start-50 translate-middle-x mt-3 shadow-sm';
        fallback.style.zIndex = '1090';
        fallback.textContent = title + ': ' + message;
        document.body.appendChild(fallback);
        setTimeout(() => fallback.remove(), 4000);
        if (callback) callback();
    }
}

function openCancellationModal(orderId, orderNumber) {
    document.getElementById('cancelOrderId').value = orderId;
    document.getElementById('modalOrderNumber').innerText = orderNumber;
    document.getElementById('cancelModalLoader').style.display = 'block';
    document.getElementById('cancelModalContent').style.display = 'none';

    const modal = new bootstrap.Modal(document.getElementById('cancelOrderModal'));
    modal.show();

    fetch(`/account/orders/${orderId}/cancellation-summary`, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(async res => {
            const data = await res.json();
            if (!res.ok) {
                throw new Error(data.message || 'Server returned status ' + res.status);
            }
            return data;
        })
        .then(data => {
            if (data.success) {
                currentCancelOrderData = data;
                document.getElementById('cancelModalLoader').style.display = 'none';
                document.getElementById('cancelModalContent').style.display = 'block';

                document.getElementById('summaryTotalAmount').innerText = '₹' + data.summary.total_amount.toFixed(2);
                document.getElementById('summaryGstFee').innerText = '-₹' + data.summary.cancellation_fee.toFixed(2);

                if (data.is_cod && !data.is_paid) {
                    // COD Order
                    document.getElementById('prepaidFinancialSummaryBox').style.display = 'none';
                    document.getElementById('refundDestinationsSection').style.display = 'none';
                    document.getElementById('codNoticeSection').style.display = 'block';
                    document.getElementById('confirmCancelBtn').innerText = 'Confirm Free Cancellation';
                } else {
                    // Prepaid / Wallet / Dual Order
                    document.getElementById('prepaidFinancialSummaryBox').style.display = 'block';
                    document.getElementById('refundDestinationsSection').style.display = 'block';
                    document.getElementById('codNoticeSection').style.display = 'none';

                    const walletRef = data.summary.wallet_refund || 0;
                    const onlineRef = data.summary.net_refund || 0;

                    if (walletRef > 0) {
                        document.getElementById('walletRefundBox').style.display = 'block';
                        document.getElementById('walletRefundText').innerText = '₹' + walletRef.toFixed(2);
                    } else {
                        document.getElementById('walletRefundBox').style.display = 'none';
                    }

                    if (data.summary.prepaid_online_paid > 0) {
                        document.getElementById('onlineRefundBox').style.display = 'block';
                        document.getElementById('onlineRefundText').innerText = '₹' + onlineRef.toFixed(2);
                    } else {
                        document.getElementById('onlineRefundBox').style.display = 'none';
                    }

                    const totalNetRefund = walletRef + onlineRef;
                    document.getElementById('refundOrPayableLabel').innerText = 'Total Net Refund:';
                    document.getElementById('refundOrPayableLabel').className = 'text-success';
                    document.getElementById('refundOrPayableAmount').innerText = '₹' + totalNetRefund.toFixed(2);
                    document.getElementById('refundOrPayableAmount').className = 'text-success font-monospace fs-6';
                    document.getElementById('confirmCancelBtn').innerText = 'Confirm Cancellation & Refund';
                }
            } else {
                showAlert('error', 'Error', data.message || 'Error fetching order details.');
            }
        })
        .catch(err => {
            console.error('Cancellation Summary Fetch Error:', err);
            const raw = (err && err.message) ? String(err.message) : '';
            const isOffline = !navigator.onLine || /failed to fetch|load failed|networkerror|network request failed/i.test(raw);
            showAlert('error', isOffline ? 'Connection Problem' : 'Error', isOffline ? 'Looks like you are offline. Please check your internet connection and try again.' : (raw || 'Failed to load order cancellation summary.'));
        });
}

function submitOrderCancellation(event) {
    event.preventDefault();
    const orderId = document.getElementById('cancelOrderId').value;
    const reason = document.getElementById('cancellationReasonSelect').value;
    const refundMethod = 'original_source';

    if (!reason) {
        showAlert('warning', 'Cancellation Reason Required', 'Please select a cancellation reason.');
        return;
    }

    const btn = document.getElementById('confirmCancelBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing...';

    const payload = {
        cancellation_reason: reason,
        refund_method: refundMethod
    };

    fetch(`/account/orders/${orderId}/cancel`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(payload)
    })
    .then(async res => {
        const data = await res.json();
        if (!res.ok) {
            throw new Error(data.message || 'Server error ' + res.status);
        }
        return data;
    })
    .then(data => {
        if (data.success) {
            showAlert('success', 'Order Cancelled', data.message, () => {
                location.reload();
            });
        } else {
            showAlert('error', 'Cancellation Failed', data.message || 'Cancellation failed.');
            btn.disabled = false;
            btn.innerText = 'Confirm Cancellation';
        }
    })
    .catch(err => {
        console.error(err);
        const raw = (err && err.message) ? String(err.message) : '';
        const isOffline = !navigator.onLine || /failed to fetch|load failed|networkerror|network request failed/i.test(raw);
        showAlert('error', isOffline ? 'Connection Problem' : 'Cancellation Error', isOffline ? 'Looks like you are offline. Please check your internet connection and try again.' : (raw || 'Error processing cancellation.'));
        btn.disabled = false;
        btn.innerText = 'Confirm Cancellation';
    });
}
</script>
@endpush
