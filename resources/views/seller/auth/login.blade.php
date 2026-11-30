<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Merchant Login - ShopCalm Seller Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            max-width: 440px;
            width: 100%;
            padding: 2.5rem;
        }
        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(13, 148, 136, 0.1);
            color: #0d9488;
            font-weight: 700;
            font-size: 0.8rem;
            padding: 6px 12px;
            border-radius: 20px;
            margin-bottom: 1.25rem;
        }
        .btn-seller-login {
            background-color: #0d9488;
            color: #fff;
            font-weight: 600;
            padding: 10px;
            border-radius: 8px;
            transition: all 0.2s;
        }
        .btn-seller-login:hover {
            background-color: #0f766e;
            color: #fff;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="text-center mb-4">
        <div class="brand-badge">
            <i class="bi bi-shop"></i> SHOPCALM MERCHANT HUB
        </div>
        <h2 class="h4 fw-bold text-dark mb-1">Seller Portal Login</h2>
        <p class="text-muted small">Manage your products, orders, and settlements</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger py-2 px-3 small">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('info'))
        <div class="alert alert-info py-2 px-3 small">
            {{ session('info') }}
        </div>
    @endif

    <form action="{{ route('seller.login.post') }}" method="POST">
        @csrf
        <div class="mb-3">
            <label class="form-label small fw-semibold text-secondary">Mobile Number or Email</label>
            <div class="input-group">
                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-person"></i></span>
                <input type="text" name="login" class="form-control border-start-0" value="{{ old('login') }}" placeholder="e.g. 9876543210 or merchant@store.com" required autofocus>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold text-secondary">Password</label>
            <div class="input-group">
                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-lock"></i></span>
                <input type="password" name="password" class="form-control border-start-0" placeholder="Enter your password" required>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4 small">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="rememberMe">
                <label class="form-check-label text-muted" for="rememberMe">Remember me</label>
            </div>
        </div>

        <button type="submit" class="btn btn-seller-login w-100 mb-3">
            Login to Merchant Hub <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </form>

    <div class="text-center pt-3 border-top">
        <p class="text-muted small mb-0">Want to sell on ShopCalm?</p>
        <a href="{{ route('seller.register') }}" class="fw-bold text-decoration-none" style="color: #0d9488;">
            Become a Seller Partner <i class="bi bi-box-arrow-up-right small"></i>
        </a>
    </div>
</div>

</body>
</html>
