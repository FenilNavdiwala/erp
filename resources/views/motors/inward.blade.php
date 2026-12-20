@extends('layout.app')

@section('title', 'Motor Inward Receipt')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Motor Inward & Job Creation</h1>
        <p class="page-subtitle">Receive motor from customer, capture technical nameplate details, and auto-generate Job Card</p>
    </div>
    {{-- <div>
        <a href="{{ url('/motors') }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-arrow-left"></i> Back to Motors
        </a>
    </div> --}}
</div>

<div class="erp-card" style="max-width: 900px; margin: 0 auto;">
    <form action="{{ route('motors.inward.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        @php
            $barcodeMode = old('barcode_mode', 'reuse');
            $isReuseMode = $barcodeMode !== 'auto';
        @endphp

        <div style="font-weight: 700; font-size: 1.1rem; color: var(--primary); margin-bottom: 16px; padding-bottom: 8px; border-bottom: 1px solid var(--surface-border-subtle); display: flex; align-items: center; gap: 8px;">
            <i class="fa-solid fa-barcode"></i> Barcode / Tag Option
        </div>

        <div class="barcode-mode-selector" style="margin-bottom: 20px;">
            <div class="barcode-mode-grid">
                <label class="barcode-mode-card" id="mode-card-reuse" style="display: flex; align-items: flex-start; gap: 10px; padding: 12px 14px; border: 1.5px solid {{ $isReuseMode ? 'var(--primary)' : 'var(--surface-border)' }}; border-radius: 10px; cursor: pointer; background: {{ $isReuseMode ? '#fff7ed' : '#fff' }};">
                    <input type="radio" name="barcode_mode" value="reuse" id="barcode_mode_reuse" @checked($isReuseMode) style="margin-top: 3px;">
                    <div>
                        <div style="font-weight: 700; font-size: 0.92rem; color: var(--text-primary);">Scan &amp; Reuse Existing Barcode / Tag</div>
                        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 2px;">Scan a pre-printed or existing physical tag before generating a new one.</div>
                    </div>
                </label>

                <label class="barcode-mode-card" id="mode-card-auto" style="display: flex; align-items: flex-start; gap: 10px; padding: 12px 14px; border: 1.5px solid {{ !$isReuseMode ? 'var(--primary)' : 'var(--surface-border)' }}; border-radius: 10px; cursor: pointer; background: {{ !$isReuseMode ? '#fff7ed' : '#fff' }};">
                    <input type="radio" name="barcode_mode" value="auto" id="barcode_mode_auto" @checked(!$isReuseMode) style="margin-top: 3px;">
                    <div>
                        <div style="font-weight: 700; font-size: 0.92rem; color: var(--text-primary);">Generate New Barcode</div>
                        <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 2px;">Auto-generate a new unique barcode (BC-MTR-...) on Job Card creation.</div>
                    </div>
                </label>
            </div>

            <div id="existing-barcode-panel" style="display: {{ $isReuseMode ? 'block' : 'none' }};">
                <div class="barcode-scanner-box">
                    <i class="fa-solid fa-barcode" style="font-size: 1.3rem; color: var(--primary);"></i>
                    <input type="text" name="existing_barcode" id="existing_barcode" placeholder="Scan existing barcode/tag or type code..." value="{{ old('existing_barcode') }}" autocomplete="off">
                    <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="openCameraScanner('existing_barcode', handleExistingBarcodeScan)" title="Scan with camera">
                        <i class="fa-solid fa-camera"></i> Camera
                    </button>
                    <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="checkExistingBarcode()" title="Verify barcode availability">
                        <i class="fa-solid fa-magnifying-glass"></i> Check
                    </button>
                    <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="clearExistingBarcode()" title="Clear barcode">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <div id="barcode-reuse-status" style="margin-top: 8px; font-size: 0.82rem; display: none;"></div>
                @error('existing_barcode')
                    <div style="color: #dc2626; font-size: 0.82rem; margin-top: 6px; font-weight: 600;">{{ $message }}</div>
                @enderror
            </div>

            <div id="auto-barcode-note" style="display: {{ $isReuseMode ? 'none' : 'block' }}; font-size: 0.82rem; color: var(--text-muted); background: #f8fafc; border: 1px solid var(--surface-border); border-radius: 8px; padding: 10px 12px;">
                <i class="fa-solid fa-wand-magic-sparkles" style="color: var(--primary);"></i> A new barcode will be generated automatically when you click <strong>Generate Motor ID &amp; Job Card</strong>.
            </div>
        </div>

        <div style="font-weight: 700; font-size: 1.1rem; color: var(--primary); margin-bottom: 16px; padding-bottom: 8px; border-bottom: 1px solid var(--surface-border-subtle); display: flex; align-items: center; gap: 8px;">
            <i class="fa-solid fa-building-user"></i> Customer Information
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label class="form-label required" for="customer_id">Customer / Company</label>
                <div style="display: flex; gap: 0; align-items: stretch; wxidth: 100%;">
                    <div style="flex: 1; min-width: 0;">
                        <select name="customer_id" id="customer_id" class="form-control-erp" required>
                            <option value="">Select Customer...</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ old('customer_id') == $c->id ? 'selected' : '' }}>
                                    {{ $c->name }} ({{ $c->cityRelation?->name ?? $c->city_name ?? '—' }})
                                </option>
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
                <label class="form-label" for="customer_serial_no">Customer Serial Number</label>
                <input type="text" name="customer_serial_no" id="customer_serial_no" class="form-control-erp" value="{{ old('customer_serial_no', $nextCustomerSerial) }}" readonly tabindex="-1" aria-readonly="true">
            </div>

            {{-- <div class="form-group">
                <label class="form-label" for="vendor_number">Vendor Number</label>
                <input type="text" name="vendor_number" id="vendor_number" class="form-control-erp" value="{{ old('vendor_number') }}" maxlength="50" placeholder="Vendor number">
            </div> --}}

            <div class="form-group">
                <label class="form-label" for="gate_pass_number">Gate Pass Number</label>
                <input type="text" name="gate_pass_number" id="gate_pass_number" class="form-control-erp" value="{{ old('gate_pass_number') }}" maxlength="50" placeholder="Gate pass number">
            </div>

            <div class="form-group">
                <label class="form-label" for="plant_area">Plant / Area</label>
                <input type="text" name="plant_area" id="plant_area" class="form-control-erp" value="{{ old('plant_area') }}" maxlength="100" placeholder="Plant or area">
            </div>

            <div class="form-group">
                <label class="form-label" for="work_order_number">Work Order Number</label>
                <input type="text" name="work_order_number" id="work_order_number" class="form-control-erp" value="{{ old('work_order_number') }}" maxlength="50" placeholder="Work order number">
            </div>

            <div class="form-group">
                <label class="form-label" for="work_order_date">Work Order Date</label>
                <input type="date" name="work_order_date" id="work_order_date" class="form-control-erp" value="{{ old('work_order_date') }}">
            </div>

            <div class="form-group">
                <label class="form-label" for="gate_pass_date">Gate Pass Date</label>
                <input type="date" name="gate_pass_date" id="gate_pass_date" class="form-control-erp" value="{{ old('gate_pass_date') }}">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="extra_details">Extra Details</label>
            <textarea name="extra_details" id="extra_details" class="form-control-erp" rows="2" maxlength="2000" placeholder="Any extra customer or receipt notes">{{ old('extra_details') }}</textarea>
        </div>

       

        <div style="font-weight: 700; font-size: 1.1rem; color: var(--primary); margin: 24px 0 16px; padding-bottom: 8px; border-bottom: 1px solid var(--surface-border-subtle); display: flex; align-items: center; gap: 8px;">
            <i class="fa-solid fa-gears"></i> Nameplate & Technical Specifications
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label class="form-label required" for="make">Make / Manufacturer</label>
                <input type="text" name="make" id="make" class="form-control-erp" required placeholder="e.g., Siemens, ABB, Crompton" value="{{ old('make') }}">
            </div>

            <div class="form-group">
                <label class="form-label" for="model">Model / Type</label>
                <input type="text" name="model" id="model" class="form-control-erp" placeholder="e.g., 1LG4 280-4AA" value="{{ old('model') }}">
            </div>

            <div class="form-group">
                <label class="form-label required" for="job_type">Job Type</label>
                <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                    <div style="flex: 1; min-width: 0;">
                        <select name="job_type" id="job_type" class="form-control-erp" required>
                            @foreach($jobTypes as $type)
                                <option value="{{ $type->code }}" @selected(old('job_type', 'rewinding') === $type->code)>{{ $type->name }}</option>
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
                <input type="text" name="motor_serial_no" id="motor_serial_no" class="form-control-erp" value="{{ old('motor_serial_no') }}" maxlength="100" placeholder="Nameplate serial number">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label class="form-label" for="party_item_code">Party Item Code</label>
                <input type="text" name="party_item_code" id="party_item_code" class="form-control-erp" value="{{ old('party_item_code') }}" maxlength="100" placeholder="Party item code">
            </div>
            <div class="form-group">
                <label class="form-label" for="bearing_number">Bearing Number (DE)</label>
                <input type="text" name="bearing_number" id="bearing_number" class="form-control-erp" value="{{ old('bearing_number') }}" maxlength="100" placeholder="Drive end, e.g. 6312">
            </div>
            <div class="form-group">
                <label class="form-label" for="bearing_number_nde">Bearing Number (NDE)</label>
                <input type="text" name="bearing_number_nde" id="bearing_number_nde" class="form-control-erp" value="{{ old('bearing_number_nde') }}" maxlength="100" placeholder="Non-drive end, e.g. 6310">
            </div>
            <div class="form-group">
                <label class="form-label" for="bearing_type">Bearing Type</label>
                <input type="text" name="bearing_type" id="bearing_type" class="form-control-erp" value="{{ old('bearing_type') }}" maxlength="100" placeholder="e.g. Ball, Roller">
            </div>
            <div class="form-group">
                <label class="form-label" for="insulation_class">Insulation Class</label>
                <input type="text" name="insulation_class" id="insulation_class" class="form-control-erp" value="{{ old('insulation_class') }}" maxlength="20" placeholder="e.g. F, H">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="technical_specifications">Technical Specifications</label>
            <textarea name="technical_specifications" id="technical_specifications" class="form-control-erp" rows="2" maxlength="2000" placeholder="Additional nameplate or technical notes">{{ old('technical_specifications') }}</textarea>
        </div>

        <div class="form-group">
            <label class="form-label" for="photos">Motor & Nameplate Photos</label>
            @include('partials.image-uploader', [
                'field' => 'photos',
                'multiple' => true,
            ])
        </div>

        <div class="form-group">
            <label class="form-label required" for="complaint">Reported Complaint / Reason for Receipt</label>
            <textarea name="complaint" id="complaint" class="form-control-erp" rows="2" required placeholder="e.g., Burnt coils, smoke detected, bearing sound, high vibration...">{{ old('complaint') }}</textarea>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 14px;">
            <div class="form-group">
                <label class="form-label" for="rating_hp">Rating (HP) <span style="color: var(--primary); font-size: 0.75rem;">(HP or kW req.)</span></label>
                <input type="text" inputmode="decimal" data-numeric="decimal" name="rating_hp" id="rating_hp" class="form-control-erp" placeholder="e.g., 50" value="{{ old('rating_hp') }}" autocomplete="off">
            </div>

            <div class="form-group">
                <label class="form-label" for="rating_kw">Rating (kW)</label>
                <input type="text" inputmode="decimal" data-numeric="decimal" name="rating_kw" id="rating_kw" class="form-control-erp" placeholder="e.g., 37" value="{{ old('rating_kw') }}" autocomplete="off">
            </div>

            <div class="form-group">
                <label class="form-label" for="rpm">Speed (RPM)</label>
                <input type="text" inputmode="numeric" data-numeric="integer" name="rpm" id="rpm" class="form-control-erp" placeholder="e.g., 1440" value="{{ old('rpm') }}" autocomplete="off">
            </div>

            <div class="form-group">
                <label class="form-label" for="voltage">Voltage (V)</label>
                <input type="text" name="voltage" id="voltage" class="form-control-erp" placeholder="e.g., 415 V" value="{{ old('voltage', '415 V') }}">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label class="form-label" for="current_rating">Full Load Current (A)</label>
                <input type="text" name="current_rating" id="current_rating" class="form-control-erp" placeholder="e.g., 68 A" value="{{ old('current_rating') }}">
            </div>

            <div class="form-group">
                <label class="form-label" for="frame_size">Frame size</label>
                <input type="text" name="frame_size" id="frame_size" class="form-control-erp" placeholder="e.g. 132M" value="{{ old('frame_size') }}">
            </div>

            {{-- Initial Workshop Bay is not captured on inward; location_id is stored as null.
            <div class="form-group">
                <label class="form-label" for="location_id">Initial Workshop Bay</label>
                <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                    <div style="flex: 1; min-width: 0;">
                        <select name="location_id" id="location_id" class="form-control-erp">
                            @foreach($locations as $l)
                                <option value="{{ $l->id }}" {{ $l->code === 'LOC-INSP' ? 'selected' : '' }}>
                                    {{ $l->name }} ({{ $l->code }})
                                </option>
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
            --}}
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:14px;">
            <div class="form-group">
                <label class="form-label" for="phase">Phase</label>
                <select name="phase" id="phase" class="form-control-erp">
                    <option value="">—</option>
                    <option value="1" @selected(old('phase') == '1')>1 phase</option>
                    <option value="3" @selected(old('phase', '3') == '3')>3 phase</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="poles">Poles</label>
                <input type="text" inputmode="numeric" data-numeric="integer" name="poles" id="poles" class="form-control-erp" value="{{ old('poles') }}" placeholder="4" autocomplete="off">
            </div>
            <div class="form-group">
                <label class="form-label" for="frequency">Frequency</label>
                <input name="frequency" id="frequency" class="form-control-erp" value="{{ old('frequency', '50 Hz') }}">
            </div>
            <div class="form-group">
                <label class="form-label" for="mounting">Mounting</label>
                <input name="mounting" id="mounting" class="form-control-erp" value="{{ old('mounting') }}" placeholder="B3">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div class="form-group">
                <label class="form-label" for="promised_days">Days</label>
                <input type="text" inputmode="numeric" data-numeric="integer" name="promised_days" id="promised_days" class="form-control-erp" placeholder="e.g. 7" value="{{ old('promised_days') }}" autocomplete="off">
            </div>
        </div>

        @php
            $oldAccessories = old('accessories');
            $accessoryRows = is_array($oldAccessories) && count($oldAccessories) > 0
                ? array_values($oldAccessories)
                : [['item_code' => '', 'name' => '', 'quantity' => '']];
        @endphp
        <div class="accessory-line-toolbar">
            <h3>Accessories received with the motor</h3>
            <button type="button" class="btn-erp btn-erp-primary btn-erp-sm" id="add-accessory">
                <i class="fa-solid fa-plus"></i> Add item
            </button>
        </div>
        <div class="table-responsive">
            <table class="erp-table" id="accessory-table">
                <thead>
                    <tr>
                        <th>Item Code</th>
                        <th>Item</th>
                        <th>Qty</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="accessory-body">
                    @foreach($accessoryRows as $i => $row)
                        <tr>
                            <td><input name="accessories[{{ $i }}][item_code]" class="form-control-erp" placeholder="Item code" value="{{ $row['item_code'] ?? '' }}" maxlength="50"></td>
                            <td><input name="accessories[{{ $i }}][name]" class="form-control-erp" placeholder="Pulley, coupling, fan cover, terminal box" value="{{ $row['name'] ?? '' }}"></td>
                            <td><input name="accessories[{{ $i }}][quantity]" class="form-control-erp" placeholder="Qty" value="{{ $row['quantity'] ?? '' }}"></td>
                            <td>
                                @if($i > 0)
                                    <button type="button" class="remove-accessory" title="Delete item" aria-label="Delete item">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid var(--surface-border-subtle); display: flex; justify-content: flex-end; gap: 12px;">
            {{-- <a href="{{ url('/motors') }}" class="btn-erp btn-erp-secondary">Cancel</a> --}}
            <button type="submit" id="generate-job-btn" class="btn-erp btn-erp-primary" style="padding: 10px 24px;">
                <i class="fa-solid fa-check"></i> Generate Motor ID & Job Card
            </button>
        </div>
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
                        <input type="text" id="inward-cust-phone" class="form-control-erp" maxlength="20" placeholder="+91 9876543210">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label" for="inward-cust-email">Email Address</label>
                        <input type="email" id="inward-cust-email" class="form-control-erp" maxlength="255" placeholder="contact@company.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="inward-cust-gst">GST Number</label>
                        <input type="text" id="inward-cust-gst" class="form-control-erp" maxlength="20" placeholder="27AAAAA0000A1Z5">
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
                        <input type="text" id="inward-cust-pin" class="form-control-erp" maxlength="10" placeholder="400001">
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
{{-- @include('partials.quick-add-location', ['selectId' => 'location_id', 'modalId' => 'quick-location-modal']) --}}
@include('partials.quick-add-job-type', ['selectId' => 'job_type', 'modalId' => 'quick-job-type-modal'])
@endsection

@push('styles')
<style>
    .accessory-line-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin: 8px 0 12px;
    }
    .accessory-line-toolbar h3 {
        margin: 0;
        font-size: 1rem;
    }
    #accessory-table .remove-accessory {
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
    #accessory-table .remove-accessory:hover {
        background: #fef2f2;
        border-color: #dc2626;
    }
    #accessory-table td:last-child,
    #accessory-table th:last-child {
        width: 52px;
        text-align: center;
        white-space: nowrap;
    }
    #customer_serial_no[readonly] {
        background: #f3f4f6;
        color: #374151;
        cursor: default;
    }
    #photos.form-control-erp {
        width: 100%;
        min-width: 0;
    }
    .barcode-mode-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-bottom: 12px;
    }
    @media (max-width: 768px) {
        .barcode-mode-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    (function () {
        function keepNumeric(input) {
            var decimal = input.getAttribute('data-numeric') === 'decimal';
            var value = input.value || '';
            if (decimal) {
                value = value.replace(/[^\d.]/g, '');
                var dot = value.indexOf('.');
                if (dot !== -1) {
                    value = value.slice(0, dot + 1) + value.slice(dot + 1).replace(/\./g, '');
                }
            } else {
                value = value.replace(/\D/g, '');
            }
            if (input.value !== value) input.value = value;
        }

        document.querySelectorAll('[data-numeric]').forEach(function (input) {
            input.addEventListener('input', function () { keepNumeric(input); });
        });
    })();
</script>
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
<script>
    (function () {
        var reuseRadio = document.getElementById('barcode_mode_reuse');
        var autoRadio = document.getElementById('barcode_mode_auto');
        var reuseCard = document.getElementById('mode-card-reuse');
        var autoCard = document.getElementById('mode-card-auto');
        var panel = document.getElementById('existing-barcode-panel');
        var autoNote = document.getElementById('auto-barcode-note');
        var input = document.getElementById('existing_barcode');
        var statusEl = document.getElementById('barcode-reuse-status');

        if (!reuseRadio || !autoRadio || !panel || !autoNote || !input) return;

        function setCardState(card, active) {
            if (!card) return;
            card.style.borderColor = active ? 'var(--primary)' : 'var(--surface-border)';
            card.style.background = active ? '#fff7ed' : '#fff';
        }

        function syncBarcodeMode(focusInput) {
            var isReuse = reuseRadio.checked;
            panel.style.display = isReuse ? 'block' : 'none';
            autoNote.style.display = isReuse ? 'none' : 'block';
            setCardState(reuseCard, isReuse);
            setCardState(autoCard, !isReuse);

            if (!isReuse) {
                input.value = '';
                input.dataset.taken = '';
                if (statusEl) {
                    statusEl.style.display = 'none';
                    statusEl.innerHTML = '';
                }
            } else if (focusInput) {
                input.focus();
            }
        }

        reuseRadio.addEventListener('change', function () { syncBarcodeMode(true); });
        autoRadio.addEventListener('change', function () { syncBarcodeMode(false); });

        if (reuseRadio.checked && !(input.value || '').trim()) {
            input.focus();
        }

        input.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                window.checkExistingBarcode();
            }
        });

        window.handleExistingBarcodeScan = function (code) {
            reuseRadio.checked = true;
            syncBarcodeMode(false);
            input.value = (code || '').trim();
            window.checkExistingBarcode();
        };

        window.clearExistingBarcode = function () {
            input.value = '';
            input.dataset.taken = '';
            if (statusEl) {
                statusEl.style.display = 'none';
                statusEl.innerHTML = '';
            }
            input.focus();
        };

        window.checkExistingBarcode = async function () {
            var code = (input.value || '').trim();
            input.value = code;
            if (!code) {
                input.dataset.taken = '';
                if (statusEl) {
                    statusEl.style.display = 'none';
                    statusEl.innerHTML = '';
                }
                return;
            }
            if (!statusEl) return;

            input.dataset.taken = '';
            statusEl.style.display = 'block';
            statusEl.style.color = 'var(--text-muted)';
            statusEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Checking barcode...';

            try {
                var res = await fetch(`${APP_URL}/api/motors/by-barcode/${encodeURIComponent(code)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (res.status === 404) {
                    input.dataset.taken = '';
                    statusEl.style.color = '#15803d';
                    statusEl.innerHTML = '<i class="fa-solid fa-circle-check"></i> Barcode <strong>' + code.replace(/[<>&"]/g, '') + '</strong> is available and will be reused for this motor.';
                    return;
                }
                if (res.ok) {
                    var motor = await res.json();
                    input.dataset.taken = '1';
                    statusEl.style.color = '#b45309';
                    statusEl.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> Barcode is already assigned to <strong>' + (motor.motor_id || 'existing motor') + '</strong> (' + (motor.make || '') + ' • ' + (motor.status || '') + '). Please use an unassigned tag or switch to Generate New Barcode.';
                    return;
                }
                statusEl.style.display = 'none';
            } catch (e) {
                statusEl.style.display = 'none';
            }
        };

        var form = input.closest('form');
        if (form) {
            form.addEventListener('submit', function (event) {
                if (!reuseRadio.checked) return;

                var code = (input.value || '').trim();
                input.value = code;
                if (code && input.dataset.taken !== '1') return;

                event.preventDefault();
                event.stopImmediatePropagation();
                statusEl.style.display = 'block';
                if (!code) {
                    statusEl.style.color = '#dc2626';
                    statusEl.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> Scan or enter an existing barcode/tag, or choose Generate New Barcode.';
                }
                input.focus();
            });
        }
    })();
</script>
<script>
    (function () {
        var form = document.getElementById('generate-job-btn');
        form = form ? form.form : null;
        if (!form) return;

        var submitting = false;
        form.addEventListener('submit', function (event) {
            var button = document.getElementById('generate-job-btn');
            if (!button) return;
            if (submitting) {
                event.preventDefault();
                return;
            }
            submitting = true;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Generating...';
        });
    })();
</script>
<script>
    (function () {
        var body = document.getElementById('accessory-body');
        var addButton = document.getElementById('add-accessory');
        if (!body || !addButton) return;

        function reindex() {
            body.querySelectorAll('tr').forEach(function (row, index) {
                row.querySelectorAll('input').forEach(function (input) {
                    input.name = input.name.replace(/accessories\[\d+\]/, 'accessories[' + index + ']');
                });
                var button = row.querySelector('.remove-accessory');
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
            var index = body.querySelectorAll('tr').length;
            var row = document.createElement('tr');
            row.innerHTML =
                '<td><input name="accessories[' + index + '][item_code]" class="form-control-erp" placeholder="Item code" maxlength="50"></td>' +
                '<td><input name="accessories[' + index + '][name]" class="form-control-erp" placeholder="Pulley, coupling, fan cover, terminal box"></td>' +
                '<td><input name="accessories[' + index + '][quantity]" class="form-control-erp" placeholder="Qty"></td>' +
                '<td><button type="button" class="remove-accessory" title="Delete item" aria-label="Delete item"><i class="fa-solid fa-trash"></i></button></td>';
            body.appendChild(row);
            bindRemove(row.querySelector('.remove-accessory'));
            reindex();
            row.querySelector('input').focus();
        }

        body.querySelectorAll('.remove-accessory').forEach(bindRemove);
        addButton.addEventListener('click', addRow);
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
                    name: document.getElementById('inward-cust-name').value.trim(),
                    contact_person: document.getElementById('inward-cust-person').value.trim() || null,
                    phone: document.getElementById('inward-cust-phone').value.trim() || null,
                    email: document.getElementById('inward-cust-email').value.trim() || null,
                    gst_number: document.getElementById('inward-cust-gst').value.trim() || null,
                    vendor_code: document.getElementById('inward-cust-vendor-code').value.trim() || null,
                    address: document.getElementById('inward-cust-address').value.trim() || null,
                    country_id: document.getElementById('inward-cust-country').value || null,
                    state_id: document.getElementById('inward-cust-state').value || null,
                    city_id: document.getElementById('inward-cust-city').value || null,
                    pincode: document.getElementById('inward-cust-pin').value.trim() || null
                })
            });
            const data = await res.json();
            if (!res.ok) {
                const firstError = data.errors
                    ? Object.values(data.errors).flat()[0]
                    : null;
                showToast(firstError || data.message || 'Error saving customer', 'error');
                return;
            }
            const customer = data.customer;
            const select = document.getElementById('customer_id');
            const option = document.createElement('option');
            option.value = customer.id;
            option.textContent = `${customer.name} (${customer.city_name || '—'})`;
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
