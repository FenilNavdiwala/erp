@extends('layout.app')

@section('title', 'Materials & Copper Master')

@section('content')
@php
    $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;
@endphp
<div class="page-header">
    <div>
        <h1 class="page-title">Materials & Copper Master</h1>
        <p class="page-subtitle">Manage raw materials, copper wire gauges, insulation, and inventory reorder levels</p>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <a href="{{ url('/inventory') }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-arrow-left"></i> Back to Inventory
        </a>
        <button type="button" class="btn-erp btn-erp-primary" onclick="openAddMaterialModal()">
            <i class="fa-solid fa-plus"></i> Add Material / Copper
        </button>
    </div>
</div>

<div class="erp-card">
    <!-- Filter bar -->
    <form method="GET" action="{{ url('/materials') }}" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
        <div style="width: 200px;">
            <select name="category" id="filter-category" class="form-control-erp" data-selected="{{ request('category') }}">
                <option value="">All Categories</option>
            </select>
        </div>

        <div style="width: 170px;">
            @php
                $currentStatus = request('status', 'active');
            @endphp
            <select name="status" class="form-control-erp">
                <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>● Active</option>
                <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>○ Inactive</option>
                <option value="all" {{ $currentStatus === 'all' ? 'selected' : '' }}>All Statuses</option>
            </select>
        </div>

        <button type="submit" class="btn-erp btn-erp-primary">
            <i class="fa-solid fa-filter"></i> Filter
        </button>

        <a href="{{ url('/materials') }}" class="btn-erp btn-erp-secondary" title="Reset all filters to default">
            <i class="fa-solid fa-rotate-left"></i> Reset
        </a>
    </form>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Item Code</th>
                    <th>Material Name</th>
                    <th>Category</th>
                    <th>Subcategory</th>
                    <th>Unit</th>
                    <th>SWG / Gauge</th>
                    <th>Current Stock</th>
                    <th>Reorder Level</th>
                    @if($isSuperAdmin)
                        <th>Rate (₹ / unit)</th>
                    @endif
                    <th>Status</th>
                    <th style="text-align: right; width: 90px; white-space: nowrap;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($materials as $material)
                    <tr>
                        <td class="mono"><strong>{{ $material->code }}</strong></td>
                        <td>
                            <div style="font-weight: 600;">{{ $material->name }}</div>
                            @if($material->description)
                                <div style="font-size: 0.75rem; color: var(--text-muted);">{{ Str::limit($material->description, 40) }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="user-badge" style="background: #f1f5f9; color: #334155;">{{ $material->category?->name }}</span>
                        </td>
                        <td>{{ $material->subcategory?->name ?? '—' }}</td>
                        <td>{{ $material->unit }}</td>
                        <td class="mono">{{ $material->swg_gauge ?? '—' }}</td>
                        <td class="mono">
                            <span style="font-weight: 700; color: {{ $material->current_stock <= $material->reorder_level ? 'var(--danger)' : 'var(--text-primary)' }};">
                                {{ number_format($material->current_stock, 2) }} {{ $material->unit }}
                            </span>
                        </td>
                        <td class="mono">{{ number_format($material->reorder_level, 2) }} {{ $material->unit }}</td>
                        @if($isSuperAdmin)
                            <td class="mono">₹ {{ number_format((float) ($material->unit_rate ?? 0), 2) }}</td>
                        @endif
                        <td>
                            <span class="badge-status {{ $material->is_active ? 'status-FINISHED' : 'status-CANCELLED' }}">
                                {{ $material->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick='editMaterial(@json($material))'>
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="toggleMaterialStatus({{ $material->id }})">
                                <i class="fa-solid {{ $material->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $materials->links() }}
    </div>
</div>

<!-- Material Create / Edit Modal -->
<div class="erp-modal-backdrop" id="material-modal">
    <div class="erp-modal">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="material-modal-title">Add Material / Copper Wire</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('material-modal')">&times;</button>
        </div>
        <form id="material-form" onsubmit="saveMaterial(event)">
            <input type="hidden" id="material-id" name="id">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="mat-name">Material Name</label>
                    <input type="text" id="mat-name" name="name" class="form-control-erp" required placeholder="e.g., Enamelled Copper Wire SWG 21">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label required" for="mat-category">Main Category</label>
                        <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                            <div style="flex: 1; min-width: 0;">
                                <select id="mat-category" name="category_id" class="form-control-erp" required onchange="handleCategoryChange()"></select>
                            </div>
                            <button type="button" class="btn-erp btn-erp-primary" onclick="openQuickCategoryModal('main')" title="Add Category" style="width: 44px; min-width: 44px; height: 44px; padding: 0;">
                                <i class="fa-solid fa-plus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="mat-subcategory">Subcategory</label>
                        <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                            <div style="flex: 1; min-width: 0;">
                                <select id="mat-subcategory" name="subcategory_id" class="form-control-erp">
                                    <option value="">Select Subcategory...</option>
                                </select>
                            </div>
                            <button type="button" class="btn-erp btn-erp-primary" onclick="openQuickCategoryModal('sub')" title="Add Subcategory" style="width: 44px; min-width: 44px; height: 44px; padding: 0;">
                                <i class="fa-solid fa-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label required" for="mat-unit">Stock Unit</label>
                        <select id="mat-unit" name="unit" class="form-control-erp" required>
                            <option value="kg">kg (Kilogram)</option>
                            <option value="pcs">pcs (Pieces)</option>
                            <option value="ltr">ltr (Litre)</option>
                            <option value="mtr">mtr (Metre)</option>
                        </select>
                    </div>
                </div>

                <!-- Conditional copper fields -->
                <div id="copper-fields-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label required" for="mat-swg">SWG / Gauge</label>
                        <input type="text" id="mat-swg" name="swg_gauge" class="form-control-erp" placeholder="e.g., 20 or 21">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="mat-diameter">Diameter (mm)</label>
                        <input type="number" step="0.001" id="mat-diameter" name="diameter" class="form-control-erp" placeholder="0.914">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label" for="mat-reorder">Reorder Threshold</label>
                        <input type="number" step="0.01" id="mat-reorder" name="reorder_level" class="form-control-erp" placeholder="e.g., 25.00">
                    </div>
                    @if($isSuperAdmin)
                        <div class="form-group">
                            <label class="form-label" for="mat-rate">Rate (₹ / unit)</label>
                            <input type="number" step="0.01" id="mat-rate" name="unit_rate" class="form-control-erp" placeholder="e.g., 850.00">
                        </div>
                    @endif
                    <div class="form-group">
                        <label class="form-label" for="mat-min">Min Stock Level</label>
                        <input type="number" step="0.01" id="mat-min" name="min_stock_level" class="form-control-erp" placeholder="e.g., 10.00">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="mat-desc">Description & Specification</label>
                    <textarea id="mat-desc" name="description" class="form-control-erp" rows="2" placeholder="Manufacturer, grade, class H..."></textarea>
                </div>
            </div>

            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('material-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="save-material-btn">Save Material</button>
            </div>
        </form>
    </div>
</div>

<div class="erp-modal-backdrop" id="quick-category-modal" style="z-index: 2100;">
    <div class="erp-modal" style="max-width: 440px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="quick-category-modal-title">Add Category</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('quick-category-modal')">&times;</button>
        </div>
        <form id="quick-category-form" onsubmit="saveQuickCategory(event)">
            <input type="hidden" id="quick-category-mode" value="main">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="quick-category-name">Category Name</label>
                    <input type="text" id="quick-category-name" class="form-control-erp" required maxlength="100" placeholder="e.g., Insulation Tape">
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('quick-category-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="save-quick-category-btn">Save Category</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let allCategories = [];

    function fillCategorySelect(select, categories, selected) {
        categories.forEach(function (category) {
            const option = document.createElement('option');
            option.value = category.id;
            option.dataset.slug = category.slug || '';
            option.dataset.code = category.code || '';
            option.dataset.parentId = category.parent_id || '';
            option.textContent = category.code ? (category.code + ' · ' + category.name) : category.name;
            if (selected && (String(selected) === String(category.id) || selected === category.slug)) {
                option.selected = true;
            }
            select.appendChild(option);
        });
        if (selected) select.value = select.value;
    }

    const categoriesReady = fetch(APP_URL + '/api/material-categories', {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
    }).then(function (res) {
        if (!res.ok) throw new Error('Unable to load categories');
        return res.json();
    }).then(function (categories) {
        allCategories = categories;
        const mains = categories.filter(function (category) { return !category.parent_id; });
        const filter = document.getElementById('filter-category');
        fillCategorySelect(filter, mains, filter.dataset.selected);
        fillCategorySelect(document.getElementById('mat-category'), mains, '');
        return categories;
    }).catch(function () {
        showToast('Could not load categories.', 'error');
        return [];
    });

    function handleCategoryChange() {
        const select = document.getElementById('mat-category');
        const option = select.options[select.selectedIndex];
        const slug = option ? option.dataset.slug : '';
        const code = option ? option.dataset.code : '';
        const copperRow = document.getElementById('copper-fields-row');
        const swgInput = document.getElementById('mat-swg');
        const mainId = select.value;
        const subSelect = document.getElementById('mat-subcategory');
        const currentSub = subSelect.value;
        subSelect.innerHTML = '<option value="">Select Subcategory...</option>';
        allCategories.filter(function (category) {
            return String(category.parent_id) === String(mainId);
        }).forEach(function (category) {
            const subOption = document.createElement('option');
            subOption.value = category.id;
            subOption.textContent = category.name;
            subSelect.appendChild(subOption);
        });
        if (currentSub && [...subSelect.options].some(item => String(item.value) === String(currentSub))) {
            subSelect.value = currentSub;
        }
        if (slug === 'copper' || code === 'RW') {
            copperRow.style.display = 'grid';
            swgInput.required = true;
        } else {
            copperRow.style.display = 'none';
            swgInput.required = false;
        }
    }

    function selectCategoryBySlug(slug) {
        const select = document.getElementById('mat-category');
        const match = [...select.options].find(option => option.dataset.slug === slug);
        if (match) select.value = match.value;
    }

    function openAddMaterialModal() {
        categoriesReady.then(function () {
            document.getElementById('material-modal-title').innerText = 'Add Material / Copper Wire';
            document.getElementById('material-form').reset();
            document.getElementById('material-id').value = '';
            selectCategoryBySlug('copper');
            handleCategoryChange();
            openModal('material-modal');
        });
    }

    function editMaterial(mat) {
        categoriesReady.then(function () {
            document.getElementById('material-modal-title').innerText = 'Edit Material — ' + mat.code;
            document.getElementById('material-id').value = mat.id;
            document.getElementById('mat-name').value = mat.name;
            document.getElementById('mat-category').value = mat.category_id;
            document.getElementById('mat-subcategory').value = '';
            handleCategoryChange();
            document.getElementById('mat-subcategory').value = mat.subcategory_id || '';
            document.getElementById('mat-unit').value = mat.unit;
            document.getElementById('mat-swg').value = mat.swg_gauge || '';
            document.getElementById('mat-diameter').value = mat.diameter || '';
            document.getElementById('mat-reorder').value = mat.reorder_level || '';
            const rateInput = document.getElementById('mat-rate');
            if (rateInput) rateInput.value = mat.unit_rate || '';
            document.getElementById('mat-min').value = mat.min_stock_level || '';
            document.getElementById('mat-desc').value = mat.description || '';
            openModal('material-modal');
        });
    }

    async function saveMaterial(e) {
        e.preventDefault();
        const id = document.getElementById('material-id').value;
        const url = id ? `${APP_URL}/api/materials/${id}` : `${APP_URL}/api/materials`;
        const method = id ? 'PUT' : 'POST';

        const payload = {
            name: document.getElementById('mat-name').value,
            category_id: document.getElementById('mat-category').value,
            subcategory_id: document.getElementById('mat-subcategory').value || null,
            unit: document.getElementById('mat-unit').value,
            swg_gauge: document.getElementById('mat-swg').value || null,
            diameter: document.getElementById('mat-diameter').value || null,
            reorder_level: document.getElementById('mat-reorder').value || 0,
            min_stock_level: document.getElementById('mat-min').value || 0,
            description: document.getElementById('mat-desc').value || null,
        };
        const rateInput = document.getElementById('mat-rate');
        if (rateInput) {
            payload.unit_rate = rateInput.value || 0;
        }

        const btn = document.getElementById('save-material-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

        try {
            const res = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            const data = await res.json();
            if (res.ok) {
                closeModal('material-modal');
                showToast(data.message || 'Saved successfully!');
                setTimeout(() => window.location.reload(), 600);
            } else {
                showToast(data.message || 'Error saving material', 'error');
            }
        } catch (err) {
            showToast('Network error while saving.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Save Material';
        }
    }

    function appendCategoryOption(select, category) {
        if (!select || [...select.options].some(option => String(option.value) === String(category.id))) {
            return;
        }
        const option = document.createElement('option');
        option.value = category.id;
        option.dataset.slug = category.slug || '';
        option.dataset.code = category.code || '';
        option.dataset.parentId = category.parent_id || '';
        option.textContent = category.code ? (category.code + ' · ' + category.name) : category.name;
        select.appendChild(option);
    }

    function openQuickCategoryModal(mode) {
        document.getElementById('quick-category-form').reset();
        document.getElementById('quick-category-mode').value = mode || 'main';
        document.getElementById('quick-category-modal-title').innerText = mode === 'sub' ? 'Add Subcategory' : 'Add Category';
        if (mode === 'sub' && !document.getElementById('mat-category').value) {
            showToast('Select a main category first.', 'error');
            return;
        }
        openModal('quick-category-modal');
    }

    async function saveQuickCategory(e) {
        e.preventDefault();
        const btn = document.getElementById('save-quick-category-btn');
        const mode = document.getElementById('quick-category-mode').value;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

        try {
            const payload = { name: document.getElementById('quick-category-name').value };
            if (mode === 'sub') {
                payload.parent_id = document.getElementById('mat-category').value;
            }
            const res = await fetch(APP_URL + '/api/material-categories', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (res.ok) {
                allCategories.push(data.category);
                if (mode === 'sub') {
                    handleCategoryChange();
                    document.getElementById('mat-subcategory').value = data.category.id;
                } else {
                    appendCategoryOption(document.getElementById('mat-category'), data.category);
                    appendCategoryOption(document.getElementById('filter-category'), data.category);
                    document.getElementById('mat-category').value = data.category.id;
                    handleCategoryChange();
                }
                closeModal('quick-category-modal');
                showToast(data.message || 'Category created successfully.');
            } else {
                const message = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Error saving category');
                showToast(message, 'error');
            }
        } catch (err) {
            showToast('Network error while saving.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Save Category';
        }
    }

    async function toggleMaterialStatus(id) {
        const result = await swalConfirm('Toggle Status', 'Are you sure you want to toggle the status of this material?');
        if (!result.isConfirmed) return;
        try {
            const res = await fetch(`${APP_URL}/api/materials/${id}/toggle-status`, {
                method: 'PATCH',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (res.ok) {
                showToast(data.message);
                setTimeout(() => window.location.reload(), 500);
            } else {
                showToast(data.message || 'Error changing status', 'error');
            }
        } catch (e) {
            showToast('Network error.', 'error');
        }
    }
</script>
@endpush
