@extends('seller.layouts.app')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold text-dark mb-1">Add New Product</h2>
            <p class="text-muted small mb-0">Upload multi-angle photos, variants, pricing, and GST details using the full ShopCalm catalog builder.</p>
        </div>
        <a href="{{ route('seller.products.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i> Back to Products
        </a>
    </div>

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

    <form action="{{ route('seller.products.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('seller.products.partials.form_fields')
    </form>
</div>
@endsection

@push('scripts')
@include('seller.products.partials.form_scripts')
@endpush
