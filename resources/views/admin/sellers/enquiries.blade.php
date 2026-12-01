@extends('admin.layouts.app')

@section('header', 'Partner Onboarding Enquiries')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.sellers.index') }}">Merchant Sellers</a></li>
    <li class="breadcrumb-item active" aria-current="page">Partner Enquiries</li>
@endsection

@section('actions')
    <a href="{{ route('admin.sellers.index') }}" class="btn btn-outline-secondary btn-sm fw-semibold">
        <i class="bi bi-arrow-left me-1"></i> Back to Sellers
    </a>
@endsection

@section('content')
<div class="container-fluid px-0">
    <!-- Filter Tabs -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.sellers.enquiries') }}" class="btn btn-sm {{ !request('status') ? 'btn-dark text-white' : 'btn-light border text-muted' }}">
                    All ({{ $newCount + $convertedCount + $closedCount }})
                </a>
                <a href="{{ route('admin.sellers.enquiries', ['status' => 'new']) }}" class="btn btn-sm {{ request('status') === 'new' ? 'btn-warning text-dark fw-semibold' : 'btn-light border text-dark' }}">
                    New Leads ({{ $newCount }})
                </a>
                <a href="{{ route('admin.sellers.enquiries', ['status' => 'converted']) }}" class="btn btn-sm {{ request('status') === 'converted' ? 'btn-success text-white' : 'btn-light border text-success' }}">
                    Onboarded ({{ $convertedCount }})
                </a>
                <a href="{{ route('admin.sellers.enquiries', ['status' => 'closed']) }}" class="btn btn-sm {{ request('status') === 'closed' ? 'btn-secondary text-white' : 'btn-light border text-secondary' }}">
                    Closed ({{ $closedCount }})
                </a>
            </div>
            <span class="badge bg-light text-secondary border px-3 py-2 small">
                Super Admin Governance: Only Super Admin can convert enquiries into Seller accounts.
            </span>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            @if($enquiries->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-inbox text-muted fs-1 mb-2 d-block"></i>
                    <h6 class="text-muted fw-bold mb-1">No partner enquiries yet</h6>
                    <p class="text-muted small mb-0">Leads submitted from the public Become a Seller page appear here for Super Admin review.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Shop &amp; Category</th>
                                <th>Owner &amp; Contact</th>
                                <th>Area / Pincode</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th class="text-end">Super Admin Action</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach($enquiries as $enq)
                                <tr>
                                    <td>
                                        <strong class="text-dark d-block">{{ $enq->shop_name }}</strong>
                                        <span class="badge bg-light text-secondary border mt-1" style="font-size: 0.7rem;">{{ $enq->category->name ?? 'General' }}</span>
                                    </td>
                                    <td>
                                        <strong class="text-dark d-block">{{ $enq->name }}</strong>
                                        <span class="text-muted d-block" style="font-size: 0.75rem;">{{ $enq->mobile_number }} | {{ $enq->email }}</span>
                                    </td>
                                    <td>
                                        <strong class="text-dark d-block">{{ $enq->city }}</strong>
                                        <span class="text-muted" style="font-size: 0.75rem;">PIN: {{ $enq->pincode }}</span>
                                    </td>
                                    <td style="max-width: 240px;">
                                        <span class="text-muted">{{ $enq->notes ?: '-' }}</span>
                                    </td>
                                    <td>
                                        @if($enq->status === 'converted')
                                            <span class="badge bg-success bg-opacity-10 text-success px-2 py-1">Onboarded</span>
                                            @if($enq->convertedSeller)
                                                <a href="{{ route('admin.sellers.show', $enq->convertedSeller) }}" class="d-block small text-primary text-decoration-none mt-1">
                                                    View Seller
                                                </a>
                                            @endif
                                        @elseif($enq->status === 'closed')
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary px-2 py-1">Closed</span>
                                        @else
                                            <span class="badge bg-warning bg-opacity-15 text-dark px-2 py-1">New Enquiry</span>
                                            <span class="d-block text-muted mt-1" style="font-size: 0.7rem;">{{ $enq->created_at->diffForHumans() }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if($enq->status === 'new')
                                            <div class="d-inline-flex gap-1">
                                                <button type="button" class="btn btn-sm btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#convertEnqModal-{{ $enq->id }}">
                                                    Onboard &amp; Assign Admin
                                                </button>
                                                <form action="{{ route('admin.sellers.enquiries.close', $enq) }}" method="POST" class="d-inline" onsubmit="return confirm('Close this enquiry without onboarding?');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary">Close</button>
                                                </form>
                                            </div>

                                            <!-- Convert Modal -->
                                            <div class="modal fade text-start" id="convertEnqModal-{{ $enq->id }}" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content border-0 shadow">
                                                        <div class="modal-header bg-dark text-white">
                                                            <h6 class="modal-title fw-bold">Onboard Seller: {{ $enq->shop_name }}</h6>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <form action="{{ route('admin.sellers.enquiries.convert', $enq) }}" method="POST">
                                                            @csrf
                                                            <div class="modal-body p-3">
                                                                <p class="small text-muted mb-3">
                                                                    This will create the Seller Partner account, pre-approve Stage 1, and generate a 7-day One-Click Setup Link to share with <strong>{{ $enq->name }}</strong>.
                                                                </p>
                                                                <div class="mb-3">
                                                                    <label class="form-label small fw-semibold">Assign Account Manager (Admin)</label>
                                                                    <select name="assigned_admin_id" class="form-select form-select-sm">
                                                                        <option value="">-- Unassigned (Super Admin Direct) --</option>
                                                                        @foreach($adminManagers as $mgr)
                                                                            <option value="{{ $mgr->id }}">{{ $mgr->name }} ({{ $mgr->role_name }})</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                                <div>
                                                                    <label class="form-label small fw-semibold">Custom Commission % (Optional)</label>
                                                                    <input type="number" step="0.1" name="custom_commission_percentage" class="form-control form-control-sm" placeholder="Leave blank for platform default">
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer bg-light py-2">
                                                                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3">Create Seller &amp; Setup Link</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        @elseif($enq->convertedSeller)
                                            <a href="{{ route('admin.sellers.show', $enq->convertedSeller) }}" class="btn btn-sm btn-outline-primary">Open Dossier</a>
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($enquiries->hasPages())
                    <div class="p-3 border-top d-flex justify-content-center">{{ $enquiries->links() }}</div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
