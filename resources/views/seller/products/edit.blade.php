@extends('seller.layouts.app')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold text-dark mb-1">Edit Product: {{ $product->name }}</h2>
            <p class="text-muted small mb-0">Manage multi-angle gallery photos, variants, pricing, or fix review feedback.</p>
        </div>
        <a href="{{ route('seller.products.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i> Back to Products
        </a>
    </div>

    @if($product->status === 'Rejected')
        <div class="alert alert-danger border-danger border-opacity-25 d-flex gap-3 align-items-start mb-4 p-3 shadow-sm">
            <i class="bi bi-exclamation-octagon-fill fs-3 text-danger mt-1"></i>
            <div>
                <h5 class="alert-heading fw-bold text-danger mb-1">Product Action Required</h5>
                <p class="mb-2 text-dark small">{{ $product->rejection_reason ?? $product->latestRejectionReason?->reason ?? 'Some details or images were rejected during quality review.' }}</p>
                <div class="badge bg-danger text-white small">Editing and saving this product will automatically re-submit it for ShopCalm quality review.</div>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger py-2 px-3 mb-4">
            <strong class="d-block mb-1">Please fix the following validation errors:</strong>
            <ul class="mb-0 ps-3 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('seller.products.update', $product) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('seller.products.partials.form_fields')
    </form>
</div>
@endsection

@push('scripts')
@include('seller.products.partials.form_scripts')
@endpush
