@extends('seller.layouts.app')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold text-dark mb-1">Payments &amp; Settlements</h2>
            <p class="text-muted small mb-0">Track delivered earnings, ShopCalm commission deductions ({{ $profile->getEffectiveCommissionPercentage() }}%), and bank payouts.</p>
        </div>
        <div>
            <a href="{{ route('seller.settlements.export', request()->only('status')) }}" class="btn btn-outline-primary btn-sm fw-semibold">
                <i class="bi bi-download me-1"></i> Download Statement (CSV)
            </a>
        </div>
    </div>

    <!-- Payout Summary KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold">Net Earnings</span>
                <h3 class="fw-bold text-dark my-1">&#8377;{{ number_format($totalEarned, 2) }}</h3>
                <span class="text-muted" style="font-size: 0.72rem;">After Commission</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold">Pending Payout</span>
                <h3 class="fw-bold text-warning my-1">&#8377;{{ number_format($pendingTotal, 2) }}</h3>
                <span class="text-muted" style="font-size: 0.72rem;">Return Window / Next Cycle</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold">Paid to Bank</span>
                <h3 class="fw-bold text-success my-1">&#8377;{{ number_format($paidTotal, 2) }}</h3>
                <span class="text-muted" style="font-size: 0.72rem;">Settled via NEFT/IMPS</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold">Platform Commission</span>
                <h3 class="fw-bold text-secondary my-1">&#8377;{{ number_format($commissionTotal, 2) }}</h3>
                <span class="text-muted" style="font-size: 0.72rem;">Rate: {{ $profile->getEffectiveCommissionPercentage() }}%</span>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 d-flex flex-wrap gap-2">
            <a href="{{ route('seller.settlements.index') }}" class="btn btn-sm {{ !request('status') ? 'btn-dark text-white' : 'btn-light border text-muted' }}">All</a>
            <a href="{{ route('seller.settlements.index', ['status' => 'pending_return_window']) }}" class="btn btn-sm {{ request('status') === 'pending_return_window' ? 'btn-warning text-dark' : 'btn-light border text-muted' }}">Return Window</a>
            <a href="{{ route('seller.settlements.index', ['status' => 'ready_for_payout']) }}" class="btn btn-sm {{ request('status') === 'ready_for_payout' ? 'btn-info text-white' : 'btn-light border text-muted' }}">Ready for Payout</a>
            <a href="{{ route('seller.settlements.index', ['status' => 'paid']) }}" class="btn btn-sm {{ request('status') === 'paid' ? 'btn-success text-white' : 'btn-light border text-muted' }}">Paid</a>
        </div>
    </div>

    <!-- Settlements Ledger Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            @if($settlements->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-wallet2 text-muted fs-1 mb-2 d-block"></i>
                    <h5 class="text-muted fw-bold mb-1">No settlements recorded yet</h5>
                    <p class="text-muted small">Once orders for your products are delivered, commission breakdowns &amp; payout statuses will appear here.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Order &amp; Item</th>
                                <th>Gross Sale</th>
                                <th>Commission</th>
                                <th>Net Payable</th>
                                <th>Status</th>
                                <th>UTR / Paid Date</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach($settlements as $settle)
                                <tr>
                                    <td>
                                        <strong class="text-dark d-block">{{ $settle->order->order_number ?? '#' . $settle->order_id }}</strong>
                                        <span class="text-muted" style="font-size: 0.75rem;">{{ $settle->orderItem->product_name ?? 'Order Item' }}</span>
                                    </td>
                                    <td>&#8377;{{ number_format($settle->gross_amount, 2) }}</td>
                                    <td class="text-danger">-&#8377;{{ number_format($settle->commission_amount, 2) }} ({{ $settle->commission_percentage }}%)</td>
                                    <td><strong class="text-success fs-6">&#8377;{{ number_format($settle->net_payable, 2) }}</strong></td>
                                    <td>
                                        @if($settle->status === 'paid')
                                            <span class="badge bg-success bg-opacity-10 text-success px-2 py-1">Paid</span>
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
                                    <td class="text-muted">
                                        @if($settle->payout_reference_id)
                                            <strong class="text-dark d-block">UTR: {{ $settle->payout_reference_id }}</strong>
                                            <span style="font-size: 0.72rem;">{{ $settle->paid_at?->format('d M Y') }}</span>
                                        @else
                                            <span>Pending</span>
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
