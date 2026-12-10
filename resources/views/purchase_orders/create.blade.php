@extends('layout.app')
@section('title', 'New purchase order')
@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">New purchase order</h1>
        <p class="page-subtitle">Rates update the material master when stock is received</p>
    </div>
    <a href="{{ route('purchase-orders.index') }}" class="btn-erp btn-erp-secondary">Back</a>
</div>
<div class="erp-card">
    <form method="POST" action="{{ route('purchase-orders.store') }}">
        @csrf
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;">
            <div class="form-group">
                <label class="form-label required" for="supplier_id">Supplier</label>
                <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                    <div style="flex: 1; min-width: 0;">
                        <select name="supplier_id" id="supplier_id" class="form-control-erp" required>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if(auth()->user()->hasPermission('suppliers.add'))
                    <button type="button" class="btn-erp btn-erp-primary" onclick="openPoSupplierModal()" title="Add Vendor / Supplier" style="width: 44px; min-width: 44px; height: 44px; padding: 0;">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                    @endif
                </div>
            </div>
            <div class="form-group">
                <label class="form-label required">PO date</label>
                <input type="date" name="po_date" class="form-control-erp" required value="{{ date('Y-m-d') }}">
            </div>
            <div class="form-group">
                <label class="form-label">Supplier bill no.</label>
                <input name="bill_number" class="form-control-erp">
            </div>
            <div class="form-group">
                <label class="form-label">Bill date</label>
                <input type="date" name="bill_date" class="form-control-erp">
            </div>
        </div>
        @php
            $oldLines = old('lines');
            $rows = is_array($oldLines) && count($oldLines) > 0
                ? array_values($oldLines)
                : [['material_id' => '', 'quantity' => '', 'rate' => '']];
        @endphp
        <div class="quote-line-toolbar">
            <h3>Lines</h3>
            <div style="display: flex; gap: 8px; align-items: center;">
                @if(auth()->user()->hasPermission('materials.add'))
                <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="openQuickMaterialModal('quick-material-modal')" title="Add Material">
                    <i class="fa-solid fa-plus"></i> Add material
                </button>
                @endif
                <button type="button" class="btn-erp btn-erp-primary btn-erp-sm" id="add-line">
                    <i class="fa-solid fa-plus"></i> Add item
                </button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="erp-table" id="line-table">
                <thead>
                    <tr>
                        <th>Material</th>
                        <th>Qty</th>
                        <th>Rate</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="line-body">
                    @foreach($rows as $i => $line)
                        <tr>
                            <td>
                                <select name="lines[{{ $i }}][material_id]" class="form-control-erp">
                                    <option value="">—</option>
                                    @foreach($materials as $material)
                                        <option value="{{ $material->id }}" @selected(($line['material_id'] ?? '') == $material->id)>{{ $material->name }} ({{ $material->unit }})</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input type="number" step="0.001" min="0" name="lines[{{ $i }}][quantity]" class="form-control-erp" value="{{ $line['quantity'] ?? '' }}"></td>
                            <td><input type="number" step="0.01" min="0" name="lines[{{ $i }}][rate]" class="form-control-erp" value="{{ $line['rate'] ?? '' }}"></td>
                            <td>
                                @if($i > 0)
                                    <button type="button" class="remove-line" title="Delete item" aria-label="Delete item">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="form-group" style="margin-top:14px">
            <label class="form-label">Notes</label>
            <textarea name="notes" class="form-control-erp" rows="2"></textarea>
        </div>
        <button class="btn-erp btn-erp-primary" type="submit">Place order</button>
    </form>
</div>

@if(auth()->user()->hasPermission('suppliers.add'))
<div class="erp-modal-backdrop" id="po-supplier-modal" style="z-index: 2100;">
    <div class="erp-modal" style="max-width: 720px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title">Add Vendor / Supplier</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('po-supplier-modal')">&times;</button>
        </div>
        <form id="po-supplier-form" onsubmit="savePoSupplier(event)">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="po-supp-name">Vendor / Supplier Name</label>
                    <input type="text" id="po-supp-name" class="form-control-erp" required placeholder="e.g., Precision Wires India Ltd.">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label" for="po-supp-person">Contact Person</label>
                        <input type="text" id="po-supp-person" class="form-control-erp" placeholder="e.g., Amit Patel">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="po-supp-phone">Phone / Mobile</label>
                        <input type="text" id="po-supp-phone" class="form-control-erp" placeholder="+91 9820000000">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label" for="po-supp-email">Email Address</label>
                        <input type="email" id="po-supp-email" class="form-control-erp" placeholder="sales@precisionwires.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="po-supp-gst">GST Number</label>
                        <input type="text" id="po-supp-gst" class="form-control-erp" placeholder="24AAACP1234D1Z8">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="po-supp-address">Address</label>
                    <textarea id="po-supp-address" class="form-control-erp" rows="2" placeholder="Factory / Depot address..."></textarea>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 120px; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label" for="po-supp-country">Country</label>
                        <select id="po-supp-country" class="form-control-erp" onchange="onPoSupplierCountryChange(this.value)">
                            <option value="">Select Country...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="po-supp-state">State</label>
                        <select id="po-supp-state" class="form-control-erp" onchange="onPoSupplierStateChange(this.value)">
                            <option value="">Select State...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                            <label class="form-label" for="po-supp-city" style="margin-bottom: 0;">City</label>
                            <a href="javascript:void(0)" onclick="quickAddPoSupplierCity()" style="font-size: 0.72rem; color: var(--primary); font-weight: 600; text-decoration: none;">+ Add City</a>
                        </div>
                        <select id="po-supp-city" class="form-control-erp">
                            <option value="">Select City...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="po-supp-pin">Pincode</label>
                        <input type="text" id="po-supp-pin" class="form-control-erp" placeholder="395001">
                    </div>
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('po-supplier-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="po-save-supp-btn">Save Supplier</button>
            </div>
        </form>
    </div>
</div>
@endif
@include('partials.quick-add-material', ['selectId' => 'material_id', 'modalId' => 'quick-material-modal', 'selectAll' => true])
@endsection

@push('styles')
<style>
    .quote-line-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin: 6px 0 12px;
    }
    .quote-line-toolbar h3 {
        margin: 0;
        font-size: 1rem;
    }
    #line-table .remove-line {
        width: 36px;
        height: 36px;
        min-width: 36px;
        min-height: 36px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #fecaca;
        border-radius: 8px;
        background: #fff;
        color: #dc2626;
        cursor: pointer;
        line-height: 1;
    }
    #line-table .remove-line:hover {
        background: #fef2f2;
        border-color: #dc2626;
    }
    #line-table td:last-child,
    #line-table th:last-child {
        width: 52px;
        text-align: center;
        white-space: nowrap;
    }
</style>
@endpush

@push('scripts')
<script>
    (function () {
        var body = document.getElementById('line-body');
        var addButton = document.getElementById('add-line');
        if (!body || !addButton) return;

        function nextIndex() {
            return body.querySelectorAll('tr').length;
        }

        function reindex() {
            body.querySelectorAll('tr').forEach(function (row, index) {
                row.querySelectorAll('input, select').forEach(function (field) {
                    field.name = field.name.replace(/lines\[\d+\]/, 'lines[' + index + ']');
                });
                var button = row.querySelector('.remove-line');
                if (button) button.hidden = index === 0;
            });
        }

        function bindRemove(button) {
            button.addEventListener('click', function () {
                if (button.closest('tr') === body.querySelector('tr')) return;
                button.closest('tr').remove();
                reindex();
            });
        }

        function addRow() {
            var index = nextIndex();
            var source = body.querySelector('select');
            var select = source.cloneNode(true);
            select.removeAttribute('data-erp-select');
            select.classList.remove('erp-select-native');
            select.tabIndex = 0;
            select.name = 'lines[' + index + '][material_id]';
            select.value = '';
            select.selectedIndex = 0;

            var row = document.createElement('tr');
            var materialCell = document.createElement('td');
            materialCell.appendChild(select);
            row.appendChild(materialCell);
            row.insertAdjacentHTML('beforeend',
                '<td><input type="number" step="0.001" min="0" name="lines[' + index + '][quantity]" class="form-control-erp"></td>' +
                '<td><input type="number" step="0.01" min="0" name="lines[' + index + '][rate]" class="form-control-erp"></td>' +
                '<td><button type="button" class="remove-line" title="Delete item" aria-label="Delete item"><i class="fa-solid fa-trash"></i></button></td>');
            body.appendChild(row);
            bindRemove(row.querySelector('.remove-line'));
            reindex();
            var face = row.querySelector('.erp-select-face');
            if (face) face.focus();
            else select.focus();
        }

        body.querySelectorAll('.remove-line').forEach(bindRemove);
        addButton.addEventListener('click', addRow);
    })();
</script>
@endpush

@if(auth()->user()->hasPermission('suppliers.add'))
@push('scripts')
<script>
    async function openPoSupplierModal() {
        document.getElementById('po-supplier-form').reset();
        await loadPoSupplierCountries();
        openModal('po-supplier-modal');
    }

    async function loadPoSupplierCountries() {
        const countrySelect = document.getElementById('po-supp-country');
        if (countrySelect.dataset.loaded === '1') {
            const india = [...countrySelect.options].find(option => option.dataset.code === 'IN');
            if (india) {
                countrySelect.value = india.value;
                await onPoSupplierCountryChange(india.value);
            }
            return;
        }
        const res = await fetch(`${APP_URL}/api/countries`, { headers: { 'Accept': 'application/json' } });
        const countries = await res.json();
        countrySelect.innerHTML = '<option value="">Select Country...</option>';
        let indiaId = '';
        countries.forEach(country => {
            const option = document.createElement('option');
            option.value = country.id;
            option.dataset.code = country.code || '';
            option.textContent = country.name;
            if (country.code === 'IN') indiaId = country.id;
            countrySelect.appendChild(option);
        });
        countrySelect.dataset.loaded = '1';
        if (indiaId) {
            countrySelect.value = indiaId;
            await onPoSupplierCountryChange(indiaId);
        }
    }

    async function onPoSupplierCountryChange(countryId) {
        const stateSelect = document.getElementById('po-supp-state');
        const citySelect = document.getElementById('po-supp-city');
        citySelect.innerHTML = '<option value="">Select City...</option>';
        if (!countryId) {
            stateSelect.innerHTML = '<option value="">Select State...</option>';
            return;
        }
        stateSelect.innerHTML = '<option value="">Loading states...</option>';
        const res = await fetch(`${APP_URL}/api/states?country_id=${countryId}`, { headers: { 'Accept': 'application/json' } });
        const states = await res.json();
        stateSelect.innerHTML = '<option value="">Select State...</option>';
        states.forEach(state => {
            const option = document.createElement('option');
            option.value = state.id;
            option.textContent = state.name;
            stateSelect.appendChild(option);
        });
    }

    async function onPoSupplierStateChange(stateId) {
        const citySelect = document.getElementById('po-supp-city');
        if (!stateId) {
            citySelect.innerHTML = '<option value="">Select City...</option>';
            return;
        }
        citySelect.innerHTML = '<option value="">Loading cities...</option>';
        const res = await fetch(`${APP_URL}/api/cities?state_id=${stateId}`, { headers: { 'Accept': 'application/json' } });
        const cities = await res.json();
        citySelect.innerHTML = '<option value="">Select City...</option>';
        cities.forEach(city => {
            const option = document.createElement('option');
            option.value = city.id;
            option.textContent = city.name;
            citySelect.appendChild(option);
        });
    }

    async function quickAddPoSupplierCity() {
        const stateId = document.getElementById('po-supp-state').value;
        if (!stateId) {
            showToast('Select a state before adding a city.', 'error');
            return;
        }
        const result = await Swal.fire({
            title: 'Add New City',
            input: 'text',
            inputPlaceholder: 'Enter the new City name',
            showCancelButton: true,
            confirmButtonColor: '#ff6b35'
        });
        if (!result.value || !result.value.trim()) return;
        const res = await fetch(`${APP_URL}/api/cities`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ state_id: stateId, name: result.value.trim() })
        });
        const data = await res.json();
        if (res.ok && data.city) {
            const citySelect = document.getElementById('po-supp-city');
            const option = document.createElement('option');
            option.value = data.city.id;
            option.textContent = data.city.name;
            citySelect.appendChild(option);
            citySelect.value = data.city.id;
            showToast(`City "${data.city.name}" created and selected!`);
        } else {
            showToast(data.message || 'Failed to add city', 'error');
        }
    }

    async function savePoSupplier(event) {
        event.preventDefault();
        const btn = document.getElementById('po-save-supp-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
        try {
            const res = await fetch(`${APP_URL}/api/suppliers`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    name: document.getElementById('po-supp-name').value,
                    contact_person: document.getElementById('po-supp-person').value || null,
                    phone: document.getElementById('po-supp-phone').value || null,
                    email: document.getElementById('po-supp-email').value || null,
                    gst_number: document.getElementById('po-supp-gst').value || null,
                    address: document.getElementById('po-supp-address').value || null,
                    country_id: document.getElementById('po-supp-country').value || null,
                    state_id: document.getElementById('po-supp-state').value || null,
                    city_id: document.getElementById('po-supp-city').value || null,
                    pincode: document.getElementById('po-supp-pin').value || null
                })
            });
            const data = await res.json();
            if (!res.ok) {
                const message = data.errors && data.errors.name ? data.errors.name[0] : (data.message || 'Error saving supplier');
                showToast(message, 'error');
                return;
            }
            const supplier = data.supplier;
            const select = document.getElementById('supplier_id');
            const option = document.createElement('option');
            option.value = supplier.id;
            option.textContent = supplier.name;
            select.appendChild(option);
            select.value = String(supplier.id);
            closeModal('po-supplier-modal');
            showToast(data.message || 'Supplier added.');
        } catch (error) {
            showToast('Network error while saving.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Save Supplier';
        }
    }
</script>
@endpush
@endif
