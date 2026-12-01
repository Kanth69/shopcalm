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
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px 15px;
        }
        .register-container {
            max-width: 620px;
            width: 100%;
        }
        .header-card {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #fff;
            padding: 2rem;
            border-radius: 16px 16px 0 0;
            text-align: center;
        }
        .form-card {
            background: #ffffff;
            border-radius: 0 0 16px 16px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.08);
            padding: 2rem;
        }
        .form-label {
            font-size: 0.84rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 0.35rem;
        }
        .form-control, .form-select {
            font-size: 0.92rem;
            border-radius: 8px;
            border-color: #cbd5e1;
            padding: 0.55rem 0.75rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #0d9488;
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.15);
        }
        .btn-register-submit {
            background-color: #0d9488;
            color: #fff;
            font-weight: 700;
            font-size: 0.98rem;
            padding: 12px 24px;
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
        <span class="badge px-3 py-1 mb-2 text-uppercase fw-bold" style="background-color: rgba(13, 148, 136, 0.25); color: #2dd4bf;">
            Curated Bengaluru Seller Onboarding
        </span>
        <h1 class="h3 fw-bold mb-1">Partner With ShopCalm Marketplace</h1>
        <p class="mb-0 small" style="color: #94a3b8;">Submit your store details below. Our Super Admin team will call to verify and share a 1-Click Account Setup Link — no passwords or documents needed upfront.</p>
    </div>

    <div class="form-card">
        @if (session('enquiry_submitted'))
            <div class="alert alert-success py-3 px-3 mb-4">
                <strong class="d-block mb-1">Onboarding Request Submitted</strong>
                <span class="small">{{ session('enquiry_submitted') }}</span>
            </div>
        @endif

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

        <form action="{{ route('seller.register.post') }}" method="POST">
            @csrf

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Your Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="e.g. Ramesh Sharma" required autofocus>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
                    <input type="text" name="mobile_number" class="form-control" value="{{ old('mobile_number') }}" placeholder="e.g. 9876543210" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Shop / Brand Name <span class="text-danger">*</span></label>
                    <input type="text" name="shop_name" class="form-control" value="{{ old('shop_name') }}" placeholder="e.g. Sri Balaji Textiles" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Business Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="e.g. shop@domain.com" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Primary Category</label>
                    <select name="category_id" class="form-select">
                        <option value="">Select Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">City <span class="text-danger">*</span></label>
                    <input type="text" name="pickup_city" class="form-control" value="{{ old('pickup_city', 'Bengaluru') }}" placeholder="Bengaluru" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Pincode <span class="text-danger">*</span></label>
                    <input type="text" name="pickup_pincode" class="form-control" value="{{ old('pickup_pincode') }}" placeholder="560053" required>
                </div>

                <div class="col-12">
                    <label class="form-label">Products / Store Note <span class="text-muted fw-normal">(Optional)</span></label>
                    <textarea name="notes" rows="2" class="form-control" placeholder="e.g. Handmade ceramics, 40 SKUs in Indiranagar">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="alert alert-light border mt-4 mb-3 py-2 px-3 small text-muted">
                <i class="bi bi-shield-check text-success me-1"></i>
                <strong>Invite-Only Verification:</strong> Once reviewed by our Super Admin, you will receive a 1-Click Setup Link and a dedicated Account Manager Admin for your store.
            </div>

            <button type="submit" class="btn btn-register-submit w-100">
                Request Onboarding Callback <i class="bi bi-arrow-right ms-1"></i>
            </button>

            <div class="text-center pt-3 mt-3 border-top">
                <span class="text-muted small">Already registered?</span>
                <a href="{{ route('seller.login') }}" class="fw-bold text-decoration-none ms-1" style="color: #0d9488;">
                    Login to Merchant Hub
                </a>
            </div>
        </form>
    </div>
</div>

</body>
</html>
