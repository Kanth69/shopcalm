<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Complete Shop Setup - ShopCalm Seller Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f1f5f9;
            color: #0f172a;
            padding: 30px 15px;
        }
        .setup-container {
            max-width: 780px;
            margin: 0 auto;
        }
        .header-card {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #fff;
            padding: 2rem;
            border-radius: 16px 16px 0 0;
        }
        .form-card {
            background: #ffffff;
            border-radius: 0 0 16px 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            padding: 2rem;
        }
        .section-header {
            font-size: 1rem;
            font-weight: 700;
            color: #0d9488;
            margin-top: 1.5rem;
            margin-bottom: 1rem;
            padding-bottom: 0.4rem;
            border-bottom: 2px solid #f1f5f9;
        }
        .form-label {
            font-size: 0.84rem;
            font-weight: 600;
            color: #334155;
        }
    </style>
</head>
<body>

<div class="setup-container">
    <div class="header-card">
        <span class="badge bg-success bg-opacity-25 text-white px-3 py-1 mb-2">ShopCalm Partner Onboarding</span>
        <h1 class="h3 fw-bold mb-1">Welcome, {{ $profile->shop_name }}!</h1>
        <p class="mb-0 small" style="color: #cbd5e1;">Complete your Pickup Address, Bank Account, and Tax profile below to activate full store operations & payouts.</p>
    </div>

    <div class="form-card">
        @if ($errors->any())
            <div class="alert alert-danger py-2 px-3 mb-4 small">
                <strong class="d-block mb-1">Please fix the following errors:</strong>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('seller.setup.post', $token) }}" method="POST" enctype="multipart/form-data">
            @csrf

            <!-- Optional Password Set/Update -->
            <div class="section-header mt-0">
                <i class="bi bi-key me-1"></i> 1. Set Your Merchant Login Password
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">New Password <span class="text-muted fw-normal">(Optional if already set)</span></label>
                    <input type="password" name="password" class="form-control" placeholder="Minimum 8 characters">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="password_confirmation" class="form-control" placeholder="Re-enter password">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Shop / Display Name <span class="text-danger">*</span></label>
                    <input type="text" name="shop_name" class="form-control" value="{{ old('shop_name', $profile->shop_name) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Legal Business Name <span class="text-muted fw-normal">(Optional)</span></label>
                    <input type="text" name="legal_business_name" class="form-control" value="{{ old('legal_business_name', $profile->legal_business_name) }}" placeholder="Defaults to Shop Name">
                </div>
            </div>

            <!-- 2. Pickup Address -->
            <div class="section-header">
                <i class="bi bi-geo-alt me-1"></i> 2. Shop Pickup Address (For Rider Pickup)
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Pickup Contact Person <span class="text-danger">*</span></label>
                    <input type="text" name="pickup_contact_person" class="form-control" value="{{ old('pickup_contact_person', $profile->pickup_contact_person ?? $user->name) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Pickup Mobile <span class="text-danger">*</span></label>
                    <input type="text" name="pickup_mobile" class="form-control" value="{{ old('pickup_mobile', $profile->pickup_mobile ?? $user->mobile_number) }}" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Exact Shop / Building / Street Address <span class="text-danger">*</span></label>
                    <input type="text" name="pickup_address_line1" class="form-control" value="{{ old('pickup_address_line1', $profile->pickup_address_line1) }}" placeholder="e.g. Shop No 14, Ground Floor, Chickpet Main Road" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Landmark / Area (Optional)</label>
                    <input type="text" name="pickup_address_line2" class="form-control" value="{{ old('pickup_address_line2', $profile->pickup_address_line2) }}" placeholder="Near Metro Station">
                </div>
                <div class="col-md-4">
                    <label class="form-label">City <span class="text-danger">*</span></label>
                    <input type="text" name="pickup_city" class="form-control" value="{{ old('pickup_city', $profile->pickup_city ?? 'Bengaluru') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">State <span class="text-danger">*</span></label>
                    <input type="text" name="pickup_state" class="form-control" value="{{ old('pickup_state', $profile->pickup_state ?? 'Karnataka') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Pincode <span class="text-danger">*</span></label>
                    <input type="text" name="pickup_pincode" class="form-control" value="{{ old('pickup_pincode', $profile->pickup_pincode) }}" required>
                </div>
            </div>

            <!-- 3. Bank Account -->
            <div class="section-header">
                <i class="bi bi-bank me-1"></i> 3. Bank Account Details (For Weekly Payouts)
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Account Holder Name <span class="text-danger">*</span></label>
                    <input type="text" name="bank_account_holder_name" class="form-control" value="{{ old('bank_account_holder_name', $profile->bank_account_holder_name) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Bank Name <span class="text-danger">*</span></label>
                    <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $profile->bank_name) }}" placeholder="e.g. SBI, HDFC, ICICI" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Account Number <span class="text-danger">*</span></label>
                    <input type="text" name="bank_account_number" class="form-control" value="{{ old('bank_account_number', $profile->bank_account_number) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">IFSC Code <span class="text-danger">*</span></label>
                    <input type="text" name="bank_ifsc_code" class="form-control text-uppercase" value="{{ old('bank_ifsc_code', $profile->bank_ifsc_code) }}" placeholder="e.g. SBIN0001234" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Cancelled Cheque / Passbook Photo <span class="text-muted fw-normal">(Optional)</span></label>
                    <input type="file" name="bank_cheque_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                </div>
            </div>

            <!-- 4. PAN & Optional GST -->
            <div class="section-header">
                <i class="bi bi-file-earmark-text me-1"></i> 4. PAN & GST Details
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">PAN Number <span class="text-danger">*</span></label>
                    <input type="text" name="pan_number" class="form-control text-uppercase" value="{{ old('pan_number', $profile->pan_number) }}" placeholder="e.g. ABCDE1234F" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">PAN Card Photo <span class="text-muted fw-normal">(Optional)</span></label>
                    <input type="file" name="pan_card_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                </div>

                <div class="col-12 mt-3">
                    <div class="form-check form-switch p-3 bg-light rounded border d-flex align-items-center justify-content-between">
                        <div>
                            <label class="form-check-label fw-bold text-dark small mb-0" for="hasGstToggle">I have a registered GST Number (GSTIN)</label>
                            <div class="text-muted" style="font-size: 0.75rem;">Leave OFF if you are a small / unregistered seller selling within Karnataka.</div>
                        </div>
                        <input class="form-check-input ms-2" type="checkbox" name="has_gst" value="1" id="hasGstToggle" {{ old('has_gst', $profile->has_gst || !empty($profile->gstin)) ? 'checked' : '' }} style="width: 2.4rem; height: 1.25rem; cursor: pointer;">
                    </div>
                </div>

                <div id="gstFieldsWrapper" class="row g-3 mt-1 {{ old('has_gst', $profile->has_gst || !empty($profile->gstin)) ? '' : 'd-none' }}">
                    <div class="col-md-6">
                        <label class="form-label">GSTIN Number <span class="text-danger">*</span></label>
                        <input type="text" name="gstin" class="form-control text-uppercase" value="{{ old('gstin', $profile->gstin) }}" placeholder="e.g. 29AAACB1234D1Z5">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">GST Certificate <span class="text-muted fw-normal">(Optional)</span></label>
                        <input type="file" name="gst_certificate_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                </div>
            </div>

            <div class="mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold" style="background-color: #0d9488; border-color: #0d9488;">
                    Complete Shop Setup & Go to Dashboard <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const gstToggle = document.getElementById('hasGstToggle');
    const gstWrapper = document.getElementById('gstFieldsWrapper');
    if (gstToggle && gstWrapper) {
        gstToggle.addEventListener('change', function() {
            if (this.checked) {
                gstWrapper.classList.remove('d-none');
            } else {
                gstWrapper.classList.add('d-none');
            }
        });
    }
</script>
</body>
</html>
