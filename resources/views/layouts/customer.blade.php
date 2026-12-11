<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', \App\Models\Setting::get('store_name', 'ShopCalm') . ' - ' . \App\Models\Setting::get('tagline', 'Shop More. Worry Less.'))</title>
    <meta name="description" content="@yield('meta_description', \App\Models\Setting::get('tagline', 'Discover genuine electronics, smartphones, fashion, and lifestyle essentials at best prices with fast doorstep delivery.'))">
    <link rel="canonical" href="{{ url()->current() }}">
    @if(\App\Models\Setting::get('google_site_verification'))
    <meta name="google-site-verification" content="{{ \App\Models\Setting::get('google_site_verification') }}">
    @endif
    @php
        $storeFavicon = \App\Models\Setting::get('favicon');
        $hasStorageFavicon = $storeFavicon && file_exists(storage_path('app/public/' . $storeFavicon));
        $storeFaviconUrl = $hasStorageFavicon
            ? \App\Support\Media::url($storeFavicon) . '?v=' . (@filemtime(storage_path('app/public/' . $storeFavicon)) ?: time())
            : asset('favicon.png') . '?v=' . (@filemtime(public_path('favicon.png')) ?: '2');
    @endphp
    <link rel="icon" type="image/png" href="{{ $storeFaviconUrl }}">
    <link rel="shortcut icon" type="image/png" href="{{ $storeFaviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $storeFaviconUrl }}">
    <meta name="theme-color" content="#4f46e5">

    <!-- Open Graph / Social & WhatsApp Link Sharing Preview -->
    <meta property="og:site_name" content="{{ \App\Models\Setting::get('store_name', 'ShopCalm') }}">
    <meta property="og:title" content="@yield('title', \App\Models\Setting::get('store_name', 'ShopCalm'))">
    <meta property="og:description" content="@yield('meta_description', \App\Models\Setting::get('tagline', 'Shop More. Worry Less.'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="website">
    @yield('og_tags')

    <!-- Google Search Schema.org Organization Structured Data -->
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "Organization",
        "name": "{{ \App\Models\Setting::get('store_name', 'ShopCalm') }}",
        "legalName": "{{ \App\Models\Setting::get('invoice_company_name', \App\Models\Setting::get('store_name', 'ShopCalm')) }}",
        "url": "{{ config('app.url', url('/')) }}",
        "email": "{{ \App\Models\Setting::get('contact_email', 'support@shopcalm.in') }}",
        "description": "{{ addslashes(\App\Models\Setting::get('tagline', 'Shop More. Worry Less.')) }}"
    }
    </script>

    <!-- CDN Preconnect -->
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('css/customer.css') }}?v={{ @filemtime(public_path('css/customer.css')) ?: time() }}">
    <link rel="stylesheet" href="{{ asset('css/account.css') }}?v={{ @filemtime(public_path('css/account.css')) ?: time() }}">

    @stack('styles')
</head>
<body class="bg-light d-flex flex-column min-vh-100">

    @include('customer.components.header')

    <main class="{{ request()->routeIs('home') ? 'flex-grow-1 p-0' : 'flex-grow-1 py-3 py-md-4' }}">
        @yield('content')
    </main>

    @include('customer.components.footer')

    @include('customer.components.mobile-bottom-nav')

    @include('components.toast')
    @include('components.center-alert')
    @include('components.offline-indicator')

    @if(session('shopcalm_just_logged_in') && Auth::guard('customer')->check())
        @php
            $firstName = explode(' ', trim(Auth::guard('customer')->user()->name ?? 'Friend'))[0] ?: 'Friend';
        @endphp
        <div id="shopcalm-login-sticker-toast" class="shopcalm-sticker-toast" role="status" aria-live="polite">
            <button type="button" class="shopcalm-sticker-close" aria-label="Close welcome message" onclick="this.parentElement.classList.add('is-hiding'); setTimeout(() => this.parentElement.remove(), 300);">
                <i class="bi bi-x-lg"></i>
            </button>
            <img src="{{ \App\Support\Media::stickerUrl('shopcalm-welcome-hug.webp') }}" alt="Welcome back" class="shopcalm-sticker-img" loading="eager">
            <div class="shopcalm-sticker-copy">
                <div class="shopcalm-sticker-title">Welcome back, {{ $firstName }}!</div>
                <div class="shopcalm-sticker-sub">Good to see you. Happy shopping!</div>
            </div>
        </div>
        <style>
            .shopcalm-sticker-toast {
                position: fixed;
                right: 20px;
                bottom: 24px;
                z-index: 1085;
                display: flex;
                align-items: center;
                gap: 12px;
                max-width: 340px;
                padding: 12px 36px 12px 14px;
                background: rgba(255, 255, 255, 0.96);
                backdrop-filter: blur(10px);
                border: 1px solid rgba(15, 23, 42, 0.08);
                border-radius: 18px;
                box-shadow: 0 14px 34px rgba(15, 23, 42, 0.14);
                animation: shopcalmStickerPop 0.45s cubic-bezier(0.22, 1.28, 0.36, 1) forwards;
                transition: opacity 0.3s ease, transform 0.3s ease;
            }
            .shopcalm-sticker-toast.is-hiding {
                opacity: 0;
                transform: translateY(14px) scale(0.96);
                pointer-events: none;
            }
            .shopcalm-sticker-img {
                width: 76px;
                height: auto;
                flex-shrink: 0;
                filter: drop-shadow(0 4px 10px rgba(15, 23, 42, 0.12));
                animation: shopcalmStickerBounce 2.2s ease-in-out infinite;
            }
            .shopcalm-sticker-title {
                font-size: 0.95rem;
                font-weight: 700;
                color: #0f172a;
                line-height: 1.25;
            }
            .shopcalm-sticker-sub {
                font-size: 0.8rem;
                color: #475569;
                margin-top: 2px;
            }
            .shopcalm-sticker-close {
                position: absolute;
                top: 8px;
                right: 8px;
                width: 24px;
                height: 24px;
                border: none;
                border-radius: 999px;
                background: transparent;
                color: #64748b;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 0.72rem;
                cursor: pointer;
            }
            .shopcalm-sticker-close:hover {
                background: rgba(15, 23, 42, 0.06);
                color: #0f172a;
            }
            @keyframes shopcalmStickerPop {
                0% { opacity: 0; transform: translateY(20px) scale(0.9); }
                100% { opacity: 1; transform: translateY(0) scale(1); }
            }
            @keyframes shopcalmStickerBounce {
                0%, 100% { transform: translateY(0); }
                50% { transform: translateY(-4px); }
            }
            @media (max-width: 576px) {
                .shopcalm-sticker-toast {
                    left: 14px;
                    right: 14px;
                    bottom: 76px;
                    max-width: none;
                }
            }
        </style>
        <script>
            setTimeout(function () {
                var el = document.getElementById('shopcalm-login-sticker-toast');
                if (el) {
                    el.classList.add('is-hiding');
                    setTimeout(function () { if (el.parentNode) el.remove(); }, 320);
                }
            }, 4800);
        </script>
    @endif

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Custom JS -->
    <script src="{{ asset('js/customer.js') }}"></script>
    <script src="{{ asset('js/ui-interactions.js') }}"></script>
    <script src="{{ asset('js/cart-handler.js') }}"></script>

    <div id="shopcalm-offline-banner" role="status" aria-live="polite" style="display:none; position:fixed; bottom:74px; left:50%; transform:translateX(-50%); z-index:1085; background:#0f172a; color:#fff; padding:10px 18px; border-radius:999px; font-size:13px; font-weight:600; box-shadow:0 10px 25px rgba(15,23,42,0.25); align-items:center; gap:8px; max-width:92vw; white-space:nowrap;">
        <i class="bi bi-wifi-off" style="color:#a5b4fc; font-size:15px;"></i>
        <span>Looks like you are offline. Check your connection.</span>
    </div>
    <script>
        (function () {
            var banner = document.getElementById('shopcalm-offline-banner');
            if (!banner) return;
            function syncOnlineState() {
                banner.style.display = navigator.onLine ? 'none' : 'inline-flex';
            }
            window.addEventListener('offline', syncOnlineState);
            window.addEventListener('online', syncOnlineState);
            syncOnlineState();
        })();
    </script>

    @stack('scripts')
</body>
</html>
