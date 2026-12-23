@php
    $motor = $jobCard->motor;
    $report = is_array($jobCard->repair_report_data) ? $jobCard->repair_report_data : [];
    $md = $report['motor_details'] ?? [];
    $vi = $report['visual_inspection'] ?? [];
    $et = $report['electrical_tests'] ?? [];
    $ct = $report['core_test'] ?? [];
    $dm = $report['dismantling_mechanical'] ?? [];
    $mm = $report['mechanical_measurements'] ?? [];
    $sr = $report['shaft_repair_scope'] ?? [];
    $rb = $report['rotor_balancing'] ?? [];
    $ap = $report['approval'] ?? [];

    $visualItems = \App\Services\RepairWorkDetailsConfig::visualInspectionItems();
    $dismantlingItems = \App\Services\RepairWorkDetailsConfig::dismantlingMechanicalItems();
    $measurementParams = \App\Services\RepairWorkDetailsConfig::mechanicalMeasurementParams();
    $shaftScopeOptions = \App\Services\RepairWorkDetailsConfig::shaftRepairScopeOptions();
    $jobScopeOptions = \App\Services\RepairWorkDetailsConfig::jobScopeOptions();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $jobCard->job_id }} — Job Card &amp; FIR</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #0f172a; margin: 0; padding: 0; }
        .header { border-bottom: 2px solid #0f4c81; padding-bottom: 6px; margin-bottom: 10px; display: table; width: 100%; }
        .header-left { display: table-cell; vertical-align: middle; }
        .header-right { display: table-cell; text-align: right; vertical-align: middle; }
        .company { font-size: 14px; font-weight: 700; color: #0f4c81; }
        .sub { font-size: 8.5px; color: #475569; }
        .doc-title { font-size: 12px; font-weight: 700; color: #0f172a; }
        .sec-hdr { background: #0f4c81; color: #fff; font-weight: 700; font-size: 9.5px; padding: 4px 8px; margin-top: 8px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th, td { border: 1px solid #cbd5e1; padding: 3px 5px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-weight: 700; font-size: 8.5px; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 8px; font-weight: 700; background: #e2e8f0; color: #0f172a; text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-left">
            <div class="company">KRANTI ENGINEERS</div>
            <div class="sub">Electric Motor Repair &amp; Workshop ERP</div>
        </div>
        <div class="header-right">
            <div class="doc-title">JOB CARD &amp; FIR REPORT: {{ $jobCard->job_id }}</div>
            <div class="sub">Status: <span class="badge">{{ str_replace('_', ' ', $jobCard->status) }}</span> &bull; Printed: {{ now()->format('d/m/Y H:i') }}</div>
        </div>
    </div>

    <div class="sec-hdr">A. Motor &amp; Customer Details</div>
    <table>
        <tr>
            <th style="width: 16%;">Customer</th>
            <td style="width: 34%;">{{ $motor?->customer?->name ?? '—' }}</td>
            <th style="width: 16%;">Motor ID / Barcode</th>
            <td style="width: 34%;" class="mono">{{ $motor?->motor_id ?? '—' }} / {{ $motor?->barcode ?? '—' }}</td>
        </tr>
        <tr>
            <th>Make / Serial No</th>
            <td>{{ $md['make'] ?? $motor?->make ?? '—' }} / {{ $md['motor_serial_no'] ?? $motor?->motor_serial_no ?? '—' }}</td>
            <th>Rating / Voltage</th>
            <td>{{ $md['rating_kw'] ?? $motor?->rating_kw ?? '—' }} kW / {{ $md['voltage'] ?? $motor?->voltage ?? '—' }}</td>
        </tr>
        <tr>
            <th>RPM / Frame</th>
            <td>{{ $md['rpm'] ?? $motor?->rpm ?? '—' }} RPM / {{ $md['frame_size'] ?? $motor?->frame_size ?? '—' }}</td>
            <th>Job Scope</th>
            <td>{{ !empty($md['job_scope']) ? implode(', ', array_map(fn($s) => $jobScopeOptions[$s] ?? $s, (array) $md['job_scope'])) : '—' }}</td>
        </tr>
        <tr>
            <th>Reported Problem</th>
            <td colspan="3">{{ $md['reported_problem'] ?? $jobCard->initial_condition ?? $motor?->complaint ?? '—' }}</td>
        </tr>
    </table>

    <div class="sec-hdr">B. Visual Inspection Before Dismantling</div>
    <table>
        <thead>
            <tr>
                <th style="width: 30%;">Item</th>
                <th style="width: 18%;">Condition</th>
                <th style="width: 40%;">Observation / Reason</th>
                <th style="width: 12%;">For Quote</th>
            </tr>
        </thead>
        <tbody>
            @foreach($visualItems as $k => $cfg)
                @if(!empty($vi[$k]['condition']) || !empty($vi[$k]['observation']) || !empty($vi[$k]['for_quotation']))
                <tr>
                    <td>{{ $cfg['label'] }}</td>
                    <td>{{ $vi[$k]['condition'] ?? '—' }}</td>
                    <td>{{ $vi[$k]['observation'] ?? '—' }}</td>
                    <td>{{ !empty($vi[$k]['for_quotation']) ? 'Yes' : 'No' }}</td>
                </tr>
                @endif
            @endforeach
            @foreach((array) ($vi['custom'] ?? []) as $cRow)
                <tr>
                    <td>{{ $cRow['label'] ?? 'Custom Item' }}</td>
                    <td>{{ $cRow['condition'] ?? '—' }}</td>
                    <td>{{ $cRow['observation'] ?? '—' }}</td>
                    <td>{{ !empty($cRow['for_quotation']) ? 'Yes' : 'No' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="sec-hdr">C. Incoming Electrical Tests (Pre-Repair) &amp; D. Core Test</div>
    <table>
        <thead>
            <tr>
                <th style="width: 22%;">Test</th>
                <th style="width: 26%;">Readings</th>
                <th style="width: 18%;">Limit</th>
                <th style="width: 12%;">Result</th>
                <th style="width: 22%;">Remarks</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>IR (Winding to Earth)</td>
                <td>U: {{ $et['ir']['earth_u'] ?? '—' }}, V: {{ $et['ir']['earth_v'] ?? '—' }}, W: {{ $et['ir']['earth_w'] ?? '—' }} MΩ</td>
                <td>{{ $et['ir']['earth_limit'] ?? '—' }}</td>
                <td>{{ $et['ir']['earth_result'] ?? '—' }}</td>
                <td>{{ $et['ir']['earth_remarks'] ?? '—' }}</td>
            </tr>
            <tr>
                <td>IR (Phase to Phase)</td>
                <td>U-V: {{ $et['ir']['phase_uv'] ?? '—' }}, V-W: {{ $et['ir']['phase_vw'] ?? '—' }}, W-U: {{ $et['ir']['phase_wu'] ?? '—' }} MΩ</td>
                <td>{{ $et['ir']['phase_limit'] ?? '—' }}</td>
                <td>{{ $et['ir']['phase_result'] ?? '—' }}</td>
                <td>{{ $et['ir']['phase_remarks'] ?? '—' }}</td>
            </tr>
            <tr>
                <td>Winding Resistance (DC)</td>
                <td>U: {{ $et['wr']['u'] ?? '—' }}, V: {{ $et['wr']['v'] ?? '—' }}, W: {{ $et['wr']['w'] ?? '—' }} Ω (Unb: {{ $et['wr']['measured_unbalance'] ?? '—' }}%)</td>
                <td>{{ $et['wr']['max_unbalance'] ?? '—' }}%</td>
                <td>{{ $et['wr']['result'] ?? '—' }}</td>
                <td>{{ $et['wr']['remarks'] ?? '—' }}</td>
            </tr>
            <tr>
                <td>Core Loop Test</td>
                <td>Loop: {{ $ct['core_loop_test'] ?? '—' }} | Reading: {{ $ct['reading_a'] ?? '—' }} A</td>
                <td>—</td>
                <td>{{ $ct['result'] ?? '—' }}</td>
                <td>{{ $ct['inspection_remark'] ?? $jobCard->inspection_remarks ?? '—' }}</td>
            </tr>
            @foreach((array) ($et['custom'] ?? []) as $cRow)
                <tr>
                    <td>{{ $cRow['test_name'] ?? 'Additional Test' }}</td>
                    <td>{{ $cRow['readings'] ?? '—' }} ({{ $cRow['instrument'] ?? '—' }})</td>
                    <td>{{ $cRow['limit'] ?? '—' }}</td>
                    <td>{{ $cRow['result'] ?? '—' }}</td>
                    <td>{{ $cRow['remarks'] ?? '—' }}</td>
                </tr>
            @endforeach
            @foreach((array) ($ct['custom'] ?? []) as $cRow)
                <tr>
                    <td>Core: {{ $cRow['test_name'] ?? 'Additional Core Test' }}</td>
                    <td>{{ $cRow['reading_a'] ?? '—' }} A</td>
                    <td>—</td>
                    <td>{{ $cRow['result'] ?? '—' }}</td>
                    <td>{{ $cRow['remarks'] ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="sec-hdr">E. Inspection After Dismantling – Mechanical Condition</div>
    <table>
        <thead>
            <tr>
                <th style="width: 30%;">Item</th>
                <th style="width: 18%;">Condition</th>
                <th style="width: 40%;">Observation / Reason</th>
                <th style="width: 12%;">For Quote</th>
            </tr>
        </thead>
        <tbody>
            @foreach($dismantlingItems as $k => $cfg)
                @if(!empty($dm[$k]['condition']) || !empty($dm[$k]['observation']) || !empty($dm[$k]['for_quotation']))
                <tr>
                    <td>{{ $cfg['label'] }}</td>
                    <td>{{ $dm[$k]['condition'] ?? '—' }}</td>
                    <td>{{ $dm[$k]['observation'] ?? '—' }}</td>
                    <td>{{ !empty($dm[$k]['for_quotation']) ? 'Yes' : 'No' }}</td>
                </tr>
                @endif
            @endforeach
            @foreach((array) ($dm['custom'] ?? []) as $cRow)
                <tr>
                    <td>{{ $cRow['label'] ?? 'Custom Item' }}</td>
                    <td>{{ $cRow['condition'] ?? '—' }}</td>
                    <td>{{ $cRow['observation'] ?? '—' }}</td>
                    <td>{{ !empty($cRow['for_quotation']) ? 'Yes' : 'No' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="sec-hdr">F. Mechanical Measurement Report</div>
    <table>
        <thead>
            <tr>
                <th style="width: 40%;">Parameter</th>
                <th style="width: 20%;">DE Side</th>
                <th style="width: 20%;">NDE Side</th>
                <th style="width: 20%;">Standard / Limit</th>
            </tr>
        </thead>
        <tbody>
            @foreach($measurementParams as $k => $label)
                @if(!empty($mm[$k]['de']) || !empty($mm[$k]['nde']) || !empty($mm[$k]['limit']))
                <tr>
                    <td>{{ $label }}</td>
                    <td>{{ $mm[$k]['de'] ?? '—' }}</td>
                    <td>{{ $mm[$k]['nde'] ?? '—' }}</td>
                    <td>{{ $mm[$k]['limit'] ?? '—' }}</td>
                </tr>
                @endif
            @endforeach
            @foreach((array) ($mm['custom'] ?? []) as $cRow)
                <tr>
                    <td>{{ $cRow['label'] ?? 'Custom Parameter' }}</td>
                    <td>{{ $cRow['de'] ?? '—' }}</td>
                    <td>{{ $cRow['nde'] ?? '—' }}</td>
                    <td>{{ $cRow['limit'] ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="sec-hdr">G. Shaft &amp; Component Repair Scope &amp; H. Approval</div>
    <table>
        <tr>
            <th style="width: 24%;">Shaft Repair Scope</th>
            <td>
                @php
                    $selectedShaft = collect((array) ($sr['items'] ?? []))->map(fn($k) => $shaftScopeOptions[$k] ?? $k)->toArray();
                    foreach ((array) ($sr['custom'] ?? []) as $cRow) {
                        if (!empty($cRow['checked']) && !empty($cRow['label'])) {
                            $selectedShaft[] = $cRow['label'];
                        }
                    }
                    if (!empty($sr['others_text'])) {
                        $selectedShaft[] = 'Others: ' . $sr['others_text'];
                    }
                @endphp
                {{ !empty($selectedShaft) ? implode(', ', $selectedShaft) : '—' }}
            </td>
        </tr>
        <tr>
            <th>Dynamic Balancing</th>
            <td>Required: {{ $rb['balancing_required'] ?? '—' }} | Result: {{ $rb['balancing_result'] ?? '—' }}</td>
        </tr>
        <tr>
            <th>Recommended Action / Disposition</th>
            <td>{{ $ap['recommended_action'] ?? '—' }} / {{ $ap['overall_disposition'] ?? '—' }}</td>
        </tr>
    </table>

    <div class="sec-hdr">I. Process Status</div>
    <table>
        <thead>
            <tr>
                <th>Process</th>
                <th>Status</th>
                <th>Assigned Technician</th>
                <th>Remarks</th>
                <th>Completed At</th>
            </tr>
        </thead>
        <tbody>
            @forelse($jobCard->processActivities as $activity)
                <tr>
                    <td>{{ $activity->process?->name ?? '—' }}</td>
                    <td>{{ strtoupper(str_replace('_', ' ', $activity->status)) }}</td>
                    <td>{{ $activity->technician?->name ?? '—' }}</td>
                    <td>{{ $activity->remarks ?? '—' }}</td>
                    <td>{{ $activity->completed_at?->format('d/m/Y H:i') ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No process statuses have been generated.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
