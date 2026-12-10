@extends('layout.app')

@section('title', 'Material Issue to Job')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Issue Material to Motor Job</h1>
        <p class="page-subtitle">Deduct copper wire, insulation, or bearings from store and assign consumption to active repair job</p>
    </div>
</div>

<div class="erp-ops-grid">
    <!-- Issue Form -->
    <div class="erp-card">
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-hand-holding-hand" style="color: var(--primary);"></i>
                Issue Material
            </div>
        </div>

        <form action="{{ route('materials.issue.store') }}" method="POST">
            @csrf

            <!-- Scan Step 1: Motor Barcode -->
            <div class="form-group" style="background: #f8fafc; border: 1px solid var(--surface-border); border-radius: 8px; padding: 12px; margin-bottom: 14px;">
                <label class="form-label" for="scan-motor-input" style="display: flex; justify-content: space-between; align-items: center;">
                    <span><i class="fa-solid fa-barcode" style="color: var(--primary);"></i> 1. Scan Motor Barcode / Enter Motor ID</span>
                    <span style="font-size: 0.7rem; color: var(--text-muted);">Step 1</span>
                </label>
                <div class="barcode-scanner-box">
                    <i class="fa-solid fa-barcode" style="font-size: 1.3rem; color: var(--primary);"></i>
                    <input type="text" id="scan-motor-input" placeholder="Scan motor barcode or enter ID..." value="{{ request('barcode') }}">
                    <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="openCameraScanner('scan-motor-input', handleIssueMotorScan)" title="Scan with camera">
                        <i class="fa-solid fa-camera"></i> Camera
                    </button>
                    <button type="button" class="btn-erp btn-erp-primary btn-erp-sm" onclick="handleIssueMotorScan(document.getElementById('scan-motor-input').value)" title="Find and select matching motor from entered ID or barcode">
                        <i class="fa-solid fa-magnifying-glass"></i> Find
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label required" for="motor_id">Select Active Motor Job</label>
                <select name="motor_id" id="motor_id" class="form-control-erp" required>
                    <option value="">Select Motor / Job...</option>
                    @foreach($activeMotors as $m)
                        <option value="{{ $m->id }}" data-barcode="{{ $m->barcode }}" data-motor-id="{{ $m->motor_id }}" {{ (request('motor_id') == $m->id || request('barcode') == $m->barcode || request('barcode') == $m->motor_id) ? 'selected' : '' }}>
                            {{ $m->motor_id }} — {{ $m->customer->name ?? 'Unknown' }} ({{ $m->make }} • {{ $m->status }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Scan Step 2: Material Lot Barcode -->
            <div class="form-group" style="background: #f8fafc; border: 1px solid var(--surface-border); border-radius: 8px; padding: 12px; margin-bottom: 14px;">
                <label class="form-label" for="scan-lot-input" style="display: flex; justify-content: space-between; align-items: center;">
                    <span><i class="fa-solid fa-boxes-stacked" style="color: var(--warning);"></i> 2. Scan Material Lot / Reel Barcode</span>
                    <span style="font-size: 0.7rem; color: var(--text-muted);">Step 2</span>
                </label>
                <div class="barcode-scanner-box">
                    <i class="fa-solid fa-barcode" style="font-size: 1.3rem; color: var(--warning);"></i>
                    <input type="text" id="scan-lot-input" placeholder="Scan copper reel or lot barcode...">
                    <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="openCameraScanner('scan-lot-input', handleIssueLotScan)" title="Scan with camera">
                        <i class="fa-solid fa-camera"></i> Camera
                    </button>
                    <button type="button" class="btn-erp btn-erp-primary btn-erp-sm" onclick="handleIssueLotScan(document.getElementById('scan-lot-input').value)" title="Find and select matching lot from entered code or barcode">
                        <i class="fa-solid fa-magnifying-glass"></i> Find
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label required" for="material_lot_id">Select Material Lot / Reel</label>
                <select name="material_lot_id" id="material_lot_id" class="form-control-erp" required onchange="handleLotSelection(this)">
                    <option value="">Select Available Material Lot...</option>
                    @foreach($lots as $lot)
                        <option value="{{ $lot->id }}" data-barcode="{{ $lot->barcode }}" data-lot-number="{{ $lot->lot_number }}" data-avail="{{ $lot->current_weight }}" data-unit="{{ $lot->material->unit ?? 'kg' }}" {{ request('lot_id') == $lot->id ? 'selected' : '' }}>
                            {{ $lot->lot_number }} — {{ $lot->material->name }} (Available: {{ $lot->current_weight }} {{ $lot->material->unit ?? 'kg' }})
                        </option>
                    @endforeach
                </select>
                @if($lots->isEmpty())
                    <div style="font-size: 0.8rem; color: #b45309; margin-top: 6px; display: flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>No material lots currently in stock. <a href="{{ route('inventory.inward') }}" style="color: var(--primary); font-weight: 600; text-decoration: underline;">Click here to Inward Material Stock</a>.</span>
                    </div>
                @endif
            </div>

            <div id="lot-avail-box" style="display: none; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 10px 14px; margin-bottom: 16px; font-size: 0.85rem; color: #1e40af;">
                Available in selected lot: <strong id="lot-avail-text" class="mono">0.00</strong>
            </div>

            <div class="form-group">
                <label class="form-label required" for="quantity">Issue Quantity / Weight</label>
                <input type="number" step="0.001" name="quantity" id="quantity" class="form-control-erp" required placeholder="e.g. 5.250">
            </div>

            <div class="form-group">
                <label class="form-label" for="remarks">Job Remarks / Phase</label>
                <textarea name="remarks" id="remarks" class="form-control-erp" rows="2" placeholder="e.g. Main coil winding, phase 1..."></textarea>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                <button type="submit" class="btn-erp btn-erp-primary" style="flex: 1; padding: 12px;">
                    <i class="fa-solid fa-arrow-right"></i> Issue Material to Job
                </button>
                <button type="reset" class="btn-erp btn-erp-secondary" style="padding: 12px 16px;" onclick="setTimeout(() => { document.getElementById('lot-avail-box').style.display='none'; }, 10);">
                    <i class="fa-solid fa-rotate-left"></i> Reset
                </button>
                <a href="{{ route('dashboard') }}" class="btn-erp btn-erp-secondary" style="padding: 12px 16px;">
                    Cancel
                </a>
            </div>
        </form>
    </div>

    <!-- Recent Issues History -->
    <div class="erp-card">
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-clock-rotate-left" style="color: var(--secondary);"></i>
                Recent Material Issues
            </div>
        </div>

        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Txn / Motor</th>
                        <th>Material & Lot</th>
                        <th>Qty Issued</th>
                        <th>Date & Time</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentIssues as $iss)
                        <tr style="{{ $iss->is_cancelled ? 'opacity: 0.55;' : '' }}">
                            <td>
                                <div class="mono" style="font-size: 0.72rem; color: var(--text-muted);">{{ $iss->transaction_id }}</div>
                                <a href="{{ url('/motors/' . $iss->motor_id) }}" class="mono" style="font-weight: 700; color: var(--primary); text-decoration: none;">
                                    {{ $iss->motor->motor_id ?? 'N/A' }}
                                </a>
                            </td>
                            <td>
                                <div style="font-weight: 600;">{{ $iss->material->name ?? '—' }}</div>
                                <div class="mono" style="font-size: 0.72rem; color: var(--text-muted);">{{ $iss->lot->lot_number ?? '—' }}</div>
                            </td>
                            <td class="mono" style="font-weight: 700; color: var(--primary);">
                                {{ abs($iss->quantity) }} {{ $iss->material->unit ?? '' }}
                            </td>
                            <td>{{ $iss->transaction_date->format('d/m/Y, H:i') }}</td>
                            <td>
                                @if($iss->is_cancelled)
                                    <span class="badge-status status-CANCELLED">CANCELLED</span>
                                @else
                                    <span class="badge-status status-FINISHED">ACTIVE</span>
                                @endif
                            </td>
                            <td style="white-space: nowrap;">
                                @if(!$iss->is_cancelled)
                                    <div style="display: inline-flex; gap: 6px; align-items: center;">
                                        @if(Auth::user()?->hasPermission('materials.issue'))
                                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="openEditIssueModal({{ $iss->id }}, '{{ $iss->transaction_id }}', {{ abs((float) $iss->quantity) }}, @js($iss->remarks ?? ''), '{{ $iss->material->unit ?? '' }}')" title="Edit issued quantity / remarks">
                                                <i class="fa-solid fa-pen"></i> Edit
                                            </button>
                                            <button type="button" class="btn-erp btn-erp-danger btn-erp-sm" onclick="deleteIssueTxn({{ $iss->id }}, '{{ $iss->transaction_id }}', {{ abs((float) $iss->quantity) }}, '{{ $iss->material->unit ?? '' }}')" title="Delete & restore stock">
                                                <i class="fa-solid fa-trash"></i> Delete
                                            </button>
                                        @endif
                                        @if(Auth::user()?->hasPermission('materials.adjust'))
                                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="cancelStockTxn({{ $iss->id }}, '{{ $iss->transaction_id }}')" title="Cancel & reverse stock">
                                                <i class="fa-solid fa-ban"></i>
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 20px; color: var(--text-muted);">
                                No materials issued yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Issued Material Modal -->
<div class="erp-modal-backdrop" id="edit-issue-modal">
    <div class="erp-modal" style="max-width: 460px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title"><i class="fa-solid fa-pen" style="color: var(--primary);"></i> Edit Issued Material (<span id="edit-issue-txn-label"></span>)</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('edit-issue-modal')">&times;</button>
        </div>
        <form id="edit-issue-form" method="POST" action="">
            @csrf
            @method('PUT')
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="edit-issue-qty">Issue Quantity / Weight (<span id="edit-issue-unit-label"></span>)</label>
                    <input type="number" step="0.001" min="0.001" name="quantity" id="edit-issue-qty" class="form-control-erp" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="edit-issue-remarks">Job Remarks / Phase</label>
                    <textarea name="remarks" id="edit-issue-remarks" class="form-control-erp" rows="2"></textarea>
                </div>
            </div>
            <div class="erp-modal-footer" style="display: flex; justify-content: flex-end; gap: 8px;">
                <button type="reset" class="btn-erp btn-erp-secondary">Reset</button>
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('edit-issue-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary"><i class="fa-solid fa-check"></i> Update Issue</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function handleLotSelection(sel) {
        const opt = sel.options[sel.selectedIndex];
        const box = document.getElementById('lot-avail-box');
        if (opt && opt.value) {
            const avail = opt.getAttribute('data-avail');
            const unit = opt.getAttribute('data-unit');
            document.getElementById('lot-avail-text').innerText = `${avail} ${unit}`;
            box.style.display = 'block';
        } else {
            box.style.display = 'none';
        }
    }

    async function handleIssueMotorScan(scanned) {
        const query = (scanned || '').trim();
        if (!query) return;

        const select = document.getElementById('motor_id');
        let found = false;

        for (let i = 0; i < select.options.length; i++) {
            const opt = select.options[i];
            const optBarcode = opt.getAttribute('data-barcode') || '';
            const optMotorId = opt.getAttribute('data-motor-id') || '';
            const optText = opt.textContent || '';

            if (optBarcode.toLowerCase() === query.toLowerCase() ||
                optMotorId.toLowerCase() === query.toLowerCase() ||
                optText.toLowerCase().includes(query.toLowerCase())) {
                select.selectedIndex = i;
                found = true;
                showToast('Motor selected: ' + (optMotorId || query), 'success');
                // Auto focus on next scan step
                document.getElementById('scan-lot-input').focus();
                break;
            }
        }

        if (!found) {
            try {
                const res = await fetch(`${APP_URL}/api/motors/by-barcode/${encodeURIComponent(query)}`);
                if (res.ok) {
                    const motor = await res.json();
                    let exists = false;
                    for (let i = 0; i < select.options.length; i++) {
                        if (select.options[i].value == motor.id) {
                            select.selectedIndex = i;
                            exists = true;
                            break;
                        }
                    }
                    if (!exists) {
                        const newOpt = new Option(`${motor.motor_id} — ${motor.customer ? motor.customer.name : 'Unknown'} (${motor.make} • ${motor.status})`, motor.id, true, true);
                        newOpt.setAttribute('data-barcode', motor.barcode || '');
                        newOpt.setAttribute('data-motor-id', motor.motor_id || '');
                        select.add(newOpt);
                    }
                    showToast('Motor found & selected: ' + motor.motor_id, 'success');
                    document.getElementById('scan-lot-input').focus();
                } else {
                    showToast('Motor not found for barcode: ' + query, 'error');
                }
            } catch (e) {
                console.error(e);
                showToast('Error looking up motor', 'error');
            }
        }
    }

    async function handleIssueLotScan(scanned) {
        const query = (scanned || '').trim();
        if (!query) return;

        const select = document.getElementById('material_lot_id');
        let found = false;

        for (let i = 0; i < select.options.length; i++) {
            const opt = select.options[i];
            const optBarcode = opt.getAttribute('data-barcode') || '';
            const optLotNum = opt.getAttribute('data-lot-number') || '';
            const optText = opt.textContent || '';

            if (optBarcode.toLowerCase() === query.toLowerCase() ||
                optLotNum.toLowerCase() === query.toLowerCase() ||
                optText.toLowerCase().includes(query.toLowerCase())) {
                select.selectedIndex = i;
                handleLotSelection(select);
                found = true;
                showToast('Material Lot selected: ' + (optLotNum || query), 'success');
                document.getElementById('quantity').focus();
                break;
            }
        }

        if (!found) {
            try {
                const res = await fetch(`${APP_URL}/api/material-lots/by-barcode/${encodeURIComponent(query)}`);
                if (res.ok) {
                    const lot = await res.json();
                    let exists = false;
                    for (let i = 0; i < select.options.length; i++) {
                        if (select.options[i].value == lot.id) {
                            select.selectedIndex = i;
                            exists = true;
                            break;
                        }
                    }
                    if (!exists) {
                        const newOpt = new Option(`${lot.lot_number} — ${lot.material ? lot.material.name : ''} (Available: ${lot.current_weight} ${lot.material ? lot.material.unit : 'kg'})`, lot.id, true, true);
                        newOpt.setAttribute('data-barcode', lot.barcode || '');
                        newOpt.setAttribute('data-lot-number', lot.lot_number || '');
                        newOpt.setAttribute('data-avail', lot.current_weight);
                        newOpt.setAttribute('data-unit', lot.material ? lot.material.unit : 'kg');
                        select.add(newOpt);
                    }
                    handleLotSelection(select);
                    showToast('Lot found & selected: ' + lot.lot_number, 'success');
                    document.getElementById('quantity').focus();
                } else {
                    showToast('Material lot not found for barcode: ' + query, 'error');
                }
            } catch (e) {
                console.error(e);
                showToast('Error looking up material lot', 'error');
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const motorInput = document.getElementById('scan-motor-input');
        if (motorInput) {
            motorInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    handleIssueMotorScan(this.value);
                }
            });
        }

        const lotInput = document.getElementById('scan-lot-input');
        if (lotInput) {
            lotInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    handleIssueLotScan(this.value);
                }
            });
        }

        // Initialize if preselected
        const sel = document.getElementById('material_lot_id');
        if (sel && sel.value) {
            handleLotSelection(sel);
        }
    });

    async function cancelStockTxn(id, txnId) {
        const reason = prompt('Cancel transaction ' + txnId + '?\nEnter reason (required — history is preserved):');
        if (reason === null) return;
        if (!reason.trim()) {
            showToast('Cancellation reason is required.', 'error');
            return;
        }
        try {
            const res = await fetch(`${APP_URL}/stock-transactions/${id}/cancel`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ cancellation_reason: reason.trim() })
            });
            const data = await res.json();
            if (res.ok) {
                showToast(data.message || 'Transaction cancelled');
                setTimeout(() => location.reload(), 500);
            } else {
                showToast(data.message || 'Cancel failed', 'error');
            }
        } catch (e) {
            showToast('Network error while cancelling', 'error');
        }
    }

    function openEditIssueModal(id, txnId, qty, remarks, unit) {
        const form = document.getElementById('edit-issue-form');
        form.action = `${APP_URL}/materials/issue/${id}`;
        document.getElementById('edit-issue-txn-label').textContent = txnId;
        document.getElementById('edit-issue-unit-label').textContent = unit || 'units';
        const qtyInput = document.getElementById('edit-issue-qty');
        const remInput = document.getElementById('edit-issue-remarks');
        qtyInput.value = qty;
        qtyInput.defaultValue = qty;
        remInput.value = remarks || '';
        remInput.defaultValue = remarks || '';
        openModal('edit-issue-modal');
    }

    async function deleteIssueTxn(id, txnId, qty, unit) {
        if (!confirm(`Delete issued material ${txnId} (${qty} ${unit})?\nThis will deduct ${qty} ${unit} from issued quantity and restore it to lot stock.`)) {
            return;
        }
        try {
            const res = await fetch(`${APP_URL}/materials/issue/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            });
            const data = await res.json();
            if (res.ok) {
                showToast(data.message || 'Issued material deleted and stock restored.');
                setTimeout(() => location.reload(), 500);
            } else {
                showToast(data.message || 'Delete failed', 'error');
            }
        } catch (e) {
            showToast('Network error while deleting', 'error');
        }
    }
</script>
@endpush
