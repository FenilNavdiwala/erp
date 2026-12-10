@extends('layout.app')

@section('title', 'Outward Dispatch')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Outward Motor Dispatch</h1>
        <p class="page-subtitle">Generate outward delivery challan, record vehicle details, and close completed job cards</p>
    </div>
</div>

<div class="erp-ops-grid">
    <!-- Dispatch Form -->
    <div class="erp-card">
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-truck-fast" style="color: var(--primary);"></i>
                Record Motor Dispatch
            </div>
        </div>

        <form action="{{ route('dispatch.store') }}" method="POST">
            @csrf

            <!-- Option 1: Direct Selection from Dropdown (No typing needed) -->
            <div class="form-group">
                <label class="form-label required" for="motor_id" style="display: flex; justify-content: space-between; align-items: center;">
                    <span><i class="fa-solid fa-list-check" style="color: var(--primary);"></i> Select Ready Motor from List</span>
                    <span style="font-size: 0.72rem; color: #059669; font-weight: 600;"><i class="fa-solid fa-check"></i> No typing needed</span>
                </label>
                <select name="motor_id" id="motor_id" class="form-control-erp" required onchange="if(this.value) document.getElementById('challan_number').focus();">
                    <option value="">{{ count($readyMotors) > 0 ? '-- Click here to select ready motor --' : '-- No motors ready in workshop --' }}</option>
                    @foreach($readyMotors as $m)
                        <option value="{{ $m->id }}" data-barcode="{{ $m->barcode }}" data-motor-id="{{ $m->motor_id }}" {{ (request('motor_id') == $m->id || request('barcode') == $m->barcode || request('barcode') == $m->motor_id) ? 'selected' : '' }}>
                            {{ $m->motor_id }} — {{ $m->customer->name ?? 'General' }} ({{ $m->make }} • {{ $m->rating_hp ? $m->rating_hp . ' HP' : '' }} • {{ $m->status }})
                        </option>
                    @endforeach
                </select>
                @if(count($readyMotors) === 0)
                    <div style="background: #fffbeb; border: 1px solid #fef3c7; border-radius: 6px; padding: 10px 12px; margin-top: 8px; font-size: 0.8rem; color: #92400e;">
                        <i class="fa-solid fa-circle-info"></i> No finished motors are currently in the workshop for dispatch.
                    </div>
                @else
                    <small style="color: #64748b; font-size: 0.75rem;">Select any finished motor to generate dispatch challan.</small>
                @endif
            </div>

            <!-- Visual Divider -->
            <div style="display: flex; align-items: center; margin: 16px 0; gap: 12px;">
                <div style="flex: 1; height: 1px; background: #e2e8f0;"></div>
                <span style="font-size: 0.72rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em;">OR Scan with Camera / Gun</span>
                <div style="flex: 1; height: 1px; background: #e2e8f0;"></div>
            </div>

            <!-- Option 2: Quick Barcode / Camera Scan -->
            <div class="form-group" style="background: #f8fafc; border: 1px solid var(--surface-border); border-radius: 8px; padding: 10px 12px; margin-bottom: 16px;">
                <div class="barcode-scanner-box">
                    <i class="fa-solid fa-barcode" style="font-size: 1.3rem; color: var(--primary);"></i>
                    <input type="text" id="dispatch-scan-input" placeholder="Scan barcode or type ID..." value="{{ request('barcode') }}">
                    <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="openCameraScanner('dispatch-scan-input', handleDispatchScan)" title="Scan with camera">
                        <i class="fa-solid fa-camera"></i> Camera
                    </button>
                    <button type="button" class="btn-erp btn-erp-primary btn-erp-sm" onclick="handleDispatchScan(document.getElementById('dispatch-scan-input').value)">
                        Find
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="challan_number">Delivery Challan / Invoice No.</label>
                <input type="text" name="challan_number" id="challan_number" class="form-control-erp" placeholder="e.g. DC-2026-00442">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                <div class="form-group">
                    <label class="form-label" for="transporter">Transporter Name</label>
                    <input type="text" name="transporter" id="transporter" class="form-control-erp" placeholder="e.g., VRL Logistics, Self Delivery">
                </div>

                <div class="form-group">
                    <label class="form-label" for="vehicle_number">Vehicle Registration No.</label>
                    <input type="text" name="vehicle_number" id="vehicle_number" class="form-control-erp" placeholder="e.g., MH-04-AB-1234">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="remarks">Dispatch Remarks</label>
                <textarea name="remarks" id="remarks" class="form-control-erp" rows="2" placeholder="Driver name, contact number, accessories returned..."></textarea>
            </div>

            <button type="submit" class="btn-erp btn-erp-primary" style="width: 100%; padding: 12px;">
                <i class="fa-solid fa-truck-ramp-box"></i> Confirm Outward Dispatch
            </button>
        </form>
    </div>

    <!-- Recent Dispatches -->
    <div class="erp-card">
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-clock-rotate-left" style="color: var(--secondary);"></i>
                Recently Dispatched Motors
            </div>
        </div>

        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Dispatch ID</th>
                        <th>Motor</th>
                        <th>Customer</th>
                        <th>Challan</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentDispatches as $disp)
                        <tr>
                            <td class="mono" style="font-weight: 700;">{{ $disp->dispatch_id }}</td>
                            <td class="mono">
                                <a href="{{ url('/motors/' . $disp->motor_id) }}" style="color: var(--primary); text-decoration: none;">
                                    {{ $disp->motor->motor_id ?? 'N/A' }}
                                </a>
                            </td>
                            <td>{{ $disp->customer->name ?? '—' }}</td>
                            <td class="mono">{{ $disp->challan_number ?? '—' }}</td>
                            <td>{{ $disp->dispatched_at->format('d/m/Y, H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top: 15px;">
            {{ $recentDispatches->links() }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    async function handleDispatchScan(scanned) {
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
                showToast('Motor selected for dispatch: ' + (optMotorId || query), 'success');
                document.getElementById('challan_number').focus();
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
                        const newOpt = new Option(`${motor.motor_id} — ${motor.customer ? motor.customer.name : ''} (${motor.make} • ${motor.status})`, motor.id, true, true);
                        newOpt.setAttribute('data-barcode', motor.barcode || '');
                        newOpt.setAttribute('data-motor-id', motor.motor_id || '');
                        select.add(newOpt);
                    }
                    showToast('Motor found & selected: ' + motor.motor_id, 'success');
                    document.getElementById('challan_number').focus();
                } else {
                    showToast('Motor not found for barcode: ' + query, 'error');
                }
            } catch (e) {
                console.error(e);
                showToast('Error looking up motor', 'error');
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const scanInput = document.getElementById('dispatch-scan-input');
        if (scanInput) {
            scanInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    handleDispatchScan(this.value);
                }
            });
        }
    });
</script>
@endpush
