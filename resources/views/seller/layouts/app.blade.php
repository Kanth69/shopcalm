<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Merchant Hub' }} - ShopCalm Seller</title>

    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.20/dist/sweetalert2.min.css">

    <style>
        :root {
            --sidebar-width: 250px;
            --sidebar-bg: #0f172a;
            --primary: #0d9488;
            --primary-hover: #0f766e;
            --bg: #f8fafc;
            --border: #e2e8f0;
            --text-main: #0f172a;
            --text-muted: #64748b;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--text-main);
            min-height: 100vh;
        }

        /* Sidebar */
        .seller-sidebar {
            width: var(--sidebar-width);
            background-color: var(--sidebar-bg);
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 1040;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease;
        }

        .seller-brand {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .seller-brand .brand-logo {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: linear-gradient(135deg, #0d9488, #059669);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.1rem;
        }

        .seller-brand .brand-title {
            color: #fff;
            font-size: 1.05rem;
            font-weight: 700;
            line-height: 1.2;
            margin: 0;
        }

        .seller-brand .brand-subtitle {
            color: #94a3b8;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin: 0;
        }

        .seller-nav {
            padding: 1rem 0.75rem;
            flex-grow: 1;
            overflow-y: auto;
        }

        .seller-nav .nav-section {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            padding: 0.75rem 0.75rem 0.35rem;
        }

        .seller-nav .nav-link {
            color: #94a3b8;
            padding: 0.65rem 0.85rem;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.88rem;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 2px;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .seller-nav .nav-link:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.06);
        }

        .seller-nav .nav-link.active {
            color: #fff;
            background: var(--primary);
            font-weight: 600;
        }

        .seller-nav .nav-link i {
            font-size: 1.1rem;
        }

        /* Top Header */
        .seller-main {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .seller-header {
            background: #fff;
            height: 64px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .seller-content {
            padding: 1.5rem;
            flex-grow: 1;
        }

        /* Mobile Responsive */
        @media (max-width: 991.98px) {
            .seller-sidebar {
                transform: translateX(-100%);
            }
            .seller-sidebar.show {
                transform: translateX(0);
            }
            .seller-main {
                margin-left: 0;
            }
        }
    </style>
    @stack('styles')
</head>
<body>

    <!-- Sidebar -->
    <aside class="seller-sidebar" id="sellerSidebar">
        <div class="seller-brand">
            <div class="brand-logo">S</div>
            <div>
                <h1 class="brand-title">ShopCalm</h1>
                <p class="brand-subtitle">Merchant Hub</p>
            </div>
        </div>

        <nav class="seller-nav">
            <div class="nav-section">Storefront Operations</div>
            <a href="{{ route('seller.dashboard') }}" class="nav-link {{ request()->routeIs('seller.dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i>
                <span>Dashboard</span>
            </a>

            @php
                $sellerNavProfile = auth('seller')->user()?->sellerProfile;
                $sellerKycReady = $sellerNavProfile && $sellerNavProfile->hasCompletedKyc();
            @endphp

            <div class="nav-section">Catalog Management</div>
            <a href="{{ route('seller.products.index') }}" class="nav-link {{ request()->routeIs('seller.products.index') ? 'active' : '' }}">
                <i class="bi bi-box-seam"></i>
                <span>My Products</span>
            </a>
            <a href="{{ $sellerKycReady ? route('seller.products.create') : route('seller.profile') }}" class="nav-link {{ request()->routeIs('seller.products.create') ? 'active' : '' }} d-flex justify-content-between">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-plus-circle"></i> Add Product</span>
                @if(!$sellerKycReady)
                    <i class="bi bi-lock-fill text-warning" title="Complete Shop & Bank KYC to unlock"></i>
                @endif
            </a>

            <div class="nav-section">Fulfillment & Payouts</div>
            <a href="{{ route('seller.orders.index') }}" class="nav-link {{ request()->routeIs('seller.orders.*') ? 'active' : '' }}">
                <i class="bi bi-bag-check"></i>
                <span>Shipments & Orders</span>
            </a>
            <a href="{{ route('seller.replacements.index') }}" class="nav-link {{ request()->routeIs('seller.replacements.*') ? 'active' : '' }} d-flex justify-content-between">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-arrow-repeat"></i> Replacements</span>
                @php
                    $sellerOpenReps = $sellerNavProfile
                        ? \App\Models\OrderReplacement::whereHas('product', fn($q) => $q->where('seller_id', $sellerNavProfile->id))
                            ->whereIn('status', ['requested', 'approved', 'pickup_assigned', 'picked_up'])
                            ->count()
                        : 0;
                @endphp
                @if($sellerOpenReps > 0)
                    <span class="badge bg-warning text-dark" style="font-size: 0.65rem;">{{ $sellerOpenReps }}</span>
                @endif
            </a>
            <a href="{{ route('seller.settlements.index') }}" class="nav-link {{ request()->routeIs('seller.settlements.*') ? 'active' : '' }}">
                <i class="bi bi-wallet2"></i>
                <span>Payments & Payouts</span>
            </a>

            <div class="nav-section">Settings & Account</div>
            <a href="{{ route('seller.profile') }}" class="nav-link {{ request()->routeIs('seller.profile') ? 'active' : '' }} d-flex justify-content-between">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-shop"></i> Shop & Bank KYC</span>
                @if(auth('seller')->user()?->sellerProfile && !auth('seller')->user()->sellerProfile->hasCompletedKyc())
                    <span class="badge bg-warning text-dark" style="font-size: 0.65rem;">Setup</span>
                @endif
            </a>
        </nav>

        <div class="p-3 border-top border-secondary border-opacity-25">
            <form action="{{ route('seller.logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm w-100 d-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="seller-main">
        <!-- Top Navbar -->
        <header class="seller-header">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" id="sidebarToggle">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="d-none d-sm-block">
                    <span class="text-muted small">Merchant:</span>
                    <strong class="text-dark ms-1">{{ auth('seller')->user()->sellerProfile->shop_name ?? auth('seller')->user()->name }}</strong>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 small">
                    <i class="bi bi-patch-check-fill me-1"></i> {{ $sellerKycReady ? 'Verified Setup' : 'Stage 1 Approved' }}
                </span>
                @if($sellerKycReady)
                    <a href="{{ route('seller.products.create') }}" class="btn btn-sm btn-primary d-flex align-items-center gap-1" style="background-color: var(--primary); border-color: var(--primary);">
                        <i class="bi bi-plus-lg"></i>
                        <span class="d-none d-md-inline">Add Product</span>
                    </a>
                @else
                    <a href="{{ route('seller.profile') }}" class="btn btn-sm btn-warning text-dark fw-semibold d-flex align-items-center gap-1">
                        <i class="bi bi-lock-fill"></i>
                        <span class="d-none d-md-inline">Complete Setup to Add Products</span>
                    </a>
                @endif
            </div>
        </header>

        <!-- Dynamic Content -->
        <main class="seller-content">
            <!-- Flash Alerts -->
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('info'))
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <i class="bi bi-info-circle-fill me-2"></i> {{ session('info') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const sidebar = document.getElementById('sellerSidebar');
        const toggleBtn = document.getElementById('sidebarToggle');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('show');
            });
        }
    </script>
    @stack('scripts')
</body>
</html>
