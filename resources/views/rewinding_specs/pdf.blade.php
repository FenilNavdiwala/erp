<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Rewinding Specifications — Kranti Engineers</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 0; padding: 16px; font-size: 11px; }
        .header { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { margin: 0; font-size: 16px; }
        .meta { font-size: 10px; color: #475569; }
        .no-print { margin-bottom: 12px; }
        .btn { padding: 6px 12px; border: 1px solid #cbd5e1; background: #fff; cursor: pointer; border-radius: 4px; font-weight: 600; }
        .btn-primary { background: #2563eb; color: #fff; border-color: #2563eb; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #94a3b8; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-weight: 700; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn btn-primary" onclick="window.print()">Print / Save as PDF</button>
        <button class="btn" onclick="window.close()">Close</button>
    </div>

    <div class="header">
        <div>
            <h1>KRANTI ENGINEERS — Rewinding Specifications</h1>
            <div class="meta">Total Records: {{ $jobCards->count() }} &bull; Generated: {{ now()->format('d/m/Y, h:i A') }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Job No</th>
                <th>Date</th>
                <th>Customer / Vendor</th>
                <th>Motor / Serial / Type</th>
                <th>Status</th>
                <th>Winding Data &amp; Specs</th>
                <th>Came Data (Wt / Conn / Pitch / Turns / Gauge)</th>
                <th>Rewinding Data (Total/One Wt / Conn / Pitch / Turns / Gauge)</th>
                <th>Stator / Rotor / Bearings / Amps</th>
            </tr>
        </thead>
        <tbody>
            @forelse($jobCards as $jc)
                @php
                    $m = $jc->motor;
                    $rd = is_array($jc->rewinding_data) ? $jc->rewinding_data : [];
                @endphp
                <tr>
                    <td><strong>{{ $jc->job_id }}</strong></td>
                    <td>{{ $jc->created_at?->format('d/m/Y') }}</td>
                    <td>
                        {{ $rd['company_name'] ?? $m?->customer?->name ?? '—' }}<br>
                        <span class="meta">Vendor: {{ $m?->vendor_code ?: ($m?->customer?->vendor_code ?: '—') }}</span>
                    </td>
                    <td>
                        {{ $m?->motor_id }}<br>
                        Sr: {{ $rd['sr_no'] ?? ($m?->motor_serial_no ?: '—') }}<br>
                        {{ $jc->motor_type ? ($motorTypes[$jc->motor_type] ?? $jc->motor_type) : ($rd['type'] ?? '—') }}
                    </td>
                    <td>{{ $jc->rewinding_required === null ? 'Not Set' : ($jc->rewinding_required ? 'Yes' : 'No') }}</td>
                    <td>{{ $jc->winding_details ?: '—' }}</td>
                    <td>
                        Scrap: {{ $rd['came_old_scrap_weight'] ?? '—' }} | Conn: {{ $rd['came_connection'] ?? '—' }} | Pitch: {{ $rd['came_slot_pitch'] ?? '—' }}<br>
                        Turns: {{ $rd['came_turns'] ?? '—' }} | Gauge: {{ $rd['came_gauge_size'] ?? '—' }} | Coil Set: {{ $rd['came_no_of_coil_set'] ?? '—' }}
                    </td>
                    <td>
                        Wt: {{ $rd['rewind_total_coil_wt'] ?? '—' }} / {{ $rd['rewind_one_coil_wt'] ?? '—' }} | Conn: {{ $rd['rewind_connection'] ?? '—' }}<br>
                        Pitch: {{ $rd['rewind_slot_pitch'] ?? '—' }} | Turns: {{ $rd['rewind_turns'] ?? '—' }} | Gauge: {{ $rd['rewind_gauge_size'] ?? '—' }}
                    </td>
                    <td>
                        Stator: {{ $rd['stator_length'] ?? '—' }} × {{ $rd['stator_dia'] ?? '—' }}<br>
                        DE/NDE: {{ $rd['de_bearing'] ?? ($m?->bearing_number ?: '—') }} / {{ $rd['nde_bearing'] ?? ($m?->bearing_number_nde ?: '—') }}<br>
                        R/Y/B: {{ $rd['amp_r_star'] ?? '' }}/{{ $rd['amp_r_delta'] ?? '' }} | {{ $rd['amp_y_star'] ?? '' }}/{{ $rd['amp_y_delta'] ?? '' }} | {{ $rd['amp_b_star'] ?? '' }}/{{ $rd['amp_b_delta'] ?? '' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center; padding: 20px;">No records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
