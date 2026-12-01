@extends('admin.layouts.app')

@section('header', 'Seller Payouts & Commissions')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.sellers.index') }}">Sellers</a></li>
    <li class="breadcrumb-item active" aria-current="page">Payouts</li>
@endsection

@section('actions')
    @if($isSuperAdmin)
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.sellers.settlements', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn btn-outline-success btn-sm fw-semibold">
                <i class="bi bi-download me-1"></i> Export CSV
            </a>
            <form action="{{ route('admin.sellers.settlements.release-ready') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-primary btn-sm fw-semibold">
                    <i class="bi bi-arrow-repeat me-1"></i> Release Mature Return-Window Payouts
                </button>
            </form>
        </div>
    @else
        <span class="badge bg-light text-dark border px-3 py-2 small">
            Read-Only View: Assigned Sellers Ledger (Only Super Admin can release payouts)
        </span>
    @endif
@endsection

@section('content')
<div class="container-fluid px-0">
    <!-- KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold">ShopCalm Commission Earned</span>
                <h3 class="fw-bold text-primary my-1">&#8377;{{ number_format($totalCommission, 2) }}</h3>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold">Ready for Payout</span>
                <h3 class="fw-bold text-info my-1">&#8377;{{ number_format($readyPayoutTotal, 2) }}</h3>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold">In Return Window</span>
                <h3 class="fw-bold text-warning my-1">&#8377;{{ number_format($returnWindowTotal, 2) }}</h3>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold">Settled / Paid to Sellers</span>
                <h3 class="fw-bold text-success my-1">&#8377;{{ number_format($paidOutTotal, 2) }}</h3>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="{{ route('admin.sellers.settlements') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <select name="seller_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Marketplace Sellers</option>
                        @foreach($sellers as $sel)
                            <option value="{{ $sel->id }}" {{ request('seller_id') == $sel->id ? 'selected' : '' }}>{{ $sel->shop_name }}</option>
                        @endforeach
                    </select>
                </div>
                @if($isSuperAdmin && isset($adminManagers))
                <div class="col-md-3">
                    <select name="assigned_admin_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Account Managers</option>
                        <option value="unassigned" {{ request('assigned_admin_id') === 'unassigned' ? 'selected' : '' }}>Unassigned Seller</option>
                        @foreach($adminManagers as $mgr)
                            <option value="{{ $mgr->id }}" {{ (string) request('assigned_admin_id') === (string) $mgr->id ? 'selected' : '' }}>
                                Mgr: {{ $mgr->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="pending_return_window" {{ request('status') === 'pending_return_window' ? 'selected' : '' }}>Return Window</option>
                        <option value="ready_for_payout" {{ request('status') === 'ready_for_payout' ? 'selected' : '' }}>Ready for Payout</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <!-- Ledger Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            @if($settlements->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-cash-stack text-muted fs-1 mb-2 d-block"></i>
                    <h6 class="text-muted fw-bold mb-1">No seller settlements yet</h6>
                    <p class="text-muted small">Settlements appear automatically when a seller's split shipment is marked Delivered.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Seller &amp; Bank</th>
                                <th>Order &amp; Item</th>
                                <th>Gross</th>
                                <th>Commission</th>
                                <th>Net Payable</th>
                                <th>Status</th>
                                <th class="text-end">Payout Action</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach($settlements as $settle)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.sellers.show', $settle->seller_id) }}" class="fw-bold text-dark text-decoration-none d-block">
                                            {{ $settle->seller->shop_name ?? 'Seller' }}
                                        </a>
                                        <span class="text-muted" style="font-size: 0.72rem;">
                                            {{ $settle->seller->bank_name ?? 'Bank' }} | A/C: {{ $settle->seller->bank_account_number ?? 'N/A' }} ({{ $settle->seller->bank_ifsc_code ?? '' }})
                                        </span>
                                    </td>
                                    <td>
                                        <strong class="text-dark d-block">{{ $settle->order->order_number ?? '#' . $settle->order_id }}</strong>
                                        <span class="text-muted" style="font-size: 0.75rem;">{{ $settle->orderItem->product_name ?? 'Order Item' }}</span>
                                    </td>
                                    <td>&#8377;{{ number_format($settle->gross_amount, 2) }}</td>
                                    <td class="text-primary fw-semibold">&#8377;{{ number_format($settle->commission_amount, 2) }} ({{ $settle->commission_percentage }}%)</td>
                                    <td><strong class="text-success fs-6">&#8377;{{ number_format($settle->net_payable, 2) }}</strong></td>
                                    <td>
                                        @if($settle->status === 'paid')
                                            <span class="badge bg-success bg-opacity-10 text-success px-2 py-1 d-inline-block">Paid (UTR: {{ $settle->payout_reference_id }})</span>
                                            @if($settle->processedBy || $settle->paid_at)
                                                <div class="text-muted mt-1" style="font-size: 0.7rem;">
                                                    By: <strong>{{ $settle->processedBy?->name ?? 'Super Admin' }}</strong>
                                                    @if($settle->paid_at)
                                                        &bull; {{ $settle->paid_at->format('d M, h:i A') }}
                                                    @endif
                                                </div>
                                            @endif
                                        @elseif($settle->status === 'ready_for_payout')
                                            <span class="badge bg-info bg-opacity-10 text-info px-2 py-1">Ready for Payout</span>
                                        @elseif($settle->status === 'on_hold')
                                            <span class="badge bg-danger bg-opacity-10 text-danger px-2 py-1">On Hold (Replacement)</span>
                                        @elseif($settle->status === 'failed')
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary px-2 py-1">Voided (Cancelled)</span>
                                        @else
                                            <span class="badge bg-warning bg-opacity-10 text-dark px-2 py-1">Return Window</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if(in_array($settle->status, ['pending_return_window', 'ready_for_payout']))
                                            @if($isSuperAdmin)
                                                <button type="button" class="btn btn-sm btn-success py-1 px-2" data-bs-toggle="modal" data-bs-target="#payModal-{{ $settle->id }}">
                                                    <i class="bi bi-check2-circle me-1"></i> Mark Paid
                                                </button>
                                            @else
                                                <span class="badge bg-light text-muted border small">Super Admin Payout Only</span>
                                            @endif

                                            @if($isSuperAdmin)
                                            <div class="modal fade text-start" id="payModal-{{ $settle->id }}" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content border-0 shadow">
                                                        <div class="modal-header bg-dark text-white">
                                                            <h6 class="modal-title fw-bold">Record Payout to {{ $settle->seller->shop_name }}</h6>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <form action="{{ route('admin.sellers.settlements.mark-paid', $settle) }}" method="POST">
                                                            @csrf
                                                            <div class="modal-body p-3">
                                                                <p class="small text-muted mb-2">Net Amount: <strong class="text-success fs-6">&#8377;{{ number_format($settle->net_payable, 2) }}</strong></p>
                                                                <div class="mb-3">
                                                                    <label class="form-label small fw-semibold">Bank UTR / Transaction Reference <span class="text-danger">*</span></label>
                                                                    <input type="text" name="payout_reference_id" class="form-control" placeholder="e.g. UTR1234567890" required>
                                                                </div>
                                                                <div>
                                                                    <label class="form-label small fw-semibold">Notes (Optional)</label>
                                                                    <input type="text" name="payout_notes" class="form-control" placeholder="NEFT Batch #1">
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer bg-light py-2">
                                                                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" class="btn btn-sm btn-success px-3">Confirm Paid</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                            @endif
                                        @elseif($settle->status === 'on_hold')
                                            <span class="text-danger small fw-semibold">Blocked (Dispute Open)</span>
                                        @elseif($settle->status === 'failed')
                                            <span class="text-muted small">Voided</span>
                                        @else
                                            <span class="text-muted small">{{ $settle->paid_at?->format('d M Y') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($settlements->hasPages())
                    <div class="p-3 border-top d-flex justify-content-center">{{ $settlements->links() }}</div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
