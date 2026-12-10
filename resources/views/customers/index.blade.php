@extends('layout.app')

@section('title', 'Customer Master')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Customer Master</h1>
        <p class="page-subtitle">Manage client profiles, contact information, addresses, and GST credentials</p>
    </div>
    <div>
        @if(auth()->user()->hasPermission('customers.add'))
        <button type="button" class="btn-erp btn-erp-primary" onclick="openAddCustomerModal()">
            <i class="fa-solid fa-plus"></i> Add New Customer
        </button>
        @endif
    </div>
</div>

<div class="erp-card">
    <!-- Filter bar -->
    <form method="GET" action="{{ url('/customers') }}" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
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

        <a href="{{ url('/customers') }}" class="btn-erp btn-erp-secondary" title="Reset all filters to default">
            <i class="fa-solid fa-rotate-left"></i> Reset
        </a>
    </form>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Customer Code</th>
                    <th>Customer Name</th>
                    <th>Contact Person</th>
                    <th>Phone / Mobile</th>
                    <th>Location (City, State)</th>
                    <th>GST Number</th>
                    <th>Status</th>
                    <th style="text-align: right; width: 90px; white-space: nowrap;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($customers as $customer)
                    <tr>
                        <td class="mono"><strong>{{ $customer->code }}</strong></td>
                        <td>
                            <div style="font-weight: 600; color: var(--text-primary);">{{ $customer->name }}</div>
                            @if($customer->email)
                                <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $customer->email }}</div>
                            @endif
                        </td>
                        <td>{{ $customer->contact_person ?? '—' }}</td>
                        <td class="mono">{{ $customer->phone ?? '—' }}</td>
                        <td>
                            <div>{{ $customer->cityRelation->name ?? $customer->city_name ?? '—' }}</div>
                            <div style="font-size: 0.72rem; color: var(--text-muted);">
                                {{ $customer->stateRelation->name ?? $customer->state_name ?? '' }}
                                @if(($customer->stateRelation || $customer->state_name) && $customer->country)
                                    , {{ $customer->country->name }}
                                @endif
                            </div>
                        </td>
                        <td class="mono">{{ $customer->gst_number ?? '—' }}</td>
                        <td>
                            <span class="badge-status {{ $customer->is_active ? 'status-FINISHED' : 'status-CANCELLED' }}">
                                {{ $customer->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <a href="{{ route('customers.history', $customer) }}" class="btn-erp btn-erp-secondary btn-erp-sm" title="Repair history">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </a>
                            @if(auth()->user()->hasPermission('customers.print'))
                            <a href="{{ route('customers.print', $customer) }}" target="_blank" class="btn-erp btn-erp-secondary btn-erp-sm" title="Print">
                                <i class="fa-solid fa-print"></i>
                            </a>
                            @endif
                            @if(auth()->user()->hasPermission('customers.edit'))
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick='editCustomer(@json($customer))'>
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="toggleCustomerStatus({{ $customer->id }})">
                                <i class="fa-solid {{ $customer->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                            </button>
                            @endif
                            @if(auth()->user()->hasPermission('customers.delete'))
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="deleteCustomer({{ $customer->id }})" title="Delete">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $customers->links() }}
    </div>
</div>

<!-- Customer Modal -->
<div class="erp-modal-backdrop" id="customer-modal">
    <div class="erp-modal" style="max-width: 720px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="customer-modal-title">Add New Customer</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('customer-modal')">&times;</button>
        </div>
        <form id="customer-form" onsubmit="saveCustomer(event)">
            <input type="hidden" id="cust-id" name="id">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="cust-name">Company / Customer Name</label>
                    <input type="text" id="cust-name" name="name" class="form-control-erp" required placeholder="e.g., Tata Steel Ltd.">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label" for="cust-person">Contact Person</label>
                        <input type="text" id="cust-person" name="contact_person" class="form-control-erp" placeholder="e.g., Rajesh Sharma">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="cust-phone">Phone / Mobile</label>
                        <input type="text" id="cust-phone" name="phone" class="form-control-erp" placeholder="+91 9876543210">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label" for="cust-email">Email Address</label>
                        <input type="email" id="cust-email" name="email" class="form-control-erp" placeholder="contact@company.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="cust-gst">GST Number</label>
                        <input type="text" id="cust-gst" name="gst_number" class="form-control-erp" placeholder="27AAAAA0000A1Z5">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="cust-vendor-code">Vendor Code (Kranti Vendor Code)</label>
                    <input type="text" id="cust-vendor-code" name="vendor_code" class="form-control-erp" maxlength="50" placeholder="Kranti vendor code">
                </div>

                <div class="form-group">
                    <label class="form-label" for="cust-address">Factory / Office Address</label>
                    <textarea id="cust-address" name="address" class="form-control-erp" rows="2" placeholder="Plot No, Industrial Area..."></textarea>
                </div>

                <!-- Country, State, City, Pincode Cascading Grid (DB IDs Stored) -->
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 120px; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label" for="cust-country">Country</label>
                        <select id="cust-country" name="country_id" class="form-control-erp" onchange="onCustomerCountryChange(this.value)">
                            <option value="">Select Country...</option>
                            @foreach($countries as $c)
                                <option value="{{ $c->id }}" {{ $c->code === 'IN' ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="cust-state">State</label>
                        <select id="cust-state" name="state_id" class="form-control-erp" onchange="onCustomerStateChange(this.value)">
                            <option value="">Select State...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                            <label class="form-label" for="cust-city" style="margin-bottom: 0;">City</label>
                            <a href="javascript:void(0)" onclick="quickAddCity('cust')" style="font-size: 0.72rem; color: var(--primary); font-weight: 600; text-decoration: none;">+ Add City</a>
                        </div>
                        <select id="cust-city" name="city_id" class="form-control-erp">
                            <option value="">Select City...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="cust-pin">Pincode</label>
                        <input type="text" id="cust-pin" name="pincode" class="form-control-erp" placeholder="400001">
                    </div>
                </div>
            </div>

            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('customer-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="save-cust-btn">Save Customer</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    async function onCustomerCountryChange(countryId, selectedStateId = null, selectedCityId = null) {
        const stateSelect = document.getElementById('cust-state');
        const citySelect = document.getElementById('cust-city');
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
                await onCustomerStateChange(selectedStateId, selectedCityId);
            }
        } catch(e) {
            stateSelect.innerHTML = '<option value="">Error loading states</option>';
        }
    }

    async function onCustomerStateChange(stateId, selectedCityId = null) {
        const citySelect = document.getElementById('cust-city');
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

    function openAddCustomerModal() {
        document.getElementById('customer-modal-title').innerText = 'Add New Customer';
        document.getElementById('customer-form').reset();
        document.getElementById('cust-id').value = '';
        const countrySelect = document.getElementById('cust-country');
        if (countrySelect.value) {
            onCustomerCountryChange(countrySelect.value);
        }
        openModal('customer-modal');
    }

    async function editCustomer(c) {
        document.getElementById('customer-modal-title').innerText = 'Edit Customer — ' + c.code;
        document.getElementById('cust-id').value = c.id;
        document.getElementById('cust-name').value = c.name;
        document.getElementById('cust-person').value = c.contact_person || '';
        document.getElementById('cust-phone').value = c.phone || '';
        document.getElementById('cust-email').value = c.email || '';
        document.getElementById('cust-gst').value = c.gst_number || '';
        document.getElementById('cust-vendor-code').value = c.vendor_code || '';
        document.getElementById('cust-address').value = c.address || '';
        document.getElementById('cust-pin').value = c.pincode || '';

        const countryId = c.country_id || document.getElementById('cust-country').value;
        if (countryId) {
            document.getElementById('cust-country').value = countryId;
            await onCustomerCountryChange(countryId, c.state_id, c.city_id);
        }

        openModal('customer-modal');
    }

    async function saveCustomer(e) {
        e.preventDefault();
        const id = document.getElementById('cust-id').value;
        const url = id ? `${APP_URL}/api/customers/${id}` : `${APP_URL}/api/customers`;
        const method = id ? 'PUT' : 'POST';

        const payload = {
            name: document.getElementById('cust-name').value,
            contact_person: document.getElementById('cust-person').value || null,
            phone: document.getElementById('cust-phone').value || null,
            email: document.getElementById('cust-email').value || null,
            gst_number: document.getElementById('cust-gst').value || null,
            vendor_code: document.getElementById('cust-vendor-code').value || null,
            address: document.getElementById('cust-address').value || null,
            country_id: document.getElementById('cust-country').value || null,
            state_id: document.getElementById('cust-state').value || null,
            city_id: document.getElementById('cust-city').value || null,
            pincode: document.getElementById('cust-pin').value || null,
        };

        const btn = document.getElementById('save-cust-btn');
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
                closeModal('customer-modal');
                showToast(data.message || 'Saved successfully!');
                setTimeout(() => window.location.reload(), 600);
            } else {
                showToast(data.message || 'Error saving customer', 'error');
            }
        } catch (err) {
            showToast('Network error while saving.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Save Customer';
        }
    }

    async function toggleCustomerStatus(id) {
        const result = await swalConfirm('Toggle Status', 'Change the active status of this customer?');
        if (!result.isConfirmed) return;
        try {
            const res = await fetch(`${APP_URL}/api/customers/${id}/toggle-status`, {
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

    async function deleteCustomer(id) {
        const result = await swalConfirm('Delete Customer', 'Delete this customer? This cannot be undone.');
        if (!result.isConfirmed) return;
        try {
            const res = await fetch(`${APP_URL}/api/customers/${id}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (res.ok) {
                showToast(data.message);
                setTimeout(() => window.location.reload(), 500);
            } else {
                showToast(data.message || 'Could not delete customer', 'error');
            }
        } catch (e) {
            showToast('Network error.', 'error');
        }
    }
</script>
@endpush
