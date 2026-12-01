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
            <a href="{{ route('seller.stock.index') }}" class="nav-link {{ request()->routeIs('seller.stock.*') ? 'active' : '' }}">
                <i class="bi bi-boxes"></i>
                <span>Quick Stock</span>
            </a>
            <a href="{{ $sellerKycReady ? route('seller.products.create') : route('seller.profile') }}" class="nav-link {{ request()->routeIs('seller.products.create') ? 'active' : '' }} d-flex justify-content-between">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-plus-circle"></i> Add Product</span>
                @if(!$sellerKycReady)
                    <i class="bi bi-lock-fill text-warning" title="Complete Shop & Bank KYC to unlock"></i>
                @endif
            </a>

            <div class="nav-section">Fulfillment & Payouts</div>
            @php
                $sellerPendingPackCount = $sellerNavProfile
                    ? \App\Models\OrderFulfillment::where('seller_id', $sellerNavProfile->id)->where('seller_status', 'pending_pack')->count()
                    : 0;
                $sellerOpenReps = $sellerNavProfile
                    ? \App\Models\OrderReplacement::whereHas('product', fn($q) => $q->where('seller_id', $sellerNavProfile->id))
                        ->whereIn('status', ['requested', 'approved', 'pickup_assigned', 'picked_up'])
                        ->count()
                    : 0;
                $sellerNotifTotal = $sellerPendingPackCount + $sellerOpenReps;
            @endphp
            <a href="{{ route('seller.orders.index') }}" class="nav-link {{ request()->routeIs('seller.orders.*') ? 'active' : '' }} d-flex justify-content-between">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-bag-check"></i> Shipments & Orders</span>
                <span id="sidebarPendingPackBadge" class="badge bg-danger {{ $sellerPendingPackCount > 0 ? '' : 'd-none' }}" style="font-size: 0.65rem;">{{ $sellerPendingPackCount }}</span>
            </a>
            <a href="{{ route('seller.replacements.index') }}" class="nav-link {{ request()->routeIs('seller.replacements.*') ? 'active' : '' }} d-flex justify-content-between">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-arrow-repeat"></i> Replacements</span>
                <span id="sidebarOpenRepsBadge" class="badge bg-warning text-dark {{ $sellerOpenReps > 0 ? '' : 'd-none' }}" style="font-size: 0.65rem;">{{ $sellerOpenReps }}</span>
            </a>
            <a href="{{ route('seller.settlements.index') }}" class="nav-link {{ request()->routeIs('seller.settlements.*') ? 'active' : '' }}">
                <i class="bi bi-wallet2"></i>
                <span>Payments & Payouts</span>
            </a>
            <a href="{{ route('seller.reports.index') }}" class="nav-link {{ request()->routeIs('seller.reports.*') ? 'active' : '' }}">
                <i class="bi bi-bar-chart-line"></i>
                <span>Sales & Earnings</span>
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

            <div class="d-flex align-items-center gap-2 gap-md-3">
                <button type="button" onclick="toggleSellerSound()" class="btn btn-light btn-sm border rounded-3 d-flex align-items-center seller-sound-toggle-btn" title="Toggle live sound chime">
                    <i class="bi bi-volume-up-fill text-success"></i>
                </button>

                <!-- Seller Live Notifications Bell Dropdown -->
                <div class="dropdown">
                    <a class="btn btn-light position-relative p-2 rounded-3 border d-flex align-items-center justify-content-center" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" style="width: 38px; height: 38px;">
                        <i class="bi bi-bell fs-5 text-dark"></i>
                        <span id="sellerNotifBellBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-white {{ $sellerNotifTotal > 0 ? '' : 'd-none' }}" style="font-size: 0.65rem;">
                            {{ $sellerNotifTotal }}
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-3 mt-2" style="width: 330px; max-height: 420px; overflow-y: auto;">
                        <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-2">
                            <h6 class="mb-0 fw-bold text-dark small"><i class="bi bi-bell-fill text-primary me-1"></i> Store Alerts</h6>
                            <span id="sellerNotifHeaderBadge" class="badge {{ $sellerNotifTotal > 0 ? 'bg-danger' : 'bg-success' }} rounded-pill px-2.5 py-1" style="font-size: 0.68rem;">
                                {{ $sellerNotifTotal > 0 ? $sellerNotifTotal . ' Action Needed' : 'All Caught Up' }}
                            </span>
                        </div>
                        <div id="sellerNotifFeedContainer">
                            <div class="text-center py-3 text-muted small">Loading alerts...</div>
                        </div>
                        <div class="border-top pt-2 mt-2 d-flex justify-content-between small">
                            <a href="{{ route('seller.orders.index', ['seller_status' => 'pending_pack']) }}" class="text-primary fw-semibold text-decoration-none">Pending Orders</a>
                            <a href="{{ route('seller.settlements.index') }}" class="text-success fw-semibold text-decoration-none">Settlements</a>
                        </div>
                    </div>
                </div>

                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 small d-none d-sm-inline">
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

    <!-- Bootstrap 5 JS & SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.20/dist/sweetalert2.all.min.js"></script>
    <script>
        const sidebar = document.getElementById('sellerSidebar');
        const toggleBtn = document.getElementById('sidebarToggle');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('show');
            });
        }
    </script>
    @include('components.seller-live-poller')
    @stack('scripts')
</body>
</html>
