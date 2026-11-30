@extends('seller.layouts.app')

@section('content')
<div class="container-fluid px-0" style="max-width: 900px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold text-dark mb-1">Shop Profile & Settings</h2>
            <p class="text-muted small mb-0">Manage your business storefront identity, pickup warehouse address, and bank info</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger py-2 px-3 mb-4">
            <strong class="d-block mb-1">Validation Errors:</strong>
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

        <!-- Storefront Identity -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-shop me-2 text-primary"></i> 1. Storefront Identity</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Shop / Brand Name <span class="text-danger">*</span></label>
                        <input type="text" name="shop_name" class="form-control" value="{{ old('shop_name', $profile->shop_name) }}" required>
                        <div class="form-text small text-muted">This name appears as "Sold by: {{ $profile->shop_name }}" on customer apps.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Legal Business Name (Registered)</label>
                        <input type="text" class="form-control bg-light" value="{{ $profile->legal_business_name }}" disabled>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold text-secondary">About Your Shop / Story</label>
                        <textarea name="about_shop" rows="3" class="form-control" placeholder="Tell customers about your craftsmanship, quality, and heritage...">{{ old('about_shop', $profile->about_shop) }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Shop Logo</label>
                        <input type="file" name="logo" class="form-control" accept="image/jpeg,image/png">
                        @if($profile->logo)
                            <div class="mt-2">
                                <img src="{{ asset('storage/' . $profile->logo) }}" class="rounded border" style="height: 50px;">
                            </div>
                        @endif
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Shop Banner</label>
                        <input type="file" name="banner" class="form-control" accept="image/jpeg,image/png">
                        @if($profile->banner)
                            <div class="mt-2">
                                <img src="{{ asset('storage/' . $profile->banner) }}" class="rounded border img-fluid" style="height: 50px; object-fit: cover;">
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Pickup Warehouse Address -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-geo-alt me-2 text-primary"></i> 2. Parcel Pickup Warehouse</h5>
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
                        <label class="form-label small fw-semibold text-secondary">Address Line 1 <span class="text-danger">*</span></label>
                        <input type="text" name="pickup_address_line1" class="form-control" value="{{ old('pickup_address_line1', $profile->pickup_address_line1) }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-secondary">Address Line 2 (Optional)</label>
                        <input type="text" name="pickup_address_line2" class="form-control" value="{{ old('pickup_address_line2', $profile->pickup_address_line2) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">City <span class="text-danger">*</span></label>
                        <input type="text" name="pickup_city" class="form-control" value="{{ old('pickup_city', $profile->pickup_city) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">State <span class="text-danger">*</span></label>
                        <input type="text" name="pickup_state" class="form-control" value="{{ old('pickup_state', $profile->pickup_state) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Pincode <span class="text-danger">*</span></label>
                        <input type="text" name="pickup_pincode" class="form-control" value="{{ old('pickup_pincode', $profile->pickup_pincode) }}" required>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bank Payout Verification Readonly -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-bank me-2 text-primary"></i> 3. Bank & Payout Information</h5>
                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 small">
                    Verified Account
                </span>
            </div>
            <div class="card-body p-4 bg-light">
                <div class="row g-3 small">
                    <div class="col-md-6">
                        <span class="text-muted d-block">Account Holder:</span>
                        <strong>{{ $profile->bank_account_holder_name }}</strong>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted d-block">Bank Name:</span>
                        <strong>{{ $profile->bank_name }}</strong>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted d-block">Account Number:</span>
                        <strong>{{ substr($profile->bank_account_number, 0, 4) . '******' . substr($profile->bank_account_number, -4) }}</strong>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted d-block">IFSC Code:</span>
                        <strong>{{ $profile->bank_ifsc_code }}</strong>
                    </div>
                </div>
                <div class="form-text small text-muted mt-3">To update bank account details for security compliance, please submit a request to merchant-support@shopcalm.in.</div>
            </div>
        </div>

        <div class="text-end mb-5">
            <button type="submit" class="btn btn-primary px-4 py-2" style="background-color: var(--primary); border-color: var(--primary);">
                Save Changes <i class="bi bi-check-lg ms-1"></i>
            </button>
        </div>
    </form>
</div>
@endsection
