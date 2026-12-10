@extends('layout.app')

@section('title', 'Motor Stage Movement')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Motor Stage & Location Movement</h1>
        <p class="page-subtitle">Scan motor barcode to transition between workshop milestones or transfer between workshop bays</p>
    </div>
</div>

<div class="erp-ops-grid">
    <!-- Scanner and Movement Action Card -->
    <div class="erp-card">
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-barcode" style="color: var(--primary);"></i>
                Scan Motor Tag
            </div>
        </div>

        <!-- Option 1: Direct Dropdown Selection (No typing needed) -->
        <div class="form-group">
            <label class="form-label" for="motor-select-dropdown" style="display: flex; justify-content: space-between; align-items: center;">
                <span><i class="fa-solid fa-list-check" style="color: var(--primary);"></i> Select Motor from List</span>
                <span style="font-size: 0.72rem; color: #059669; font-weight: 600;"><i class="fa-solid fa-check"></i> No typing needed</span>
            </label>
            <select id="motor-select-dropdown" class="form-control-erp" onchange="if(this.value){ document.getElementById('scan-input').value = this.value; lookupMotor(); }">
                <option value="">-- Click here to select motor --</option>
                @foreach($activeMotors as $m)
                    <option value="{{ $m->motor_id }}" {{ (request('barcode') == $m->barcode || request('barcode') == $m->motor_id) ? 'selected' : '' }}>
                        {{ $m->motor_id }} — {{ $m->customer->name ?? 'General' }} ({{ $m->make }} • Stage: {{ $m->status }})
                    </option>
                @endforeach
            </select>
            <small style="color: #64748b; font-size: 0.75rem;">Just click and pick any motor currently in the workshop.</small>
        </div>

        <!-- Visual Divider -->
        <div style="display: flex; align-items: center; margin: 16px 0; gap: 12px;">
            <div style="flex: 1; height: 1px; background: #e2e8f0;"></div>
            <span style="font-size: 0.72rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em;">OR Scan with Camera / Gun</span>
            <div style="flex: 1; height: 1px; background: #e2e8f0;"></div>
        </div>

        <!-- Option 2: Barcode / Camera Scan -->
        <div class="form-group" style="background: #f8fafc; border: 1px solid var(--surface-border); border-radius: 8px; padding: 10px 12px; margin-bottom: 16px;">
            <div class="barcode-scanner-box">
                <i class="fa-solid fa-barcode" style="font-size: 1.4rem; color: var(--primary);"></i>
                <input type="text" id="scan-input" placeholder="Scan barcode or type ID..." value="{{ request('barcode') }}">
                <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="openCameraScanner('scan-input', (code) => { document.getElementById('scan-input').value = code; lookupMotor(); })" title="Scan using device camera">
                    <i class="fa-solid fa-camera"></i> Camera
                </button>
                <button type="button" class="btn-erp btn-erp-primary btn-erp-sm" onclick="lookupMotor()">Find</button>
            </div>
        </div>

        <div id="motor-info-box" style="display: none; background: #f8fafc; border: 1px solid var(--surface-border); border-radius: var(--radius-md); padding: 16px; margin: 18px 0;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h3 id="info-motor-id" class="mono" style="font-size: 1.15rem; font-weight: 800; color: var(--text-primary);">—</h3>
                    <div id="info-customer" style="font-size: 0.85rem; font-weight: 600; color: var(--text-secondary); margin-top: 2px;">—</div>
                    <div id="info-specs" style="font-size: 0.8rem; color: var(--text-muted); margin-top: 2px;">—</div>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase;">Current Stage</div>
                    <span id="info-status" class="badge-status status-RECEIVED" style="margin-top: 4px;">RECEIVED</span>
                    <div id="info-bay" style="font-size: 0.78rem; font-weight: 600; margin-top: 4px;">Bay: —</div>
                </div>
            </div>
        </div>

        <form id="movement-form" onsubmit="submitMovement(event)" style="display: none;">
            <input type="hidden" id="selected-motor-id">

            <div class="form-group">
                <label class="form-label required" for="new-status">Target Workshop Stage</label>
                <select id="new-status" name="status" class="form-control-erp" required>
                    <option value="RECEIVED">RECEIVED (Initial Reception)</option>
                    <option value="INSPECTION">INSPECTION (Preliminary Diagnosis)</option>
                    <option value="DISMANTLING">DISMANTLING (Core & Rotor Strip)</option>
                    <option value="REWINDING">REWINDING (Coil Insertion)</option>
                    <option value="MECHANICAL_REPAIR">MECHANICAL REPAIR (Bearings / Shaft)</option>
                    <option value="MACHINING">MACHINING (Lathe / End Shield)</option>
                    <option value="BALANCING">BALANCING (Dynamic Rotor Balancing)</option>
                    <option value="VARNISHING_VPI">VARNISHING / VPI (Baking Oven)</option>
                    <option value="TESTING">TESTING (Electrical Quality Bay)</option>
                    <option value="REWORK">REWORK (Corrective Rework)</option>
                    <option value="FINISHED">FINISHED (Inspection Passed)</option>
                    <option value="READY_FOR_DISPATCH">READY FOR DISPATCH</option>
                    <option value="CANCELLED">CANCELLED (requires reason)</option>
                </select>
                <small style="color:#64748b;font-size:0.75rem;">DISPATCHED is only available from the Outward Dispatch screen.</small>
            </div>

            <div class="form-group" id="movement-reason-group" style="display: none;">
                <label class="form-label required" for="movement-reason">Reason</label>
                <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                    <div style="flex: 1; min-width: 0;">
                        <select id="movement-reason" class="form-control-erp">
                            <option value="">Select a reason</option>
                            @foreach($reasons as $reason)
                                <option value="{{ $reason->id }}" data-type="{{ $reason->type }}">[{{ ucfirst($reason->type) }}] {{ $reason->description }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if(auth()->user()->hasPermission('reasons.add'))
                    <button type="button" class="btn-erp btn-erp-primary" onclick="openQuickReasonModal('quick-movement-reason', document.getElementById('new-status').value === 'CANCELLED' ? 'cancellation' : 'rework')" title="Add Reason" style="width: 44px; min-width: 44px; height: 44px; padding: 0;">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                    @endif
                </div>
                <small style="color:#64748b;font-size:0.75rem;">A reason is required before a motor can move to Rework or Cancelled.</small>
            </div>

            <div class="form-group">
                <label class="form-label" for="new-location">Transfer to Bay / Location</label>
                <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                    <div style="flex: 1; min-width: 0;">
                        <select id="new-location" name="location_id" class="form-control-erp">
                            <option value="">Keep Current Location</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->code }})</option>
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
                <label class="form-label" for="movement-remarks">Observations / Remarks</label>
                <textarea id="movement-remarks" name="remarks" class="form-control-erp" rows="2" placeholder="e.g. Dismantled, bearing worn out, coils ready for stripping..."></textarea>
            </div>

            <button type="submit" class="btn-erp btn-erp-primary" id="move-btn" style="width: 100%; padding: 12px;">
                <i class="fa-solid fa-arrows-split-up-and-left"></i> Confirm Stage Transition
            </button>
        </form>
    </div>

    <!-- Workshop Stage Flow Reference -->
    <div class="erp-card">
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-diagram-project" style="color: var(--primary);"></i>
                Standard Workshop Milestone Flow
            </div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 8px; font-size: 0.85rem;">
            <div style="padding: 10px; border-radius: 8px; background: #f8fafc; border-left: 4px solid #64748b;">
                <strong>1. RECEIVED & INSPECTION</strong>: Inward diagnosis & electrical megger test
            </div>
            <div style="padding: 10px; border-radius: 8px; background: #f8fafc; border-left: 4px solid #f59e0b;">
                <strong>2. DISMANTLING</strong>: Strip old coils, clean stator slots, inspect rotor
            </div>
            <div style="padding: 10px; border-radius: 8px; background: #f8fafc; border-left: 4px solid #3b82f6;">
                <strong>3. REWINDING</strong>: Copper wire winding, insulation insertion, lead connection
            </div>
            <div style="padding: 10px; border-radius: 8px; background: #f8fafc; border-left: 4px solid #8b5cf6;">
                <strong>4. MECHANICAL & MACHINING</strong>: Bearing fitment, sleeve replacement, balancing
            </div>
            <div style="padding: 10px; border-radius: 8px; background: #f8fafc; border-left: 4px solid #06b6d4;">
                <strong>5. VPI & VARNISHING</strong>: Class H vacuum pressure impregnation & oven curing
            </div>
            <div style="padding: 10px; border-radius: 8px; background: #f8fafc; border-left: 4px solid #10b981;">
                <strong>6. TESTING & DISPATCH</strong>: No-load, vibration, HV test → Finished stock → Dispatch
            </div>
        </div>
    </div>
</div>
@include('partials.quick-add-location', ['selectId' => 'new-location', 'modalId' => 'quick-location-modal'])
@include('partials.quick-add-reason', [
    'selectId' => 'movement-reason',
    'modalId' => 'quick-movement-reason',
    'defaultType' => 'rework',
    'allowedTypes' => ['rework', 'cancellation', 'correction'],
])
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('barcode')) {
            lookupMotor();
        }
    });

    document.getElementById('scan-input').addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            lookupMotor();
        }
    });

    async function lookupMotor() {
        const input = document.getElementById('scan-input').value.trim();
        if (!input) return;

        try {
            const res = await fetch(`${APP_URL}/api/motors/by-barcode/${encodeURIComponent(input)}`, {
                headers: { 'Accept': 'application/json' }
            });

            if (!res.ok) {
                showToast('Motor not found with barcode or ID: ' + input, 'error');
                return;
            }

            const motor = await res.json();
            document.getElementById('selected-motor-id').value = motor.id;
            document.getElementById('info-motor-id').innerText = motor.motor_id;
            document.getElementById('info-customer').innerText = motor.customer ? motor.customer.name : 'Unknown Customer';
            document.getElementById('info-specs').innerText = `${motor.make} ${motor.model || ''} • ${motor.rating_hp ? motor.rating_hp + ' HP' : ''}`;
            
            const statusBadge = document.getElementById('info-status');
            statusBadge.className = `badge-status status-${motor.status}`;
            statusBadge.innerText = motor.status.replace('_', ' ');

            document.getElementById('info-bay').innerText = 'Bay: ' + (motor.location ? motor.location.name : 'Unassigned');

            document.getElementById('new-status').value = motor.status;
            document.getElementById('motor-info-box').style.display = 'block';
            document.getElementById('movement-form').style.display = 'block';
        } catch (e) {
            showToast('Error looking up motor tag.', 'error');
        }
    }

    document.getElementById('new-status').addEventListener('change', syncMovementReason);
    syncMovementReason();

    function syncMovementReason() {
        const status = document.getElementById('new-status').value;
        const needsReason = status === 'REWORK' || status === 'CANCELLED';
        const group = document.getElementById('movement-reason-group');
        const select = document.getElementById('movement-reason');
        group.style.display = needsReason ? 'block' : 'none';
        const preferred = status === 'CANCELLED' ? 'cancellation' : 'rework';
        Array.from(select.options).forEach(option => {
            if (!option.value) return;
            const type = option.dataset.type || '';
            option.hidden = needsReason && type !== preferred && type !== 'correction';
        });
        const selected = select.options[select.selectedIndex];
        if (!needsReason || (selected && selected.hidden)) {
            select.value = '';
        }
    }

    async function submitMovement(e) {
        e.preventDefault();
        const motorId = document.getElementById('selected-motor-id').value;
        const status = document.getElementById('new-status').value;
        const needsReason = status === 'REWORK' || status === 'CANCELLED';
        const reasonId = document.getElementById('movement-reason').value || null;
        if (needsReason && !reasonId) {
            showToast('Select a reason before moving a motor to Rework or Cancelled.', 'error');
            return;
        }
        const payload = {
            status: status,
            location_id: document.getElementById('new-location').value || null,
            remarks: document.getElementById('movement-remarks').value || null,
            reason_id: needsReason ? reasonId : null,
        };

        const btn = document.getElementById('move-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Moving...';

        try {
            const res = await fetch(`${APP_URL}/api/motors/${motorId}/move`, {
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
                showToast(data.message || 'Movement recorded!');
                setTimeout(() => window.location.href = `/motors/${motorId}`, 700);
            } else {
                const message = data.errors
                    ? Object.values(data.errors).flat()[0]
                    : (data.message || 'Error executing movement');
                showToast(message, 'error');
            }
        } catch (err) {
            showToast('Network error.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-arrows-split-up-and-left"></i> Confirm Stage Transition';
        }
    }
</script>
@endpush
