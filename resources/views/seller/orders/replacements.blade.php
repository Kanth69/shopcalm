@extends('seller.layouts.app')

@section('title', 'Item Replacements')

@section('content')
<div class="container-fluid py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">Item Replacement Claims</h4>
            <p class="text-muted small mb-0">Only eligible replaceable items can receive defective/damaged replacement requests. Cash returns are not permitted after delivery.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('seller.replacements.index') }}" class="btn btn-sm {{ !request('status') ? 'btn-dark' : 'btn-outline-secondary' }}">
                All ({{ $openCount + $completedCount + $rejectedCount }})
            </a>
            <a href="{{ route('seller.replacements.index', ['status' => 'requested']) }}" class="btn btn-sm {{ request('status') === 'requested' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' }}">
                Open Claims ({{ $openCount }})
            </a>
            <a href="{{ route('seller.replacements.index', ['status' => 'completed']) }}" class="btn btn-sm {{ request('status') === 'completed' ? 'btn-success' : 'btn-outline-success' }}">
                Exchanged ({{ $completedCount }})
            </a>
            <a href="{{ route('seller.replacements.index', ['status' => 'rejected']) }}" class="btn btn-sm {{ request('status') === 'rejected' ? 'btn-danger' : 'btn-outline-danger' }}">
                Rejected ({{ $rejectedCount }})
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            @if($replacements->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-arrow-repeat text-muted fs-1 mb-2 d-block"></i>
                    <h6 class="text-muted fw-bold mb-1">No replacement requests found</h6>
                    <p class="text-muted small mb-0">Any replacement claims for defective or damaged items will appear here.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Claim &amp; Sub-Order</th>
                                <th>Product</th>
                                <th>Reason &amp; Customer Proof</th>
                                <th>Pickup Rider</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach($replacements as $rep)
                                <tr>
                                    <td>
                                        <strong class="font-monospace text-dark d-block">{{ $rep->replacement_number }}</strong>
                                        <span class="text-muted d-block" style="font-size: 0.74rem;">
                                            Order: {{ $rep->orderItem?->fulfillment?->sub_order_number ?? $rep->order?->order_number }}
                                        </span>
                                        <span class="text-muted" style="font-size: 0.7rem;">{{ $rep->created_at->format('d M Y, h:i A') }}</span>
                                    </td>
                                    <td>
                                        <strong class="text-dark d-block">{{ $rep->orderItem?->product_name ?? ($rep->product?->name ?? 'Item') }}</strong>
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            <span class="badge bg-warning text-dark" style="font-size: 0.68rem;">
                                                Replace Qty: {{ $rep->quantity ?? 1 }} of {{ $rep->orderItem?->quantity ?? 1 }}
                                            </span>
                                            @if($rep->orderItem?->selected_option)
                                                <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">{{ $rep->orderItem->selected_option }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td style="max-width: 260px;">
                                        <span class="badge bg-primary bg-opacity-10 text-primary mb-1">{{ $rep->reason_label }}</span>
                                        @if($rep->customer_notes)
                                            <div class="text-muted" style="font-size: 0.75rem;">{{ $rep->customer_notes }}</div>
                                        @endif
                                        @if(!empty($rep->proof_images) && is_array($rep->proof_images))
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                @foreach($rep->proof_images as $idx => $imgPath)
                                                    <a href="{{ \App\Support\Media::url($imgPath) }}" target="_blank" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size: 0.7rem;">
                                                        Photo {{ $idx + 1 }}
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($rep->rider_name)
                                            <strong class="text-dark d-block">{{ $rep->rider_name }}</strong>
                                            <span class="text-muted font-monospace" style="font-size: 0.74rem;">{{ $rep->rider_phone }}</span>
                                            @if($rep->pickup_date)
                                                <span class="d-block text-primary" style="font-size: 0.72rem;">Pickup: {{ $rep->pickup_date->format('d M Y') }}</span>
                                            @endif
                                        @else
                                            <span class="text-muted">Awaiting Order Manager Review</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($rep->status === 'completed')
                                            <span class="badge bg-success">Completed (Exchanged)</span>
                                        @elseif($rep->status === 'rejected')
                                            <span class="badge bg-danger">Rejected</span>
                                            @if($rep->rejection_reason)
                                                <div class="text-muted mt-1" style="font-size: 0.72rem;">{{ $rep->rejection_reason }}</div>
                                            @endif
                                        @elseif($rep->status === 'picked_up')
                                            @if(str_contains((string) $rep->order_manager_notes, '[Seller Fresh Unit Ready:'))
                                                <span class="badge bg-success mb-1">Fresh Unit Ready for Pickup</span>
                                            @else
                                                <span class="badge bg-info text-dark mb-1">Picked Up - Prepare Fresh Unit</span>
                                                <form action="{{ route('seller.replacements.ready', $rep) }}" method="POST" class="mt-1">
                                                    @csrf
                                                    <button type="submit" class="btn btn-xs btn-primary py-0 px-2" style="font-size: 0.72rem;">
                                                        <i class="bi bi-check2-circle me-1"></i>Mark Fresh Unit Ready
                                                    </button>
                                                </form>
                                            @endif
                                        @elseif(in_array($rep->status, ['approved', 'pickup_assigned']))
                                            <span class="badge bg-primary">Pickup Scheduled</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Under Review (Payout Held)</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($replacements->hasPages())
                    <div class="p-3 border-top d-flex justify-content-center">{{ $replacements->links() }}</div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
