@php
    $rd = is_array($jobCard->rewinding_data) ? $jobCard->rewinding_data : [];
    $motor = $jobCard->motor;
    $defaultKwHp = $motor
        ? trim(($motor->rating_kw !== null ? $motor->rating_kw . ' kW' : '') . ($motor->rating_hp !== null ? ' / ' . $motor->rating_hp . ' HP' : ''), ' /')
        : '';
    $val = fn (string $key, string $fallback = ''): string => (string) ($rd[$key] ?? $fallback);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Rewinding Specifications — {{ $jobCard->job_id }}</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #0f172a; margin: 0; padding: 0; font-size: 10px; }
        .sheet-title { text-align: center; font-weight: 700; font-size: 14px; letter-spacing: 0.04em; padding: 7px; border: 1.5px solid #334155; border-bottom: none; background: #f8fafc; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #334155; padding: 4px 6px; text-align: left; vertical-align: middle; }
        th { background: #f1f5f9; font-weight: 700; font-size: 9px; }
        .subhead { text-align: center; background: #e2e8f0; font-weight: 700; }
        .specs-box { border: 1px solid #334155; border-top: none; padding: 6px; margin-bottom: 8px; }
        .specs-label { font-weight: 700; font-size: 9px; color: #334155; margin-bottom: 3px; text-transform: uppercase; }
        .meta { font-size: 9px; color: #475569; margin-top: 6px; text-align: right; }
    </style>
</head>
<body>
    <div class="sheet-title">KRANTI ENGINEERS</div>

    <table>
        <tbody>
            <tr>
                <th style="width: 18%;">COMPANY NAME</th>
                <td colspan="5">{{ $val('company_name', $motor?->customer?->name ?? '') }}</td>
            </tr>
            <tr>
                <th>MOTOR GP DATE</th>
                <td>{{ $val('gp_date', $motor?->gate_pass_date?->format('d/m/Y') ?? '') }}</td>
                <th style="width: 16%;">MOTOR CH DATE</th>
                <td>{{ $val('ch_date') }}</td>
                <th style="width: 14%;">JOB NO</th>
                <td>{{ $val('job_no', $jobCard->job_id) }}</td>
            </tr>
            <tr>
                <th>MOTOR GP NO</th>
                <td>{{ $val('gp_no', $motor?->gate_pass_number ?? '') }}</td>
                <th>MOTOR CH NO</th>
                <td>{{ $val('ch_no') }}</td>
                <th>DEPT</th>
                <td>{{ $val('dept', $motor?->plant_area ?? '') }}</td>
            </tr>
            <tr>
                <th>MAKE</th>
                <td>{{ $val('make', $motor?->make ?? '') }}</td>
                <th>SR.NO</th>
                <td>{{ $val('sr_no', $motor?->motor_serial_no ?? '') }}</td>
                <th>INSP BY</th>
                <td>{{ $val('insp_by') }}</td>
            </tr>
            <tr>
                <th>KW/HP</th>
                <td>{{ $val('kw_hp', $defaultKwHp) }}</td>
                <th>FRAME</th>
                <td>{{ $val('frame', $motor?->frame_size ?? '') }}</td>
                <th>WINDER</th>
                <td>{{ $val('winder') }}</td>
            </tr>
            <tr>
                <th>RPM</th>
                <td>{{ $val('rpm', (string) ($motor?->rpm ?? '')) }}</td>
                <th>TYPE</th>
                <td>{{ $val('type', $motorTypes[$selectedMotorType] ?? '') }}</td>
                <th>WIND DT</th>
                <td>{{ $val('wind_dt') }}</td>
            </tr>
        </tbody>
    </table>

    <table style="border-top: none;">
        <thead>
            <tr>
                <th colspan="2" class="subhead" style="width: 45%;">MOTOR CAME DATA</th>
                <th colspan="4" class="subhead" style="width: 55%;">MOTOR REWINDING DATA</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <th style="width: 18%;">OLD SCRAP WEIGHT</th>
                <td style="width: 27%;">{{ $val('came_old_scrap_weight') }}</td>
                <th style="width: 16%;">TOTAL COIL WT</th>
                <td style="width: 12%;">{{ $val('rewind_total_coil_wt') }}</td>
                <th style="width: 15%;">ONE COIL WT</th>
                <td style="width: 12%;">{{ $val('rewind_one_coil_wt') }}</td>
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
                <td>{{ $val($cameKey) }}</td>
                <th>{{ $rowLabel }}</th>
                <td colspan="3">{{ $val($rewindKey) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table style="border-top: none;">
        <tbody>
            <tr>
                <th style="width: 15%;">STATOR LENGTH</th>
                <td style="width: 15%;">{{ $val('stator_length') }}</td>
                <th style="width: 15%;">FARMA</th>
                <td style="width: 15%;">{{ $val('farma') }}</td>
                <th class="subhead" style="width: 10%;">AMP</th>
                <th class="subhead" style="width: 15%;">STAR</th>
                <th class="subhead" style="width: 15%;">DELTA</th>
            </tr>
            <tr>
                <th>STATOR DIA</th>
                <td>{{ $val('stator_dia') }}</td>
                <th>SLOT SIZE</th>
                <td>{{ $val('slot_size') }}</td>
                <th>R</th>
                <td>{{ $val('amp_r_star') }}</td>
                <td>{{ $val('amp_r_delta') }}</td>
            </tr>
            <tr>
                <th>ROTOR LENGTH</th>
                <td>{{ $val('rotor_length') }}</td>
                <th>DE BEARING</th>
                <td>{{ $val('de_bearing', $motor?->bearing_number ?? '') }}</td>
                <th>Y</th>
                <td>{{ $val('amp_y_star') }}</td>
                <td>{{ $val('amp_y_delta') }}</td>
            </tr>
            <tr>
                <th>ROTOR DIA</th>
                <td>{{ $val('rotor_dia') }}</td>
                <th>NDE BEARING</th>
                <td>{{ $val('nde_bearing', $motor?->bearing_number_nde ?? '') }}</td>
                <th>B</th>
                <td>{{ $val('amp_b_star') }}</td>
                <td>{{ $val('amp_b_delta') }}</td>
            </tr>
            <tr>
                <th>NOTES:</th>
                <td colspan="6" style="white-space: pre-wrap;">{{ $val('notes') }}</td>
            </tr>
        </tbody>
    </table>

    @if(!empty($jobCard->winding_details))
    <div class="specs-box">
        <div class="specs-label">Winding Data &amp; Specs</div>
        <div style="white-space: pre-wrap;">{{ $jobCard->winding_details }}</div>
    </div>
    @endif

    <div class="meta">Job Card: {{ $jobCard->job_id }} &bull; Generated: {{ now()->format('d/m/Y, h:i A') }}</div>
</body>
</html>
