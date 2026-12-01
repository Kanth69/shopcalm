@extends('seller.layouts.app')

@section('title', 'Sales & Earnings Report - Seller Hub')
@section('header-title', 'Sales & Earnings Report')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold text-dark mb-1">Sales &amp; Earnings Report</h2>
            <p class="text-muted small mb-0">Date-wise product sales, platform commission, and net seller earnings for {{ $profile->shop_name }}.</p>
        </div>
        <form method="GET" action="{{ route('seller.reports.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm" style="width: auto;">
            <span class="text-muted small">to</span>
            <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm" style="width: auto;">
            <button type="submit" class="btn btn-sm btn-primary fw-semibold">Apply</button>
            <a href="{{ route('seller.reports.index') }}" class="btn btn-sm btn-outline-secondary">Last 30 Days</a>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold">Shipments</span>
                <h3 class="fw-bold text-dark my-1">{{ number_format($fulfillmentCount) }}</h3>
                <span class="text-muted" style="font-size: 0.72rem;">Active / Delivered</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold">Gross Sales</span>
                <h3 class="fw-bold text-primary my-1">&#8377;{{ number_format((float) $grossSales, 2) }}</h3>
                <span class="text-muted" style="font-size: 0.72rem;">Settled Order Value</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold">Commission</span>
                <h3 class="fw-bold text-secondary my-1">&#8377;{{ number_format((float) $totalCommission, 2) }}</h3>
                <span class="text-muted" style="font-size: 0.72rem;">Platform Fee</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100">
                <span class="text-muted small text-uppercase fw-semibold">Net Earnings</span>
                <h3 class="fw-bold text-success my-1">&#8377;{{ number_format((float) $netEarnings, 2) }}</h3>
                <span class="text-muted" style="font-size: 0.72rem;">Paid: &#8377;{{ number_format((float) $paidEarnings, 2) }}</span>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="card-header bg-white py-3">
            <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-bar-chart-line text-primary me-2"></i>Product-wise Sales Breakdown ({{ $from }} to {{ $to }})</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Product</th>
                        <th class="text-end">Units Sold</th>
                        <th class="text-end">Gross Sales</th>
                        <th class="text-end">Commission</th>
                        <th class="text-end pe-3">Net Earnings</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($productBreakdown as $row)
                        <tr>
                            <td class="ps-3 fw-semibold text-dark">{{ $row->product_name }}</td>
                            <td class="text-end">{{ number_format((int) $row->units_sold) }}</td>
                            <td class="text-end">&#8377;{{ number_format((float) $row->gross_total, 2) }}</td>
                            <td class="text-end text-muted">&#8377;{{ number_format((float) $row->commission_total, 2) }}</td>
                            <td class="text-end pe-3 fw-bold text-success">&#8377;{{ number_format((float) $row->net_total, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No settled sales recorded in this date range.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($productBreakdown->hasPages())
            <div class="card-footer bg-white d-flex justify-content-center">
                {{ $productBreakdown->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</div>
@endsection
