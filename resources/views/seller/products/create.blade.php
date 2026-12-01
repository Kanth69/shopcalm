@extends('seller.layouts.app')

@section('content')
<div class="container-fluid px-0" style="max-width: 1000px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold text-dark mb-1">Add New Product</h2>
            <p class="text-muted small mb-0">Fill in product details, pricing, and photos. Submitted products undergo a quick ShopCalm quality review.</p>
        </div>
        <a href="{{ route('seller.products.index') }}" class="btn btn-outline-secondary btn-sm">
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

        <!-- 1. Basic Information -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-info-circle me-2 text-primary"></i> 1. Basic Product Details</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-secondary">Product Title / Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="e.g. Women Pure Cotton Printed Kurti (Blue)" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Category <span class="text-danger">*</span></label>
                        <select name="category_id" class="form-select" required>
                            <option value="">Select Category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id', $profile->category_id) == $category->id ? 'selected' : '' }}>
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
                                <option value="{{ $brand->id }}" {{ old('brand_id') == $brand->id ? 'selected' : '' }}>
                                    {{ $brand->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">SKU / Item Code (Optional)</label>
                        <input type="text" name="sku" class="form-control" value="{{ old('sku') }}" placeholder="Leave blank to auto-generate">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Product Weight (kg)</label>
                        <input type="number" step="0.01" name="weight" class="form-control" value="{{ old('weight', 0.5) }}" placeholder="e.g. 0.35">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold text-secondary">Short Description (Key Highlights)</label>
                        <input type="text" name="short_description" class="form-control" value="{{ old('short_description') }}" placeholder="e.g. 100% Breathable cotton, suitable for daily and office wear.">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold text-secondary">Detailed Description & Specifications</label>
                        <textarea name="description" rows="4" class="form-control" placeholder="Fabric details, wash care instructions, package contents...">{{ old('description') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Pricing & Commercials -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-tag me-2 text-primary"></i> 2. Pricing & Commercials</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Maximum Retail Price (MRP) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">&#8377;</span>
                            <input type="number" step="0.01" name="mrp" id="mrpInput" class="form-control" value="{{ old('mrp') }}" placeholder="999.00" required>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Selling Price (Discounted) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">&#8377;</span>
                            <input type="number" step="0.01" name="price" id="priceInput" class="form-control" value="{{ old('price') }}" placeholder="499.00" required>
                        </div>
                        <div class="form-text small text-muted">Customer pays this amount. Cannot exceed MRP.</div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Total Inventory Stock <span class="text-danger">*</span></label>
                        <input type="number" name="stock" class="form-control" value="{{ old('stock', 20) }}" min="0" required>
                    </div>
                </div>

                <!-- Earnings Estimation Card -->
                <div class="alert alert-light border mt-3 mb-0 p-3">
                    <div class="row g-2 align-items-center small">
                        <div class="col-sm-4">
                            <span class="text-muted">Platform Commission:</span>
                            <strong class="text-dark">{{ $profile->getEffectiveCommissionPercentage() }}%</strong>
                        </div>
                        <div class="col-sm-8 text-sm-end">
                            <span class="text-muted">Estimated Payout Per Unit:</span>
                            <span class="fs-6 fw-bold text-success ms-1" id="estimatedPayout">&#8377;0.00</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Size / Variant Options (Especially for Clothes & Apparel) -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-bounding-box me-2 text-primary"></i> 3. Size & Variant Inventory (For Clothes / Options)</h5>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" name="has_options" value="1" id="hasOptionsToggle" {{ old('has_options') ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold text-dark" for="hasOptionsToggle">Enable Sizes / Options</label>
                </div>
            </div>
            <div class="card-body p-4 {{ old('has_options') ? '' : 'd-none' }}" id="optionsContainer">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Option Type</label>
                    <input type="text" name="option_type" class="form-control form-control-sm" style="max-width: 250px;" value="{{ old('option_type', 'Size') }}" placeholder="e.g. Size, Color, Weight">
                </div>

                <div class="row g-3">
                    @php
                        $standardSizes = ['S', 'M', 'L', 'XL', 'XXL'];
                    @endphp
                    @foreach($standardSizes as $size)
                        <div class="col-6 col-sm-4 col-md-2">
                            <label class="form-label small text-muted">{{ $size }} Quantity</label>
                            <input type="number" name="option_stocks[{{ $size }}]" class="form-control form-control-sm" value="{{ old("option_stocks.{$size}", 0) }}" min="0">
                        </div>
                    @endforeach
                </div>
                <div class="form-text small text-muted mt-2">Enter available quantity for each size. Customers will be able to select these sizes on the product page.</div>
            </div>
        </div>

        <!-- 4. Photos Upload -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-dark fs-6"><i class="bi bi-camera me-2 text-primary"></i> 4. Product Photos</h5>
            </div>
            <div class="card-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Main Product Photo <span class="text-danger">*</span></label>
                    <input type="file" name="main_image" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                    <div class="form-text small text-muted">Upload high-resolution photo with clear lighting (preferably white or solid background). Max 5MB.</div>
                </div>
            </div>
        </div>

        <!-- 5. Replacement Policy & Submit -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_replaceable" value="1" id="isReplaceableCheck" checked>
                    <label class="form-check-label small fw-semibold text-dark" for="isReplaceableCheck">
                        Allow 7 Days Doorstep Replacement for Defective / Wrong Size Products
                    </label>
                    <input type="hidden" name="replacement_window_days" value="7">
                </div>

                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <a href="{{ route('seller.products.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4 py-2" style="background-color: var(--primary); border-color: var(--primary);">
                        Submit Product for Quality Review <i class="bi bi-arrow-right ms-1"></i>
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

    const mrpInput = document.getElementById('mrpInput');
    const priceInput = document.getElementById('priceInput');
    const estimatedPayout = document.getElementById('estimatedPayout');
    const commPct = {{ $profile->getEffectiveCommissionPercentage() }};

    function updatePayout() {
        const price = parseFloat(priceInput.value) || 0;
        if (price > 0) {
            const comm = (price * commPct) / 100;
            const payout = price - comm;
            estimatedPayout.innerHTML = '&#8377;' + payout.toFixed(2);
        } else {
            estimatedPayout.innerHTML = '&#8377;0.00';
        }
    }

    if (priceInput) {
        priceInput.addEventListener('input', updatePayout);
        updatePayout();
    }
</script>
@endpush
