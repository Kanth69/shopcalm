@php
    $isEdit = isset($product) && $product->exists;
    $commPct = $profile->getEffectiveCommissionPercentage();
    $sellerPalette = [
        'Black' => '#18181b', 'White' => '#ffffff', 'Blue' => '#2563eb', 'Navy Blue' => '#0f172a',
        'Sky Blue' => '#38bdf8', 'Royal Blue' => '#1d4ed8', 'Red' => '#ef4444', 'Maroon' => '#800000',
        'Crimson' => '#dc143c', 'Green' => '#16a34a', 'Dark Green' => '#14532d', 'Olive' => '#808000',
        'Teal' => '#0d9488', 'Mint' => '#10b981', 'Yellow' => '#eab308', 'Mustard' => '#ca8a04',
        'Orange' => '#ea580c', 'Coral' => '#fb7185', 'Peach' => '#fed7aa', 'Pink' => '#ec4899',
        'Rose' => '#f43f5e', 'Purple' => '#9333ea', 'Lavender' => '#c084fc', 'Violet' => '#7c3aed',
        'Brown' => '#78350f', 'Tan' => '#d2b48c', 'Beige' => '#f5f5dc', 'Cream' => '#fef3c7',
        'Grey' => '#64748b', 'Silver' => '#c0c0c0', 'Gold' => '#ffd700', 'Burgundy' => '#800020'
    ];
    $getHex = function ($name) use ($sellerPalette) {
        if (!$name) return '#cbd5e1';
        foreach ($sellerPalette as $k => $h) {
            if (strcasecmp($k, trim($name)) === 0) return $h;
        }
        return $name;
    };
@endphp

<input type="hidden" id="commissionPctVal" value="{{ $commPct }}">

<div class="row g-4">
    <!-- Left Column: Info, Pricing, Variants, Dimensions & Gallery -->
    <div class="col-lg-8">
        <!-- 1. Basic Information -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-box-seam text-primary me-2"></i>1. Basic Information</h6>
            </div>
            <div class="card-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark small">Product Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="product_name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $product->name ?? '') }}" required placeholder="e.g. Women Pure Cotton Printed Kurti (Blue)">
                    @error('name') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold text-dark small mb-0">Platform SKU Code {!! $isEdit ? '<span class="text-danger">*</span>' : '<span class="text-muted fw-normal">(Optional)</span>' !!}</label>
                            <button type="button" class="btn btn-link btn-sm text-decoration-none p-0" style="font-size: 0.75rem;" onclick="generateSellerSkuCode()">
                                <i class="bi bi-shuffle me-1"></i>Auto SKU
                            </button>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0 font-monospace">#</span>
                            <input type="text" name="sku" id="product_sku" class="form-control font-monospace border-start-0 ps-0 text-uppercase @error('sku') is-invalid @enderror"
                                   value="{{ old('sku', $product->sku ?? '') }}" {{ $isEdit ? 'required' : '' }} placeholder="Leave blank to auto-generate">
                        </div>
                        @error('sku') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small">Your Shop Internal SKU <span class="text-muted fw-normal">(Optional)</span></label>
                        <input type="text" name="seller_sku" class="form-control font-monospace text-uppercase @error('seller_sku') is-invalid @enderror"
                               value="{{ old('seller_sku', $product->seller_sku ?? '') }}" placeholder="e.g. ICS-KURTI-01">
                        <div class="form-text text-muted" style="font-size: 0.72rem;">Your shop/rack code for quick picking &amp; packing slips.</div>
                        @error('seller_sku') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold text-dark small">Short Summary (Highlights)</label>
                    <textarea name="short_description" class="form-control @error('short_description') is-invalid @enderror" rows="2"
                              placeholder="Brief 1-2 sentence highlights shown in product search &amp; listings...">{{ old('short_description', $product->short_description ?? '') }}</textarea>
                    @error('short_description') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-0">
                    <label class="form-label fw-bold text-dark small">Full Product Description &amp; Specifications</label>
                    <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="5"
                              placeholder="Product overview, styling/usage notes, care instructions...">{{ old('description', $product->description ?? '') }}</textarea>
                    @error('description') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        <!-- 2. Pricing, Commission Payout & Replacement Policy -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-currency-rupee text-primary me-2"></i>2. Pricing, Commission &amp; Replacement</h6>
                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2.5 py-1" style="font-size: 0.75rem;">
                    Commission Rate: {{ $commPct }}%
                </span>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark small">M.R.P. (Printed Rate) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">&#8377;</span>
                            <input type="number" name="mrp" id="mrpInput" step="0.01" min="0" class="form-control fw-bold @error('mrp') is-invalid @enderror"
                                   value="{{ old('mrp', $product->mrp ?? '') }}" required placeholder="999.00" oninput="calculateSellerCommissionPreview()">
                        </div>
                        @error('mrp') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark small">Selling Price <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">&#8377;</span>
                            <input type="number" name="price" id="priceInput" step="0.01" min="0" class="form-control fw-bold @error('price') is-invalid @enderror"
                                   value="{{ old('price', $product->price ?? '') }}" required placeholder="699.00" oninput="calculateSellerCommissionPreview()">
                        </div>
                        <div class="form-text text-muted" style="font-size: 0.72rem;">Cannot exceed MRP.</div>
                        @error('price') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark small">Stock Inventory <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-boxes"></i></span>
                            <input type="number" name="stock" id="seller_stock_input" min="0" class="form-control fw-bold @error('stock') is-invalid @enderror"
                                   value="{{ old('stock', $product->stock ?? 20) }}" required>
                            <span class="input-group-text bg-light text-muted small">Units</span>
                        </div>
                        @error('stock') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                </div>

                <!-- Earnings Estimation Strip -->
                <div class="mt-3 p-3 rounded-3 bg-light border d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-3 small">
                        <span class="text-muted">Customer Discount: <strong id="seller_preview_discount" class="text-primary">0% OFF</strong></span>
                        <span class="text-muted opacity-50">|</span>
                        <span class="text-muted">Platform Commission: <strong>{{ $commPct }}%</strong></span>
                    </div>
                    <div class="small">
                        <span class="text-muted">Estimated Net Payout / Unit:</span>
                        <strong class="fs-6 text-success ms-1" id="estimatedPayout">&#8377;0.00</strong>
                    </div>
                </div>

                <hr class="my-3 text-secondary opacity-25">
                @php
                    $isReplaceableChecked = old('has_submitted_form') ? old('is_replaceable') : ($isEdit ? $product->is_replaceable : true);
                @endphp
                <div class="row align-items-center g-3">
                    <div class="col-md-7">
                        <div class="form-check form-switch d-flex align-items-center gap-2 ps-0">
                            <input type="hidden" name="has_submitted_form" value="1">
                            <input class="form-check-input ms-0 mt-0" type="checkbox" name="is_replaceable" id="is_replaceable_switch" value="1"
                                   {{ $isReplaceableChecked ? 'checked' : '' }} onchange="toggleReplacementWindow(this)" style="cursor: pointer; width: 2.4rem; height: 1.25rem;">
                            <label class="form-check-label fw-bold text-dark small mb-0" for="is_replaceable_switch" style="cursor: pointer;">
                                Allow Doorstep Replacement for Defective / Wrong Size Items
                            </label>
                        </div>
                    </div>
                    <div class="col-md-5" id="replacement_window_wrapper" style="display: {{ $isReplaceableChecked ? 'block' : 'none' }};">
                        <label class="form-label fw-bold text-dark small">Replacement Window (Days)</label>
                        <div class="input-group input-group-sm">
                            <input type="number" name="replacement_window_days" min="1" max="30" class="form-control fw-bold"
                                   value="{{ old('replacement_window_days', ($product->replacement_window_days ?? 7) ?: 7) }}">
                            <span class="input-group-text bg-light text-muted">Days after delivery</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Product Sizes & Options Matrix (Exact Admin Parity) -->
        @php
            $hasOptChecked = old('has_submitted_form') ? old('has_options') : ($isEdit ? $product->has_options : false);
            $selectedOptType = old('option_type', $isEdit ? ($product->option_type ?? 'size') : 'size');
            $existingOptions = old('option_keys', []);
            $existingValues = old('option_values', []);
            if (empty($existingOptions) && $isEdit && $product->has_options && !empty($product->option_stocks)) {
                $stocksMap = is_array($product->option_stocks) ? $product->option_stocks : (json_decode($product->option_stocks, true) ?: []);
                $existingOptions = array_keys($stocksMap);
                $existingValues = array_values($stocksMap);
            }
            $existingImagesMap = ($isEdit && !empty($product->option_images))
                ? (is_array($product->option_images) ? $product->option_images : (json_decode($product->option_images, true) ?: []))
                : [];
            $isDoubleOpt = in_array($selectedOptType, ['size_color', 'waist_color']);
            $isColorType = $selectedOptType === 'color';
        @endphp
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-tag-fill text-primary me-2"></i>3. Sizes, Colors &amp; Variant Matrix</h6>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" name="has_options" id="has_options_switch" value="1"
                           {{ $hasOptChecked ? 'checked' : '' }} onchange="toggleOptionMatrix()">
                    <label class="form-check-label fw-bold small text-dark" for="has_options_switch">Enable Sizes / Colors</label>
                </div>
            </div>
            <div class="card-body p-4" id="options_matrix_section" style="{{ $hasOptChecked ? '' : 'display: none;' }}">
                <div class="row g-3 mb-3">
                    <div class="col-md-7">
                        <label class="form-label fw-bold text-dark small">Option Category / Type</label>
                        <select name="option_type" id="option_type_select" class="form-select fw-semibold" onchange="applyPresetOptions()">
                            <option value="size" {{ $selectedOptType === 'size' ? 'selected' : '' }}>Clothing Sizes Only (S, M, L, XL, XXL)</option>
                            <option value="waist" {{ $selectedOptType === 'waist' ? 'selected' : '' }}>Waist Sizes Only (28, 30, 32, 34, 36)</option>
                            <option value="color" {{ $selectedOptType === 'color' ? 'selected' : '' }}>Colors Only (Black, Blue, Red, White)</option>
                            <option value="size_color" {{ $selectedOptType === 'size_color' ? 'selected' : '' }}>Color + Clothing Size (e.g. Blue - M)</option>
                            <option value="waist_color" {{ $selectedOptType === 'waist_color' ? 'selected' : '' }}>Color + Waist Size (e.g. Blue - 32)</option>
                            <option value="custom" {{ $selectedOptType === 'custom' ? 'selected' : '' }}>Custom Options (Weight / Pack / Custom)</option>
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
                                <th style="width: 34%;">Variant Photo (Optional)</th>
                                <th style="width: 18%;">Stock</th>
                                <th class="text-center" style="width: 8%;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="options_rows">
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
                                                        <span class="opt-color-dot rounded-circle flex-shrink-0" style="width: 18px; height: 18px; background-color: {{ $getHex($cPart) }}; border: 1px solid rgba(0,0,0,0.2);"></span>
                                                        <select class="form-select form-select-sm fw-bold opt-color-part" onchange="onColorSelectChange(this)" required style="font-size: 0.8rem;">
                                                            <option value="">-- Select Color --</option>
                                                            @php $found = false; @endphp
                                                            @foreach($sellerPalette as $pColor => $pHex)
                                                                @php $isSel = strcasecmp($cPart, $pColor) === 0; if ($isSel) $found = true; @endphp
                                                                <option value="{{ $pColor }}" {{ $isSel ? 'selected' : '' }}>{{ $pColor }}</option>
                                                            @endforeach
                                                            @if(!empty($cPart) && !$found)
                                                                <option value="{{ $cPart }}" selected>{{ $cPart }}</option>
                                                            @endif
                                                            <option value="__custom__">+ Custom Color...</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <span class="text-muted fw-bold">-</span>
                                                <div style="flex: 1; min-width: 90px;">
                                                    <input type="text" class="form-control form-control-sm fw-bold opt-size-part" value="{{ $sPart }}" placeholder="Size" required oninput="syncDoubleOptionRow(this)">
                                                </div>
                                                <input type="hidden" name="option_keys[]" class="opt-combined-key" value="{{ $optKey }}">
                                            </div>
                                        @elseif($isColorType)
                                            <div style="max-width: 260px;">
                                                <div class="d-inline-flex align-items-center gap-1.5 w-100">
                                                    <span class="opt-color-dot rounded-circle flex-shrink-0" style="width: 18px; height: 18px; background-color: {{ $getHex($optKey) }}; border: 1px solid rgba(0,0,0,0.2);"></span>
                                                    <select name="option_keys[]" class="form-select form-select-sm fw-bold opt-color-select" onchange="onSingleColorSelectChange(this)" required style="font-size: 0.8rem;">
                                                        <option value="">-- Select Color --</option>
                                                        @php $found = false; @endphp
                                                        @foreach($sellerPalette as $pColor => $pHex)
                                                            @php $isSel = strcasecmp($optKey, $pColor) === 0; if ($isSel) $found = true; @endphp
                                                            <option value="{{ $pColor }}" {{ $isSel ? 'selected' : '' }}>{{ $pColor }}</option>
                                                        @endforeach
                                                        @if(!empty($optKey) && !$found)
                                                            <option value="{{ $optKey }}" selected>{{ $optKey }}</option>
                                                        @endif
                                                        <option value="__custom__">+ Custom Color...</option>
                                                    </select>
                                                </div>
                                            </div>
                                        @else
                                            <input type="text" name="option_keys[]" class="form-control form-control-sm fw-bold" value="{{ $optKey }}" required>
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
                                        <input type="number" name="option_values[]" min="0" class="form-control form-control-sm fw-bold option-qty-input"
                                               value="{{ $existingValues[$idx] ?? 0 }}" required onchange="calculateTotalStockFromOptions()">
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
                <div class="form-text text-muted" style="font-size: 0.72rem;">Variant stocks automatically sum up into Total Stock Inventory.</div>
            </div>
        </div>

        <!-- 4. Package Dimensions & GST Tax Settings -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-truck text-primary me-2"></i>4. Package Dimensions &amp; GST Tax Settings</h6>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark small">Weight (kg)</label>
                        <div class="input-group input-group-sm">
                            <input type="number" name="weight" step="0.01" min="0" class="form-control fw-bold" value="{{ old('weight', $product->weight ?? 0.50) }}">
                            <span class="input-group-text bg-light">kg</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark small">Length (cm)</label>
                        <div class="input-group input-group-sm">
                            <input type="number" name="length" step="0.01" min="0" class="form-control fw-bold" value="{{ old('length', $product->length ?? 15.00) }}">
                            <span class="input-group-text bg-light">cm</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark small">Width (cm)</label>
                        <div class="input-group input-group-sm">
                            <input type="number" name="width" step="0.01" min="0" class="form-control fw-bold" value="{{ old('width', $product->width ?? 10.00) }}">
                            <span class="input-group-text bg-light">cm</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark small">Height (cm)</label>
                        <div class="input-group input-group-sm">
                            <input type="number" name="height" step="0.01" min="0" class="form-control fw-bold" value="{{ old('height', $product->height ?? 5.00) }}">
                            <span class="input-group-text bg-light">cm</span>
                        </div>
                    </div>

                    <div class="col-md-6 mt-3">
                        <label class="form-label fw-bold text-dark small">HSN Code (GST Invoice)</label>
                        <input type="text" name="hsn_code" class="form-control form-control-sm fw-bold" value="{{ old('hsn_code', $product->hsn_code ?? '') }}" placeholder="e.g. 6109 / 4420">
                    </div>

                    <div class="col-md-6 mt-3">
                        <label class="form-label fw-bold text-dark small">GST Tax Rate (%)</label>
                        <select name="tax_rate" class="form-select form-select-sm fw-semibold">
                            <option value="18.00" {{ old('tax_rate', $product->tax_rate ?? 18.00) == 18.00 ? 'selected' : '' }}>18% GST (Standard Goods)</option>
                            <option value="12.00" {{ old('tax_rate', $product->tax_rate ?? '') == 12.00 ? 'selected' : '' }}>12% GST (Apparel &gt; &#8377;1,000 / Handicrafts)</option>
                            <option value="5.00" {{ old('tax_rate', $product->tax_rate ?? '') == 5.00 ? 'selected' : '' }}>5% GST (Apparel &lt; &#8377;1,000 / Essentials)</option>
                            <option value="28.00" {{ old('tax_rate', $product->tax_rate ?? '') == 28.00 ? 'selected' : '' }}>28% GST (Luxury Items)</option>
                            <option value="0.00" {{ old('tax_rate', $product->tax_rate ?? '') === '0.00' || ($isEdit && (float)$product->tax_rate === 0.0) ? 'selected' : '' }}>0% Exempt</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Multiple Gallery Photos (Same Flow as Admin) -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-images text-primary me-2"></i>5. Product Photo Gallery (Multiple Angles)</h6>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-2.5 py-1">1000 x 1000 px (1:1)</span>
                    @if($isEdit)
                        <span class="badge bg-light text-secondary border rounded-pill">{{ $product->galleryImages->count() }} Attached</span>
                    @endif
                </div>
            </div>
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                    <label class="form-label fw-bold text-dark small mb-0">{{ $isEdit ? 'Upload Additional Gallery Images' : 'Upload Multiple Angles & Lifestyle Photos' }}</label>
                    <select id="image_fit_mode" class="form-select form-select-sm w-auto fw-semibold" style="font-size: 0.75rem;">
                        <option value="contain" selected>Auto-Fit 1000x1000 White Square (No Cut)</option>
                        <option value="cover">Auto-Crop 1000x1000 Square</option>
                    </select>
                </div>
                <input type="file" name="gallery_images[]" id="gallery_input" class="form-control @error('gallery_images.*') is-invalid @enderror" multiple accept="image/*" onchange="previewGalleryImages(this)">
                <div class="form-text text-muted mb-3" style="font-size: 0.72rem;">Select multiple files at once. All photos are automatically standardized to 1000 x 1000 px.</div>
                @error('gallery_images.*') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror

                <div class="row g-2 mb-3" id="gallery_preview_row"></div>

                @if($isEdit && $product->galleryImages->count() > 0)
                    <div class="row g-3 mt-1">
                        @foreach($product->galleryImages as $image)
                            <div class="col-6 col-sm-4 col-md-3" id="gallery-image-{{ $image->id }}">
                                <div class="position-relative border rounded-3 overflow-hidden shadow-xs bg-white p-1">
                                    <img src="{{ \App\Support\Media::url($image->image) }}" class="w-100 rounded-2" style="height: 110px; aspect-ratio: 1/1; object-fit: contain;">
                                    <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1 rounded-circle p-0 d-flex align-items-center justify-content-center shadow"
                                            style="width: 26px; height: 26px;" onclick="deleteSellerGalleryImage({{ $image->id }})" title="Delete Image">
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

    <!-- Right Column: Category, Brand, Main Image, Video & Submit -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-tags text-primary me-2"></i>Catalog Classification</h6>
            </div>
            <div class="card-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark small">Category <span class="text-danger">*</span></label>
                    <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                        <option value="">Select Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id', $product->category_id ?? $profile->category_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold text-dark small">Brand <span class="text-muted fw-normal">(Authorized Brands Only)</span></label>
                    <select name="brand_id" id="brand_id" class="form-select @error('brand_id') is-invalid @enderror">
                        <option value="">{{ $brands->isEmpty() ? 'Own Store Label (' . $profile->shop_name . ')' : 'No Brand / Own Store Label' }}</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}" data-category-id="{{ $brand->category_id ?? '' }}" {{ old('brand_id', $product->brand_id ?? '') == $brand->id ? 'selected' : '' }}>
                                {{ $brand->name }}
                            </option>
                        @endforeach
                    </select>
                    @if($brands->isEmpty())
                        <div class="form-text small">Listed under your store identity. Third-party brands require Super Admin brand authorization.</div>
                    @endif
                    @error('brand_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="p-2.5 rounded-3 bg-light border small text-muted">
                    @if($isEdit)
                        Current Status: <strong class="text-dark">{{ str_replace('_', ' ', $product->status) }}</strong><br>
                        <span style="font-size: 0.72rem;">Updating Price/Stock applies immediately. Changing Title, Category, or Main Photo triggers QC review.</span>
                    @else
                        Review Status: <strong class="text-dark">Pending Quality Review</strong><br>
                        <span style="font-size: 0.72rem;">Your Account Manager or Super Admin will approve and publish shortly after submission.</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Primary Featured Image -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-card-image text-primary me-2"></i>Primary Photo {!! $isEdit ? '' : '<span class="text-danger">*</span>' !!}</h6>
                <span class="badge bg-light text-dark border rounded-pill" style="font-size: 0.68rem;">1000 x 1000 px</span>
            </div>
            <div class="card-body p-4 text-center">
                <input type="file" name="main_image" class="form-control @error('main_image') is-invalid @enderror" accept="image/*" onchange="previewMainImage(this)" {{ $isEdit ? '' : 'required' }}>
                <div class="form-text text-muted" style="font-size: 0.72rem;">{{ $isEdit ? 'Leave blank to keep existing photo.' : 'Required primary thumbnail shown across listings.' }}</div>
                @error('main_image') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror

                <div class="mt-3 p-3 bg-light rounded-3 border text-center">
                    @if($isEdit && $product->main_image)
                        <img id="mainImagePreview" src="{{ \App\Support\Media::url($product->main_image) }}" alt="Preview" class="img-fluid rounded-2" style="width: 160px; height: 160px; object-fit: contain; background: #fff;">
                    @else
                        <img id="mainImagePreview" src="#" alt="Preview" class="img-fluid rounded-2 d-none" style="width: 160px; height: 160px; object-fit: contain; background: #fff;">
                        <div id="mainImagePlaceholder" class="text-muted small py-2">
                            <i class="bi bi-image fs-2 d-block mb-1 text-secondary"></i>
                            <span>No Main Image Selected</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Product Video -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-youtube text-danger me-2"></i>Product Video</h6>
                <span class="badge bg-light text-muted border rounded-pill" style="font-size: 0.68rem;">Optional</span>
            </div>
            <div class="card-body p-4">
                <div class="input-group">
                    <span class="input-group-text bg-light text-danger border align-items-start pt-2"><i class="bi bi-play-circle-fill"></i></span>
                    <textarea name="video_url" rows="2" class="form-control form-control-sm @error('video_url') is-invalid @enderror"
                              placeholder="YouTube Link or Embed Code (https://youtu.be/...)">{{ old('video_url', $product->video_url ?? '') }}</textarea>
                </div>
                @error('video_url') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>
        </div>

        <!-- Submit Actions -->
        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary btn-lg rounded-pill fw-bold shadow-sm" style="background-color: var(--primary); border-color: var(--primary);">
                <i class="bi bi-check-circle me-1"></i>
                @if($isEdit)
                    {{ $product->status === 'Rejected' ? 'Save & Re-Submit for Review' : 'Save Changes' }}
                @else
                    Submit Product for Quality Review
                @endif
            </button>
            <a href="{{ route('seller.products.index') }}" class="btn btn-light rounded-pill border">Cancel</a>
        </div>
    </div>
</div>
