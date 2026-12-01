@extends('seller.layouts.app')

@section('content')
<div class="container-fluid px-0" style="max-width: 1000px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold text-dark mb-1">Edit Product: {{ $product->name }}</h2>
            <p class="text-muted small mb-0">Update product specifications, prices, or fix review feedback.</p>
        </div>
        <a href="{{ route('seller.products.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Products
        </a>
    </div>

    <!-- If Rejected: Display Prominent Feedback Card -->
    @if($product->status === 'Rejected')
        <div class="alert alert-danger border-danger border-opacity-25 d-flex gap-3 align-items-start mb-4 p-3 shadow-sm">
            <i class="bi bi-exclamation-octagon-fill fs-3 text-danger mt-1"></i>
            <div>
                <h5 class="alert-heading fw-bold text-danger mb-1">Product Action Required</h5>
                <p class="mb-2 text-dark small">{{ $product->rejection_reason ?? 'Some details or images were rejected during quality review.' }}</p>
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

        <!-- 1. Basic Information -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-info-circle me-2 text-primary"></i> 1. Basic Product Details</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-secondary">Product Title / Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $product->name) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Category <span class="text-danger">*</span></label>
                        <select name="category_id" class="form-select" required>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Brand Name (Optional)</label>
                        <select name="brand_id" class="form-select">
                            <option value="">No Brand / Own Label</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}" {{ old('brand_id', $product->brand_id) == $brand->id ? 'selected' : '' }}>
                                    {{ $brand->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">SKU / Item Code <span class="text-danger">*</span></label>
                        <input type="text" name="sku" class="form-control" value="{{ old('sku', $product->sku) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Product Weight (kg)</label>
                        <input type="number" step="0.01" name="weight" class="form-control" value="{{ old('weight', $product->weight) }}">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold text-secondary">Short Description</label>
                        <input type="text" name="short_description" class="form-control" value="{{ old('short_description', $product->short_description) }}">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold text-secondary">Detailed Description & Specifications</label>
                        <textarea name="description" rows="4" class="form-control">{{ old('description', $product->description) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Pricing & Commercials -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-tag me-2 text-primary"></i> 2. Pricing & Inventory</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Maximum Retail Price (MRP) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">&#8377;</span>
                            <input type="number" step="0.01" name="mrp" id="mrpInput" class="form-control" value="{{ old('mrp', $product->mrp) }}" required>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Selling Price (Discounted) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">&#8377;</span>
                            <input type="number" step="0.01" name="price" id="priceInput" class="form-control" value="{{ old('price', $product->price) }}" required>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Total Inventory Stock <span class="text-danger">*</span></label>
                        <input type="number" name="stock" class="form-control" value="{{ old('stock', $product->stock) }}" min="0" required>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Size / Variant Options -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-bounding-box me-2 text-primary"></i> 3. Size & Variant Inventory</h5>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" name="has_options" value="1" id="hasOptionsToggle" {{ old('has_options', $product->has_options) ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold text-dark" for="hasOptionsToggle">Enable Sizes / Options</label>
                </div>
            </div>
            <div class="card-body p-4 {{ old('has_options', $product->has_options) ? '' : 'd-none' }}" id="optionsContainer">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Option Type</label>
                    <input type="text" name="option_type" class="form-control form-control-sm" style="max-width: 250px;" value="{{ old('option_type', $product->option_type ?? 'Size') }}">
                </div>

                <div class="row g-3">
                    @php
                        $standardSizes = ['S', 'M', 'L', 'XL', 'XXL'];
                        $existingOptions = (array) ($product->option_stocks ?? []);
                    @endphp
                    @foreach($standardSizes as $size)
                        <div class="col-6 col-sm-4 col-md-2">
                            <label class="form-label small text-muted">{{ $size }} Quantity</label>
                            <input type="number" name="option_stocks[{{ $size }}]" class="form-control form-control-sm" value="{{ old("option_stocks.{$size}", $existingOptions[$size] ?? 0) }}" min="0">
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- 4. Photos Upload -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-camera me-2 text-primary"></i> 4. Product Photos</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 align-items-center">
                    @if($product->main_image)
                        <div class="col-sm-3 col-md-2">
                            <label class="small text-muted d-block mb-1">Current Image:</label>
                            <img src="{{ asset('storage/' . $product->main_image) }}" class="rounded border img-fluid" style="max-height: 100px; object-fit: cover;">
                        </div>
                    @endif
                    <div class="col">
                        <label class="form-label small fw-semibold text-secondary">Change / Upload New Photo (Optional)</label>
                        <input type="file" name="main_image" class="form-control" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text small text-muted">Upload high-resolution photo if fixing rejection or updating imagery. Max 5MB.</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Replacement Policy & Submit -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_replaceable" value="1" id="isReplaceableCheck" {{ old('is_replaceable', $product->is_replaceable) ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold text-dark" for="isReplaceableCheck">
                        Allow 7 Days Doorstep Replacement for Defective / Wrong Size Products
                    </label>
                    <input type="hidden" name="replacement_window_days" value="7">
                </div>

                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <a href="{{ route('seller.products.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4 py-2" style="background-color: var(--primary); border-color: var(--primary);">
                        {{ $product->status === 'Rejected' ? 'Save & Re-Submit for Quality Review' : 'Save Changes' }} <i class="bi bi-check-lg ms-1"></i>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    const optionsToggle = document.getElementById('hasOptionsToggle');
    const optionsContainer = document.getElementById('optionsContainer');
    if (optionsToggle && optionsContainer) {
        optionsToggle.addEventListener('change', function() {
            if (this.checked) {
                optionsContainer.classList.remove('d-none');
            } else {
                optionsContainer.classList.add('d-none');
            }
        });
    }
</script>
@endpush
