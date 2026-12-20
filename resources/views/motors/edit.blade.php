@extends('layout.app')
@section('title', 'Edit '.$motor->motor_id)
@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Correct {{ $motor->motor_id }}</h1>
        <p class="page-subtitle">Nameplate, complaint, promised date, and accessories. Stage changes stay on Stage Movement.</p>
    </div>
    <a href="{{ route('motors.show', $motor) }}" class="btn-erp btn-erp-secondary">Back</a>
</div>
<div class="erp-card" style="max-width:900px;margin:0 auto;">
    <form method="POST" action="{{ route('motors.update', $motor) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div class="form-group">
                <label class="form-label required" for="customer_id">Customer / Company</label>
                <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                    <div style="flex: 1; min-width: 0;">
                        <select name="customer_id" id="customer_id" class="form-control-erp" required>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" @selected(old('customer_id', $motor->customer_id) == $customer->id)>{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if(auth()->user()->hasPermission('customers.add'))
                    <button type="button" class="btn-erp btn-erp-primary" onclick="openInwardCustomerModal()" title="Add Customer / Company" style="width: 44px; min-width: 44px; height: 44px; padding: 0;">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                    @endif
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Customer serial</label>
                <input name="customer_serial_no" class="form-control-erp" value="{{ old('customer_serial_no', $motor->customer_serial_no) }}">
            </div>
            <div class="form-group">
                <label class="form-label" for="vendor_number">Vendor Number</label>
                <input name="vendor_number" id="vendor_number" class="form-control-erp" maxlength="50" value="{{ old('vendor_number', $motor->vendor_number) }}">
            </div>
            <div class="form-group">
                <label class="form-label" for="gate_pass_number">Gate Pass Number</label>
                <input name="gate_pass_number" id="gate_pass_number" class="form-control-erp" maxlength="50" value="{{ old('gate_pass_number', $motor->gate_pass_number) }}">
            </div>
            <div class="form-group">
                <label class="form-label" for="plant_area">Plant / Area</label>
                <input name="plant_area" id="plant_area" class="form-control-erp" maxlength="100" value="{{ old('plant_area', $motor->plant_area) }}">
            </div>
            <div class="form-group">
                <label class="form-label" for="work_order_number">Work Order Number</label>
                <input name="work_order_number" id="work_order_number" class="form-control-erp" maxlength="50" value="{{ old('work_order_number', $motor->work_order_number) }}">
            </div>
            <div class="form-group">
                <label class="form-label" for="work_order_date">Work Order Date</label>
                <input type="date" name="work_order_date" id="work_order_date" class="form-control-erp" value="{{ old('work_order_date', $motor->work_order_date?->format('Y-m-d')) }}">
            </div>
            <div class="form-group">
                <label class="form-label" for="gate_pass_date">Gate Pass Date</label>
                <input type="date" name="gate_pass_date" id="gate_pass_date" class="form-control-erp" value="{{ old('gate_pass_date', $motor->gate_pass_date?->format('Y-m-d')) }}">
            </div>
            <div class="form-group">
                <label class="form-label required">Make</label>
                <input name="make" class="form-control-erp" required value="{{ old('make', $motor->make) }}">
            </div>
            <div class="form-group">
                <label class="form-label">Model</label>
                <input name="model" class="form-control-erp" value="{{ old('model', $motor->model) }}">
            </div>
            <div class="form-group">
                <label class="form-label">Frame</label>
                <input name="frame_size" class="form-control-erp" value="{{ old('frame_size', $motor->frame_size) }}">
            </div>
            <div class="form-group">
                <label class="form-label required" for="job_type">Job type</label>
                <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                    <div style="flex: 1; min-width: 0;">
                        <select name="job_type" id="job_type" class="form-control-erp" required>
                            @foreach($jobTypes as $type)
                                <option value="{{ $type->code }}" @selected(old('job_type', $motor->job_type) === $type->code)>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="button" class="btn-erp btn-erp-primary" onclick="openQuickJobTypeModal('quick-job-type-modal')" title="Add Job Type" style="width: 44px; min-width: 44px; height: 44px; padding: 0;">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                    @if(auth()->user()->hasPermission('motors.inward'))
                    <a href="{{ route('job-types.index') }}" class="btn-erp btn-erp-secondary" title="Job Type List" style="width: 44px; min-width: 44px; height: 44px; padding: 0; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-list"></i>
                    </a>
                    @endif
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="motor_serial_no">Motor Sr. No.</label>
                <input name="motor_serial_no" id="motor_serial_no" class="form-control-erp" maxlength="100" value="{{ old('motor_serial_no', $motor->motor_serial_no) }}">
            </div>
            <div class="form-group">
                <label class="form-label" for="party_item_code">Party Item Code</label>
                <input name="party_item_code" id="party_item_code" class="form-control-erp" maxlength="100" value="{{ old('party_item_code', $motor->party_item_code) }}">
            </div>
            <div class="form-group">
                <label class="form-label" for="bearing_number">Bearing Number (DE)</label>
                <input name="bearing_number" id="bearing_number" class="form-control-erp" maxlength="100" value="{{ old('bearing_number', $motor->bearing_number) }}" placeholder="Drive end, e.g. 6312">
            </div>
            <div class="form-group">
                <label class="form-label" for="bearing_number_nde">Bearing Number (NDE)</label>
                <input name="bearing_number_nde" id="bearing_number_nde" class="form-control-erp" maxlength="100" value="{{ old('bearing_number_nde', $motor->bearing_number_nde) }}" placeholder="Non-drive end, e.g. 6310">
            </div>
            <div class="form-group">
                <label class="form-label" for="bearing_type">Bearing Type</label>
                <input name="bearing_type" id="bearing_type" class="form-control-erp" maxlength="100" value="{{ old('bearing_type', $motor->bearing_type) }}">
            </div>
            <div class="form-group">
                <label class="form-label" for="insulation_class">Insulation Class</label>
                <input name="insulation_class" id="insulation_class" class="form-control-erp" maxlength="20" value="{{ old('insulation_class', $motor->insulation_class) }}">
            </div>
            <div class="form-group"><label class="form-label" for="rating_hp">HP</label><input type="number" step="0.01" id="rating_hp" name="rating_hp" class="form-control-erp" value="{{ old('rating_hp', $motor->rating_hp) }}"></div>
            <div class="form-group"><label class="form-label" for="rating_kw">kW</label><input type="number" step="0.01" id="rating_kw" name="rating_kw" class="form-control-erp" value="{{ old('rating_kw', $motor->rating_kw) }}"></div>
            <div class="form-group"><label class="form-label">RPM</label><input type="number" name="rpm" class="form-control-erp" value="{{ old('rpm', $motor->rpm) }}"></div>
            <div class="form-group"><label class="form-label">Voltage</label><input name="voltage" class="form-control-erp" value="{{ old('voltage', $motor->voltage) }}"></div>
            <div class="form-group"><label class="form-label">Current</label><input name="current_rating" class="form-control-erp" value="{{ old('current_rating', $motor->current_rating) }}"></div>
            <div class="form-group">
                <label class="form-label">Phase</label>
                <select name="phase" class="form-control-erp">
                    <option value="">—</option>
                    <option value="1" @selected(old('phase', $motor->phase) == '1')>1 phase</option>
                    <option value="3" @selected(old('phase', $motor->phase) == '3')>3 phase</option>
                </select>
            </div>
            <div class="form-group"><label class="form-label">Poles</label><input type="number" name="poles" class="form-control-erp" value="{{ old('poles', $motor->poles) }}"></div>
            <div class="form-group"><label class="form-label">Frequency</label><input name="frequency" class="form-control-erp" value="{{ old('frequency', $motor->frequency) }}" placeholder="50 Hz"></div>
            <div class="form-group"><label class="form-label">Mounting</label><input name="mounting" class="form-control-erp" value="{{ old('mounting', $motor->mounting) }}" placeholder="B3, B5, V1"></div>
            <div class="form-group">
                <label class="form-label">Promised date</label>
                <input type="date" name="promised_date" class="form-control-erp" value="{{ old('promised_date', $motor->promised_date?->format('Y-m-d')) }}">
            </div>
            <div class="form-group">
                <label class="form-label" for="location_id">Bay</label>
                <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                    <div style="flex: 1; min-width: 0;">
                        <select name="location_id" id="location_id" class="form-control-erp">
                            <option value="">Unassigned</option>
                            @foreach($locations as $location)
                                <option value="{{ $location->id }}" @selected(old('location_id', $motor->location_id) == $location->id)>{{ $location->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if(auth()->user()->hasPermission('locations.add'))
                    <button type="button" class="btn-erp btn-erp-primary" onclick="openQuickLocationModal('quick-location-modal')" title="Add Location" style="width: 44px; min-width: 44px; height: 44px; padding: 0;">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                    @endif
                </div>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="extra_details">Extra Details</label>
            <textarea name="extra_details" id="extra_details" class="form-control-erp" rows="2" maxlength="2000">{{ old('extra_details', $motor->extra_details) }}</textarea>
        </div>
        <div class="form-group">
            <label class="form-label" for="technical_specifications">Technical Specifications</label>
            <textarea name="technical_specifications" id="technical_specifications" class="form-control-erp" rows="2" maxlength="2000">{{ old('technical_specifications', $motor->technical_specifications) }}</textarea>
        </div>
        <div class="form-group">
            <label class="form-label required">Complaint</label>
            <textarea name="complaint" class="form-control-erp" rows="3" required>{{ old('complaint', $motor->complaint) }}</textarea>
        </div>
        <h3>Accessories received</h3>
        @php $rows = old('accessories', $motor->accessories ?? []); $rows = array_pad($rows, 4, ['item_code' => '', 'name' => '', 'quantity' => '', 'returned' => false]); @endphp
        @foreach($rows as $i => $row)
            <div style="display:grid;grid-template-columns:1fr 2fr 1fr auto;gap:8px;margin-bottom:8px;">
                <input name="accessories[{{ $i }}][item_code]" class="form-control-erp" placeholder="Item code" maxlength="50" value="{{ $row['item_code'] ?? '' }}">
                <input name="accessories[{{ $i }}][name]" class="form-control-erp" placeholder="Pulley, fan cover, terminal box" value="{{ $row['name'] ?? '' }}">
                <input name="accessories[{{ $i }}][quantity]" class="form-control-erp" placeholder="Qty" value="{{ $row['quantity'] ?? '' }}">
                <label style="display:flex;align-items:center;gap:6px;"><input type="checkbox" name="accessories[{{ $i }}][returned]" value="1" @checked(!empty($row['returned']))> Returned</label>
            </div>
        @endforeach
        <div class="form-group" style="margin-top: 12px;">
            <label class="form-label">Motor & Nameplate Photos</label>
            @include('partials.image-uploader', [
                'field' => 'photos',
                'multiple' => true,
                'existing' => $motor->photos ?? [],
                'removeName' => 'remove_photos[]',
            ])
        </div>
        <button class="btn-erp btn-erp-primary" type="submit">Save corrections</button>
    </form>
</div>

@if(auth()->user()->hasPermission('customers.add'))
<div class="erp-modal-backdrop" id="inward-customer-modal">
    <div class="erp-modal" style="max-width: 720px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title">Add Customer / Company</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('inward-customer-modal')">&times;</button>
        </div>
        <form id="inward-customer-form" onsubmit="saveInwardCustomer(event)">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="inward-cust-name">Company / Customer Name</label>
                    <input type="text" id="inward-cust-name" class="form-control-erp" required placeholder="e.g., Tata Steel Ltd.">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label" for="inward-cust-person">Contact Person</label>
                        <input type="text" id="inward-cust-person" class="form-control-erp" placeholder="e.g., Rajesh Sharma">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="inward-cust-phone">Phone / Mobile</label>
                        <input type="text" id="inward-cust-phone" class="form-control-erp" placeholder="+91 9876543210">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label" for="inward-cust-email">Email Address</label>
                        <input type="email" id="inward-cust-email" class="form-control-erp" placeholder="contact@company.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="inward-cust-gst">GST Number</label>
                        <input type="text" id="inward-cust-gst" class="form-control-erp" placeholder="27AAAAA0000A1Z5">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="inward-cust-vendor-code">Vendor Code (Kranti Vendor Code)</label>
                    <input type="text" id="inward-cust-vendor-code" class="form-control-erp" maxlength="50" placeholder="Kranti vendor code">
                </div>
                <div class="form-group">
                    <label class="form-label" for="inward-cust-address">Factory / Office Address</label>
                    <textarea id="inward-cust-address" class="form-control-erp" rows="2" placeholder="Plot No, Industrial Area..."></textarea>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 120px; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label" for="inward-cust-country">Country</label>
                        <select id="inward-cust-country" class="form-control-erp" onchange="onInwardCountryChange(this.value)">
                            <option value="">Select Country...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="inward-cust-state">State</label>
                        <select id="inward-cust-state" class="form-control-erp" onchange="onInwardStateChange(this.value)">
                            <option value="">Select State...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                            <label class="form-label" for="inward-cust-city" style="margin-bottom: 0;">City</label>
                            <a href="javascript:void(0)" onclick="quickAddInwardCity()" style="font-size: 0.72rem; color: var(--primary); font-weight: 600; text-decoration: none;">+ Add City</a>
                        </div>
                        <select id="inward-cust-city" class="form-control-erp">
                            <option value="">Select City...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="inward-cust-pin">Pincode</label>
                        <input type="text" id="inward-cust-pin" class="form-control-erp" placeholder="400001">
                    </div>
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('inward-customer-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="inward-save-cust-btn">Save Customer</button>
            </div>
        </form>
    </div>
</div>
@endif
@include('partials.quick-add-location', ['selectId' => 'location_id', 'modalId' => 'quick-location-modal'])
@include('partials.quick-add-job-type', ['selectId' => 'job_type', 'modalId' => 'quick-job-type-modal'])
@endsection

@push('scripts')
<script>
    (function () {
        var hpInput = document.getElementById('rating_hp');
        var kwInput = document.getElementById('rating_kw');
        if (!hpInput || !kwInput) return;

        var HP_TO_KW_FACTOR = 0.7457;
        var KW_TO_HP_FACTOR = 1.341;
        var isSyncing = false;

        function formatRating(value) {
            return parseFloat(value.toFixed(2)).toString();
        }

        hpInput.addEventListener('input', function () {
            if (isSyncing) return;
            isSyncing = true;
            var raw = hpInput.value.trim();
            if (raw === '') {
                kwInput.value = '';
            } else {
                var hp = parseFloat(raw);
                if (!isNaN(hp) && isFinite(hp) && hp >= 0) {
                    kwInput.value = formatRating(hp * HP_TO_KW_FACTOR);
                }
            }
            isSyncing = false;
        });

        kwInput.addEventListener('input', function () {
            if (isSyncing) return;
            isSyncing = true;
            var raw = kwInput.value.trim();
            if (raw === '') {
                hpInput.value = '';
            } else {
                var kw = parseFloat(raw);
                if (!isNaN(kw) && isFinite(kw) && kw >= 0) {
                    hpInput.value = formatRating(kw * KW_TO_HP_FACTOR);
                }
            }
            isSyncing = false;
        });
    })();
</script>
@endpush

@if(auth()->user()->hasPermission('customers.add'))
@push('scripts')
<script>
    async function openInwardCustomerModal() {
        document.getElementById('inward-customer-form').reset();
        await loadInwardCountries();
        openModal('inward-customer-modal');
    }

    async function loadInwardCountries() {
        const countrySelect = document.getElementById('inward-cust-country');
        if (countrySelect.dataset.loaded === '1') {
            const india = [...countrySelect.options].find(option => option.dataset.code === 'IN');
            if (india) {
                countrySelect.value = india.value;
                await onInwardCountryChange(india.value);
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
            await onInwardCountryChange(indiaId);
        }
    }

    async function onInwardCountryChange(countryId) {
        const stateSelect = document.getElementById('inward-cust-state');
        const citySelect = document.getElementById('inward-cust-city');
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

    async function onInwardStateChange(stateId) {
        const citySelect = document.getElementById('inward-cust-city');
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

    async function quickAddInwardCity() {
        const stateId = document.getElementById('inward-cust-state').value;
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
            const citySelect = document.getElementById('inward-cust-city');
            const option = document.createElement('option');
            option.value = data.city.id;
            option.textContent = data.city.name;
            option.selected = true;
            citySelect.appendChild(option);
            citySelect.value = data.city.id;
            showToast(`City "${data.city.name}" created and selected!`);
        } else {
            showToast(data.message || 'Failed to add city', 'error');
        }
    }

    async function saveInwardCustomer(event) {
        event.preventDefault();
        const btn = document.getElementById('inward-save-cust-btn');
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
                    name: document.getElementById('inward-cust-name').value,
                    contact_person: document.getElementById('inward-cust-person').value || null,
                    phone: document.getElementById('inward-cust-phone').value || null,
                    email: document.getElementById('inward-cust-email').value || null,
                    gst_number: document.getElementById('inward-cust-gst').value || null,
                    vendor_code: document.getElementById('inward-cust-vendor-code').value || null,
                    address: document.getElementById('inward-cust-address').value || null,
                    country_id: document.getElementById('inward-cust-country').value || null,
                    state_id: document.getElementById('inward-cust-state').value || null,
                    city_id: document.getElementById('inward-cust-city').value || null,
                    pincode: document.getElementById('inward-cust-pin').value || null
                })
            });
            const data = await res.json();
            if (!res.ok) {
                const message = data.errors && data.errors.name ? data.errors.name[0] : (data.message || 'Error saving customer');
                showToast(message, 'error');
                return;
            }
            const customer = data.customer;
            const select = document.getElementById('customer_id');
            const option = document.createElement('option');
            option.value = customer.id;
            option.textContent = customer.name;
            select.appendChild(option);
            select.value = String(customer.id);
            closeModal('inward-customer-modal');
            showToast(data.message || 'Customer added.');
        } catch (error) {
            showToast('Network error while saving.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Save Customer';
        }
    }
</script>
@endpush
@endif
