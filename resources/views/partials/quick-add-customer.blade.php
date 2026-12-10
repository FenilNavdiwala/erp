@php
    $selectId = $selectId ?? 'customer_id';
    $modalId = $modalId ?? 'quick-customer-modal';
@endphp
@if(auth()->user()->hasPermission('customers.add'))
<div class="erp-modal-backdrop" id="{{ $modalId }}" style="z-index: 2100;">
    <div class="erp-modal" style="max-width: 720px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title">Add Customer / Company</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('{{ $modalId }}')">&times;</button>
        </div>
        <form id="{{ $modalId }}-form" onsubmit="saveQuickCustomer(event, '{{ $modalId }}', '{{ $selectId }}')">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="{{ $modalId }}-name">Company / Customer Name</label>
                    <input type="text" id="{{ $modalId }}-name" class="form-control-erp" required placeholder="e.g., Tata Steel Ltd.">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label" for="{{ $modalId }}-person">Contact Person</label>
                        <input type="text" id="{{ $modalId }}-person" class="form-control-erp" placeholder="e.g., Rajesh Sharma">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="{{ $modalId }}-phone">Phone / Mobile</label>
                        <input type="text" id="{{ $modalId }}-phone" class="form-control-erp" placeholder="+91 9876543210">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label" for="{{ $modalId }}-email">Email Address</label>
                        <input type="email" id="{{ $modalId }}-email" class="form-control-erp" placeholder="contact@company.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="{{ $modalId }}-gst">GST Number</label>
                        <input type="text" id="{{ $modalId }}-gst" class="form-control-erp" placeholder="27AAAAA0000A1Z5">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="{{ $modalId }}-address">Factory / Office Address</label>
                    <textarea id="{{ $modalId }}-address" class="form-control-erp" rows="2" placeholder="Plot No, Industrial Area..."></textarea>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 120px; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label" for="{{ $modalId }}-country">Country</label>
                        <select id="{{ $modalId }}-country" class="form-control-erp" onchange="onQuickCustomerCountryChange('{{ $modalId }}', this.value)">
                            <option value="">Select Country...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="{{ $modalId }}-state">State</label>
                        <select id="{{ $modalId }}-state" class="form-control-erp" onchange="onQuickCustomerStateChange('{{ $modalId }}', this.value)">
                            <option value="">Select State...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                            <label class="form-label" for="{{ $modalId }}-city" style="margin-bottom: 0;">City</label>
                            <a href="javascript:void(0)" onclick="quickAddCustomerCity('{{ $modalId }}')" style="font-size: 0.72rem; color: var(--primary); font-weight: 600; text-decoration: none;">+ Add City</a>
                        </div>
                        <select id="{{ $modalId }}-city" class="form-control-erp">
                            <option value="">Select City...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="{{ $modalId }}-pin">Pincode</label>
                        <input type="text" id="{{ $modalId }}-pin" class="form-control-erp" placeholder="400001">
                    </div>
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('{{ $modalId }}')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="{{ $modalId }}-save-btn">Save Customer</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    if (typeof window.openQuickCustomerModal !== 'function') {
        window.openQuickCustomerModal = async function (modalId) {
            modalId = modalId || 'quick-customer-modal';
            document.getElementById(modalId + '-form').reset();
            await window.loadQuickCustomerCountries(modalId);
            openModal(modalId);
        };

        window.loadQuickCustomerCountries = async function (modalId) {
            const countrySelect = document.getElementById(modalId + '-country');
            if (countrySelect.dataset.loaded === '1') {
                const india = [...countrySelect.options].find(option => option.dataset.code === 'IN');
                if (india) {
                    countrySelect.value = india.value;
                    await window.onQuickCustomerCountryChange(modalId, india.value);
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
                await window.onQuickCustomerCountryChange(modalId, indiaId);
            }
        };

        window.onQuickCustomerCountryChange = async function (modalId, countryId) {
            const stateSelect = document.getElementById(modalId + '-state');
            const citySelect = document.getElementById(modalId + '-city');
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
        };

        window.onQuickCustomerStateChange = async function (modalId, stateId) {
            const citySelect = document.getElementById(modalId + '-city');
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
        };

        window.quickAddCustomerCity = async function (modalId) {
            const stateId = document.getElementById(modalId + '-state').value;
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
                const citySelect = document.getElementById(modalId + '-city');
                const option = document.createElement('option');
                option.value = data.city.id;
                option.textContent = data.city.name;
                citySelect.appendChild(option);
                citySelect.value = data.city.id;
                showToast(`City "${data.city.name}" created and selected!`);
            } else {
                showToast(data.message || 'Failed to add city', 'error');
            }
        };

        window.saveQuickCustomer = async function (event, modalId, selectId) {
            event.preventDefault();
            const btn = document.getElementById(modalId + '-save-btn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
            try {
                const res = await fetch(`${APP_URL}/api/customers`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        name: document.getElementById(modalId + '-name').value,
                        contact_person: document.getElementById(modalId + '-person').value || null,
                        phone: document.getElementById(modalId + '-phone').value || null,
                        email: document.getElementById(modalId + '-email').value || null,
                        gst_number: document.getElementById(modalId + '-gst').value || null,
                        address: document.getElementById(modalId + '-address').value || null,
                        country_id: document.getElementById(modalId + '-country').value || null,
                        state_id: document.getElementById(modalId + '-state').value || null,
                        city_id: document.getElementById(modalId + '-city').value || null,
                        pincode: document.getElementById(modalId + '-pin').value || null
                    })
                });
                const data = await res.json();
                if (!res.ok) {
                    const message = data.errors && data.errors.name ? data.errors.name[0] : (data.message || 'Error saving customer');
                    showToast(message, 'error');
                    return;
                }
                const customer = data.customer;
                const select = document.getElementById(selectId);
                if (select) {
                    const option = document.createElement('option');
                    option.value = customer.id;
                    option.textContent = `${customer.name} (${customer.city_name || '—'})`;
                    select.appendChild(option);
                    select.value = String(customer.id);
                }
                closeModal(modalId);
                showToast(data.message || 'Customer added.');
            } catch (error) {
                showToast('Network error while saving.', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Save Customer';
            }
        };
    }
</script>
@endpush
@endif
