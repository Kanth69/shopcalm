@extends('admin.layouts.app')

@section('header', $isSuperAdmin ? 'Merchant Partners' : 'My Assigned Sellers')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $isSuperAdmin ? 'Sellers' : 'My Assigned Sellers' }}</li>
@endsection

@section('actions')
    @if($isSuperAdmin)
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.sellers.enquiries') }}" class="btn btn-outline-dark fw-semibold px-3 position-relative" style="border-radius: 10px; font-size: 0.875rem;">
                <i class="bi bi-inbox me-1"></i> Partner Enquiries
                @if(($newEnquiriesCount ?? 0) > 0)
                    <span class="badge bg-warning text-dark rounded-pill ms-1">{{ $newEnquiriesCount }}</span>
                @endif
            </a>
            <button type="button" class="btn btn-outline-primary fw-semibold px-3" data-bs-toggle="modal" data-bs-target="#bulkReassignModal" style="border-radius: 10px; font-size: 0.875rem;">
                <i class="bi bi-arrow-left-right me-1"></i> Reassign Admin
            </button>
            <button type="button" class="btn btn-primary fw-semibold px-3" data-bs-toggle="modal" data-bs-target="#inviteSellerModal" style="border-radius: 10px; font-size: 0.875rem;">
                <i class="bi bi-person-plus-fill me-1"></i> Direct Onboard Seller
            </button>
        </div>
    @else
        <span class="badge bg-light text-dark border px-3 py-2 small">
            Scoped View: Showing only sellers assigned to you by Super Admin
        </span>
    @endif
@endsection

@section('content')
<div class="container-fluid px-0">
    <!-- Filter Tabs & Stats -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.sellers.index') }}" class="btn btn-sm {{ !request('status') ? 'btn-dark text-white' : 'btn-light border text-muted' }}">
                        All ({{ $totalCount }})
                    </a>
                    <a href="{{ route('admin.sellers.index', ['status' => 'pending_approval']) }}" class="btn btn-sm {{ request('status') === 'pending_approval' ? 'btn-warning text-dark' : 'btn-light border text-warning' }}">
                        <i class="bi bi-hourglass-split me-1"></i> Pending Verification ({{ $pendingCount }})
                    </a>
                    <a href="{{ route('admin.sellers.index', ['status' => 'approved']) }}" class="btn btn-sm {{ request('status') === 'approved' ? 'btn-success text-white' : 'btn-light border text-success' }}">
                        <i class="bi bi-patch-check me-1"></i> Approved ({{ $approvedCount }})
                    </a>
                    <a href="{{ route('admin.sellers.index', ['status' => 'rejected']) }}" class="btn btn-sm {{ request('status') === 'rejected' ? 'btn-danger text-white' : 'btn-light border text-danger' }}">
                        <i class="bi bi-x-circle me-1"></i> Action Needed ({{ $rejectedCount }})
                    </a>
                    <a href="{{ route('admin.sellers.index', ['status' => 'suspended']) }}" class="btn btn-sm {{ request('status') === 'suspended' ? 'btn-secondary text-white' : 'btn-light border text-secondary' }}">
                        Suspended ({{ $suspendedCount }})
                    </a>
                </div>

                <form action="{{ route('admin.sellers.index') }}" method="GET" class="d-flex flex-wrap gap-2" style="min-width: 320px;">
                    @if(request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    @if($isSuperAdmin)
                        <select name="assigned_admin_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                            <option value="">All Managers</option>
                            <option value="unassigned" {{ request('assigned_admin_id') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                            @foreach($adminManagers as $mgr)
                                <option value="{{ $mgr->id }}" {{ (string) request('assigned_admin_id') === (string) $mgr->id ? 'selected' : '' }}>
                                    {{ $mgr->name }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                    <div class="input-group input-group-sm flex-grow-1" style="min-width: 210px;">
                        <input type="text" name="search" class="form-control" placeholder="Search shop, phone, city..." value="{{ request('search') }}">
                        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Sellers Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            @if($sellers->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-shop text-muted fs-1 mb-2 d-block"></i>
                    <h5 class="text-muted fw-bold mb-1">No merchant partners found</h5>
                    <p class="text-muted small">No sellers match the current filter criteria.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Shop & Business</th>
                                <th>Contact Person</th>
                                <th>Pickup Hub</th>
                                <th>Account Manager</th>
                                <th>Category</th>
                                <th>Commission</th>
                                <th>Applied Date</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach($sellers as $seller)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.sellers.show', $seller) }}" class="fw-bold text-dark text-decoration-none d-block">
                                            {{ $seller->shop_name }}
                                        </a>
                                        <span class="text-muted" style="font-size: 0.75rem;">{{ $seller->legal_business_name }}</span>
                                        @if($seller->gstin)
                                            <span class="badge bg-light text-secondary border d-inline-block mt-1" style="font-size: 0.7rem;">GST: {{ $seller->gstin }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <strong class="text-dark d-block">{{ $seller->pickup_contact_person ?? $seller->user->name }}</strong>
                                        <a href="tel:{{ $seller->pickup_mobile ?? $seller->user->mobile_number }}" class="text-decoration-none text-muted" style="font-size: 0.78rem;">
                                            <i class="bi bi-telephone me-1"></i> {{ $seller->pickup_mobile ?? $seller->user->mobile_number }}
                                        </a>
                                    </td>
                                    <td>
                                        <strong class="text-dark d-block">{{ $seller->pickup_city ?? 'N/A' }}</strong>
                                        <span class="text-muted" style="font-size: 0.75rem;">PIN: {{ $seller->pickup_pincode ?? 'N/A' }}</span>
                                    </td>
                                    <td>
                                        @if($seller->assignedAdmin)
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
                                                {{ $seller->assignedAdmin->name }}
                                            </span>
                                        @else
                                            <span class="badge bg-light text-muted border">Unassigned</span>
                                        @endif
                                    </td>
                                    <td>{{ $seller->category->name ?? 'General' }}</td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            {{ $seller->getEffectiveCommissionPercentage() }}%
                                        </span>
                                    </td>
                                    <td>
                                        <span class="text-dark d-block">{{ $seller->created_at->format('d M Y') }}</span>
                                        <span class="text-muted" style="font-size: 0.72rem;">{{ $seller->created_at->diffForHumans() }}</span>
                                    </td>
                                    <td>
                                        @if($seller->status === 'approved')
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 d-inline-block mb-1">
                                                <i class="bi bi-check-circle me-1"></i> Approved
                                            </span>
                                            @if($seller->is_bank_verified)
                                                <span class="d-block text-success" style="font-size: 0.7rem;"><i class="bi bi-shield-check me-1"></i>KYC Verified</span>
                                            @elseif($seller->hasCompletedKyc())
                                                <span class="d-block text-info" style="font-size: 0.7rem;"><i class="bi bi-clock-history me-1"></i>Verify Bank/PAN</span>
                                            @else
                                                <span class="d-block text-warning" style="font-size: 0.7rem;"><i class="bi bi-exclamation-circle me-1"></i>Stage 2 KYC Pending</span>
                                            @endif
                                        @elseif($seller->status === 'pending_approval')
                                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1">
                                                <i class="bi bi-hourglass-split me-1"></i> Pending
                                            </span>
                                        @elseif($seller->status === 'rejected')
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
                                                <i class="bi bi-x-circle me-1"></i> Rejected
                                            </span>
                                        @elseif($seller->status === 'suspended')
                                            <span class="badge bg-secondary px-2 py-1">
                                                Suspended
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <a href="{{ route('admin.sellers.show', $seller) }}" class="btn btn-sm btn-outline-primary py-1 px-2" title="View Full Dossier">
                                                <i class="bi bi-eye"></i> View
                                            </a>

                                            @if($isSuperAdmin && $seller->status === 'pending_approval')
                                                <!-- Quick Approve Form -->
                                                <form action="{{ route('admin.sellers.approve', $seller) }}" method="POST" class="d-inline" onsubmit="return confirm('Approve this seller account?');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success py-1 px-2" title="Approve Seller">
                                                        <i class="bi bi-check-lg"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($sellers->hasPages())
                    <div class="p-3 border-top d-flex justify-content-center">
                        {{ $sellers->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>

@if($isSuperAdmin)
<!-- Bulk Reassign Admin Modal -->
<div class="modal fade" id="bulkReassignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fs-6 fw-bold">Bulk Reassign Sellers Between Admins</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.sellers.bulk-reassign') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Transfer All Sellers From <span class="text-danger">*</span></label>
                        <select name="from_admin_id" class="form-select" required>
                            <option value="unassigned">Unassigned Sellers</option>
                            @foreach($adminManagers as $mgr)
                                <option value="{{ $mgr->id }}">{{ $mgr->name }} ({{ $mgr->role_name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Assign To New Admin Manager</label>
                        <select name="to_admin_id" class="form-select">
                            <option value="">-- Leave Unassigned (Super Admin Direct) --</option>
                            @foreach($adminManagers as $mgr)
                                <option value="{{ $mgr->id }}">{{ $mgr->name }} ({{ $mgr->role_name }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">Transfer Sellers</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Direct Onboard / Invite Seller Modal -->
<div class="modal fade" id="inviteSellerModal" tabindex="-1" aria-labelledby="inviteSellerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fs-6 fw-bold" id="inviteSellerModalLabel">
                    <i class="bi bi-person-plus-fill me-2 text-primary"></i> Direct Onboard Outbound Seller
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.sellers.invite') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <p class="text-muted small mb-3">Provision credentials directly for Bengaluru merchants and assign an Account Manager Admin. Account is pre-approved immediately.</p>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Shop / Brand Name <span class="text-danger">*</span></label>
                            <input type="text" name="shop_name" class="form-control" placeholder="e.g. Surat Sarees Hub" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Legal Business Name <span class="text-muted fw-normal">(Optional)</span></label>
                            <input type="text" name="legal_business_name" class="form-control" placeholder="Defaults to Shop Name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Contact Person Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Ramesh Sharma" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Mobile Number <span class="text-danger">*</span></label>
                            <input type="text" name="mobile_number" class="form-control" placeholder="e.g. 9876543210" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Business Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="e.g. ramesh@suratsarees.com" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Primary Category</label>
                            <select name="category_id" class="form-select">
                                <option value="">Select Category</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Assign Account Manager (Admin)</label>
                            <select name="assigned_admin_id" class="form-select">
                                <option value="">-- Super Admin Direct / Unassigned --</option>
                                @foreach($adminManagers as $mgr)
                                    <option value="{{ $mgr->id }}">{{ $mgr->name }} ({{ $mgr->role_name }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Custom Commission %</label>
                            <input type="number" step="0.1" name="custom_commission_percentage" class="form-control" placeholder="e.g. 8.0 (Optional)">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Pickup City <span class="text-danger">*</span></label>
                            <input type="text" name="pickup_city" class="form-control" value="Bengaluru" placeholder="e.g. Bengaluru" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Pickup Pincode <span class="text-danger">*</span></label>
                            <input type="text" name="pickup_pincode" class="form-control" placeholder="e.g. 560053" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Temporary Password (Leave blank to auto-generate)</label>
                            <input type="text" name="temp_password" class="form-control" placeholder="e.g. ShopCalm@2026">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        Onboard & Activate Account <i class="bi bi-check-lg ms-1"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
