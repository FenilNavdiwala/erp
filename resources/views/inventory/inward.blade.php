@extends('layout.app')

@section('title', 'Material Inward')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Material Inward Receipt</h1>
        <p class="page-subtitle">Receive copper reels, insulation materials, bearings, and generate batch lot barcodes</p>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
    <!-- Inward Form Card -->
    <div class="erp-card">
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-dolly" style="color: var(--primary);"></i>
                Record New Batch / Reel
            </div>
        </div>

        <form action="{{ route('materials.inward.store') }}" method="POST" onsubmit="const btn=this.querySelector('[type=submit]'); if(!btn || btn.dataset.submitting==='1'){return false;} btn.dataset.submitting='1'; setTimeout(() => { btn.disabled = true; }, 0);">
            @csrf

            <div style="display: grid; grid-template-columns: minmax(0, 1fr) 160px; gap: 14px;">
                <div class="form-group">
                    <label class="form-label required" for="material_id">Material Item</label>
                    <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                        <div style="flex: 1; min-width: 0;">
                            <select name="material_id" id="material_id" class="form-control-erp" required onchange="updateInwardStockUnit()">
                                <option value="">Select Material...</option>
                                @foreach($materials as $m)
                                    <option value="{{ $m->id }}" data-unit="{{ $m->unit }}">
                                        {{ $m->name }} ({{ $m->unit }}) {{ $m->swg_gauge ? "• SWG {$m->swg_gauge}" : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @if(auth()->user()->hasPermission('materials.add'))
                        <button type="button" class="btn-erp btn-erp-primary" onclick="openQuickMaterialModal('quick-material-modal')" title="Add Material" style="width: 44px; min-width: 44px; height: 44px; padding: 0;">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                        @endif
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="material_stock_unit">Stock Unit</label>
                    <input type="text" id="material_stock_unit" class="form-control-erp" value="" readonly tabindex="-1" aria-readonly="true" placeholder="—" style="background: #f3f4f6; color: #374151; cursor: default;">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="supplier_id">Vendor / Supplier</label>
                <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                    <div style="flex: 1; min-width: 0;">
                        <select name="supplier_id" id="supplier_id" class="form-control-erp">
                            <option value="">Select Supplier (Optional)...</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if(auth()->user()->hasPermission('suppliers.add'))
                    <button type="button" class="btn-erp btn-erp-primary" onclick="openInwardSupplierModal()" title="Add Vendor / Supplier" style="width: 44px; min-width: 44px; height: 44px; padding: 0;">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                    @endif
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                <div class="form-group">
                    <label class="form-label required" for="quantity">Inward Quantity / Weight<span id="quantity-unit-label"></span></label>
                    <input type="number" step="0.001" name="quantity" id="quantity" class="form-control-erp" required placeholder="e.g., 20.450">
                </div>
                <div class="form-group">
                    <label class="form-label" for="unit_rate">Purchase rate (₹ / <span id="unit-rate-unit-label">unit</span>)</label>
                    <input type="number" step="0.01" min="0" name="unit_rate" id="unit_rate" class="form-control-erp" placeholder="Used for job costing">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="location_id">Store Location</label>
                <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                    <div style="flex: 1; min-width: 0;">
                        <select name="location_id" id="location_id" class="form-control-erp">
                            @foreach($locations as $l)
                                <option value="{{ $l->id }}" {{ $l->code === 'LOC-STORE' ? 'selected' : '' }}>
                                    {{ $l->name }}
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

            <div class="form-group">
                <label class="form-label" for="purchase_reference">Purchase Order / Challan No.</label>
                <input type="text" name="purchase_reference" id="purchase_reference" class="form-control-erp" placeholder="e.g. PO-2026-881">
            </div>

            <div class="form-group">
                <label class="form-label" for="remarks">Remarks</label>
                <textarea name="remarks" id="remarks" class="form-control-erp" rows="2" placeholder="Reel gross weight, spool code, batch..."></textarea>
            </div>

            <button type="submit" class="btn-erp btn-erp-primary" style="width: 100%; padding: 12px;">
                <i class="fa-solid fa-plus"></i> Inward Stock & Generate Lot Barcode
            </button>
        </form>
    </div>

    <!-- Recent Inward Batches -->
    <div class="erp-card">
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-clock-rotate-left" style="color: var(--secondary);"></i>
                Recently Inwarded Material Lots
            </div>
        </div>

        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Lot Number</th>
                        <th>Material</th>
                        <th>Current Weight</th>
                        <th>Date</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentLots as $lot)
                        <tr>
                            <td>
                                <div class="mono" style="font-weight: 700; color: var(--primary);">{{ $lot->lot_number }}</div>
                                <div class="mono" style="font-size: 0.7rem; color: var(--text-muted);">{{ $lot->barcode }}</div>
                            </td>
                            <td>{{ $lot->material->name ?? '—' }}</td>
                            <td class="mono" style="font-weight: 700;">
                                {{ number_format($lot->current_weight, 3) }} {{ $lot->material->unit ?? '' }}
                            </td>
                            <td>{{ $lot->inward_date->format('d/m/Y') }}</td>
                            <td style="text-align: right;">
                                <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="printLotTag('{{ $lot->lot_number }}', '{{ $lot->barcode }}', '{{ addslashes($lot->material->name ?? 'Material') }}', '{{ number_format($lot->current_weight, 3) }}', '{{ $lot->material->unit ?? 'kg' }}', '{{ $lot->inward_date->format('d/m/Y') }}')">
                                    <i class="fa-solid fa-tag"></i> Print Tag
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 20px; color: var(--text-muted);">
                                No material lots recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if(auth()->user()->hasPermission('suppliers.add'))
<div class="erp-modal-backdrop" id="inward-supplier-modal">
    <div class="erp-modal" style="max-width: 720px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title">Add Vendor / Supplier</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('inward-supplier-modal')">&times;</button>
        </div>
        <form id="inward-supplier-form" onsubmit="saveInwardSupplier(event)">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="inward-supp-name">Vendor / Supplier Name</label>
                    <input type="text" id="inward-supp-name" class="form-control-erp" required placeholder="e.g., Precision Wires India Ltd.">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label" for="inward-supp-person">Contact Person</label>
                        <input type="text" id="inward-supp-person" class="form-control-erp" placeholder="e.g., Amit Patel">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="inward-supp-phone">Phone / Mobile</label>
                        <input type="text" id="inward-supp-phone" class="form-control-erp" placeholder="+91 9820000000">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label" for="inward-supp-email">Email Address</label>
                        <input type="email" id="inward-supp-email" class="form-control-erp" placeholder="sales@precisionwires.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="inward-supp-gst">GST Number</label>
                        <input type="text" id="inward-supp-gst" class="form-control-erp" placeholder="24AAACP1234D1Z8">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="inward-supp-address">Address</label>
                    <textarea id="inward-supp-address" class="form-control-erp" rows="2" placeholder="Factory / Depot address..."></textarea>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 120px; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label" for="inward-supp-country">Country</label>
                        <select id="inward-supp-country" class="form-control-erp" onchange="onInwardSupplierCountryChange(this.value)">
                            <option value="">Select Country...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="inward-supp-state">State</label>
                        <select id="inward-supp-state" class="form-control-erp" onchange="onInwardSupplierStateChange(this.value)">
                            <option value="">Select State...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                            <label class="form-label" for="inward-supp-city" style="margin-bottom: 0;">City</label>
                            <a href="javascript:void(0)" onclick="quickAddInwardSupplierCity()" style="font-size: 0.72rem; color: var(--primary); font-weight: 600; text-decoration: none;">+ Add City</a>
                        </div>
                        <select id="inward-supp-city" class="form-control-erp">
                            <option value="">Select City...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="inward-supp-pin">Pincode</label>
                        <input type="text" id="inward-supp-pin" class="form-control-erp" placeholder="395001">
                    </div>
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('inward-supplier-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="inward-save-supp-btn">Save Supplier</button>
            </div>
        </form>
    </div>
</div>
@endif
@include('partials.quick-add-location', ['selectId' => 'location_id', 'modalId' => 'quick-location-modal'])
@include('partials.quick-add-material', ['selectId' => 'material_id', 'modalId' => 'quick-material-modal'])
@endsection

@if(auth()->user()->hasPermission('suppliers.add'))
@push('scripts')
<script>
    async function openInwardSupplierModal() {
        document.getElementById('inward-supplier-form').reset();
        await loadInwardSupplierCountries();
        openModal('inward-supplier-modal');
    }

    async function loadInwardSupplierCountries() {
        const countrySelect = document.getElementById('inward-supp-country');
        if (countrySelect.dataset.loaded === '1') {
            const india = [...countrySelect.options].find(option => option.dataset.code === 'IN');
            if (india) {
                countrySelect.value = india.value;
                await onInwardSupplierCountryChange(india.value);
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
            await onInwardSupplierCountryChange(indiaId);
        }
    }

    async function onInwardSupplierCountryChange(countryId) {
        const stateSelect = document.getElementById('inward-supp-state');
        const citySelect = document.getElementById('inward-supp-city');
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

    async function onInwardSupplierStateChange(stateId) {
        const citySelect = document.getElementById('inward-supp-city');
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

    async function quickAddInwardSupplierCity() {
        const stateId = document.getElementById('inward-supp-state').value;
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
            const citySelect = document.getElementById('inward-supp-city');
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

    async function saveInwardSupplier(event) {
        event.preventDefault();
        const btn = document.getElementById('inward-save-supp-btn');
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
                    name: document.getElementById('inward-supp-name').value,
                    contact_person: document.getElementById('inward-supp-person').value || null,
                    phone: document.getElementById('inward-supp-phone').value || null,
                    email: document.getElementById('inward-supp-email').value || null,
                    gst_number: document.getElementById('inward-supp-gst').value || null,
                    address: document.getElementById('inward-supp-address').value || null,
                    country_id: document.getElementById('inward-supp-country').value || null,
                    state_id: document.getElementById('inward-supp-state').value || null,
                    city_id: document.getElementById('inward-supp-city').value || null,
                    pincode: document.getElementById('inward-supp-pin').value || null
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
            closeModal('inward-supplier-modal');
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

@push('scripts')
<script>
    const INWARD_UNIT_LABELS = {
        kg: 'kg (Kilogram)',
        pcs: 'pcs (Pieces)',
        ltr: 'ltr (Litre)',
        mtr: 'mtr (Metre)'
    };

    function updateInwardStockUnit() {
        const select = document.getElementById('material_id');
        const unitField = document.getElementById('material_stock_unit');
        const qtyUnitLabel = document.getElementById('quantity-unit-label');
        const rateUnitLabel = document.getElementById('unit-rate-unit-label');
        if (!select || !unitField) return;

        const option = select.options[select.selectedIndex];
        const unit = option && option.value ? (option.getAttribute('data-unit') || '') : '';
        const label = unit ? (INWARD_UNIT_LABELS[unit] || unit) : '';

        unitField.value = label;
        if (qtyUnitLabel) qtyUnitLabel.textContent = unit ? ` (${unit})` : '';
        if (rateUnitLabel) rateUnitLabel.textContent = unit || 'unit';
    }

    document.addEventListener('DOMContentLoaded', function () {
        updateInwardStockUnit();
        const form = document.getElementById('material_id')?.form;
        if (form) {
            form.addEventListener('reset', function () {
                setTimeout(function () {
                    const select = document.getElementById('material_id');
                    if (select) select.dispatchEvent(new Event('change', { bubbles: true }));
                    updateInwardStockUnit();
                }, 0);
            });
        }
    });
</script>
<div id="lot-tag-render-sandbox" style="display: none;">
    <svg id="lot-temp-barcode"></svg>
    <div id="lot-temp-qr"></div>
</div>

{{-- Print mode choice modal --}}
<div id="print-tag-modal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.45); align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #fff; border-radius: 12px; width: 100%; max-width: 380px; box-shadow: 0 20px 40px rgba(0,0,0,0.18); overflow: hidden;">
        <div style="padding: 16px 18px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <div style="font-weight: 700; font-size: 1rem;">
                <i class="fa-solid fa-print" style="color: var(--primary);"></i> Print Lot Tag
            </div>
            <button type="button" onclick="closePrintTagModal()" style="border: none; background: transparent; font-size: 1.2rem; cursor: pointer; color: #64748b;">&times;</button>
        </div>
        <div style="padding: 18px;">
            <p style="margin: 0 0 14px; font-size: 0.9rem; color: #475569;">What do you want to print on the tag?</p>
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <button type="button" class="btn-erp btn-erp-secondary" style="justify-content: flex-start; gap: 10px; padding: 12px 14px;" onclick="confirmPrintTagMode('barcode')">
                    <i class="fa-solid fa-barcode"></i> Barcode only
                </button>
                <button type="button" class="btn-erp btn-erp-secondary" style="justify-content: flex-start; gap: 10px; padding: 12px 14px;" onclick="confirmPrintTagMode('qrcode')">
                    <i class="fa-solid fa-qrcode"></i> QR Code only
                </button>
                <button type="button" class="btn-erp btn-erp-primary" style="justify-content: flex-start; gap: 10px; padding: 12px 14px;" onclick="confirmPrintTagMode('both')">
                    <i class="fa-solid fa-tags"></i> Both (Barcode + QR)
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let pendingLotTag = null;

    function printLotTag(lotNumber, barcode, materialName, weight, unit, date) {
        pendingLotTag = { lotNumber, barcode, materialName, weight, unit, date };
        const modal = document.getElementById('print-tag-modal');
        modal.style.display = 'flex';
    }

    function closePrintTagModal() {
        document.getElementById('print-tag-modal').style.display = 'none';
        pendingLotTag = null;
    }

    function confirmPrintTagMode(mode) {
        if (!pendingLotTag) return;
        const data = pendingLotTag;
        closePrintTagModal();
        renderAndPrintLotTag(data, mode);
    }

    document.getElementById('print-tag-modal').addEventListener('click', function (e) {
        if (e.target === this) closePrintTagModal();
    });

    function renderAndPrintLotTag({ lotNumber, barcode, materialName, weight, unit, date }, mode) {
        const showBarcode = mode === 'barcode' || mode === 'both';
        const showQr = mode === 'qrcode' || mode === 'both';
        const svgEl = document.getElementById('lot-temp-barcode');
        const qrEl = document.getElementById('lot-temp-qr');

        if (showBarcode) {
            try {
                JsBarcode(svgEl, barcode, {
                    format: "CODE128",
                    lineColor: "#000000",
                    width: 1.5,
                    height: 42,
                    displayValue: true,
                    fontSize: 11,
                    fontOptions: "bold",
                    font: "'JetBrains Mono', monospace",
                    textMargin: 2,
                    margin: 2
                });
            } catch (e) {
                console.error(e);
            }
        }

        if (showQr) {
            qrEl.innerHTML = '';
            try {
                new QRCode(qrEl, {
                    text: barcode,
                    width: 72,
                    height: 72,
                    colorDark: "#000000",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.M
                });
            } catch (e) {
                console.error(e);
            }
        }

        setTimeout(() => {
            const svgHtml = showBarcode ? svgEl.outerHTML : '';
            let qrHtml = '';
            if (showQr) {
                const qrImg = qrEl.querySelector('img');
                qrHtml = qrImg
                    ? qrImg.outerHTML
                    : (qrEl.querySelector('canvas')
                        ? '<img src="' + qrEl.querySelector('canvas').toDataURL() + '" style="width:72px;height:72px;" />'
                        : '');
            }

            let codesBlock = '';
            if (mode === 'both') {
                codesBlock = `
                    <div class="codes-stack">
                        <div class="barcode-only">${svgHtml}</div>
                        <div class="codes-gap"></div>
                        <div class="qr-only">${qrHtml}</div>
                    </div>`;
            } else if (mode === 'barcode') {
                codesBlock = `<div class="barcode-only">${svgHtml}</div>`;
            } else {
                codesBlock = `<div class="qr-only">${qrHtml}</div>`;
            }

            const printWindow = window.open('', '_blank', 'width=480,height=420');
            if (!printWindow) {
                alert('Please allow popups to print the lot tag.');
                return;
            }

            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset="utf-8">
                    <title>Lot Tag - ${lotNumber}</title>
                    <style>
                        @page { size: auto; margin: 4mm; }
                        body {
                            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
                            margin: 0;
                            padding: 10px;
                            display: flex;
                            justify-content: center;
                            align-items: center;
                            background: #fff;
                        }
                        .tag-box {
                            border: 2px solid #000;
                            padding: 12px 16px;
                            border-radius: 6px;
                            text-align: center;
                            width: ${mode === 'both' ? '300px' : '280px'};
                            box-sizing: border-box;
                        }
                        .tag-header {
                            font-size: 13px;
                            font-weight: 800;
                            margin-bottom: 1px;
                        }
                        .tag-sub {
                            font-size: 9px;
                            color: #555;
                            text-transform: uppercase;
                            letter-spacing: 0.05em;
                            margin-bottom: 8px;
                        }
                        .codes-stack {
                            display: flex;
                            flex-direction: column;
                            align-items: center;
                            margin: 6px 0 10px;
                        }
                        .codes-gap {
                            height: 18px;
                            width: 100%;
                            border-bottom: 1px dashed #ccc;
                            margin: 10px 0 14px;
                        }
                        .barcode-only {
                            display: flex;
                            justify-content: center;
                            width: 100%;
                        }
                        .barcode-only svg {
                            max-width: 100%;
                            height: auto;
                        }
                        .qr-only {
                            display: flex;
                            justify-content: center;
                            align-items: center;
                            margin: 6px 0;
                        }
                        .qr-only img {
                            width: 72px;
                            height: 72px;
                        }
                        .tag-footer {
                            display: flex;
                            justify-content: space-between;
                            align-items: center;
                            font-size: 11px;
                            font-weight: 700;
                            margin-top: 8px;
                            padding-top: 6px;
                            border-top: 1px dashed #000;
                        }
                        .tag-meta {
                            font-size: 9px;
                            color: #444;
                            margin-top: 4px;
                            text-align: left;
                        }
                    </style>
                </head>
                <body>
                    <div class="tag-box">
                        <div class="tag-header">KRANTI ENGINEERS</div>
                        <div class="tag-sub">Material Lot / Copper Reel Tag</div>
                        ${codesBlock}
                        <div class="tag-footer">
                            <span>${lotNumber}</span>
                            <span>${weight} ${unit}</span>
                        </div>
                        <div class="tag-meta">
                            Material: ${materialName}<br>Inward: ${date}
                        </div>
                    </div>
                    <script>
                        window.onload = function() {
                            window.focus();
                            window.print();
                            setTimeout(() => window.close(), 500);
                        };
                    <\/script>
                </body>
                </html>
            `);
            printWindow.document.close();
        }, 150);
    }
</script>
@endpush
