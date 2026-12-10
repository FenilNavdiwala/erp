@php
    $rd = is_array($jobCard->rewinding_data) ? $jobCard->rewinding_data : [];
    $motor = $jobCard->motor;
    $defaultKwHp = $motor
        ? trim(($motor->rating_kw !== null ? $motor->rating_kw . ' kW' : '') . ($motor->rating_hp !== null ? ' / ' . $motor->rating_hp . ' HP' : ''), ' /')
        : '';
    $val = function (string $key, string $fallback = '') use ($rd) {
        return old("rewinding_data.{$key}", $rd[$key] ?? $fallback);
    };
@endphp
<div class="erp-card">
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0;">
        <div>
            <h3 style="font-size: 1.05rem; margin: 0; color: #1e293b;">
                <i class="fa-solid fa-circle-notch" style="color: #ea580c;"></i> Rewinding Specifications
            </h3>
            <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">
                Motor Type: <strong>{{ $motorTypes[$selectedMotorType] ?? $selectedMotorType }}</strong>
            </div>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('job-cards.rewinding.pdf', $jobCard->id) }}" class="btn-erp btn-erp-primary btn-erp-sm">
                <i class="fa-solid fa-file-pdf"></i> Download PDF
            </a>
            @if(!empty($canChangeRewindingPassword))
                <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="openRewindingChangePasswordModal()">
                    <i class="fa-solid fa-key"></i> Change Password
                </button>
            @endif
            <form method="POST" action="{{ route('job-cards.rewinding.lock', $jobCard->id) }}" style="display: inline;">
                @csrf
                <button type="submit" class="btn-erp btn-erp-secondary btn-erp-sm">
                    <i class="fa-solid fa-lock"></i> Lock Tab
                </button>
            </form>
        </div>
    </div>

    <form method="POST" action="{{ route('job-cards.rewinding.update', $jobCard->id) }}">
        @csrf
        @method('PUT')

        <div style="margin-bottom: 18px;">
            <label class="form-label" style="font-weight: 600; font-size: 0.85rem;">Winding Data &amp; Specs</label>
            <textarea name="winding_details" class="form-control-erp" rows="4" placeholder="Slots, SWG wire gauge, pitch, turns/coil, connection (Star/Delta), insulation class (F/H)...">{{ old('winding_details', $jobCard->winding_details) }}</textarea>
        </div>

        <div class="table-responsive" style="margin-bottom: 16px;">
            <div style="text-align: center; font-weight: 800; font-size: 1.05rem; letter-spacing: 0.04em; padding: 8px; border: 1.5px solid #334155; border-bottom: none; background: #f8fafc; color: #0f172a;">
                KRANTI ENGINEERS
            </div>
            <table class="rewinding-sheet-table">
                <tbody>
                    <tr>
                        <th style="width: 18%;">COMPANY NAME</th>
                        <td colspan="5"><input type="text" name="rewinding_data[company_name]" value="{{ $val('company_name', $motor?->customer?->name ?? '') }}"></td>
                    </tr>
                    <tr>
                        <th>MOTOR GP DATE</th>
                        <td><input type="text" name="rewinding_data[gp_date]" value="{{ $val('gp_date', $motor?->gate_pass_date?->format('d/m/Y') ?? '') }}" placeholder="DD/MM/YYYY"></td>
                        <th>MOTOR CH DATE</th>
                        <td><input type="text" name="rewinding_data[ch_date]" value="{{ $val('ch_date') }}" placeholder="DD/MM/YYYY"></td>
                        <th>JOB NO</th>
                        <td><input type="text" name="rewinding_data[job_no]" value="{{ $val('job_no', $jobCard->job_id) }}"></td>
                    </tr>
                    <tr>
                        <th>MOTOR GP NO</th>
                        <td><input type="text" name="rewinding_data[gp_no]" value="{{ $val('gp_no', $motor?->gate_pass_number ?? '') }}"></td>
                        <th>MOTOR CH NO</th>
                        <td><input type="text" name="rewinding_data[ch_no]" value="{{ $val('ch_no') }}"></td>
                        <th>DEPT</th>
                        <td><input type="text" name="rewinding_data[dept]" value="{{ $val('dept', $motor?->plant_area ?? '') }}"></td>
                    </tr>
                    <tr>
                        <th>MAKE</th>
                        <td><input type="text" name="rewinding_data[make]" value="{{ $val('make', $motor?->make ?? '') }}"></td>
                        <th>SR.NO</th>
                        <td><input type="text" name="rewinding_data[sr_no]" value="{{ $val('sr_no', $motor?->motor_serial_no ?? '') }}"></td>
                        <th>INSP BY</th>
                        <td><input type="text" name="rewinding_data[insp_by]" value="{{ $val('insp_by') }}"></td>
                    </tr>
                    <tr>
                        <th>KW/HP</th>
                        <td><input type="text" name="rewinding_data[kw_hp]" value="{{ $val('kw_hp', $defaultKwHp) }}"></td>
                        <th>FRAME</th>
                        <td><input type="text" name="rewinding_data[frame]" value="{{ $val('frame', $motor?->frame_size ?? '') }}"></td>
                        <th>WINDER</th>
                        <td><input type="text" name="rewinding_data[winder]" value="{{ $val('winder') }}"></td>
                    </tr>
                    <tr>
                        <th>RPM</th>
                        <td><input type="text" name="rewinding_data[rpm]" value="{{ $val('rpm', (string) ($motor?->rpm ?? '')) }}"></td>
                        <th>TYPE</th>
                        <td><input type="text" name="rewinding_data[type]" value="{{ $val('type', $motorTypes[$selectedMotorType] ?? '') }}"></td>
                        <th>WIND DT</th>
                        <td><input type="text" name="rewinding_data[wind_dt]" value="{{ $val('wind_dt') }}" placeholder="DD/MM/YYYY"></td>
                    </tr>
                </tbody>
            </table>

            <table class="rewinding-sheet-table" style="border-top: none;">
                <thead>
                    <tr>
                        <th colspan="2" style="width: 45%; text-align: center; background: #e2e8f0;">MOTOR CAME DATA</th>
                        <th colspan="4" style="width: 55%; text-align: center; background: #e2e8f0;">MOTOR REWINDING DATA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th style="width: 18%;">OLD SCRAP WEIGHT</th>
                        <td style="width: 27%;"><input type="text" name="rewinding_data[came_old_scrap_weight]" value="{{ $val('came_old_scrap_weight') }}"></td>
                        <th style="width: 16%;">TOTAL COIL WT</th>
                        <td style="width: 12%;"><input type="text" name="rewinding_data[rewind_total_coil_wt]" value="{{ $val('rewind_total_coil_wt') }}"></td>
                        <th style="width: 15%;">ONE COIL WT</th>
                        <td style="width: 12%;"><input type="text" name="rewinding_data[rewind_one_coil_wt]" value="{{ $val('rewind_one_coil_wt') }}"></td>
                    </tr>
                    @foreach([
                        ['CONNECTION', 'came_connection', 'rewind_connection'],
                        ['SLOT PITCH', 'came_slot_pitch', 'rewind_slot_pitch'],
                        ['TURNS', 'came_turns', 'rewind_turns'],
                        ['GAUGE SIZE', 'came_gauge_size', 'rewind_gauge_size'],
                        ['WINDING', 'came_winding', 'rewind_winding'],
                        ['JUMPER', 'came_jumper', 'rewind_jumper'],
                        ['NO OF COIL SET', 'came_no_of_coil_set', 'rewind_no_of_coil_set'],
                    ] as [$rowLabel, $cameKey, $rewindKey])
                    <tr>
                        <th>{{ $rowLabel }}</th>
                        <td><input type="text" name="rewinding_data[{{ $cameKey }}]" value="{{ $val($cameKey) }}"></td>
                        <th>{{ $rowLabel }}</th>
                        <td colspan="3"><input type="text" name="rewinding_data[{{ $rewindKey }}]" value="{{ $val($rewindKey) }}"></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

            <table class="rewinding-sheet-table" style="border-top: none;">
                <tbody>
                    <tr>
                        <th style="width: 15%;">STATOR LENGTH</th>
                        <td style="width: 15%;"><input type="text" name="rewinding_data[stator_length]" value="{{ $val('stator_length') }}"></td>
                        <th style="width: 15%;">FARMA</th>
                        <td style="width: 15%;"><input type="text" name="rewinding_data[farma]" value="{{ $val('farma') }}"></td>
                        <th style="width: 10%; background: #e2e8f0;">AMP</th>
                        <th style="width: 15%; text-align: center; background: #e2e8f0;">STAR</th>
                        <th style="width: 15%; text-align: center; background: #e2e8f0;">DELTA</th>
                    </tr>
                    <tr>
                        <th>STATOR DIA</th>
                        <td><input type="text" name="rewinding_data[stator_dia]" value="{{ $val('stator_dia') }}"></td>
                        <th>SLOT SIZE</th>
                        <td><input type="text" name="rewinding_data[slot_size]" value="{{ $val('slot_size') }}"></td>
                        <th>R</th>
                        <td><input type="text" name="rewinding_data[amp_r_star]" value="{{ $val('amp_r_star') }}"></td>
                        <td><input type="text" name="rewinding_data[amp_r_delta]" value="{{ $val('amp_r_delta') }}"></td>
                    </tr>
                    <tr>
                        <th>ROTOR LENGTH</th>
                        <td><input type="text" name="rewinding_data[rotor_length]" value="{{ $val('rotor_length') }}"></td>
                        <th>DE BEARING</th>
                        <td><input type="text" name="rewinding_data[de_bearing]" value="{{ $val('de_bearing', $motor?->bearing_number ?? '') }}"></td>
                        <th>Y</th>
                        <td><input type="text" name="rewinding_data[amp_y_star]" value="{{ $val('amp_y_star') }}"></td>
                        <td><input type="text" name="rewinding_data[amp_y_delta]" value="{{ $val('amp_y_delta') }}"></td>
                    </tr>
                    <tr>
                        <th>ROTOR DIA</th>
                        <td><input type="text" name="rewinding_data[rotor_dia]" value="{{ $val('rotor_dia') }}"></td>
                        <th>NDE BEARING</th>
                        <td><input type="text" name="rewinding_data[nde_bearing]" value="{{ $val('nde_bearing', $motor?->bearing_number_nde ?? '') }}"></td>
                        <th>B</th>
                        <td><input type="text" name="rewinding_data[amp_b_star]" value="{{ $val('amp_b_star') }}"></td>
                        <td><input type="text" name="rewinding_data[amp_b_delta]" value="{{ $val('amp_b_delta') }}"></td>
                    </tr>
                    <tr>
                        <th>NOTES:</th>
                        <td colspan="6"><textarea name="rewinding_data[notes]" rows="2" style="width: 100%; border: none; outline: none; resize: vertical; font-size: 0.85rem; padding: 4px 6px; background: transparent;">{{ $val('notes') }}</textarea></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div style="margin-bottom: 16px; border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; background: #fff;">
            @php
                $rwStageMap = [
                    'stage_stripping' => 'Pre Rewinding Process',
                    'stage_coil_winding' => 'Coil Winding & Insertion',
                    'stage_connection_lacing' => 'Connection & Lacing',
                ];
                $processesByName = \App\Models\Process::whereIn('name', array_values($rwStageMap))->get()->keyBy('name');
                $activitiesByProcId = $jobCard->processActivities->keyBy('process_id');
                $rwCompletedCount = 0;
                $rwStageRows = [];
                foreach ($rwStageMap as $sKey => $sName) {
                    $proc = $processesByName->get($sName);
                    $act = $proc ? $activitiesByProcId->get($proc->id) : null;
                    $curStatus = old("rewinding_data.{$sKey}", $act?->status ?? ($rd[$sKey] ?? ''));
                    if ($curStatus === 'completed') {
                        $rwCompletedCount++;
                    }
                    $rwStageRows[] = [
                        'key' => $sKey,
                        'name' => $sName,
                        'process_id' => $proc?->id,
                        'status' => $curStatus,
                    ];
                }
                $rwPct = round(($rwCompletedCount / 3) * 100);
            @endphp
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; background: #f8fafc; padding: 10px 14px; border-bottom: 1px solid #e2e8f0;">
                <div style="font-weight: 700; font-size: 0.9rem; color: #1e293b;">
                    <i class="fa-solid fa-diagram-project" style="color: #ea580c;"></i> Rewinding Process Stages
                </div>
                <div style="min-width: 210px; text-align: right;">
                    <div id="rw-spec-progress-label" style="font-size: 0.78rem; font-weight: 700; color: #1e293b;">
                        Rewinding Progress: {{ $rwCompletedCount }} / 3 ({{ $rwPct }}%)
                    </div>
                    <div style="height: 6px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin-top: 4px;">
                        <div id="rw-spec-progress-bar" style="height: 100%; width: {{ $rwPct }}%; background: #16a34a; transition: width 0.2s;"></div>
                    </div>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; padding: 12px 14px;">
                @foreach($rwStageRows as $row)
                    <div style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px; background: #f8fafc;">
                        <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #1e293b; margin-bottom: 6px;">
                            {{ $row['name'] }}
                        </label>
                        <select
                            name="rewinding_data[{{ $row['key'] }}]"
                            class="form-control-erp rw-spec-stage-select"
                            data-process-id="{{ $row['process_id'] ?? '' }}"
                            onchange="rwSyncRewindingStage(this)"
                            style="height: 34px; font-size: 0.82rem;"
                        >
                            <option value="">-- Select Status --</option>
                            <option value="in_progress" @selected($row['status'] === 'in_progress')>In Progress</option>
                            <option value="completed" @selected($row['status'] === 'completed')>Complete</option>
                        </select>
                    </div>
                @endforeach
            </div>
        </div>

        <script>
        window.rwUpdateRewindingProgress = function () {
            const selects = document.querySelectorAll('.rw-spec-stage-select');
            let done = 0;
            selects.forEach((s) => { if (s.value === 'completed') done++; });
            const total = selects.length || 3;
            const pct = Math.round((done / total) * 100);
            const lbl = document.getElementById('rw-spec-progress-label');
            const bar = document.getElementById('rw-spec-progress-bar');
            if (lbl) lbl.textContent = `Rewinding Progress: ${done} / ${total} (${pct}%)`;
            if (bar) bar.style.width = `${pct}%`;
        };

        window.rwSyncRewindingStage = async function (selectEl) {
            window.rwUpdateRewindingProgress();
            const processId = selectEl.dataset.processId;
            const status = selectEl.value;
            if (!processId || !status) return;

            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            try {
                await fetch(@json(url('/job-cards/' . $jobCard->id . '/activity')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ process_id: processId, status: status }),
                });
                if (typeof showToast === 'function') {
                    showToast('Process stage synchronized.');
                }
            } catch (e) {
                // Will still persist when Save Rewinding Specifications is clicked
            }
        };
        </script>

        <div style="display: flex; justify-content: flex-end; border-top: 1px solid #e2e8f0; padding-top: 14px; margin-top: 14px;">
            <button type="submit" class="btn-erp btn-erp-primary">
                <i class="fa-solid fa-floppy-disk"></i> Save Rewinding Specifications
            </button>
        </div>
    </form>
</div>
