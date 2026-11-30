<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Become a Seller Partner - ShopCalm</title>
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
        .register-container {
            max-width: 860px;
            margin: 0 auto;
        }
        .header-card {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #fff;
            padding: 2.5rem;
            border-radius: 16px 16px 0 0;
            text-align: center;
        }
        .form-card {
            background: #ffffff;
            border-radius: 0 0 16px 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            padding: 2.5rem;
        }
        .section-header {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.05rem;
            font-weight: 700;
            color: #0d9488;
            margin-top: 1.5rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f1f5f9;
        }
        .form-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 0.35rem;
        }
        .form-control, .form-select {
            font-size: 0.9rem;
            border-radius: 8px;
            border-color: #cbd5e1;
        }
        .form-control:focus, .form-select:focus {
            border-color: #0d9488;
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.15);
        }
        .btn-register-submit {
            background-color: #0d9488;
            color: #fff;
            font-weight: 700;
            font-size: 1rem;
            padding: 12px 28px;
            border-radius: 8px;
            transition: all 0.2s;
        }
        .btn-register-submit:hover {
            background-color: #0f766e;
            color: #fff;
        }
    </style>
</head>
<body>

<div class="register-container">
    <div class="header-card">
        <span class="badge bg-teal bg-opacity-25 px-3 py-1 mb-2 text-uppercase fw-bold" style="background-color: rgba(13, 148, 136, 0.25); color: #2dd4bf;">
            Merchant Partnership
        </span>
        <h1 class="h3 fw-bold mb-2">Sell on ShopCalm Marketplace</h1>
        <p class="text-secondary mb-0" style="color: #94a3b8 !important;">Join thousands of manufacturers, brands, and sellers across India. Reach millions of customers with fast payouts.</p>
    </div>

    <div class="form-card">
        @if ($errors->any())
            <div class="alert alert-danger py-2 px-3 mb-4">
                <strong class="d-block mb-1">Please correct the following errors:</strong>
                <ul class="mb-0 ps-3 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('seller.register.post') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <!-- Section 1: Merchant Contact & Login -->
            <div class="section-header mt-0">
                <i class="bi bi-person-badge"></i> 1. Contact Person & Login Credentials
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Full Name of Contact Person <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="e.g. Ramesh Sharma" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Mobile Number (For Order Alerts & Login) <span class="text-danger">*</span></label>
                    <input type="text" name="mobile_number" class="form-control" value="{{ old('mobile_number') }}" placeholder="e.g. 9876543210" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Business Email Address <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="e.g. contact@suratsarees.com" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control" placeholder="Minimum 8 characters" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                    <input type="password" name="password_confirmation" class="form-control" placeholder="Re-enter password" required>
                </div>
            </div>

            <!-- Section 2: Storefront & Business Information -->
            <div class="section-header">
                <i class="bi bi-shop"></i> 2. Business & Storefront Details
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Shop / Display Name (Shown to Customers) <span class="text-danger">*</span></label>
                    <input type="text" name="shop_name" class="form-control" value="{{ old('shop_name') }}" placeholder="e.g. Sri Balaji Textiles" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Legal Registered Business Name <span class="text-danger">*</span></label>
                    <input type="text" name="legal_business_name" class="form-control" value="{{ old('legal_business_name') }}" placeholder="e.g. Balaji Textiles Private Limited" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Business Constitution <span class="text-danger">*</span></label>
                    <select name="business_type" class="form-select" required>
                        <option value="proprietorship" {{ old('business_type') == 'proprietorship' ? 'selected' : '' }}>Sole Proprietorship</option>
                        <option value="partnership" {{ old('business_type') == 'partnership' ? 'selected' : '' }}>Partnership Firm</option>
                        <option value="pvt_ltd" {{ old('business_type') == 'pvt_ltd' ? 'selected' : '' }}>Private Limited Company</option>
                        <option value="individual" {{ old('business_type') == 'individual' ? 'selected' : '' }}>Individual / Artisan</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Primary Product Category</label>
                    <select name="category_id" class="form-select">
                        <option value="">Select Primary Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">GSTIN (Optional for small/exempt artisans)</label>
                    <input type="text" name="gstin" class="form-control" value="{{ old('gstin') }}" placeholder="e.g. 24AAACB1234D1Z5">
                </div>
                <div class="col-md-6">
                    <label class="form-label">PAN Number</label>
                    <input type="text" name="pan_number" class="form-control" value="{{ old('pan_number') }}" placeholder="e.g. ABCDE1234F">
                </div>
                <div class="col-md-6">
                    <label class="form-label">GST Certificate (PDF or Image)</label>
                    <input type="file" name="gst_certificate_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <div class="col-md-6">
                    <label class="form-label">PAN Card Copy (PDF or Image)</label>
                    <input type="file" name="pan_card_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                </div>
            </div>

            <!-- Section 3: Bank & Payout Information -->
            <div class="section-header">
                <i class="bi bi-bank"></i> 3. Bank Account for Sales Settlements
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Account Holder Name (Matches Legal/PAN) <span class="text-danger">*</span></label>
                    <input type="text" name="bank_account_holder_name" class="form-control" value="{{ old('bank_account_holder_name') }}" placeholder="e.g. Balaji Textiles" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Bank Name <span class="text-danger">*</span></label>
                    <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name') }}" placeholder="e.g. State Bank of India, HDFC" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Account Number <span class="text-danger">*</span></label>
                    <input type="text" name="bank_account_number" class="form-control" value="{{ old('bank_account_number') }}" placeholder="Enter full bank account number" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">IFSC Code <span class="text-danger">*</span></label>
                    <input type="text" name="bank_ifsc_code" class="form-control" value="{{ old('bank_ifsc_code') }}" placeholder="e.g. SBIN0001234" required>
                </div>
                <div class="col-md-12">
                    <label class="form-label">Cancelled Cheque or Bank Passbook Copy</label>
                    <input type="file" name="bank_cheque_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                    <div class="form-text small text-muted">A clear image of your cheque or front page of passbook for payout verification.</div>
                </div>
            </div>

            <!-- Section 4: Pickup Warehouse Address -->
            <div class="section-header">
                <i class="bi bi-geo-alt"></i> 4. Parcel Pickup Warehouse Address
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Pickup Contact Person <span class="text-danger">*</span></label>
                    <input type="text" name="pickup_contact_person" class="form-control" value="{{ old('pickup_contact_person') }}" placeholder="Person handing over parcels" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Pickup Contact Mobile <span class="text-danger">*</span></label>
                    <input type="text" name="pickup_mobile" class="form-control" value="{{ old('pickup_mobile') }}" placeholder="e.g. 9876543210" required>
                </div>
                <div class="col-md-12">
                    <label class="form-label">Address Line 1 (Shop/Building/Street) <span class="text-danger">*</span></label>
                    <input type="text" name="pickup_address_line1" class="form-control" value="{{ old('pickup_address_line1') }}" placeholder="e.g. Plot No 42, Textile Market Ring Road" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">City <span class="text-danger">*</span></label>
                    <input type="text" name="pickup_city" class="form-control" value="{{ old('pickup_city') }}" placeholder="e.g. Surat" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">State <span class="text-danger">*</span></label>
                    <input type="text" name="pickup_state" class="form-control" value="{{ old('pickup_state') }}" placeholder="e.g. Gujarat" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Pincode (Critical for Courier) <span class="text-danger">*</span></label>
                    <input type="text" name="pickup_pincode" class="form-control" value="{{ old('pickup_pincode') }}" placeholder="e.g. 395002" required>
                </div>
            </div>

            <div class="text-center mt-5 pt-3 border-top">
                <button type="submit" class="btn btn-register-submit w-100 py-3">
                    Submit Seller Application for Review <i class="bi bi-arrow-right ms-2"></i>
                </button>
                <p class="text-muted small mt-2">By submitting, you agree to ShopCalm Marketplace Merchant Terms & Conditions.</p>
            </div>
        </form>
    </div>
</div>

</body>
</html>
