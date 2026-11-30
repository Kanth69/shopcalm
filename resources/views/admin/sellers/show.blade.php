@extends('admin.layouts.app')

@section('header', 'Seller Dossier: ' . $seller->shop_name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.sellers.index') }}">Sellers</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $seller->shop_name }}</li>
@endsection

@section('actions')
    <a href="{{ route('admin.sellers.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to Sellers
    </a>
@endsection

@section('content')
<div class="container-fluid px-0">
    <!-- Header Banner -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-dark text-white p-3 fs-3 fw-bold d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                        {{ substr($seller->shop_name, 0, 1) }}
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h3 class="h4 fw-bold text-dark mb-0">{{ $seller->shop_name }}</h3>
                            @if($seller->status === 'approved')
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                    <i class="bi bi-patch-check-fill me-1"></i> Verified Merchant
                                </span>
                            @elseif($seller->status === 'pending_approval')
                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1">
                                    <i class="bi bi-hourglass-split me-1"></i> Pending Verification
                                </span>
                            @elseif($seller->status === 'rejected')
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
                                    <i class="bi bi-x-circle me-1"></i> Action Needed / Rejected
                                </span>
                            @elseif($seller->status === 'suspended')
                                <span class="badge bg-secondary px-2 py-1">Suspended</span>
                            @endif
                        </div>
                        <p class="text-muted small mb-0 mt-1">
                            Legal Entity: <strong>{{ $seller->legal_business_name }}</strong> | 
                            Registered: {{ $seller->created_at->format('d M Y, h:i A') }}
                        </p>
                    </div>
                </div>

                <!-- Call / WhatsApp Contact Button -->
                <div class="d-flex gap-2">
                    @php
                        $phone = preg_replace('/[^0-9]/', '', $seller->pickup_mobile ?? $seller->user->mobile_number);
                    @endphp
                    <a href="tel:{{ $phone }}" class="btn btn-outline-dark btn-sm d-flex align-items-center gap-1">
                        <i class="bi bi-telephone-fill text-primary"></i> Call Merchant
                    </a>
                    <a href="https://wa.me/91{{ $phone }}?text=Hello%20{{ urlencode($seller->shop_name) }}%2C%20ShopCalm%20Merchant%20Team%20regarding%20your%20seller%20account." target="_blank" class="btn btn-success btn-sm d-flex align-items-center gap-1">
                        <i class="bi bi-whatsapp"></i> WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if($seller->status === 'rejected' && $seller->rejection_reason)
        <div class="alert alert-danger mb-4 d-flex gap-3 align-items-center">
            <i class="bi bi-exclamation-octagon fs-3"></i>
            <div>
                <strong class="d-block">Current Rejection Feedback:</strong>
                <span class="small">{{ $seller->rejection_reason }}</span>
            </div>
        </div>
    @endif

    <div class="row g-4">
        <!-- 1. Tax & Legal Identity -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-shield-check me-2 text-primary"></i> 1. Tax & Business Compliance</h5>
                </div>
                <div class="card-body p-3">
                    <ul class="list-group list-group-flush small">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">Business Constitution:</span>
                            <strong class="text-capitalize">{{ str_replace('_', ' ', $seller->business_type) }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">GSTIN:</span>
                            <strong>{{ $seller->gstin ?? 'Not Provided / Exempt' }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">PAN Number:</span>
                            <strong>{{ $seller->pan_number ?? 'N/A' }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">GST Certificate File:</span>
                            @if($seller->gst_certificate_file)
                                <a href="{{ asset('storage/' . $seller->gst_certificate_file) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">
                                    <i class="bi bi-file-earmark-pdf me-1"></i> View Document
                                </a>
                            @else
                                <span class="text-muted">Not Uploaded</span>
                            @endif
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">PAN Card Copy:</span>
                            @if($seller->pan_card_file)
                                <a href="{{ asset('storage/' . $seller->pan_card_file) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">
                                    <i class="bi bi-file-earmark-image me-1"></i> View Copy
                                </a>
                            @else
                                <span class="text-muted">Not Uploaded</span>
                            @endif
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 2. Bank & Settlement Information -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-bank me-2 text-primary"></i> 2. Bank & Payout Information</h5>
                </div>
                <div class="card-body p-3">
                    <ul class="list-group list-group-flush small">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">Account Holder:</span>
                            <strong>{{ $seller->bank_account_holder_name ?? 'N/A' }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">Bank Name:</span>
                            <strong>{{ $seller->bank_name ?? 'N/A' }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">Account Number:</span>
                            <strong>{{ $seller->bank_account_number ?? 'N/A' }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">IFSC Code:</span>
                            <strong class="text-uppercase">{{ $seller->bank_ifsc_code ?? 'N/A' }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">Passbook / Cheque Copy:</span>
                            @if($seller->bank_cheque_file)
                                <a href="{{ asset('storage/' . $seller->bank_cheque_file) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">
                                    <i class="bi bi-eye me-1"></i> Inspect Passbook
                                </a>
                            @else
                                <span class="text-muted">Not Uploaded</span>
                            @endif
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 3. Pickup Warehouse Address -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-geo-alt me-2 text-primary"></i> 3. Pickup Warehouse Address</h5>
                </div>
                <div class="card-body p-3 small">
                    <div class="mb-2">
                        <span class="text-muted d-block">Dispatch Contact Person:</span>
                        <strong>{{ $seller->pickup_contact_person }} ({{ $seller->pickup_mobile }})</strong>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted d-block">Physical Street Address:</span>
                        <span>{{ $seller->pickup_address_line1 }}</span>
                        @if($seller->pickup_address_line2)
                            <span class="d-block">{{ $seller->pickup_address_line2 }}</span>
                        @endif
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <span class="text-muted d-block">City & State:</span>
                            <strong>{{ $seller->pickup_city }}, {{ $seller->pickup_state }}</strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">Pincode:</span>
                            <span class="badge bg-light text-dark border fs-6">{{ $seller->pickup_pincode }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Commercials & Verification Action -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-gear me-2 text-primary"></i> 4. Commercials & Account Control</h5>
                </div>
                <div class="card-body p-3">
                    <div class="mb-3 small">
                        <span class="text-muted d-block">Platform Commission:</span>
                        <strong class="fs-5 text-dark">{{ $seller->getEffectiveCommissionPercentage() }}%</strong>
                    </div>

                    <hr class="my-3">

                    <!-- Actions Based on Current Status -->
                    @if($seller->status === 'pending_approval' || $seller->status === 'rejected')
                        <div class="d-flex flex-column gap-2">
                            <!-- Approve Form -->
                            <form action="{{ route('admin.sellers.approve', $seller) }}" method="POST">
                                @csrf
                                <div class="input-group mb-2">
                                    <span class="input-group-text small bg-light">Commission %</span>
                                    <input type="number" step="0.1" name="custom_commission_percentage" class="form-control" value="{{ $seller->custom_commission_percentage }}" placeholder="e.g. 10.0">
                                    <button type="submit" class="btn btn-success px-3">
                                        <i class="bi bi-check-lg me-1"></i> Approve Merchant
                                    </button>
                                </div>
                            </form>

                            <!-- Reject Button -->
                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectSellerModal">
                                <i class="bi bi-x-circle me-1"></i> Reject / Request Update
                            </button>
                        </div>
                    @elseif($seller->status === 'approved')
                        <button type="button" class="btn btn-outline-danger btn-sm w-100" data-bs-toggle="modal" data-bs-target="#suspendSellerModal">
                            <i class="bi bi-slash-circle me-1"></i> Suspend Seller Account
                        </button>
                    @elseif($seller->status === 'suspended')
                        <form action="{{ route('admin.sellers.reactivate', $seller) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm w-100">
                                <i class="bi bi-arrow-repeat me-1"></i> Re-Activate Seller Account
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reject Seller Modal -->
<div class="modal fade" id="rejectSellerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fs-6 fw-bold">Reject / Request Updates: {{ $seller->shop_name }}</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.sellers.reject', $seller) }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <label class="form-label small fw-semibold text-dark">Please specify the exact feedback / reason <span class="text-danger">*</span></label>
                    <textarea name="rejection_reason" rows="4" class="form-control" placeholder="e.g. Bank passbook photo is blurry. Please re-upload a clear image showing your IFSC code." required></textarea>
                    <div class="form-text small text-muted">The merchant will see this feedback in their portal and will be prompted to correct it.</div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm px-3">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Suspend Seller Modal -->
<div class="modal fade" id="suspendSellerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fs-6 fw-bold">Suspend Seller: {{ $seller->shop_name }}</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.sellers.suspend', $seller) }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <label class="form-label small fw-semibold text-dark">Suspension Reason <span class="text-danger">*</span></label>
                    <textarea name="suspended_reason" rows="3" class="form-control" placeholder="e.g. Policy violation: Selling duplicate or counterfeit merchandise." required></textarea>
                    <div class="form-text small text-muted">Suspending this seller will immediately delist all of their active products from the customer storefront.</div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm px-3">Suspend Merchant</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
