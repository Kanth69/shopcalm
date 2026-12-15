@extends('admin.layouts.app')

@section('title', 'Replacements Oversight')
@section('page-title', 'Replacements Oversight')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">{{ $isSuperAdmin ? 'Marketplace Replacements Oversight' : "Assigned Sellers' Replacements" }}</h4>
            <p class="text-muted small mb-0">Track customer item replacement requests, pickup status, and seller fresh-unit readiness.</p>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <span class="text-muted small text-uppercase fw-semibold">Open / In-Progress</span>
                <h3 class="fw-bold text-warning my-1">{{ $openCount }}</h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <span class="text-muted small text-uppercase fw-semibold">Completed</span>
                <h3 class="fw-bold text-success my-1">{{ $completedCount }}</h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <span class="text-muted small text-uppercase fw-semibold">Rejected</span>
                <h3 class="fw-bold text-danger my-1">{{ $rejectedCount }}</h3>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.replacements.index') }}" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search replacement #, order #, or product...">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all">All Statuses</option>
                        <option value="requested" {{ request('status') === 'requested' ? 'selected' : '' }}>Requested</option>
                        <option value="pickup_assigned" {{ request('status') === 'pickup_assigned' ? 'selected' : '' }}>Pickup Assigned</option>
                        <option value="picked_up" {{ request('status') === 'picked_up' ? 'selected' : '' }}>Picked Up</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                    @if(request()->hasAny(['search', 'status']))
                        <a href="{{ route('admin.replacements.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Replacement #</th>
                        <th>Order</th>
                        <th>Seller / Store</th>
                        <th>Product</th>
                        <th>Reason</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($replacements as $rep)
                        <tr>
                            <td class="ps-3">
                                <strong class="font-monospace text-dark d-block">{{ $rep->replacement_number }}</strong>
                                <span class="text-muted" style="font-size: 0.72rem;">{{ $rep->created_at?->format('d M Y, h:i A') }}</span>
                            </td>
                            <td>
                                @if($rep->order)
                                    <a href="{{ route('admin.orders.show', $rep->order) }}" class="fw-semibold text-decoration-none">#{{ $rep->order->order_number }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $rep->product?->seller?->shop_name ?? 'ShopCalm Retail (1P)' }}</span>
                            </td>
                            <td>
                                <strong class="text-dark d-block">{{ $rep->orderItem?->product_name ?? ($rep->product?->name ?? '-') }}</strong>
                                <span class="badge bg-warning text-dark" style="font-size: 0.68rem;">
                                    Qty: {{ $rep->quantity ?? 1 }} / {{ $rep->orderItem?->quantity ?? 1 }}
                                </span>
                                @if($rep->orderItem?->selected_option)
                                    <span class="text-muted" style="font-size: 0.72rem;">{{ $rep->orderItem->selected_option }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-primary bg-opacity-10 text-primary">{{ $rep->reason_label }}</span>
                            </td>
                            <td>
                                @if($rep->status === 'completed')
                                    <span class="badge bg-success">Completed</span>
                                @elseif($rep->status === 'rejected')
                                    <span class="badge bg-danger">Rejected</span>
                                @elseif($rep->status === 'picked_up')
                                    @if(str_contains((string) $rep->order_manager_notes, '[Seller Fresh Unit Ready:'))
                                        <span class="badge bg-success">Picked Up (Seller Fresh Unit Ready)</span>
                                    @else
                                        <span class="badge bg-info text-dark">Picked Up</span>
                                    @endif
                                @elseif(in_array($rep->status, ['approved', 'pickup_assigned']))
                                    <span class="badge bg-primary">Pickup Scheduled</span>
                                @else
                                    <span class="badge bg-warning text-dark">Requested</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No replacement requests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($replacements->hasPages())
            <div class="card-footer bg-white d-flex justify-content-center">
                {{ $replacements->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</div>
@endsection
