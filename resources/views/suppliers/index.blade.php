@extends('layout.app')

@section('title', 'Supplier Master')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Supplier Master</h1>
        <p class="page-subtitle">Manage raw material suppliers, copper wire vendors, and procurement contacts</p>
    </div>
    <div>
        <button type="button" class="btn-erp btn-erp-primary" onclick="openAddSupplierModal()">
            <i class="fa-solid fa-plus"></i> Add New Supplier
        </button>
    </div>
</div>

<div class="erp-card">
    <!-- Filter bar -->
    <form method="GET" action="{{ url('/suppliers') }}" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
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

        <a href="{{ url('/suppliers') }}" class="btn-erp btn-erp-secondary" title="Reset all filters to default">
            <i class="fa-solid fa-rotate-left"></i> Reset
        </a>
    </form>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Supplier Code</th>
                    <th>Supplier Name</th>
                    <th>Contact Person</th>
                    <th>Phone / Mobile</th>
                    <th>Location (City, State)</th>
                    <th>GST Number</th>
                    <th>Status</th>
                    <th style="text-align: right; width: 90px; white-space: nowrap;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($suppliers as $supplier)
                    <tr>
                        <td class="mono"><strong>{{ $supplier->code }}</strong></td>
                        <td>
                            <div style="font-weight: 600; color: var(--text-primary);">{{ $supplier->name }}</div>
                            @if($supplier->email)
                                <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $supplier->email }}</div>
                            @endif
                        </td>
                        <td>{{ $supplier->contact_person ?? '—' }}</td>
                        <td class="mono">{{ $supplier->phone ?? '—' }}</td>
                        <td>
                            <div>{{ $supplier->cityRelation->name ?? $supplier->city_name ?? '—' }}</div>
                            <div style="font-size: 0.72rem; color: var(--text-muted);">
                                {{ $supplier->stateRelation->name ?? $supplier->state_name ?? '' }}
                                @if(($supplier->stateRelation || $supplier->state_name) && $supplier->country)
                                    , {{ $supplier->country->name }}
                                @endif
                            </div>
                        </td>
                        <td class="mono">{{ $supplier->gst_number ?? '—' }}</td>
                        <td>
                            <span class="badge-status {{ $supplier->is_active ? 'status-FINISHED' : 'status-CANCELLED' }}">
                                {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick='editSupplier(@json($supplier))'>
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="toggleSupplierStatus({{ $supplier->id }})">
                                <i class="fa-solid {{ $supplier->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $suppliers->links() }}
    </div>
</div>

<!-- Supplier Modal -->
<div class="erp-modal-backdrop" id="supplier-modal">
    <div class="erp-modal" style="max-width: 720px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="supplier-modal-title">Add New Supplier</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('supplier-modal')">&times;</button>
        </div>
        <form id="supplier-form" onsubmit="saveSupplier(event)">
            <input type="hidden" id="supp-id" name="id">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="supp-name">Vendor / Supplier Name</label>
                    <input type="text" id="supp-name" name="name" class="form-control-erp" required placeholder="e.g., Precision Wires India Ltd.">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label" for="supp-person">Contact Person</label>
                        <input type="text" id="supp-person" name="contact_person" class="form-control-erp" placeholder="e.g., Amit Patel">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="supp-phone">Phone / Mobile</label>
                        <input type="text" id="supp-phone" name="phone" class="form-control-erp" placeholder="+91 9820000000">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label" for="supp-email">Email Address</label>
                        <input type="email" id="supp-email" name="email" class="form-control-erp" placeholder="sales@precisionwires.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="supp-gst">GST Number</label>
                        <input type="text" id="supp-gst" name="gst_number" class="form-control-erp" placeholder="24AAACP1234D1Z8">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="supp-address">Address</label>
                    <textarea id="supp-address" name="address" class="form-control-erp" rows="2" placeholder="Factory / Depot address..."></textarea>
                </div>

                <!-- Country, State, City, Pincode Cascading Grid (DB IDs Stored) -->
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 120px; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label" for="supp-country">Country</label>
                        <select id="supp-country" name="country_id" class="form-control-erp" onchange="onSupplierCountryChange(this.value)">
                            <option value="">Select Country...</option>
                            @foreach($countries as $c)
                                <option value="{{ $c->id }}" {{ $c->code === 'IN' ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="supp-state">State</label>
                        <select id="supp-state" name="state_id" class="form-control-erp" onchange="onSupplierStateChange(this.value)">
                            <option value="">Select State...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                            <label class="form-label" for="supp-city" style="margin-bottom: 0;">City</label>
                            <a href="javascript:void(0)" onclick="quickAddCity('supp')" style="font-size: 0.72rem; color: var(--primary); font-weight: 600; text-decoration: none;">+ Add City</a>
                        </div>
                        <select id="supp-city" name="city_id" class="form-control-erp">
                            <option value="">Select City...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="supp-pin">Pincode</label>
                        <input type="text" id="supp-pin" name="pincode" class="form-control-erp" placeholder="395001">
                    </div>
                </div>
            </div>

            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('supplier-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="save-supp-btn">Save Supplier</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    async function onSupplierCountryChange(countryId, selectedStateId = null, selectedCityId = null) {
        const stateSelect = document.getElementById('supp-state');
        const citySelect = document.getElementById('supp-city');
        stateSelect.innerHTML = '<option value="">Loading states...</option>';
        citySelect.innerHTML = '<option value="">Select City...</option>';

        if (!countryId) {
            stateSelect.innerHTML = '<option value="">Select State...</option>';
            return;
        }

        try {
            const res = await fetch(`${APP_URL}/api/states?country_id=${countryId}`, {
                headers: { 'Accept': 'application/json' }
            });
            const states = await res.json();
            stateSelect.innerHTML = '<option value="">Select State...</option>';
            states.forEach(s => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.innerText = s.name;
                if (selectedStateId && selectedStateId == s.id) opt.selected = true;
                stateSelect.appendChild(opt);
            });

            if (selectedStateId) {
                await onSupplierStateChange(selectedStateId, selectedCityId);
            }
        } catch(e) {
            stateSelect.innerHTML = '<option value="">Error loading states</option>';
        }
    }

    async function onSupplierStateChange(stateId, selectedCityId = null) {
        const citySelect = document.getElementById('supp-city');
        citySelect.innerHTML = '<option value="">Loading cities...</option>';

        if (!stateId) {
            citySelect.innerHTML = '<option value="">Select City...</option>';
            return;
        }

        try {
            const res = await fetch(`${APP_URL}/api/cities?state_id=${stateId}`, {
                headers: { 'Accept': 'application/json' }
            });
            const cities = await res.json();
            citySelect.innerHTML = '<option value="">Select City...</option>';
            cities.forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.id;
                opt.innerText = c.name;
                if (selectedCityId && selectedCityId == c.id) opt.selected = true;
                citySelect.appendChild(opt);
            });
        } catch(e) {
            citySelect.innerHTML = '<option value="">Error loading cities</option>';
        }
    }

    async function quickAddCity(prefix) {
        const stateId = document.getElementById(`${prefix}-state`).value;
        if (!stateId) {
            Swal.fire({
                icon: 'warning',
                title: 'State Required',
                text: 'Please select a State first before adding a new city.'
            });
            return;
        }
        const { value: cityName } = await Swal.fire({
            title: 'Add New City',
            input: 'text',
            inputPlaceholder: 'Enter the new City name',
            showCancelButton: true,
            confirmButtonColor: '#ff6b35'
        });
        if (!cityName || !cityName.trim()) return;

        try {
            const res = await fetch(`${APP_URL}/api/cities`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ state_id: stateId, name: cityName.trim() })
            });
            const data = await res.json();
            if (res.ok && data.city) {
                const citySelect = document.getElementById(`${prefix}-city`);
                const opt = document.createElement('option');
                opt.value = data.city.id;
                opt.innerText = data.city.name;
                opt.selected = true;
                citySelect.appendChild(opt);
                showToast(`City "${data.city.name}" created and selected!`);
            } else {
                showToast(data.message || 'Failed to add city', 'error');
            }
        } catch(err) {
            showToast('Network error while creating city', 'error');
        }
    }

    function openAddSupplierModal() {
        document.getElementById('supplier-modal-title').innerText = 'Add New Supplier';
        document.getElementById('supplier-form').reset();
        document.getElementById('supp-id').value = '';
        const countrySelect = document.getElementById('supp-country');
        if (countrySelect.value) {
            onSupplierCountryChange(countrySelect.value);
        }
        openModal('supplier-modal');
    }

    async function editSupplier(s) {
        document.getElementById('supplier-modal-title').innerText = 'Edit Supplier — ' + s.code;
        document.getElementById('supp-id').value = s.id;
        document.getElementById('supp-name').value = s.name;
        document.getElementById('supp-person').value = s.contact_person || '';
        document.getElementById('supp-phone').value = s.phone || '';
        document.getElementById('supp-email').value = s.email || '';
        document.getElementById('supp-gst').value = s.gst_number || '';
        document.getElementById('supp-address').value = s.address || '';
        document.getElementById('supp-pin').value = s.pincode || '';

        const countryId = s.country_id || document.getElementById('supp-country').value;
        if (countryId) {
            document.getElementById('supp-country').value = countryId;
            await onSupplierCountryChange(countryId, s.state_id, s.city_id);
        }

        openModal('supplier-modal');
    }

    async function saveSupplier(e) {
        e.preventDefault();
        const id = document.getElementById('supp-id').value;
        const url = id ? `${APP_URL}/api/suppliers/${id}` : `${APP_URL}/api/suppliers`;
        const method = id ? 'PUT' : 'POST';

        const payload = {
            name: document.getElementById('supp-name').value,
            contact_person: document.getElementById('supp-person').value || null,
            phone: document.getElementById('supp-phone').value || null,
            email: document.getElementById('supp-email').value || null,
            gst_number: document.getElementById('supp-gst').value || null,
            address: document.getElementById('supp-address').value || null,
            country_id: document.getElementById('supp-country').value || null,
            state_id: document.getElementById('supp-state').value || null,
            city_id: document.getElementById('supp-city').value || null,
            pincode: document.getElementById('supp-pin').value || null,
        };

        const btn = document.getElementById('save-supp-btn');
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
                closeModal('supplier-modal');
                showToast(data.message || 'Supplier saved successfully!');
                setTimeout(() => window.location.reload(), 600);
            } else {
                showToast(data.message || 'Error saving supplier', 'error');
            }
        } catch (err) {
            showToast('Network error while saving.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Save Supplier';
        }
    }

    async function toggleSupplierStatus(id) {
        const result = await swalConfirm('Toggle Status', 'Change the active status of this supplier?');
        if (!result.isConfirmed) return;
        try {
            const res = await fetch(`${APP_URL}/api/suppliers/${id}/toggle-status`, {
                method: 'PATCH',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (res.ok) {
                showToast(data.message);
                setTimeout(() => window.location.reload(), 500);
            } else {
                showToast(data.message || 'Error toggling status', 'error');
            }
        } catch (e) {
            showToast('Network error.', 'error');
        }
    }
</script>
@endpush
