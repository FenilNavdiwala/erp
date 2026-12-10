@extends('layout.app')

@section('title', 'Testing & Quality Bay')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Testing Bay & Quality Assurance</h1>
        <p class="page-subtitle">Record insulation resistance (IR), winding resistance, no-load current, and pass/fail verdicts</p>
    </div>
</div>

<div class="erp-ops-grid">
    <!-- Record Test Form -->
    <div class="erp-card">
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-microscope" style="color: var(--info);"></i>
                Record Quality Test Results
            </div>
        </div>

        <form id="testing-form" action="{{ route('testing.store') }}" method="POST">
            @csrf

            <!-- Option 1: Direct Selection from Dropdown (No typing needed) -->
            <div class="form-group">
                <label class="form-label required" for="motor_id" style="display: flex; justify-content: space-between; align-items: center;">
                    <span><i class="fa-solid fa-list-check" style="color: var(--primary);"></i> Select Motor in Testing</span>
                    <span style="font-size: 0.72rem; color: #059669; font-weight: 600;"><i class="fa-solid fa-check"></i> No typing needed</span>
                </label>
                <select name="motor_id" id="motor_id" class="form-control-erp" required onchange="updateMandatoryFields(this)">
                    <option value="">-- Click here to select motor --</option>
                    @foreach($pendingMotors as $m)
                        <option value="{{ $m->id }}" data-barcode="{{ $m->barcode }}" data-motor-id="{{ $m->motor_id }}" data-job-type="{{ $m->job_type }}" {{ (request('motor_id') == $m->id || request('barcode') == $m->barcode || request('barcode') == $m->motor_id) ? 'selected' : '' }}>
                            {{ $m->motor_id }} — {{ $m->customer->name ?? '' }} ({{ $m->make }} • Job: {{ strtoupper($m->job_type) }})
                        </option>
                    @endforeach
                </select>
                <div id="mandatory-tests-hint" style="margin-top: 6px; font-size: 0.78rem; display: none;"></div>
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
                    <input type="text" id="testing-scan-input" placeholder="Scan barcode or type ID..." value="{{ request('barcode') }}">
                    <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="openCameraScanner('testing-scan-input', handleTestingBarcodeScan)" title="Scan with camera">
                        <i class="fa-solid fa-camera"></i> Camera
                    </button>
                    <button type="button" class="btn-erp btn-erp-primary btn-erp-sm" onclick="handleTestingBarcodeScan(document.getElementById('testing-scan-input').value)">
                        Find
                    </button>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                <div class="form-group">
                    <label class="form-label" for="insulation_resistance">Insulation Resistance (MΩ)</label>
                    <input type="text" name="insulation_resistance" id="insulation_resistance" class="form-control-erp" placeholder="e.g., > 100 MΩ @ 1000V">
                </div>

                <div class="form-group">
                    <label class="form-label" for="winding_resistance">Winding Resistance (Ω)</label>
                    <input type="text" name="winding_resistance" id="winding_resistance" class="form-control-erp" placeholder="e.g., U-V: 0.42, V-W: 0.42">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px;">
                <div class="form-group">
                    <label class="form-label" for="no_load_current">No-Load Current (A)</label>
                    <input type="text" name="no_load_current" id="no_load_current" class="form-control-erp" placeholder="e.g., 12.5 A">
                </div>

                <div class="form-group">
                    <label class="form-label" for="voltage">Test Voltage (V)</label>
                    <input type="text" name="voltage" id="voltage" class="form-control-erp" placeholder="e.g., 415 V">
                </div>

                <div class="form-group">
                    <label class="form-label" for="rpm">Measured RPM</label>
                    <input type="text" name="rpm" id="rpm" class="form-control-erp" placeholder="e.g., 1480">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                <div class="form-group">
                    <label class="form-label" for="vibration">Vibration (mm/s)</label>
                    <input type="text" name="vibration" id="vibration" class="form-control-erp" placeholder="e.g., 1.2 mm/s">
                </div>

                <div class="form-group">
                    <label class="form-label" for="high_voltage_test">High Voltage (HV) Test</label>
                    <input type="text" name="high_voltage_test" id="high_voltage_test" class="form-control-erp" placeholder="e.g., 2.0 kV Pass">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label required">Quality Verdict / Result</label>
                <div style="display: flex; gap: 20px; padding: 8px 0;">
                    <label style="display: flex; align-items: center; gap: 6px; font-weight: 700; color: var(--success); cursor: pointer;">
                        <input type="radio" name="result" value="pass" checked style="accent-color: var(--success);">
                        PASS (Move to Finished)
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px; font-weight: 700; color: var(--danger); cursor: pointer;">
                        <input type="radio" name="result" value="fail" style="accent-color: var(--danger);">
                        FAIL
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px; font-weight: 700; color: var(--warning); cursor: pointer;">
                        <input type="radio" name="result" value="rework" style="accent-color: var(--warning);">
                        REWORK REQUIRED
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="remarks">Quality Remarks</label>
                <textarea name="remarks" id="remarks" class="form-control-erp" rows="2" placeholder="Overall performance, bearing temperature, phase balance..."></textarea>
            </div>

            <button type="submit" class="btn-erp btn-erp-primary" style="width: 100%; padding: 12px;">
                <i class="fa-solid fa-clipboard-check"></i> Submit Test & Update Motor Status
            </button>
        </form>
    </div>

    <!-- Recent Tests Log -->
    <div class="erp-card">
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-clock-rotate-left" style="color: var(--secondary);"></i>
                Recent Quality Inspection Tests
            </div>
        </div>

        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Motor</th>
                        <th>Verdict</th>
                        <th>IR Value</th>
                        <th>Tested By</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentTests as $test)
                        <tr>
                            <td>
                                <a href="{{ url('/motors/' . $test->motor_id) }}" class="mono" style="font-weight: 700; color: var(--primary); text-decoration: none;">
                                    {{ $test->motor->motor_id ?? 'N/A' }}
                                </a>
                            </td>
                            <td>
                                <span class="badge-status {{ $test->result === 'pass' ? 'status-FINISHED' : 'status-REWORK' }}">
                                    {{ strtoupper($test->result) }}
                                </span>
                            </td>
                            <td>{{ $test->insulation_resistance ?? '—' }}</td>
                            <td>{{ $test->tester->name ?? '—' }}</td>
                            <td>{{ $test->tested_at->format('d/m/Y, H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top: 15px;">
            {{ $recentTests->links() }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    async function handleTestingBarcodeScan(scannedCode) {
        const query = (scannedCode || '').trim();
        if (!query) return;

        const select = document.getElementById('motor_id');
        let found = false;

        // First check existing dropdown options
        for (let i = 0; i < select.options.length; i++) {
            const opt = select.options[i];
            const optBarcode = opt.getAttribute('data-barcode') || '';
            const optMotorId = opt.getAttribute('data-motor-id') || '';
            const optText = opt.textContent || '';

            if (optBarcode.toLowerCase() === query.toLowerCase() ||
                optMotorId.toLowerCase() === query.toLowerCase() ||
                optText.toLowerCase().includes(query.toLowerCase())) {
                select.selectedIndex = i;
                updateMandatoryFields(select);
                found = true;
                showToast('Motor selected: ' + (optMotorId || query), 'success');
                break;
            }
        }

        if (!found) {
            // Fetch via API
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
                        newOpt.setAttribute('data-job-type', motor.job_type || '');
                        select.add(newOpt);
                    }
                    updateMandatoryFields(select);
                    showToast('Motor found & selected: ' + motor.motor_id, 'success');
                } else {
                    showToast('No active motor found for barcode: ' + query, 'error');
                }
            } catch (e) {
                console.error('Scan error:', e);
                showToast('Error looking up motor barcode', 'error');
            }
        }
    }

    const TEST_CONFIGS = @json($testConfigs ?? []);

    function updateMandatoryFields(selectEl) {
        const selectedOpt = selectEl.options[selectEl.selectedIndex];
        const jobType = selectedOpt ? selectedOpt.getAttribute('data-job-type') : null;
        const hintEl = document.getElementById('mandatory-tests-hint');

        // Reset all mandatory badges & inputs
        document.querySelectorAll('.test-mandatory-star').forEach(el => el.remove());
        document.querySelectorAll('#testing-form input[type="text"]').forEach(input => {
            input.removeAttribute('required');
        });

        if (!jobType || !TEST_CONFIGS[jobType]) {
            if (hintEl) hintEl.style.display = 'none';
            return;
        }

        const configs = TEST_CONFIGS[jobType];
        const mandatoryLabels = [];

        configs.forEach(cfg => {
            if (cfg.is_mandatory) {
                const input = document.getElementById(cfg.field_name);
                if (input) {
                    input.setAttribute('required', 'required');
                    const label = document.querySelector(`label[for="${cfg.field_name}"]`);
                    if (label && !label.querySelector('.test-mandatory-star')) {
                        const star = document.createElement('span');
                        star.className = 'test-mandatory-star';
                        star.style.color = '#dc2626';
                        star.style.fontWeight = 'bold';
                        star.style.marginLeft = '4px';
                        star.textContent = '*';
                        label.appendChild(star);
                    }
                }
                mandatoryLabels.push(cfg.label);
            }
        });

        if (hintEl && mandatoryLabels.length > 0) {
            hintEl.style.display = 'block';
            hintEl.innerHTML = `<span style="color: #b45309; font-weight: 600;"><i class="fa-solid fa-triangle-exclamation"></i> Mandatory for '${jobType.toUpperCase()}':</span> <span style="color: #475569;">${mandatoryLabels.join(', ')}</span>`;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const motorSelect = document.getElementById('motor_id');
        if (motorSelect && motorSelect.value) {
            updateMandatoryFields(motorSelect);
        }

        const scanInput = document.getElementById('testing-scan-input');
        if (scanInput) {
            scanInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    handleTestingBarcodeScan(this.value);
                }
            });
        }
    });
</script>
@endpush
