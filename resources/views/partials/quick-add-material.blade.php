@php
    $selectId = $selectId ?? 'material_id';
    $modalId = $modalId ?? 'quick-material-modal';
    $selectAll = $selectAll ?? false;
@endphp
@if(auth()->user()->hasPermission('materials.add'))
<div class="erp-modal-backdrop" id="{{ $modalId }}" style="z-index: 2100;">
    <div class="erp-modal" style="max-width: 640px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title">Add Material</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('{{ $modalId }}')">&times;</button>
        </div>
        <form id="{{ $modalId }}-form" onsubmit="saveQuickMaterial(event, '{{ $modalId }}', '{{ $selectId }}', {{ $selectAll ? 'true' : 'false' }})">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="{{ $modalId }}-name">Material Name</label>
                    <input type="text" id="{{ $modalId }}-name" class="form-control-erp" required placeholder="e.g., Enamelled Copper Wire SWG 21">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label required" for="{{ $modalId }}-category">Main Category</label>
                        <select id="{{ $modalId }}-category" class="form-control-erp" required onchange="onQuickMaterialCategoryChange('{{ $modalId }}')"></select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="{{ $modalId }}-subcategory">Subcategory</label>
                        <select id="{{ $modalId }}-subcategory" class="form-control-erp">
                            <option value="">Select Subcategory...</option>
                        </select>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label required" for="{{ $modalId }}-unit">Stock Unit</label>
                        <select id="{{ $modalId }}-unit" class="form-control-erp" required>
                            <option value="kg">kg (Kilogram)</option>
                            <option value="pcs">pcs (Pieces)</option>
                            <option value="ltr">ltr (Litre)</option>
                            <option value="mtr">mtr (Metre)</option>
                        </select>
                    </div>
                </div>
                <div id="{{ $modalId }}-copper-row" style="display: none; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label required" for="{{ $modalId }}-swg">SWG / Gauge</label>
                        <input type="text" id="{{ $modalId }}-swg" class="form-control-erp" placeholder="e.g., 20 or 21">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="{{ $modalId }}-diameter">Diameter (mm)</label>
                        <input type="number" step="0.001" id="{{ $modalId }}-diameter" class="form-control-erp" placeholder="0.914">
                    </div>
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('{{ $modalId }}')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="{{ $modalId }}-save-btn">Save Material</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    if (typeof window.openQuickMaterialModal !== 'function') {
        window.openQuickMaterialModal = async function (modalId) {
            modalId = modalId || 'quick-material-modal';
            document.getElementById(modalId + '-form').reset();
            await window.loadQuickMaterialCategories(modalId);
            window.onQuickMaterialCategoryChange(modalId);
            openModal(modalId);
        };

        window.quickMaterialCategories = window.quickMaterialCategories || [];

        window.loadQuickMaterialCategories = async function (modalId) {
            const select = document.getElementById(modalId + '-category');
            if (select.dataset.loaded === '1' && select.options.length > 0) return;
            const res = await fetch(`${APP_URL}/api/material-categories`, {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
            });
            if (!res.ok) {
                showToast('Could not load categories.', 'error');
                return;
            }
            const categories = await res.json();
            window.quickMaterialCategories = categories;
            select.innerHTML = '<option value="">Select Category...</option>';
            categories.filter(category => !category.parent_id).forEach(category => {
                const option = document.createElement('option');
                option.value = category.id;
                option.dataset.slug = category.slug || '';
                option.dataset.code = category.code || '';
                option.textContent = category.code ? (category.code + ' · ' + category.name) : category.name;
                select.appendChild(option);
            });
            select.dataset.loaded = '1';
            const copper = [...select.options].find(option => option.dataset.slug === 'copper' || option.dataset.code === 'RW');
            if (copper) select.value = copper.value;
        };

        window.onQuickMaterialCategoryChange = function (modalId) {
            const select = document.getElementById(modalId + '-category');
            const option = select.options[select.selectedIndex];
            const slug = option ? option.dataset.slug : '';
            const code = option ? option.dataset.code : '';
            const copperRow = document.getElementById(modalId + '-copper-row');
            const swgInput = document.getElementById(modalId + '-swg');
            const subSelect = document.getElementById(modalId + '-subcategory');
            if (subSelect) {
                subSelect.innerHTML = '<option value="">Select Subcategory...</option>';
                (window.quickMaterialCategories || []).filter(function (category) {
                    return String(category.parent_id) === String(select.value);
                }).forEach(function (category) {
                    const subOption = document.createElement('option');
                    subOption.value = category.id;
                    subOption.textContent = category.name;
                    subSelect.appendChild(subOption);
                });
            }
            if (slug === 'copper' || code === 'RW') {
                copperRow.style.display = 'grid';
                swgInput.required = true;
            } else {
                copperRow.style.display = 'none';
                swgInput.required = false;
            }
        };

        window.saveQuickMaterial = async function (event, modalId, selectId, selectAll) {
            event.preventDefault();
            const btn = document.getElementById(modalId + '-save-btn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
            try {
                const res = await fetch(`${APP_URL}/api/materials`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        name: document.getElementById(modalId + '-name').value,
                        category_id: document.getElementById(modalId + '-category').value,
                        subcategory_id: document.getElementById(modalId + '-subcategory').value || null,
                        unit: document.getElementById(modalId + '-unit').value,
                        swg_gauge: document.getElementById(modalId + '-swg').value || null,
                        diameter: document.getElementById(modalId + '-diameter').value || null
                    })
                });
                const data = await res.json();
                if (!res.ok) {
                    const message = data.errors
                        ? Object.values(data.errors).flat()[0]
                        : (data.message || 'Error saving material');
                    showToast(message, 'error');
                    return;
                }
                const material = data.material;
                const label = `${material.name} (${material.unit})`;
                if (selectAll) {
                    let selected = false;
                    document.querySelectorAll('select[name*="[material_id]"]').forEach(function (select) {
                        if ([...select.options].some(option => String(option.value) === String(material.id))) {
                            if (!selected && !select.value) {
                                select.value = String(material.id);
                                selected = true;
                            }
                            return;
                        }
                        const option = document.createElement('option');
                        option.value = material.id;
                        option.textContent = label;
                        option.dataset.unit = material.unit || '';
                        select.appendChild(option);
                        if (!selected && !select.value) {
                            select.value = String(material.id);
                            select.dispatchEvent(new Event('change', { bubbles: true }));
                            selected = true;
                        }
                    });
                } else {
                    const select = document.getElementById(selectId);
                    if (select) {
                        const option = document.createElement('option');
                        option.value = material.id;
                        option.textContent = label;
                        option.dataset.unit = material.unit || '';
                        select.appendChild(option);
                        select.value = String(material.id);
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                }
                closeModal(modalId);
                showToast(data.message || 'Material added.');
            } catch (error) {
                showToast('Network error while saving.', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Save Material';
            }
        };
    }
</script>
@endpush
@endif
