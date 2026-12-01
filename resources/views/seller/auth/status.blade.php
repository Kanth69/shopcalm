<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Application Status - ShopCalm Seller Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
        }
        .status-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            max-width: 620px;
            width: 100%;
            padding: 2.5rem;
        }
    </style>
</head>
<body>

<div class="status-card">
    <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-3 bg-dark text-white p-2 fw-bold" style="width: 36px; height: 36px; display: flex; align-items: center; justify-content: center;">S</div>
            <div>
                <h5 class="fw-bold mb-0 text-dark">ShopCalm</h5>
                <small class="text-muted">Merchant Partnership</small>
            </div>
        </div>
        <form action="{{ route('seller.logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-box-arrow-right me-1"></i> Logout
            </button>
        </form>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($profile->isPending())
        <div class="text-center py-3">
            <div class="rounded-circle bg-warning bg-opacity-10 text-warning mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 72px; height: 72px;">
                <i class="bi bi-hourglass-split fs-1"></i>
            </div>
            <h3 class="fw-bold text-dark mb-2">Application Under Review</h3>
            <p class="text-muted px-md-3">
                Thank you for applying to sell on ShopCalm, <strong>{{ $profile->shop_name }}</strong>!
                Our merchant onboarding team will call you to verify your shop details and activate your account.
            </p>

            <div class="card bg-light border-0 text-start p-3 my-4">
                <div class="row g-2 small">
                    <div class="col-sm-6"><span class="text-muted">Shop Name:</span> <strong>{{ $profile->shop_name }}</strong></div>
                    <div class="col-sm-6"><span class="text-muted">City & Pincode:</span> <strong>{{ $profile->pickup_city }} ({{ $profile->pickup_pincode }})</strong></div>
                    <div class="col-sm-6"><span class="text-muted">Registered Mobile:</span> <strong>{{ $user->mobile_number }}</strong></div>
                    <div class="col-sm-6"><span class="text-muted">Status:</span> <span class="badge bg-warning text-dark">Stage 1 Verification Call</span></div>
                </div>
            </div>

            <p class="small text-muted mb-0">
                <i class="bi bi-telephone-inbound me-1"></i> Once approved, you can log in directly to complete your Pickup Address & Bank details and start uploading products.
            </p>
        </div>

    @elseif($profile->isRejected())
        <div class="py-2">
            <div class="text-center mb-4">
                <div class="rounded-circle bg-danger bg-opacity-10 text-danger mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                    <i class="bi bi-exclamation-octagon fs-1"></i>
                </div>
                <h4 class="fw-bold text-dark mb-1">Action Required on Application</h4>
                <p class="text-muted small">Please review the feedback below, update your shop details, and re-submit.</p>
            </div>

            <div class="alert alert-danger border-danger border-opacity-25 d-flex gap-3 align-items-start mb-4">
                <i class="bi bi-chat-left-dots-fill fs-4 mt-1 text-danger"></i>
                <div>
                    <strong class="d-block text-danger">Reviewer Feedback:</strong>
                    <p class="mb-0 text-dark small mt-1">{{ $profile->rejection_reason ?? 'Some details could not be verified. Please update and re-submit.' }}</p>
                </div>
            </div>

            <form action="{{ route('seller.resubmit') }}" method="POST">
                @csrf
                <div class="row g-3 small">
                    <div class="col-md-12">
                        <label class="form-label fw-semibold">Shop / Brand Name</label>
                        <input type="text" name="shop_name" class="form-control" value="{{ old('shop_name', $profile->shop_name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">City</label>
                        <input type="text" name="pickup_city" class="form-control" value="{{ old('pickup_city', $profile->pickup_city) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Pincode</label>
                        <input type="text" name="pickup_pincode" class="form-control" value="{{ old('pickup_pincode', $profile->pickup_pincode) }}" required>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-semibold">Short Note / Shop Details (Optional)</label>
                        <textarea name="about_shop" rows="2" class="form-control">{{ old('about_shop', $profile->about_shop) }}</textarea>
                    </div>
                </div>

                <div class="mt-4 text-end">
                    <button type="submit" class="btn btn-primary px-4 py-2 w-100" style="background-color: #0d9488; border-color: #0d9488;">
                        Re-Submit Application <i class="bi bi-arrow-repeat ms-1"></i>
                    </button>
                </div>
            </form>
        </div>

    @elseif($profile->isSuspended())
        <div class="text-center py-4">
            <div class="rounded-circle bg-danger bg-opacity-10 text-danger mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 72px; height: 72px;">
                <i class="bi bi-slash-circle fs-1"></i>
            </div>
            <h3 class="fw-bold text-dark mb-2">Merchant Account Suspended</h3>
            <p class="text-danger small fw-semibold">{{ $profile->suspended_reason ?? 'Your account has been temporarily suspended due to marketplace policy compliance.' }}</p>
            <p class="text-muted small">Please reach out to our Merchant Compliance Desk at <strong>merchants@shopcalm.in</strong>.</p>
        </div>
    @endif
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
