@extends('admin.layouts.app')

@section('header', 'Edit Product')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.products.index') }}">Products</a></li>
    <li class="breadcrumb-item active" aria-current="page">Edit {{ $product->name }}</li>
@endsection

@section('actions')
    <div class="btn-group gap-2">
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i> Back to Products
        </a>
        <a href="{{ route('admin.products.show', $product) }}" class="btn btn-outline-primary rounded-pill px-3">
            <i class="bi bi-eye me-1"></i> View Details
        </a>
    </div>
@endsection

@section('content')
<form action="{{ route('admin.products.update', $product) }}" method="POST" enctype="multipart/form-data" id="productForm">
    @csrf
    @method('PUT')

    <div class="row g-4">
        <!-- Left Column: Product Info & Pricing -->
        <div class="col-lg-8">
            <!-- 1. Basic Information -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-box-seam text-primary me-2"></i>1. Basic Information
                    </h6>
                </div>
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Product Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="product_name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $product->name) }}" required>
                        @error('name') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-dark small">SKU Code <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0 font-monospace">#</span>
                                <input type="text" name="sku" class="form-control font-monospace border-start-0 ps-0 text-uppercase @error('sku') is-invalid @enderror" value="{{ old('sku', $product->sku) }}" required>
                            </div>
                            @error('sku') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold text-dark small">Seller Internal SKU <span class="text-muted fw-normal">(3P Optional)</span></label>
                            <input type="text" name="seller_sku" class="form-control font-monospace text-uppercase @error('seller_sku') is-invalid @enderror" value="{{ old('seller_sku', $product->seller_sku) }}" placeholder="e.g. ICS-LAMP-01">
                            @error('seller_sku') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold text-dark small">Slug (URL)</label>
                            <input type="text" name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $product->slug) }}">
                            @error('slug') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Short Summary (Highlights)</label>
                        <textarea name="short_description" class="form-control @error('short_description') is-invalid @enderror" rows="2">{{ old('short_description', $product->short_description) }}</textarea>
                        @error('short_description') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-bold text-dark small">Full Product Description</label>
                        <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="5">{{ old('description', $product->description) }}</textarea>
                        @error('description') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <!-- 2. Pricing, Margin & Replacement Policy -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-currency-rupee text-primary me-2"></i>2. Pricing, Margin & Replacement Policy
                    </h6>
                    <span class="badge bg-light text-dark border fw-normal px-2.5 py-1" style="font-size:0.75rem;">
                        <i class="bi bi-shield-lock me-1 text-primary"></i> Admin Pricing & Margin
                    </span>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-dark small">M.R.P. (Strikethrough Price)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">₹</span>
                                <input type="number" name="mrp" id="admin_input_mrp" step="0.01" min="0" class="form-control fw-bold @error('mrp') is-invalid @enderror" value="{{ old('mrp', $product->mrp) }}" placeholder="e.g. 999.00" oninput="calculateAdminMarginPreview()">
                            </div>
                            <div class="form-text text-muted" style="font-size: 0.72rem;">Package printed rate (shows as strikethrough).</div>
                            @error('mrp') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-bold text-dark small">ShopCalm Selling Price <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">₹</span>
                                <input type="number" name="price" id="admin_input_price" step="0.01" min="0" class="form-control fw-bold @error('price') is-invalid @enderror" value="{{ old('price', $product->price) }}" required placeholder="e.g. 499.00" oninput="calculateAdminMarginPreview()">
                            </div>
                            <div class="form-text text-muted" style="font-size: 0.72rem;">Actual customer selling price.</div>
                            @error('price') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        @php $initSellerMode = !($isSuperAdmin ?? true) || old('seller_id', $product->seller_id); @endphp
                        <div class="col-md-3" id="costPriceFieldGroup" style="{{ $initSellerMode ? 'display: none;' : '' }}">
                            <label class="form-label fw-bold text-dark small">Purchase Cost Price (CP) @if(!$product->seller_id)<span class="text-danger" id="costPriceReqStar">*</span>@endif</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">₹</span>
                                <input type="number" name="cost_price" id="admin_input_cost" step="0.01" min="0" class="form-control @error('cost_price') is-invalid @enderror" value="{{ old('cost_price', $product->cost_price) }}" {{ !$initSellerMode ? 'required' : '' }} placeholder="e.g. 250.00" oninput="calculateAdminMarginPreview()">
                            </div>
                            <div class="form-text text-muted" style="font-size: 0.72rem;">ShopCalm 1P purchase rate (internal only).</div>
                            @error('cost_price') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-3" id="sellerCommissionFieldGroup" style="{{ $initSellerMode ? '' : 'display: none;' }}">
                            <label class="form-label fw-bold text-dark small">Seller Net Payout (Est.)</label>
                            <div class="p-2 rounded-3 bg-success bg-opacity-10 border border-success border-opacity-25 text-center">
                                <strong class="text-success fs-6" id="admin_seller_payout_est">₹0.00</strong>
                                <div class="text-muted" style="font-size: 0.68rem;" id="admin_seller_comm_label">Commission: 10%</div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-bold text-dark small">Stock Inventory <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-boxes"></i></span>
                                <input type="number" name="stock" min="0" class="form-control fw-bold @error('stock') is-invalid @enderror" value="{{ old('stock', $product->stock) }}" required placeholder="e.g. 50">
                                <span class="input-group-text bg-light text-muted small">Units</span>
                            </div>
                            <div class="form-text text-muted" style="font-size: 0.72rem;">Available quantity for dispatch.</div>
                            @error('stock') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    {{-- Live Profit & Discount Preview Strip --}}
                    <div class="mt-3 p-3 rounded-3 bg-light border d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="small text-muted">Customer Discount: <strong id="admin_preview_discount" class="text-success">0% OFF</strong></span>
                            <span class="text-muted opacity-50">|</span>
                            <span class="small text-muted">Gross Profit Margin: <strong id="admin_preview_margin" class="text-primary">₹0.00</strong></span>
                        </div>
                        <div class="small text-muted fst-italic" style="font-size: 0.72rem;">
                            <i class="bi bi-info-circle me-1"></i> Customer sees MRP scratch + Selling Price. Wholesale cost is 100% confidential.
                        </div>
                    </div>

                    {{-- Replacement Policy Settings (Product Level) --}}
                    <hr class="my-3 text-secondary opacity-25">
                    <div class="row align-items-center g-3">
                        <div class="col-md-7">
                            <div class="form-check form-switch d-flex align-items-center gap-2 ps-0">
                                <input class="form-check-input ms-0 mt-0" type="checkbox" name="is_replaceable" id="is_replaceable_switch" value="1" {{ old('is_replaceable', $product->is_replaceable) ? 'checked' : '' }} onchange="toggleReplacementWindow(this)" style="cursor: pointer; width: 2.4rem; height: 1.25rem;">
                                <label class="form-check-label fw-bold text-dark small mb-0" for="is_replaceable_switch" style="cursor: pointer;">
                                    Allow Replacement for Defective / Damaged Items (Default: OFF / No Replacement)
                                </label>
                            </div>
                            <div class="form-text text-muted mt-1 ps-1" style="font-size: 0.72rem;">
                                If OFF, item displays as <strong>Non-Returnable & Non-Replaceable</strong>. If ON, free replacement is offered for verified defects.
                            </div>
                        </div>

                        <div class="col-md-5" id="replacement_window_wrapper" style="display: {{ old('is_replaceable', $product->is_replaceable) ? 'block' : 'none' }};">
                            <label class="form-label fw-bold text-dark small">Replacement Window (Days)</label>
                            <div class="input-group input-group-sm">
                                <input type="number" name="replacement_window_days" id="replacement_window_days" min="1" max="30" class="form-control fw-bold" value="{{ old('replacement_window_days', $product->replacement_window_days ?? 7) }}" placeholder="7">
                                <span class="input-group-text bg-light text-muted">Days after delivery</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Product Options & Stock Matrix (Sizes / Colors) -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-tag-fill text-primary me-2"></i>3. Product Sizes & Options Matrix
                    </h6>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" name="has_options" id="has_options_switch" value="1" {{ old('has_options', $product->has_options) ? 'checked' : '' }} onchange="toggleOptionMatrix()">
                        <label class="form-check-label fw-bold small text-dark" for="has_options_switch">Enable Sizes / Colors</label>
                    </div>
                </div>
                <div class="card-body p-4" id="options_matrix_section" style="{{ old('has_options', $product->has_options) ? '' : 'display: none;' }}">
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label fw-bold text-dark small">Option Category / Type</label>
                            <select name="option_type" id="option_type_select" class="form-select fw-semibold" onchange="applyPresetOptions()">
                                <option value="size" {{ old('option_type', $product->option_type ?? 'size') === 'size' ? 'selected' : '' }}>👕 Clothing Sizes Only (S, M, L, XL, XXL)</option>
                                <option value="waist" {{ old('option_type', $product->option_type) === 'waist' ? 'selected' : '' }}>👖 Waist Sizes Only (28, 30, 32, 34, 36)</option>
                                <option value="color" {{ old('option_type', $product->option_type) === 'color' ? 'selected' : '' }}>🎨 Colors Only (Black, Blue, Red, White)</option>
                                <option value="size_color" {{ old('option_type', $product->option_type) === 'size_color' ? 'selected' : '' }}>👕🎨 Color + Clothing Size (e.g. Blue - S, Blue - M)</option>
                                <option value="waist_color" {{ old('option_type', $product->option_type) === 'waist_color' ? 'selected' : '' }}>👖🎨 Color + Waist Size (e.g. Blue - 30, Black - 32)</option>
                                <option value="custom" {{ old('option_type', $product->option_type) === 'custom' ? 'selected' : '' }}>➕ Custom Options</option>
                            </select>
                        </div>
                        <div class="col-md-5 d-flex align-items-end">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="addOptionRow()">
                                <i class="bi bi-plus-lg me-1"></i> Add Variant Row
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive border rounded-3 overflow-hidden mb-2">
                        <table class="table table-hover align-middle mb-0" id="options_table">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3" id="option_col_header" style="width: 40%;">Variant Value (Size / Color)</th>
                                    <th style="width: 34%;">Photo / Color Image</th>
                                    <th style="width: 18%;">Stock</th>
                                    <th class="text-center" style="width: 8%;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="options_rows">
                                @php
                                    $existingOptions = old('option_keys', []);
                                    $existingValues = old('option_values', []);
                                    if (empty($existingOptions) && $product->has_options && !empty($product->option_stocks)) {
                                        $stocksMap = is_array($product->option_stocks) ? $product->option_stocks : json_decode($product->option_stocks, true);
                                        $existingOptions = array_keys($stocksMap);
                                        $existingValues = array_values($stocksMap);
                                    }
                                    $existingImagesMap = is_array($product->option_images) ? $product->option_images : (json_decode($product->option_images ?? '{}', true) ?: []);
                                    $isDoubleOpt = in_array(old('option_type', $product->option_type), ['size_color', 'waist_color']);
                                    $isColorType = old('option_type', $product->option_type) === 'color';

                                    $adminPalette = [
                                        'Black' => '#18181b', 'White' => '#ffffff', 'Blue' => '#2563eb', 'Navy Blue' => '#0f172a',
                                        'Sky Blue' => '#38bdf8', 'Royal Blue' => '#1d4ed8', 'Red' => '#ef4444', 'Maroon' => '#800000',
                                        'Crimson' => '#dc143c', 'Green' => '#16a34a', 'Dark Green' => '#14532d', 'Olive' => '#808000',
                                        'Teal' => '#0d9488', 'Lime' => '#84cc16', 'Mint' => '#10b981', 'Yellow' => '#eab308',
                                        'Mustard' => '#ca8a04', 'Orange' => '#ea580c', 'Coral' => '#fb7185', 'Peach' => '#fed7aa',
                                        'Pink' => '#ec4899', 'Rose' => '#f43f5e', 'Purple' => '#9333ea', 'Lavender' => '#c084fc',
                                        'Violet' => '#7c3aed', 'Brown' => '#78350f', 'Tan' => '#d2b48c', 'Khaki' => '#f0e68c',
                                        'Beige' => '#f5f5dc', 'Cream' => '#fef3c7', 'Grey' => '#64748b', 'Silver' => '#c0c0c0',
                                        'Gold' => '#ffd700', 'Burgundy' => '#800020'
                                    ];
                                    $getBladeHex = function($name) use ($adminPalette) {
                                        if (!$name) return '#cbd5e1';
                                        $clean = strtolower(trim($name));
                                        foreach ($adminPalette as $k => $h) {
                                            if (strtolower($k) === $clean) return $h;
                                        }
                                        return $name;
                                    };
                                @endphp
                                @forelse($existingOptions as $idx => $optKey)
                                    @php
                                        $parts = explode(' - ', $optKey, 2);
                                        $cPart = $parts[0] ?? '';
                                        $sPart = $parts[1] ?? '';
                                        $curImg = $existingImagesMap[$optKey] ?? ($existingImagesMap[$cPart] ?? '');
                                    @endphp
                                    <tr>
                                        <td class="ps-3">
                                            @if($isDoubleOpt || str_contains($optKey, ' - '))
                                                <div class="d-flex align-items-center gap-2">
                                                    <div style="flex: 1.2; min-width: 140px;">
                                                        <div class="d-inline-flex align-items-center gap-1.5 w-100">
                                                            <span class="opt-color-dot rounded-circle flex-shrink-0" 
                                                                  style="width: 18px; height: 18px; background-color: {{ $getBladeHex($cPart) }}; border: 1px solid rgba(0,0,0,0.2) !important; box-shadow: inset 0 0 0 1px rgba(255,255,255,0.4);"></span>
                                                            <select class="form-select form-select-sm fw-bold opt-color-part" onchange="onColorSelectChange(this)" required style="font-size: 0.8rem;">
                                                                <option value="">-- Select Color --</option>
                                                                @php $found = false; @endphp
                                                                @foreach($adminPalette as $pColor => $pHex)
                                                                    @php $isSel = (strcasecmp($cPart, $pColor) === 0); if($isSel) $found = true; @endphp
                                                                    <option value="{{ $pColor }}" {{ $isSel ? 'selected' : '' }}>{{ $pColor }}</option>
                                                                @endforeach
                                                                @if(!empty($cPart) && !$found)
                                                                    <option value="{{ $cPart }}" selected>{{ $cPart }}</option>
                                                                @endif
                                                                <option value="__custom__">➕ Custom Color...</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <span class="text-muted fw-bold">-</span>
                                                    <div style="flex: 1; min-width: 90px;">
                                                        <input type="text" class="form-control form-control-sm fw-bold opt-size-part" value="{{ $sPart }}" placeholder="Size (e.g. S)" required oninput="syncDoubleOptionRow(this)">
                                                    </div>
                                                    <input type="hidden" name="option_keys[]" class="opt-combined-key" value="{{ $optKey }}">
                                                </div>
                                            @elseif($isColorType)
                                                <div style="max-width: 260px;">
                                                    <div class="d-inline-flex align-items-center gap-1.5 w-100">
                                                        <span class="opt-color-dot rounded-circle flex-shrink-0" 
                                                              style="width: 18px; height: 18px; background-color: {{ $getBladeHex($optKey) }}; border: 1px solid rgba(0,0,0,0.2) !important; box-shadow: inset 0 0 0 1px rgba(255,255,255,0.4);"></span>
                                                        <select name="option_keys[]" class="form-select form-select-sm fw-bold opt-color-select" onchange="onSingleColorSelectChange(this)" required style="font-size: 0.8rem;">
                                                            <option value="">-- Select Color --</option>
                                                            @php $found = false; @endphp
                                                            @foreach($adminPalette as $pColor => $pHex)
                                                                @php $isSel = (strcasecmp($optKey, $pColor) === 0); if($isSel) $found = true; @endphp
                                                                <option value="{{ $pColor }}" {{ $isSel ? 'selected' : '' }}>{{ $pColor }}</option>
                                                            @endforeach
                                                            @if(!empty($optKey) && !$found)
                                                                <option value="{{ $optKey }}" selected>{{ $optKey }}</option>
                                                            @endif
                                                            <option value="__custom__">➕ Custom Color...</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            @else
                                                <input type="text" name="option_keys[]" class="form-control form-control-sm fw-bold" value="{{ $optKey }}" placeholder="e.g. Size M" required>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1.5">
                                                <div class="opt-img-preview-box rounded border bg-light d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 34px; height: 34px;">
                                                    @if(!empty($curImg))
                                                        <img src="{{ \App\Support\Media::url($curImg) }}" class="w-100 h-100" style="object-fit: cover;">
                                                    @else
                                                        <i class="bi bi-image text-muted" style="font-size: 0.8rem;"></i>
                                                    @endif
                                                </div>
                                                <input type="file" name="option_image_files[]" class="form-control form-control-sm opt-img-file-input py-1 px-1.5" accept="image/*" style="font-size: 0.72rem;" onchange="previewOptionImg(this)">
                                                <input type="hidden" name="option_existing_images[]" class="opt-existing-img" value="{{ $curImg }}">
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" name="option_values[]" min="0" class="form-control form-control-sm fw-bold option-qty-input" value="{{ $existingValues[$idx] ?? 0 }}" required onchange="calculateTotalStockFromOptions()">
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger border-0 rounded-circle p-1" onclick="removeOptionRow(this)"><i class="bi bi-trash-fill"></i></button>
                                        </td>
                                    </tr>
                                @empty
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="form-text text-muted" style="font-size: 0.72rem;">Updating option stocks automatically updates the total product inventory quantity.</div>
                </div>
            </div>

            <!-- 4. Logistics Package & GST Tax Settings -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-truck text-primary me-2"></i>4. Package Dimensions & GST Tax Settings
                    </h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-dark small">Package Weight (kg)</label>
                            <div class="input-group input-group-sm">
                                <input type="number" name="weight" step="0.01" min="0" class="form-control fw-bold" value="{{ old('weight', $product->weight ?? 0.50) }}" placeholder="0.50">
                                <span class="input-group-text bg-light">kg</span>
                            </div>
                            <div class="form-text text-muted" style="font-size: 0.7rem;">Default fallback: 0.50 kg</div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-bold text-dark small">Length (cm)</label>
                            <div class="input-group input-group-sm">
                                <input type="number" name="length" step="0.01" min="0" class="form-control fw-bold" value="{{ old('length', $product->length ?? 15.00) }}" placeholder="15.00">
                                <span class="input-group-text bg-light">cm</span>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-bold text-dark small">Width (cm)</label>
                            <div class="input-group input-group-sm">
                                <input type="number" name="width" step="0.01" min="0" class="form-control fw-bold" value="{{ old('width', $product->width ?? 10.00) }}" placeholder="10.00">
                                <span class="input-group-text bg-light">cm</span>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-bold text-dark small">Height (cm)</label>
                            <div class="input-group input-group-sm">
                                <input type="number" name="height" step="0.01" min="0" class="form-control fw-bold" value="{{ old('height', $product->height ?? 5.00) }}" placeholder="5.00">
                                <span class="input-group-text bg-light">cm</span>
                            </div>
                        </div>

                        <div class="col-md-6 mt-3">
                            <label class="form-label fw-bold text-dark small">HSN Code (GST Invoice)</label>
                            <input type="text" name="hsn_code" class="form-control form-control-sm fw-bold" value="{{ old('hsn_code', $product->hsn_code) }}" placeholder="e.g. 6109 / 0801 / 8518">
                            <div class="form-text text-muted" style="font-size: 0.7rem;">Harmonized System Nomenclature code</div>
                        </div>

                        <div class="col-md-6 mt-3">
                            <label class="form-label fw-bold text-dark small">GST Tax Rate (%)</label>
                            <select name="tax_rate" class="form-select form-select-sm fw-semibold">
                                <option value="18.00" {{ old('tax_rate', $product->tax_rate ?? 18.00) == 18.00 ? 'selected' : '' }}>18% GST (Standard Goods & Electronics)</option>
                                <option value="12.00" {{ old('tax_rate', $product->tax_rate) == 12.00 ? 'selected' : '' }}>12% GST (Apparel > ₹1,000 / Handicrafts)</option>
                                <option value="5.00" {{ old('tax_rate', $product->tax_rate) == 5.00 ? 'selected' : '' }}>5% GST (Apparel < ₹1,000 / Essentials)</option>
                                <option value="28.00" {{ old('tax_rate', $product->tax_rate) == 28.00 ? 'selected' : '' }}>28% GST (Luxury Items)</option>
                                <option value="0.00" {{ old('tax_rate', $product->tax_rate) == 0.00 ? 'selected' : '' }}>0% Exempt</option>
                            </select>
                            <div class="form-text text-muted" style="font-size: 0.7rem;">Prices are GST inclusive on storefront</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Product Gallery Images -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-images text-primary me-2"></i>3. Product Photo Gallery
                    </h6>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-2.5 py-1">
                            <i class="bi bi-aspect-ratio me-1"></i> Standard: 1000 × 1000 px (1:1)
                        </span>
                        <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill small">
                            {{ $product->galleryImages->count() }} Attached
                        </span>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                        <label class="form-label fw-bold text-dark small mb-0">Upload More Gallery Images</label>
                        <select id="image_fit_mode" class="form-select form-select-sm w-auto fw-semibold" style="font-size: 0.75rem;">
                            <option value="contain" selected>Auto-Fit in 1000×1000 White Square (No Cut)</option>
                            <option value="cover">Auto-Crop 1000×1000 Square (Edge-to-Edge)</option>
                        </select>
                    </div>
                    <input type="file" name="gallery_images[]" class="form-control @error('gallery_images.*') is-invalid @enderror" multiple accept="image/*" onchange="previewGalleryImages(this)">
                    <div class="form-text text-muted mb-2" style="font-size: 0.72rem;">Recommended size: <strong>1000 × 1000 px (1:1 Square)</strong>. Any uploaded photo is automatically standardized to 1000 × 1000 px so all photos display in the exact same size.</div>
                    @error('gallery_images.*') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    <div class="row g-2 mb-3" id="gallery_preview_row"></div>

                    @if($product->galleryImages->count() > 0)
                        <div class="row g-3 mt-1">
                            @foreach($product->galleryImages as $image)
                                <div class="col-6 col-sm-4 col-md-3" id="gallery-image-{{ $image->id }}">
                                    <div class="position-relative border rounded-3 overflow-hidden shadow-xs bg-white p-1">
                                        <img src="{{ \App\Support\Media::url($image->image) }}" class="w-100 rounded-2" style="height: 120px; aspect-ratio: 1/1; object-fit: contain;">
                                        <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1 rounded-circle p-0 d-flex align-items-center justify-content-center shadow" style="width: 26px; height: 26px;" onclick="deleteGalleryImage({{ $image->id }})" title="Delete Image">
                                            <i class="bi bi-trash-fill" style="font-size: 0.7rem;"></i>
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Right Column: Categorization, Media & Flags -->
        <div class="col-lg-4">
            <!-- Organization & Status -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-tags text-primary me-2"></i>Catalog & Flags
                    </h6>
                </div>
                <div class="card-body p-4">
                    @if($isSuperAdmin ?? true)
                        @php
                            $initialProductType = old('product_type', old('seller_id', $product->seller_id) ? '3p' : '1p');
                        @endphp
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark small">Product Type <span class="text-danger">*</span></label>
                            <select name="product_type" id="admin_product_type" class="form-select" onchange="syncAdminOwnerPricingMode()">
                                <option value="1p" {{ $initialProductType === '1p' ? 'selected' : '' }}>ShopCalm Own (1P In-House)</option>
                                <option value="3p" {{ $initialProductType === '3p' ? 'selected' : '' }}>Marketplace 3P Seller</option>
                            </select>
                        </div>
                    @else
                        <input type="hidden" name="product_type" id="admin_product_type" value="3p">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark small">Product Type</label>
                            <input type="text" class="form-control bg-light" value="Marketplace 3P (Assigned Seller)" readonly>
                        </div>
                    @endif

                    <div class="mb-3" id="admin_seller_wrapper" style="{{ ($isSuperAdmin ?? true) && $initialProductType === '1p' ? 'display:none;' : '' }}">
                        <label class="form-label fw-bold text-dark small">3P Seller Store <span class="text-danger">*</span></label>
                        <select name="seller_id" id="admin_seller_select" class="form-select @error('seller_id') is-invalid @enderror" {{ !($isSuperAdmin ?? true) || (($isSuperAdmin ?? true) && $initialProductType === '3p') ? 'required' : '' }} onchange="syncAdminOwnerPricingMode()">
                            <option value="" data-commission="10">Select Seller Store</option>
                            @foreach(($sellers ?? []) as $sel)
                                <option value="{{ $sel->id }}" data-commission="{{ $sel->getEffectiveCommissionPercentage() }}" data-authorized-brands='@json($sel->authorizedBrands->pluck("id")->values())' {{ (string) old('seller_id', $product->seller_id) === (string) $sel->id ? 'selected' : '' }}>
                                    Seller: {{ $sel->shop_name }} ({{ $sel->pickup_city }})
                                </option>
                            @endforeach
                        </select>
                        @error('seller_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Category <span class="text-danger">*</span></label>
                        <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Brand <span class="text-muted fw-normal">(Optional)</span></label>
                        <select name="brand_id" id="brand_id" class="form-select @error('brand_id') is-invalid @enderror">
                            <option value="">-- Own Shop / Generic (Optional) --</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}" data-category-id="{{ $brand->category_id }}" {{ old('brand_id', $product->brand_id) == $brand->id ? 'selected' : '' }}>
                                    {{ $brand->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('brand_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Publish Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="Active" {{ old('status', $product->status) === 'Active' ? 'selected' : '' }}>Active (Visible in Store)</option>
                            <option value="Inactive" {{ old('status', $product->status) === 'Inactive' ? 'selected' : '' }}>Inactive (Hidden)</option>
                        </select>
                        @error('status') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    <hr class="my-3">

                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="featured" id="featured" value="1" {{ old('featured', $product->featured) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold text-dark small" for="featured">
                            <i class="bi bi-star-fill text-warning me-1"></i>Featured Product
                        </label>
                    </div>

                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" name="trending" id="trending" value="1" {{ old('trending', $product->trending) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold text-dark small" for="trending">
                            <i class="bi bi-graph-up-arrow text-primary me-1"></i>Trending Product
                        </label>
                    </div>
                </div>
            </div>

            <!-- Primary Featured Image -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-card-image text-primary me-2"></i>Primary Product Image
                    </h6>
                    <span class="badge bg-light text-dark border rounded-pill" style="font-size: 0.68rem;">1000 × 1000 px</span>
                </div>
                <div class="card-body p-4 text-center">
                    <input type="file" name="main_image" class="form-control @error('main_image') is-invalid @enderror" accept="image/*" onchange="previewMainImage(this)">
                    <div class="form-text text-muted" style="font-size: 0.72rem;">Standard size: <strong>1000 × 1000 px (1:1 Square)</strong>. Leave empty to keep existing main image.</div>
                    @error('main_image') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror

                    <div class="mt-3 p-3 bg-light rounded-3 border text-center">
                        <img id="mainImagePreview" src="{{ \App\Support\Media::url($product->main_image) }}" alt="Preview" class="img-fluid rounded-2" style="width: 160px; height: 160px; object-fit: contain; background: #fff;">
                    </div>
                </div>
            </div>

            <!-- Product Video (YouTube) -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-youtube text-danger me-2"></i>Product Video (Link or Embed)
                    </h6>
                    <span class="badge bg-light text-muted border rounded-pill" style="font-size: 0.68rem;">Optional</span>
                </div>
                <div class="card-body p-4">
                    <div class="input-group">
                        <span class="input-group-text bg-light text-danger border align-items-start pt-2"><i class="bi bi-play-circle-fill"></i></span>
                        <textarea name="video_url" rows="2" class="form-control form-control-sm @error('video_url') is-invalid @enderror" 
                                  placeholder="Paste YouTube Link or Embed Code (e.g. https://youtu.be/... or <iframe ...>)">{{ old('video_url', $product->video_url) }}</textarea>
                    </div>
                    <div class="form-text text-muted" style="font-size: 0.72rem;">Paste a YouTube Link (watch/youtu.be/shorts) or full <strong>Embed Code</strong> (&lt;iframe...&gt;).</div>
                    @error('video_url') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary rounded-pill btn-lg fw-bold shadow-sm">
                    <i class="bi bi-check-circle me-1"></i> Update Product
                </button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-light rounded-pill border">Cancel</a>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function standardizeImageTo1000Square(file) {
        return new Promise((resolve) => {
            if (!file || !file.type.startsWith('image/')) {
                resolve({ file, dataUrl: '' });
                return;
            }
            const mode = document.getElementById('image_fit_mode')?.value || 'contain';
            const reader = new FileReader();
            reader.onload = function(evt) {
                const img = new Image();
                img.onload = function() {
                    const TARGET = 1000;
                    const canvas = document.createElement('canvas');
                    canvas.width = TARGET;
                    canvas.height = TARGET;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#FFFFFF';
                    ctx.fillRect(0, 0, TARGET, TARGET);

                    if (mode === 'cover') {
                        const scale = Math.max(TARGET / img.width, TARGET / img.height);
                        const w = img.width * scale;
                        const h = img.height * scale;
                        const x = (TARGET - w) / 2;
                        const y = (TARGET - h) / 2;
                        ctx.drawImage(img, x, y, w, h);
                    } else {
                        const pad = 20;
                        const avail = TARGET - (pad * 2);
                        const scale = Math.min(avail / img.width, avail / img.height);
                        const w = img.width * scale;
                        const h = img.height * scale;
                        const x = (TARGET - w) / 2;
                        const y = (TARGET - h) / 2;
                        ctx.drawImage(img, x, y, w, h);
                    }

                    const dataUrl = canvas.toDataURL('image/jpeg', 0.92);
                    canvas.toBlob((blob) => {
                        if (!blob) {
                            resolve({ file, dataUrl });
                            return;
                        }
                        const cleanName = file.name.replace(/\.[^/.]+$/, '') + '_1000x1000.jpg';
                        const newFile = new File([blob], cleanName, { type: 'image/jpeg', lastModified: Date.now() });
                        resolve({ file: newFile, dataUrl });
                    }, 'image/jpeg', 0.92);
                };
                img.onerror = () => resolve({ file, dataUrl: evt.target.result });
                img.src = evt.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    async function previewMainImage(input) {
        if (input.files && input.files[0]) {
            const res = await standardizeImageTo1000Square(input.files[0]);
            if (typeof DataTransfer !== 'undefined' && res.file) {
                const dt = new DataTransfer();
                dt.items.add(res.file);
                input.files = dt.files;
            }
            const preview = document.getElementById('mainImagePreview');
            if (preview && res.dataUrl) {
                preview.src = res.dataUrl;
            }
        }
    }

    async function previewGalleryImages(input) {
        const container = document.getElementById('gallery_preview_row');
        if (!container) return;
        container.innerHTML = '';
        if (input.files && input.files.length > 0) {
            const filesArr = Array.from(input.files);
            const dt = typeof DataTransfer !== 'undefined' ? new DataTransfer() : null;
            for (const f of filesArr) {
                const res = await standardizeImageTo1000Square(f);
                if (dt && res.file) dt.items.add(res.file);
                const col = document.createElement('div');
                col.className = 'col-4 col-sm-3';
                col.innerHTML = `
                    <div class="border rounded-3 p-1 bg-white text-center position-relative">
                        <img src="${res.dataUrl}" class="img-fluid rounded-2" style="height: 80px; width: 100%; aspect-ratio: 1/1; object-fit: contain;">
                        <span class="badge bg-primary position-absolute bottom-0 start-0 m-1" style="font-size: 0.62rem;">1000×1000</span>
                    </div>
                `;
                container.appendChild(col);
            }
            if (dt) input.files = dt.files;
        }
    }

    function deleteGalleryImage(id) {
        Swal.fire({
            title: 'Delete this image?',
            text: "Are you sure you want to remove this gallery image?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, Delete',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/admin/products/gallery/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    const el = document.getElementById(`gallery-image-${id}`);
                    if (el) {
                        el.style.transition = 'all 0.3s ease';
                        el.style.opacity = '0';
                        setTimeout(() => el.remove(), 300);
                    }
                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted',
                        text: 'Gallery image removed successfully.',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2500
                    });
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to delete gallery image.',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });
                });
            }
        });
    }

    function toggleOptionMatrix() {
        const sw = document.getElementById('has_options_switch');
        const sec = document.getElementById('options_matrix_section');
        if (sw && sec) {
            const enabled = sw.checked;
            sec.style.display = enabled ? 'block' : 'none';
            sec.querySelectorAll('input, select, textarea').forEach(el => {
                el.disabled = !enabled;
            });
            if (enabled && document.querySelectorAll('#options_rows tr').length === 0) {
                applyPresetOptions();
            }
        }
    }

    const ADMIN_COLOR_PALETTE = [
        { name: 'Black', hex: '#18181b' },
        { name: 'White', hex: '#ffffff' },
        { name: 'Blue', hex: '#2563eb' },
        { name: 'Navy Blue', hex: '#0f172a' },
        { name: 'Sky Blue', hex: '#38bdf8' },
        { name: 'Royal Blue', hex: '#1d4ed8' },
        { name: 'Red', hex: '#ef4444' },
        { name: 'Maroon', hex: '#800000' },
        { name: 'Crimson', hex: '#dc143c' },
        { name: 'Green', hex: '#16a34a' },
        { name: 'Dark Green', hex: '#14532d' },
        { name: 'Olive', hex: '#808000' },
        { name: 'Teal', hex: '#0d9488' },
        { name: 'Lime', hex: '#84cc16' },
        { name: 'Mint', hex: '#10b981' },
        { name: 'Yellow', hex: '#eab308' },
        { name: 'Mustard', hex: '#ca8a04' },
        { name: 'Orange', hex: '#ea580c' },
        { name: 'Coral', hex: '#fb7185' },
        { name: 'Peach', hex: '#fed7aa' },
        { name: 'Pink', hex: '#ec4899' },
        { name: 'Rose', hex: '#f43f5e' },
        { name: 'Purple', hex: '#9333ea' },
        { name: 'Lavender', hex: '#c084fc' },
        { name: 'Violet', hex: '#7c3aed' },
        { name: 'Brown', hex: '#78350f' },
        { name: 'Tan', hex: '#d2b48c' },
        { name: 'Khaki', hex: '#f0e68c' },
        { name: 'Beige', hex: '#f5f5dc' },
        { name: 'Cream', hex: '#fef3c7' },
        { name: 'Grey', hex: '#64748b' },
        { name: 'Silver', hex: '#c0c0c0' },
        { name: 'Gold', hex: '#ffd700' },
        { name: 'Burgundy', hex: '#800020' }
    ];

    function getAdminColorHex(name) {
        if (!name) return '#cbd5e1';
        const clean = name.trim().toLowerCase();
        const found = ADMIN_COLOR_PALETTE.find(c => c.name.toLowerCase() === clean);
        if (found) return found.hex;
        return clean;
    }

    function buildColorSelectHtml(selectedColor, className, onChangeHandler, inputName = '') {
        const currentColor = (selectedColor || '').trim();
        let optionsHtml = `<option value="">-- Select Color --</option>`;
        let isFound = false;

        ADMIN_COLOR_PALETTE.forEach(c => {
            const isSel = (currentColor && c.name.toLowerCase() === currentColor.toLowerCase());
            if (isSel) isFound = true;
            optionsHtml += `<option value="${c.name}" ${isSel ? 'selected' : ''}>${c.name}</option>`;
        });

        if (currentColor && !isFound) {
            optionsHtml += `<option value="${currentColor}" selected>${currentColor}</option>`;
        }

        optionsHtml += `<option value="__custom__">➕ Custom Color...</option>`;

        const hex = getAdminColorHex(currentColor);
        const nameAttr = inputName ? `name="${inputName}"` : '';

        return `
            <div class="d-inline-flex align-items-center gap-1.5 w-100">
                <span class="opt-color-dot rounded-circle flex-shrink-0" 
                      style="width: 18px; height: 18px; background-color: ${hex}; border: 1px solid rgba(0,0,0,0.2) !important; box-shadow: inset 0 0 0 1px rgba(255,255,255,0.4);"></span>
                <select ${nameAttr} class="form-select form-select-sm fw-bold ${className}" onchange="${onChangeHandler}" required style="font-size: 0.8rem;">
                    ${optionsHtml}
                </select>
            </div>
        `;
    }

    function onColorSelectChange(selectEl) {
        if (selectEl.value === '__custom__') {
            const customName = prompt('Enter custom color name (e.g. Rose Gold, Charcoal):');
            if (customName && customName.trim()) {
                const trimmed = customName.trim();
                let opt = Array.from(selectEl.options).find(o => o.value.toLowerCase() === trimmed.toLowerCase());
                if (!opt) {
                    opt = new Option(trimmed, trimmed, true, true);
                    selectEl.insertBefore(opt, selectEl.options[selectEl.options.length - 1]);
                } else {
                    opt.selected = true;
                }
                selectEl.value = trimmed;
            } else {
                selectEl.value = '';
            }
        }

        const dot = selectEl.closest('.d-inline-flex')?.querySelector('.opt-color-dot');
        if (dot) {
            dot.style.backgroundColor = getAdminColorHex(selectEl.value);
        }
        syncDoubleOptionRow(selectEl);
    }

    function onSingleColorSelectChange(selectEl) {
        if (selectEl.value === '__custom__') {
            const customName = prompt('Enter custom color name (e.g. Rose Gold, Charcoal):');
            if (customName && customName.trim()) {
                const trimmed = customName.trim();
                let opt = Array.from(selectEl.options).find(o => o.value.toLowerCase() === trimmed.toLowerCase());
                if (!opt) {
                    opt = new Option(trimmed, trimmed, true, true);
                    selectEl.insertBefore(opt, selectEl.options[selectEl.options.length - 1]);
                } else {
                    opt.selected = true;
                }
                selectEl.value = trimmed;
            } else {
                selectEl.value = '';
            }
        }

        const dot = selectEl.closest('.d-inline-flex')?.querySelector('.opt-color-dot');
        if (dot) {
            dot.style.backgroundColor = getAdminColorHex(selectEl.value);
        }
    }

    function isDoubleVariantType(type) {
        return type === 'size_color' || type === 'waist_color';
    }

    function syncDoubleOptionRow(el) {
        const tr = el.closest('tr');
        if (!tr) return;
        const c = (tr.querySelector('.opt-color-part')?.value || '').trim();
        const s = (tr.querySelector('.opt-size-part')?.value || '').trim();
        const hidden = tr.querySelector('.opt-combined-key');
        if (hidden) {
            hidden.value = (c && s) ? `${c} - ${s}` : (c || s);
        }
    }

    function previewOptionImg(input) {
        const tr = input.closest('tr');
        if (!tr) return;
        const box = tr.querySelector('.opt-img-preview-box');
        if (!box) return;

        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                box.innerHTML = `<img src="${e.target.result}" class="w-100 h-100" style="object-fit: cover;">`;
            };
            reader.readAsDataURL(input.files[0]);
        } else {
            box.innerHTML = `<i class="bi bi-image text-muted" style="font-size: 0.8rem;"></i>`;
        }
    }

    function buildOptionRowHtml(type, key, qty, existingImg = '') {
        const imgPreview = existingImg 
            ? `<img src="/storage/${existingImg}" class="w-100 h-100" style="object-fit: cover;">`
            : `<i class="bi bi-image text-muted" style="font-size: 0.8rem;"></i>`;

        const photoCell = `
            <td>
                <div class="d-flex align-items-center gap-1.5">
                    <div class="opt-img-preview-box rounded border bg-light d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 34px; height: 34px;">
                        ${imgPreview}
                    </div>
                    <input type="file" name="option_image_files[]" class="form-control form-control-sm opt-img-file-input py-1 px-1.5" accept="image/*" style="font-size: 0.72rem;" onchange="previewOptionImg(this)">
                    <input type="hidden" name="option_existing_images[]" class="opt-existing-img" value="${existingImg}">
                </div>
            </td>
        `;

        if (isDoubleVariantType(type)) {
            const parts = (key || '').split(' - ');
            const colorVal = parts[0] || '';
            const sizeVal = parts[1] || '';
            const sizePlaceholder = type === 'waist_color' ? 'Waist (e.g. 32)' : 'Size (e.g. M)';
            const combined = (colorVal && sizeVal) ? `${colorVal} - ${sizeVal}` : key;
            const colorSelectHtml = buildColorSelectHtml(colorVal, 'opt-color-part', 'onColorSelectChange(this)');
            return `
                <td class="ps-3">
                    <div class="d-flex align-items-center gap-2">
                        <div style="flex: 1.2; min-width: 140px;">
                            ${colorSelectHtml}
                        </div>
                        <span class="text-muted fw-bold">-</span>
                        <div style="flex: 1; min-width: 90px;">
                            <input type="text" class="form-control form-control-sm fw-bold opt-size-part" value="${sizeVal}" placeholder="${sizePlaceholder}" required oninput="syncDoubleOptionRow(this)">
                        </div>
                        <input type="hidden" name="option_keys[]" class="opt-combined-key" value="${combined}">
                    </div>
                </td>
                ${photoCell}
                <td>
                    <input type="number" name="option_values[]" min="0" class="form-control form-control-sm fw-bold option-qty-input" value="${qty}" required onchange="calculateTotalStockFromOptions()">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger border-0 rounded-circle p-1" onclick="removeOptionRow(this)"><i class="bi bi-trash-fill"></i></button>
                </td>
            `;
        }

        if (type === 'color') {
            const colorSelectHtml = buildColorSelectHtml(key, 'opt-color-select', 'onSingleColorSelectChange(this)', 'option_keys[]');
            return `
                <td class="ps-3">
                    <div style="max-width: 260px;">
                        ${colorSelectHtml}
                    </div>
                </td>
                ${photoCell}
                <td>
                    <input type="number" name="option_values[]" min="0" class="form-control form-control-sm fw-bold option-qty-input" value="${qty}" required onchange="calculateTotalStockFromOptions()">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger border-0 rounded-circle p-1" onclick="removeOptionRow(this)"><i class="bi bi-trash-fill"></i></button>
                </td>
            `;
        }

        return `
            <td class="ps-3">
                <input type="text" name="option_keys[]" class="form-control form-control-sm fw-bold" value="${key}" placeholder="e.g. Size M" required>
            </td>
            ${photoCell}
            <td>
                <input type="number" name="option_values[]" min="0" class="form-control form-control-sm fw-bold option-qty-input" value="${qty}" required onchange="calculateTotalStockFromOptions()">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger border-0 rounded-circle p-1" onclick="removeOptionRow(this)"><i class="bi bi-trash-fill"></i></button>
            </td>
        `;
    }

    function applyPresetOptions() {
        const type = document.getElementById('option_type_select').value;
        const tbody = document.getElementById('options_rows');
        const colHeader = document.getElementById('option_col_header');
        if (!tbody) return;
        if (colHeader) {
            colHeader.textContent = isDoubleVariantType(type) ? 'Color & Size Combination' : 'Variant Value (Size / Color)';
        }
        
        let presets = [];
        if (type === 'size') {
            presets = [
                { key: 'S', qty: 5 },
                { key: 'M', qty: 20 },
                { key: 'L', qty: 15 },
                { key: 'XL', qty: 10 }
            ];
        } else if (type === 'waist') {
            presets = [
                { key: '28', qty: 5 },
                { key: '30', qty: 10 },
                { key: '32', qty: 15 },
                { key: '34', qty: 10 },
                { key: '36', qty: 5 }
            ];
        } else if (type === 'color') {
            presets = [
                { key: 'Black', qty: 20 },
                { key: 'Blue', qty: 15 },
                { key: 'White', qty: 10 }
            ];
        } else if (type === 'size_color') {
            presets = [
                { key: 'Blue - S', qty: 10 },
                { key: 'Blue - M', qty: 15 },
                { key: 'Blue - L', qty: 12 },
                { key: 'Blue - XL', qty: 8 },
                { key: 'Black - S', qty: 10 },
                { key: 'Black - M', qty: 15 },
                { key: 'Black - L', qty: 12 },
                { key: 'Black - XL', qty: 8 }
            ];
        } else if (type === 'waist_color') {
            presets = [
                { key: 'Blue - 30', qty: 10 },
                { key: 'Blue - 32', qty: 15 },
                { key: 'Blue - 34', qty: 10 },
                { key: 'Black - 30', qty: 10 },
                { key: 'Black - 32', qty: 15 },
                { key: 'Black - 34', qty: 10 }
            ];
        } else {
            presets = [{ key: 'Option 1', qty: 10 }];
        }

        tbody.innerHTML = '';
        presets.forEach(p => {
            const tr = document.createElement('tr');
            tr.innerHTML = buildOptionRowHtml(type, p.key, p.qty);
            tbody.appendChild(tr);
        });
        calculateTotalStockFromOptions();
    }

    function addOptionRow() {
        const tbody = document.getElementById('options_rows');
        const type = document.getElementById('option_type_select')?.value || 'size';
        if (!tbody) return;
        const tr = document.createElement('tr');
        tr.innerHTML = buildOptionRowHtml(type, '', 10);
        tbody.appendChild(tr);
        calculateTotalStockFromOptions();
    }

    function removeOptionRow(btn) {
        const tr = btn.closest('tr');
        if (tr) {
            tr.remove();
            calculateTotalStockFromOptions();
        }
    }

    function calculateTotalStockFromOptions() {
        const sw = document.getElementById('has_options_switch');
        if (sw && sw.checked) {
            let total = 0;
            document.querySelectorAll('.option-qty-input').forEach(inp => {
                total += parseInt(inp.value) || 0;
            });
            const stockInput = document.querySelector('input[name="stock"]');
            if (stockInput) {
                stockInput.value = total;
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const categorySelect = document.getElementById('category_id');
        if (categorySelect) categorySelect.addEventListener('change', updateAdminBrands);
        syncAdminOwnerPricingMode();
        toggleOptionMatrix();
    });

    function updateAdminBrands() {
        const categorySelect = document.getElementById('category_id');
        const brandSelect = document.getElementById('brand_id');
        const typeEl = document.getElementById('admin_product_type');
        const sel = document.getElementById('admin_seller_select');
        if (!categorySelect || !brandSelect) return;

        const isSuper = {{ ($isSuperAdmin ?? true) ? 'true' : 'false' }};
        const is3P = !isSuper || (typeEl && typeEl.value === '3p');
        let authorizedIds = [];
        if (is3P && sel && sel.value !== '') {
            try {
                authorizedIds = JSON.parse(sel.selectedOptions?.[0]?.dataset?.authorizedBrands || '[]').map(Number);
            } catch (e) {
                authorizedIds = [];
            }
        }

        const selectedCategoryId = categorySelect.value;
        Array.from(brandSelect.options).forEach(option => {
            if (option.value === '') return;
            const catMatch = !selectedCategoryId || option.getAttribute('data-category-id') === selectedCategoryId;
            const sellerMatch = !is3P || authorizedIds.includes(parseInt(option.value, 10));
            const allowed = catMatch && sellerMatch;
            option.style.display = allowed ? '' : 'none';
            option.disabled = !allowed;
            if (!allowed && brandSelect.value === option.value) {
                brandSelect.value = '';
            }
        });
    }

    function syncAdminOwnerPricingMode() {
        const typeEl = document.getElementById('admin_product_type');
        const selWrapper = document.getElementById('admin_seller_wrapper');
        const sel = document.getElementById('admin_seller_select');
        const isSuper = {{ ($isSuperAdmin ?? true) ? 'true' : 'false' }};
        const is3P = !isSuper || (typeEl && typeEl.value === '3p');

        if (isSuper && selWrapper) {
            selWrapper.style.display = is3P ? '' : 'none';
        }
        if (sel) {
            sel.required = is3P;
            if (isSuper && !is3P) {
                sel.value = '';
            }
        }

        const cpGroup = document.getElementById('costPriceFieldGroup');
        const commGroup = document.getElementById('sellerCommissionFieldGroup');
        const cp = document.getElementById('admin_input_cost');
        const star = document.getElementById('costPriceReqStar');

        if (cpGroup) cpGroup.style.display = is3P ? 'none' : '';
        if (commGroup) commGroup.style.display = is3P ? '' : 'none';
        if (cp) cp.required = !is3P;
        if (star) star.style.display = is3P ? 'none' : '';
        updateAdminBrands();
        calculateAdminMarginPreview();
    }

    function toggleReplacementWindow(checkbox) {
        const wrapper = document.getElementById('replacement_window_wrapper');
        if (wrapper) {
            wrapper.style.display = checkbox.checked ? 'block' : 'none';
        }
    }

    function calculateAdminMarginPreview() {
        const mrp = parseFloat(document.getElementById('admin_input_mrp')?.value || 0);
        const price = parseFloat(document.getElementById('admin_input_price')?.value || 0);
        const cost = parseFloat(document.getElementById('admin_input_cost')?.value || 0);

        const discountElem = document.getElementById('admin_preview_discount');
        const marginElem = document.getElementById('admin_preview_margin');
        const payoutElem = document.getElementById('admin_seller_payout_est');
        const commLabelElem = document.getElementById('admin_seller_comm_label');

        const sel = document.getElementById('admin_seller_select');
        const commPct = parseFloat(sel?.selectedOptions?.[0]?.dataset?.commission || 10);

        if (discountElem) {
            if (mrp > price && mrp > 0) {
                const pct = Math.round(((mrp - price) / mrp) * 100);
                discountElem.textContent = pct + '% OFF';
            } else {
                discountElem.textContent = '0% OFF';
            }
        }

        if (payoutElem) {
            const net = price > 0 ? price - ((price * commPct) / 100) : 0;
            payoutElem.textContent = '₹' + net.toFixed(2);
            if (commLabelElem) commLabelElem.textContent = 'Commission: ' + commPct + '%';
        }

        if (marginElem) {
            const isSuper = {{ ($isSuperAdmin ?? true) ? 'true' : 'false' }};
            const isSellerMode = !isSuper || (sel && sel.value !== '');
            if (isSellerMode) {
                const commAmt = price > 0 ? ((price * commPct) / 100).toFixed(2) : '0.00';
                marginElem.textContent = 'Platform Fee: ₹' + commAmt + ' (' + commPct + '%)';
            } else if (price > cost && cost > 0) {
                const margin = (price - cost).toFixed(2);
                const marginPct = Math.round(((price - cost) / price) * 100);
                marginElem.textContent = '₹' + margin + ' (' + marginPct + '%)';
            } else {
                marginElem.textContent = '₹0.00';
            }
        }
    }
</script>
@endpush
@endsection
