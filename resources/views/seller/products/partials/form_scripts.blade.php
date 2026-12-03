<script>
    function generateSellerSkuCode() {
        const nameEl = document.getElementById('product_name');
        const skuEl = document.getElementById('product_sku');
        if (!skuEl) return;
        const raw = (nameEl?.value || '').trim().replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
        const prefix = (raw.substring(0, 3) || 'PRD').padEnd(3, 'X');
        const randNum = Math.floor(1000 + Math.random() * 9000);
        skuEl.value = `SC-${prefix}-${randNum}`;
    }

    function standardizeImageTo1000Square(file) {
        return new Promise((resolve) => {
            if (!file || !file.type.startsWith('image/')) {
                resolve({ file, dataUrl: '' });
                return;
            }
            const mode = document.getElementById('image_fit_mode')?.value || 'contain';
            const reader = new FileReader();
            reader.onload = function (evt) {
                const img = new Image();
                img.onload = function () {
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
                        ctx.drawImage(img, (TARGET - w) / 2, (TARGET - h) / 2, w, h);
                    } else {
                        const pad = 20;
                        const avail = TARGET - (pad * 2);
                        const scale = Math.min(avail / img.width, avail / img.height);
                        const w = img.width * scale;
                        const h = img.height * scale;
                        ctx.drawImage(img, (TARGET - w) / 2, (TARGET - h) / 2, w, h);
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
            const placeholder = document.getElementById('mainImagePlaceholder');
            if (preview && res.dataUrl) {
                preview.src = res.dataUrl;
                preview.classList.remove('d-none');
            }
            if (placeholder) placeholder.classList.add('d-none');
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
                        <span class="badge bg-primary position-absolute bottom-0 start-0 m-1" style="font-size: 0.62rem;">1000x1000</span>
                    </div>
                `;
                container.appendChild(col);
            }
            if (dt) input.files = dt.files;
        }
    }

    function deleteSellerGalleryImage(id) {
        const doDelete = () => {
            fetch(`/seller/products/gallery/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                }
            })
            .then(r => {
                if (!r.ok) throw new Error('Delete failed');
                return r.json();
            })
            .then(() => {
                const el = document.getElementById(`gallery-image-${id}`);
                if (el) {
                    el.style.transition = 'all 0.25s ease';
                    el.style.opacity = '0';
                    setTimeout(() => el.remove(), 250);
                }
                if (window.Swal) {
                    Swal.fire({ icon: 'success', title: 'Deleted', text: 'Gallery image removed.', toast: true, position: 'top-end', showConfirmButton: false, timer: 2500 });
                }
            })
            .catch(() => {
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'Error', text: 'Failed to delete gallery image.', toast: true, position: 'top-end', showConfirmButton: false, timer: 3000 });
                }
            });
        };

        if (window.Swal) {
            Swal.fire({
                title: 'Delete this photo?',
                text: 'This gallery angle will be permanently removed.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, Delete',
                cancelButtonText: 'Cancel'
            }).then((res) => { if (res.isConfirmed) doDelete(); });
        } else if (confirm('Delete this gallery image?')) {
            doDelete();
        }
    }

    const SELLER_COLOR_PALETTE = [
        { name: 'Black', hex: '#18181b' }, { name: 'White', hex: '#ffffff' },
        { name: 'Blue', hex: '#2563eb' }, { name: 'Navy Blue', hex: '#0f172a' },
        { name: 'Sky Blue', hex: '#38bdf8' }, { name: 'Royal Blue', hex: '#1d4ed8' },
        { name: 'Red', hex: '#ef4444' }, { name: 'Maroon', hex: '#800000' },
        { name: 'Crimson', hex: '#dc143c' }, { name: 'Green', hex: '#16a34a' },
        { name: 'Dark Green', hex: '#14532d' }, { name: 'Olive', hex: '#808000' },
        { name: 'Teal', hex: '#0d9488' }, { name: 'Mint', hex: '#10b981' },
        { name: 'Yellow', hex: '#eab308' }, { name: 'Mustard', hex: '#ca8a04' },
        { name: 'Orange', hex: '#ea580c' }, { name: 'Coral', hex: '#fb7185' },
        { name: 'Peach', hex: '#fed7aa' }, { name: 'Pink', hex: '#ec4899' },
        { name: 'Rose', hex: '#f43f5e' }, { name: 'Purple', hex: '#9333ea' },
        { name: 'Lavender', hex: '#c084fc' }, { name: 'Violet', hex: '#7c3aed' },
        { name: 'Brown', hex: '#78350f' }, { name: 'Tan', hex: '#d2b48c' },
        { name: 'Beige', hex: '#f5f5dc' }, { name: 'Cream', hex: '#fef3c7' },
        { name: 'Grey', hex: '#64748b' }, { name: 'Silver', hex: '#c0c0c0' },
        { name: 'Gold', hex: '#ffd700' }, { name: 'Burgundy', hex: '#800020' }
    ];

    function getSellerColorHex(name) {
        if (!name) return '#cbd5e1';
        const clean = name.trim().toLowerCase();
        const found = SELLER_COLOR_PALETTE.find(c => c.name.toLowerCase() === clean);
        return found ? found.hex : clean;
    }

    function buildColorSelectHtml(selectedColor, className, onChangeHandler, inputName = '') {
        const currentColor = (selectedColor || '').trim();
        let optionsHtml = `<option value="">-- Select Color --</option>`;
        let isFound = false;

        SELLER_COLOR_PALETTE.forEach(c => {
            const isSel = currentColor && c.name.toLowerCase() === currentColor.toLowerCase();
            if (isSel) isFound = true;
            optionsHtml += `<option value="${c.name}" ${isSel ? 'selected' : ''}>${c.name}</option>`;
        });
        if (currentColor && !isFound) {
            optionsHtml += `<option value="${currentColor}" selected>${currentColor}</option>`;
        }
        optionsHtml += `<option value="__custom__">+ Custom Color...</option>`;

        const hex = getSellerColorHex(currentColor);
        const nameAttr = inputName ? `name="${inputName}"` : '';

        return `
            <div class="d-inline-flex align-items-center gap-1.5 w-100">
                <span class="opt-color-dot rounded-circle flex-shrink-0" style="width: 18px; height: 18px; background-color: ${hex}; border: 1px solid rgba(0,0,0,0.2);"></span>
                <select ${nameAttr} class="form-select form-select-sm fw-bold ${className}" onchange="${onChangeHandler}" required style="font-size: 0.8rem;">
                    ${optionsHtml}
                </select>
            </div>
        `;
    }

    function promptCustomColor(selectEl) {
        if (selectEl.value === '__custom__') {
            const customName = prompt('Enter custom color name (e.g. Indigo, Terracotta, Rose Gold):');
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
        if (dot) dot.style.backgroundColor = getSellerColorHex(selectEl.value);
    }

    function onColorSelectChange(selectEl) {
        promptCustomColor(selectEl);
        syncDoubleOptionRow(selectEl);
    }

    function onSingleColorSelectChange(selectEl) {
        promptCustomColor(selectEl);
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
        if (hidden) hidden.value = (c && s) ? `${c} - ${s}` : (c || s);
    }

    function previewOptionImg(input) {
        const tr = input.closest('tr');
        const box = tr?.querySelector('.opt-img-preview-box');
        if (!box) return;
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = (e) => { box.innerHTML = `<img src="${e.target.result}" class="w-100 h-100" style="object-fit: cover;">`; };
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
                        <div style="flex: 1.2; min-width: 140px;">${colorSelectHtml}</div>
                        <span class="text-muted fw-bold">-</span>
                        <div style="flex: 1; min-width: 90px;">
                            <input type="text" class="form-control form-control-sm fw-bold opt-size-part" value="${sizeVal}" placeholder="${sizePlaceholder}" required oninput="syncDoubleOptionRow(this)">
                        </div>
                        <input type="hidden" name="option_keys[]" class="opt-combined-key" value="${combined}">
                    </div>
                </td>
                ${photoCell}
                <td><input type="number" name="option_values[]" min="0" class="form-control form-control-sm fw-bold option-qty-input" value="${qty}" required onchange="calculateTotalStockFromOptions()"></td>
                <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger border-0 rounded-circle p-1" onclick="removeOptionRow(this)"><i class="bi bi-trash-fill"></i></button></td>
            `;
        }

        if (type === 'color') {
            const colorSelectHtml = buildColorSelectHtml(key, 'opt-color-select', 'onSingleColorSelectChange(this)', 'option_keys[]');
            return `
                <td class="ps-3"><div style="max-width: 260px;">${colorSelectHtml}</div></td>
                ${photoCell}
                <td><input type="number" name="option_values[]" min="0" class="form-control form-control-sm fw-bold option-qty-input" value="${qty}" required onchange="calculateTotalStockFromOptions()"></td>
                <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger border-0 rounded-circle p-1" onclick="removeOptionRow(this)"><i class="bi bi-trash-fill"></i></button></td>
            `;
        }

        return `
            <td class="ps-3"><input type="text" name="option_keys[]" class="form-control form-control-sm fw-bold" value="${key}" placeholder="e.g. Size M or 500g" required></td>
            ${photoCell}
            <td><input type="number" name="option_values[]" min="0" class="form-control form-control-sm fw-bold option-qty-input" value="${qty}" required onchange="calculateTotalStockFromOptions()"></td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger border-0 rounded-circle p-1" onclick="removeOptionRow(this)"><i class="bi bi-trash-fill"></i></button></td>
        `;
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

    function applyPresetOptions() {
        const type = document.getElementById('option_type_select')?.value || 'size';
        const tbody = document.getElementById('options_rows');
        const colHeader = document.getElementById('option_col_header');
        if (!tbody) return;
        if (colHeader) {
            colHeader.textContent = isDoubleVariantType(type) ? 'Color & Size Combination' : 'Variant Value (Size / Color)';
        }

        const presetsMap = {
            size: [{ key: 'S', qty: 5 }, { key: 'M', qty: 15 }, { key: 'L', qty: 15 }, { key: 'XL', qty: 10 }],
            waist: [{ key: '28', qty: 5 }, { key: '30', qty: 10 }, { key: '32', qty: 15 }, { key: '34', qty: 10 }],
            color: [{ key: 'Black', qty: 15 }, { key: 'Blue', qty: 10 }, { key: 'White', qty: 10 }],
            size_color: [{ key: 'Blue - S', qty: 10 }, { key: 'Blue - M', qty: 15 }, { key: 'Black - S', qty: 10 }, { key: 'Black - M', qty: 15 }],
            waist_color: [{ key: 'Blue - 30', qty: 10 }, { key: 'Blue - 32', qty: 15 }, { key: 'Black - 32', qty: 15 }],
            custom: [{ key: 'Standard Pack', qty: 10 }]
        };
        const presets = presetsMap[type] || presetsMap.custom;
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
            const stockInput = document.getElementById('seller_stock_input');
            if (stockInput) stockInput.value = total;
        }
    }

    function toggleReplacementWindow(checkbox) {
        const wrapper = document.getElementById('replacement_window_wrapper');
        if (wrapper) wrapper.style.display = checkbox.checked ? 'block' : 'none';
    }

    function calculateSellerCommissionPreview() {
        const mrp = parseFloat(document.getElementById('mrpInput')?.value || 0);
        const price = parseFloat(document.getElementById('priceInput')?.value || 0);
        const commPct = parseFloat(document.getElementById('commissionPctVal')?.value || 10);

        const discountEl = document.getElementById('seller_preview_discount');
        const payoutEl = document.getElementById('estimatedPayout');

        if (discountEl) {
            if (mrp > price && mrp > 0) {
                discountEl.textContent = Math.round(((mrp - price) / mrp) * 100) + '% OFF';
            } else {
                discountEl.textContent = '0% OFF';
            }
        }
        if (payoutEl) {
            if (price > 0) {
                const net = price - (price * commPct) / 100;
                payoutEl.innerHTML = '&#8377;' + net.toFixed(2);
            } else {
                payoutEl.innerHTML = '&#8377;0.00';
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        toggleOptionMatrix();
        const catSel = document.getElementById('category_id');
        const brandSel = document.getElementById('brand_id');
        if (catSel && brandSel) {
            const allOpts = Array.from(brandSel.options).filter(o => o.value !== '');
            function filterBrands() {
                const cid = catSel.value;
                allOpts.forEach(opt => {
                    const match = !cid || !opt.dataset.categoryId || opt.dataset.categoryId === cid;
                    opt.style.display = match ? '' : 'none';
                    if (!match && brandSel.value === opt.value) brandSel.value = '';
                });
            }
            catSel.addEventListener('change', filterBrands);
            filterBrands();
        }
        calculateSellerCommissionPreview();
    });
</script>
