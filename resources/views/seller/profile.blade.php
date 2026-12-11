@extends('seller.layouts.app')

@section('content')
<div class="container-fluid px-0" style="max-width: 920px;">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
        <div>
            <h2 class="h4 fw-bold text-dark mb-1">Shop Profile, Pickup Address & Bank KYC</h2>
            <p class="text-muted small mb-0">Complete your pickup address, bank account, and PAN so riders can pick up orders and payouts can be transferred.</p>
        </div>
        <div>
            @if($profile->hasCompletedKyc())
                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2">
                    <i class="bi bi-check-circle-fill me-1"></i> KYC Details Submitted (100%)
                </span>
            @else
                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-3 py-2 text-dark">
                    <i class="bi bi-exclamation-circle-fill me-1"></i> Setup {{ $profile->kycCompletionPercentage() }}% Complete
                </span>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger py-2 px-3 mb-4">
            <strong class="d-block mb-1 small">Please fix the following errors:</strong>
            <ul class="mb-0 ps-3 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('seller.profile.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <!-- 1. Pickup Warehouse Address (Mandatory) -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-geo-alt me-2 text-primary"></i> 1. Shop Pickup Address (For Rider Pickup)</h5>
                @if($profile->hasPickupAddress())
                    <span class="badge bg-success bg-opacity-10 text-success small">Complete</span>
                @else
                    <span class="badge bg-danger bg-opacity-10 text-danger small">Required for Go-Live</span>
                @endif
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Pickup Contact Person <span class="text-danger">*</span></label>
                        <input type="text" name="pickup_contact_person" class="form-control" value="{{ old('pickup_contact_person', $profile->pickup_contact_person) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Pickup Mobile Number <span class="text-danger">*</span></label>
                        <input type="text" name="pickup_mobile" class="form-control" value="{{ old('pickup_mobile', $profile->pickup_mobile) }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-secondary">Exact Shop / Building / Street Address <span class="text-danger">*</span></label>
                        <input type="text" name="pickup_address_line1" class="form-control" value="{{ old('pickup_address_line1', $profile->pickup_address_line1) }}" placeholder="e.g. Shop No 14, Ground Floor, Chickpet Main Road" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-secondary">Landmark / Area (Optional)</label>
                        <input type="text" name="pickup_address_line2" class="form-control" value="{{ old('pickup_address_line2', $profile->pickup_address_line2) }}" placeholder="Near Metro Station / Market">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">City <span class="text-danger">*</span></label>
                        <input type="text" name="pickup_city" class="form-control" value="{{ old('pickup_city', $profile->pickup_city ?? 'Bengaluru') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">State <span class="text-danger">*</span></label>
                        <input type="text" name="pickup_state" class="form-control" value="{{ old('pickup_state', $profile->pickup_state ?? 'Karnataka') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Pincode <span class="text-danger">*</span></label>
                        <input type="text" name="pickup_pincode" class="form-control" value="{{ old('pickup_pincode', $profile->pickup_pincode) }}" required>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Bank Payout Details -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-bank me-2 text-primary"></i> 2. Bank Account & PAN (For Sales Payouts)</h5>
                @if($profile->is_bank_verified)
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 small">
                        <i class="bi bi-patch-check-fill me-1"></i> Bank Verified
                    </span>
                @elseif($profile->hasBankDetails() && $profile->hasPanDetails())
                    <span class="badge bg-info bg-opacity-10 text-info small">Verification Pending</span>
                @else
                    <span class="badge bg-danger bg-opacity-10 text-danger small">Required for Payouts</span>
                @endif
            </div>
            <div class="card-body p-4 {{ $profile->is_bank_verified ? 'bg-light' : '' }}">
                @if($profile->is_bank_verified)
                    <div class="row g-3 small mb-3">
                        <div class="col-md-6">
                            <span class="text-muted d-block">Account Holder:</span>
                            <strong>{{ $profile->bank_account_holder_name }}</strong>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted d-block">Bank Name:</span>
                            <strong>{{ $profile->bank_name }}</strong>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted d-block">Account Number:</span>
                            <strong>{{ substr($profile->bank_account_number, 0, 4) . '******' . substr($profile->bank_account_number, -4) }}</strong>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted d-block">IFSC Code:</span>
                            <strong>{{ $profile->bank_ifsc_code }}</strong>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted d-block">PAN Number:</span>
                            <strong>{{ $profile->pan_number }}</strong>
                        </div>
                    </div>
                    <div class="form-text small text-muted">Your bank details are locked after verification for payout security. Contact merchant-support@shopcalm.in to change bank accounts.</div>
                @else
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Account Holder Name <span class="text-danger">*</span></label>
                            <input type="text" name="bank_account_holder_name" class="form-control" value="{{ old('bank_account_holder_name', $profile->bank_account_holder_name) }}" placeholder="Matches bank passbook" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Bank Name <span class="text-danger">*</span></label>
                            <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $profile->bank_name) }}" placeholder="e.g. SBI, HDFC, ICICI" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Bank Account Number <span class="text-danger">*</span></label>
                            <input type="text" name="bank_account_number" class="form-control" value="{{ old('bank_account_number', $profile->bank_account_number) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">IFSC Code <span class="text-danger">*</span></label>
                            <input type="text" name="bank_ifsc_code" class="form-control text-uppercase" value="{{ old('bank_ifsc_code', $profile->bank_ifsc_code) }}" placeholder="e.g. SBIN0001234" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">PAN Number <span class="text-danger">*</span></label>
                            <input type="text" name="pan_number" class="form-control text-uppercase" value="{{ old('pan_number', $profile->pan_number) }}" placeholder="e.g. ABCDE1234F" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Cancelled Cheque / Passbook Photo <span class="text-muted fw-normal">(Optional)</span></label>
                            <input type="file" name="bank_cheque_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">PAN Card Photo <span class="text-muted fw-normal">(Optional)</span></label>
                            <input type="file" name="pan_card_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- 3. Optional GST Compliance -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-receipt me-2 text-primary"></i> 3. GST Tax Registration (Optional for Small Sellers)</h5>
                <span class="badge bg-light text-muted border small">Optional</span>
            </div>
            <div class="card-body p-4">
                <div class="form-check form-switch p-3 bg-light rounded border d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <label class="form-check-label fw-bold text-dark small mb-0" for="profileHasGstToggle">I have a registered GST Number (GSTIN)</label>
                        <div class="text-muted" style="font-size: 0.75rem;">Keep OFF if you are a small unregistered merchant selling within Karnataka.</div>
                    </div>
                    <input class="form-check-input ms-2" type="checkbox" name="has_gst" value="1" id="profileHasGstToggle" {{ old('has_gst', $profile->has_gst || !empty($profile->gstin)) ? 'checked' : '' }} style="width: 2.4rem; height: 1.25rem; cursor: pointer;">
                </div>

                <div id="profileGstWrapper" class="row g-3 {{ old('has_gst', $profile->has_gst || !empty($profile->gstin)) ? '' : 'd-none' }}">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">15-Digit GSTIN <span class="text-danger">*</span></label>
                        <input type="text" name="gstin" class="form-control text-uppercase" value="{{ old('gstin', $profile->gstin) }}" placeholder="e.g. 29AAACB1234D1Z5">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">GST Certificate <span class="text-muted fw-normal">(Optional)</span></label>
                        <input type="file" name="gst_certificate_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Storefront Identity (Optional Branding) -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-shop me-2 text-primary"></i> 4. Storefront Identity</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Shop / Brand Name <span class="text-danger">*</span></label>
                        <input type="text" name="shop_name" class="form-control" value="{{ old('shop_name', $profile->shop_name) }}" required>
                        <div class="form-text small text-muted">Appears as "Sold by: {{ $profile->shop_name }}" on customer apps.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Legal Business Name <span class="text-muted fw-normal">(Optional)</span></label>
                        <input type="text" name="legal_business_name" class="form-control" value="{{ old('legal_business_name', $profile->legal_business_name) }}">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold text-secondary">About Your Shop / Story <span class="text-muted fw-normal">(Optional)</span></label>
                        <textarea name="about_shop" rows="2" class="form-control" placeholder="Tell customers about your products and quality...">{{ old('about_shop', $profile->about_shop) }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Shop Logo <span class="text-muted fw-normal">(Optional)</span></label>
                        <input type="file" name="logo" class="form-control" accept="image/jpeg,image/png">
                        @if($profile->logo)
                            <div class="mt-2">
                                <img src="{{ \App\Support\Media::url($profile->logo) }}" class="rounded border" style="height: 50px;">
                            </div>
                        @endif
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Shop Banner <span class="text-muted fw-normal">(Optional)</span></label>
                        <input type="file" name="banner" class="form-control" accept="image/jpeg,image/png">
                        @if($profile->banner)
                            <div class="mt-2">
                                <img src="{{ \App\Support\Media::url($profile->banner) }}" class="rounded border img-fluid" style="height: 50px; object-fit: cover;">
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="text-end mb-5">
            <button type="submit" class="btn btn-primary px-5 py-2.5 fw-bold" style="background-color: var(--primary); border-color: var(--primary);">
                Save Shop & KYC Details <i class="bi bi-check-lg ms-1"></i>
            </button>
        </div>
    </form>

    <!-- 5. Account Security & Change Password -->
    <div class="card border-0 shadow-sm mb-5">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-shield-lock me-2 text-primary"></i> 5. Account Security &amp; Change Password</h5>
            <span class="badge bg-light text-muted border small">Login Credentials</span>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('seller.profile.password') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Current Password <span class="text-danger">*</span></label>
                        <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                        @error('current_password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">New Password (Min 8 chars) <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="8" required>
                        @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Confirm New Password <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" class="form-control" minlength="8" required>
                    </div>
                </div>
                <div class="text-end mt-3">
                    <button type="submit" class="btn btn-outline-dark px-4 fw-semibold">
                        <i class="bi bi-key me-1"></i> Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const pGstToggle = document.getElementById('profileHasGstToggle');
    const pGstWrapper = document.getElementById('profileGstWrapper');
    if (pGstToggle && pGstWrapper) {
        pGstToggle.addEventListener('change', function() {
            if (this.checked) {
                pGstWrapper.classList.remove('d-none');
            } else {
                pGstWrapper.classList.add('d-none');
            }
        });
    }
</script>
@endpush
