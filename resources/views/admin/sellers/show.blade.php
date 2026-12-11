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
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h3 class="h4 fw-bold text-dark mb-0">{{ $seller->shop_name }}</h3>
                            @if($seller->status === 'approved')
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                    <i class="bi bi-patch-check-fill me-1"></i> Stage 1 Approved
                                </span>
                                @if($seller->is_bank_verified)
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1">
                                        <i class="bi bi-shield-fill-check me-1"></i> KYC & Bank Verified
                                    </span>
                                @elseif($seller->hasCompletedKyc())
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2 py-1">
                                        Stage 2 KYC Submitted
                                    </span>
                                @else
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1 text-dark">
                                        Stage 2 KYC Pending ({{ $seller->kycCompletionPercentage() }}%)
                                    </span>
                                @endif
                            @elseif($seller->status === 'pending_approval')
                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1 text-dark">
                                    <i class="bi bi-hourglass-split me-1"></i> Pending Verification Call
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
                            Applied: {{ $seller->created_at->format('d M Y, h:i A') }} |
                            Account Manager: <strong>{{ $seller->assignedAdmin?->name ?? 'Unassigned (Super Admin Direct)' }}</strong>
                        </p>
                    </div>
                </div>

                @php
                    $phone = preg_replace('/[^0-9]/', '', $seller->pickup_mobile ?? $seller->user->mobile_number);
                    $setupUrl = $seller->setup_token ? route('seller.setup', $seller->setup_token) : null;
                    $waText = $setupUrl
                        ? "Hello {$seller->shop_name}, welcome to ShopCalm! Your seller account is approved. Click this 1-click link to set your password and complete Pickup Address & Bank setup: {$setupUrl}"
                        : "Hello {$seller->shop_name}, ShopCalm Merchant Team regarding your seller account.";
                @endphp
                <div class="d-flex flex-wrap gap-2">
                    <a href="tel:{{ $phone }}" class="btn btn-outline-dark btn-sm d-flex align-items-center gap-1">
                        <i class="bi bi-telephone-fill text-primary"></i> Call Merchant
                    </a>
                    <a href="https://wa.me/91{{ $phone }}?text={{ urlencode($waText) }}" target="_blank" class="btn btn-success btn-sm d-flex align-items-center gap-1">
                        <i class="bi bi-whatsapp"></i> {{ $setupUrl ? 'Share Setup Link' : 'WhatsApp' }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- One-Click Setup Link Box -->
    @if($seller->status === 'approved')
        <div class="card border-0 shadow-sm mb-4" style="background: #f0fdfa; border-left: 4px solid #0d9488 !important;">
            <div class="card-body p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="min-w-0 flex-grow-1">
                    <strong class="d-block text-dark small mb-1"><i class="bi bi-link-45deg text-success me-1"></i> One-Click Merchant Setup Link (Stage 2 KYC & Password)</strong>
                    @if($setupUrl)
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control bg-white font-monospace" id="setupLinkInput" value="{{ $setupUrl }}" readonly>
                            <button type="button" class="btn btn-dark" onclick="copySetupLink()">
                                <i class="bi bi-clipboard me-1"></i> Copy Link
                            </button>
                        </div>
                        <div class="text-muted mt-1" style="font-size: 0.72rem;">Share via WhatsApp or Email. Link allows the seller to enter their exact Pickup Address, Bank Account, PAN, and optional GST in 2 minutes.</div>
                    @else
                        <span class="text-muted small">{{ $seller->hasCompletedKyc() ? 'Setup already completed by merchant.' : 'No active setup link. Generate one below to share with the seller.' }}</span>
                    @endif
                </div>
                @if($isSuperAdmin)
                    <form action="{{ route('admin.sellers.generate-link', $seller) }}" method="POST" class="flex-shrink-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-dark">
                            <i class="bi bi-arrow-repeat me-1"></i> {{ $setupUrl ? 'Regenerate Link' : 'Generate 1-Click Link' }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @endif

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
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-shield-check me-2 text-primary"></i> 1. Tax & PAN Compliance</h5>
                    @if(!$seller->has_gst && empty($seller->gstin))
                        <span class="badge bg-light text-secondary border small">Small Seller (No GST)</span>
                    @else
                        <span class="badge bg-info bg-opacity-10 text-info small">GST Registered</span>
                    @endif
                </div>
                <div class="card-body p-3">
                    <ul class="list-group list-group-flush small">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">PAN Number:</span>
                            <strong class="text-uppercase">{{ $seller->pan_number ?? 'Pending (Stage 2)' }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">GSTIN (Optional):</span>
                            <strong>{{ $seller->gstin ?: 'Unregistered / Small Seller' }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">GST Certificate File:</span>
                            @if($seller->gst_certificate_file)
                                <a href="{{ \App\Support\Media::url($seller->gst_certificate_file) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">
                                    <i class="bi bi-file-earmark-pdf me-1"></i> View Document
                                </a>
                            @else
                                <span class="text-muted">Optional / Not Uploaded</span>
                            @endif
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">PAN Card Copy:</span>
                            @if($seller->pan_card_file)
                                <a href="{{ \App\Support\Media::url($seller->pan_card_file) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">
                                    <i class="bi bi-file-earmark-image me-1"></i> View Copy
                                </a>
                            @else
                                <span class="text-muted">Optional / Not Uploaded</span>
                            @endif
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 2. Bank & Settlement Information -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-bank me-2 text-primary"></i> 2. Bank & Payout Information</h5>
                    @if($seller->is_bank_verified)
                        <span class="badge bg-success bg-opacity-10 text-success small">Verified</span>
                    @elseif($seller->hasBankDetails())
                        <span class="badge bg-warning bg-opacity-10 text-dark small">Awaiting Verify Click</span>
                    @else
                        <span class="badge bg-secondary bg-opacity-10 text-secondary small">Stage 2 Pending</span>
                    @endif
                </div>
                <div class="card-body p-3">
                    <ul class="list-group list-group-flush small">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">Account Holder:</span>
                            <strong>{{ $seller->bank_account_holder_name ?? 'Pending (Stage 2)' }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">Bank Name:</span>
                            <strong>{{ $seller->bank_name ?? 'Pending (Stage 2)' }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">Account Number:</span>
                            <strong>{{ $seller->bank_account_number ?? 'Pending (Stage 2)' }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">IFSC Code:</span>
                            <strong class="text-uppercase">{{ $seller->bank_ifsc_code ?? 'Pending (Stage 2)' }}</strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted">Passbook / Cheque Copy:</span>
                            @if($seller->bank_cheque_file)
                                <a href="{{ \App\Support\Media::url($seller->bank_cheque_file) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">
                                    <i class="bi bi-eye me-1"></i> Inspect Copy
                                </a>
                            @else
                                <span class="text-muted">Optional / Not Uploaded</span>
                            @endif
                        </li>
                    </ul>
                    @if($isSuperAdmin && $seller->hasCompletedKyc() && !$seller->is_bank_verified)
                        <form action="{{ route('admin.sellers.verify-kyc', $seller) }}" method="POST" class="mt-3">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-success w-100 fw-semibold">
                                <i class="bi bi-patch-check me-1"></i> 1-Click Verify Bank & PAN KYC
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- 3. Pickup Warehouse Address -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-geo-alt me-2 text-primary"></i> 3. Pickup Warehouse Address</h5>
                    @if($seller->hasPickupAddress())
                        <span class="badge bg-success bg-opacity-10 text-success small">Ready for Pickup</span>
                    @else
                        <span class="badge bg-warning bg-opacity-10 text-dark small">Exact Door No. Pending</span>
                    @endif
                </div>
                <div class="card-body p-3 small">
                    <div class="mb-2">
                        <span class="text-muted d-block">Dispatch Contact Person:</span>
                        <strong>{{ $seller->pickup_contact_person ?? $seller->user->name }} ({{ $seller->pickup_mobile ?? $seller->user->mobile_number }})</strong>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted d-block">Exact Shop / Door Address:</span>
                        <span>{{ $seller->pickup_address_line1 ?: 'Pending Stage 2 submission by seller' }}</span>
                        @if($seller->pickup_address_line2)
                            <span class="d-block">{{ $seller->pickup_address_line2 }}</span>
                        @endif
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <span class="text-muted d-block">City & State:</span>
                            <strong>{{ $seller->pickup_city }}, {{ $seller->pickup_state ?? 'Karnataka' }}</strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">Pincode:</span>
                            <span class="badge bg-light text-dark border fs-6">{{ $seller->pickup_pincode }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Commercials & Account Control -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-gear me-2 text-primary"></i> 4. Commercials & Account Control</h5>
                </div>
                <div class="card-body p-3">
                    <div class="mb-3 small">
                        <span class="text-muted d-block">Platform Commission:</span>
                        <strong class="fs-5 text-dark">{{ $seller->getEffectiveCommissionPercentage() }}%</strong>
                        @if(is_null($seller->custom_commission_percentage))
                            <span class="badge bg-light text-muted border ms-1">Default</span>
                        @else
                            <span class="badge bg-info-subtle text-info border border-info-subtle ms-1">Custom</span>
                        @endif
                    </div>

                    @if($isSuperAdmin)
                        <form action="{{ route('admin.sellers.update-commission', $seller) }}" method="POST" class="mb-3">
                            @csrf
                            <label class="form-label small fw-semibold text-dark mb-1">Edit Custom Commission (%)</label>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.01" min="0" max="50" name="custom_commission_percentage" class="form-control @error('custom_commission_percentage') is-invalid @enderror" value="{{ old('custom_commission_percentage', $seller->custom_commission_percentage) }}" placeholder="Default (10.00%)">
                                <span class="input-group-text">%</span>
                                <button type="submit" class="btn btn-primary fw-semibold">Save</button>
                            </div>
                            <div class="form-text small">Leave blank to use default 10% platform commission.</div>
                            @error('custom_commission_percentage') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </form>

                        <form action="{{ route('admin.sellers.assign-admin', $seller) }}" method="POST" class="mb-3">
                            @csrf
                            <label class="form-label small fw-semibold text-dark mb-1">Assigned Account Manager (Admin)</label>
                            <div class="input-group input-group-sm">
                                <select name="assigned_admin_id" class="form-select">
                                    <option value="">-- Unassigned (Super Admin Direct) --</option>
                                    @foreach($adminManagers as $mgr)
                                        <option value="{{ $mgr->id }}" {{ (int)$seller->assigned_admin_id === (int)$mgr->id ? 'selected' : '' }}>
                                            {{ $mgr->name }} ({{ $mgr->role_name }})
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-primary fw-semibold">Assign</button>
                            </div>
                        </form>

                        @php
                            $authorizedBrandIds = $seller->authorizedBrands->pluck('id')->all();
                        @endphp
                        <form action="{{ route('admin.sellers.update-authorized-brands', $seller) }}" method="POST" class="mb-3">
                            @csrf
                            <label class="form-label small fw-semibold text-dark mb-1">Authorized Global Brands (Brand Gating)</label>
                            <div class="border rounded p-2 bg-light" style="max-height: 150px; overflow-y: auto;">
                                @forelse(($allBrands ?? []) as $brand)
                                    <div class="form-check small mb-1">
                                        <input class="form-check-input" type="checkbox" name="brand_ids[]" value="{{ $brand->id }}" id="auth_brand_{{ $brand->id }}" {{ in_array($brand->id, $authorizedBrandIds) ? 'checked' : '' }}>
                                        <label class="form-check-label text-dark" for="auth_brand_{{ $brand->id }}">
                                            {{ $brand->name }}
                                        </label>
                                    </div>
                                @empty
                                    <span class="text-muted small">No active global brands available.</span>
                                @endforelse
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="form-text small m-0">Unchecked = Own Shop / Generic only.</span>
                                <button type="submit" class="btn btn-sm btn-outline-primary fw-semibold">Save Brands</button>
                            </div>
                        </form>
                    @else
                        <div class="mb-3 small">
                            <span class="text-muted d-block">Assigned Account Manager:</span>
                            <strong class="text-primary">{{ $seller->assignedAdmin?->name ?? 'Assigned to You' }}</strong>
                        </div>
                        <div class="mb-3 small">
                            <span class="text-muted d-block mb-1">Authorized Global Brands:</span>
                            @forelse($seller->authorizedBrands as $authBrand)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle me-1 mb-1">{{ $authBrand->name }}</span>
                            @empty
                                <span class="badge bg-light text-muted border">Own Shop / Generic Only</span>
                            @endforelse
                        </div>
                    @endif

                    <hr class="my-3">

                    @if($isSuperAdmin)
                        @if($seller->status === 'pending_approval' || $seller->status === 'rejected')
                            <div class="d-flex flex-column gap-2">
                                <form action="{{ route('admin.sellers.approve', $seller) }}" method="POST">
                                    @csrf
                                    <div class="input-group mb-2">
                                        <span class="input-group-text small bg-light">Commission %</span>
                                        <input type="number" step="0.1" name="custom_commission_percentage" class="form-control" value="{{ $seller->custom_commission_percentage }}" placeholder="e.g. 10.0">
                                        <button type="submit" class="btn btn-success px-3">
                                            <i class="bi bi-check-lg me-1"></i> Approve Stage 1
                                        </button>
                                    </div>
                                </form>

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
                    @else
                        <div class="alert alert-light border small text-muted mb-0">
                            Account onboarding, commission rates, KYC verification &amp; suspension are managed exclusively by Super Admin. You manage this seller's catalog &amp; support.
                        </div>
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
                    <textarea name="rejection_reason" rows="4" class="form-control" placeholder="e.g. Unable to reach phone number or shop category not serviceable yet." required></textarea>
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

@push('scripts')
<script>
    function copySetupLink() {
        const input = document.getElementById('setupLinkInput');
        if (input) {
            input.select();
            input.setSelectionRange(0, 99999);
            navigator.clipboard.writeText(input.value);
            alert('One-Click Setup Link copied to clipboard!');
        }
    }
</script>
@endpush
