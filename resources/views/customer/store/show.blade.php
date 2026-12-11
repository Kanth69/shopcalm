@extends('layouts.customer')

@section('title', $seller->shop_name . ' Store - ' . \App\Models\Setting::get('store_name', 'ShopCalm'))
@section('meta_description', 'Shop verified products from ' . $seller->shop_name . ' at ' . \App\Models\Setting::get('store_name', 'ShopCalm') . '.')

@section('content')
<div class="container my-2 my-md-4 px-2 px-md-3 overflow-hidden">

    {{-- Seller Storefront Header --}}
    <div class="card border-0 shadow-sm rounded-4 mb-3 mb-md-4 overflow-hidden"
         style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 55%, #059669 100%); box-shadow: 0 4px 14px rgba(13, 148, 136, 0.25) !important;">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                <div class="d-flex align-items-center min-w-0 flex-grow-1 pe-1">
                    <a href="{{ route('shop') }}" class="btn rounded-circle p-0 d-flex align-items-center justify-content-center flex-shrink-0 shadow-xs me-2 me-sm-3"
                       style="width: 34px; height: 34px; color: #ffffff; background: rgba(255, 255, 255, 0.2); border: 1px solid rgba(255, 255, 255, 0.35); backdrop-filter: blur(6px);"
                       title="Back to Shop">
                        <i class="bi bi-arrow-left fs-6"></i>
                    </a>

                    <div class="bg-white rounded-3 p-1 me-2 me-sm-3 flex-shrink-0 shadow-xs d-flex align-items-center justify-content-center fw-bolder text-success"
                         style="width: 42px; height: 42px; font-size: 1.15rem;">
                        {{ strtoupper(substr($seller->shop_name, 0, 1)) }}
                    </div>

                    <div class="min-w-0 flex-grow-1 overflow-hidden">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h1 class="h5 fw-bold text-white mb-0 text-truncate" style="font-size: clamp(1rem, 3vw, 1.4rem); letter-spacing: -0.01em;">
                                {{ $seller->shop_name }}
                            </h1>
                            <span class="badge rounded-pill fw-bold text-nowrap"
                                  style="background: rgba(255, 255, 255, 0.22); color: #ffffff; font-size: 0.7rem; border: 1px solid rgba(255, 255, 255, 0.4);">
                                <i class="bi bi-patch-check-fill me-1"></i> Verified Seller
                            </span>
                            <span class="badge rounded-pill fw-bold text-nowrap"
                                  style="background: rgba(255, 255, 255, 0.16); color: #ffffff; font-size: 0.7rem;">
                                {{ number_format($products->total()) }} {{ Str::plural('Product', $products->total()) }}
                            </span>
                        </div>
                        <p class="small mb-0 mt-1 text-truncate" style="color: rgba(255, 255, 255, 0.9); font-size: 0.82rem;">
                            @if($seller->pickup_city || $seller->pickup_state)
                                <i class="bi bi-geo-alt me-1"></i>{{ collect([$seller->pickup_city, $seller->pickup_state])->filter()->implode(', ') }}
                                <span class="mx-2">•</span>
                            @endif
                            Member since {{ $seller->created_at?->format('M Y') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Store Filter Bar --}}
    <div class="card border-0 shadow-sm rounded-4 mb-3 mb-md-4">
        <div class="card-body p-2.5 p-md-3">
            <form method="GET" action="{{ route('store.show', $seller->slug) }}" class="row g-2 align-items-center">
                <div class="col-12 col-sm-4 col-md-4">
                    <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Store Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->slug }}" {{ request('category') === $cat->slug ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @if($brands->isNotEmpty())
                    <div class="col-12 col-sm-4 col-md-4">
                        <select name="brand" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Authorized Brands</option>
                            @foreach($brands as $b)
                                <option value="{{ $b->slug }}" {{ request('brand') === $b->slug ? 'selected' : '' }}>
                                    {{ $b->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-12 col-sm-4 col-md-4 ms-auto d-flex gap-2">
                    <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>Newest First</option>
                        <option value="price_asc" {{ request('sort') === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                        <option value="price_desc" {{ request('sort') === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                    </select>
                    @if(request()->hasAny(['category', 'brand', 'sort']))
                        <a href="{{ route('store.show', $seller->slug) }}" class="btn btn-sm btn-outline-secondary text-nowrap">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Skeleton Loading State --}}
    @include('components.skeleton-loader', ['count' => 8, 'type' => 'card'])

    {{-- Product Grid --}}
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-2 g-md-3 content-loaded d-none">
        @forelse($products as $product)
            <div class="col d-flex">
                @include('customer.components.product-card', ['product' => $product])
            </div>
        @empty
            <div class="col-12 text-center py-5 bg-white rounded-4 border p-4">
                <img src="{{ \App\Support\Media::stickerUrl('shopcalm-no-results.webp') }}" alt="No products found" class="mx-auto d-block mb-2" style="width: 145px; max-width: 100%; height: auto;">
                <h4 class="mt-2 fw-bold text-dark">No Products Found</h4>
                <p class="text-muted small mb-3">No active products matched your filter in {{ $seller->shop_name }}.</p>
                <a href="{{ route('store.show', $seller->slug) }}" class="btn btn-primary rounded-pill px-4 fw-semibold btn-sm">
                    View All Store Products
                </a>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($products->hasPages())
        <div class="mt-4 mt-md-5 d-flex justify-content-center content-loaded d-none">
            {{ $products->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
