<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $jobCard->job_id }} — Print Job Card</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* === RESET & BASE === */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Plus Jakarta Sans', Arial, Helvetica, sans-serif;
            font-size: 10pt;
            color: #1a1a1a;
            background: #fff;
            line-height: 1.45;
            padding: 0;
            margin: 0;
        }

        @page {
            size: A4 portrait;
            margin: 10mm 12mm 12mm 12mm;
        }

        @media print {
            body { padding: 0; }
            .print-page { box-shadow: none; margin: 0; padding: 0; max-width: 100%; }
            .no-print { display: none !important; }
        }

        /* Screen preview wrapper */
        .print-page {
            max-width: 210mm;
            margin: 10px auto;
            padding: 20px 24px;
            background: #fff;
            box-shadow: 0 0 20px rgba(0,0,0,0.08);
        }

        /* === COMPANY HEADER === */
        .company-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 3px solid #1e293b;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .company-header .company-name {
            font-size: 18pt;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.5px;
        }

        .company-header .company-sub {
            font-size: 8pt;
            color: #64748b;
            margin-top: 1px;
        }

        .company-header .doc-label {
            text-align: right;
        }

        .company-header .doc-label .doc-title {
            font-size: 14pt;
            font-weight: 800;
            color: #2563eb;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .company-header .doc-label .doc-date {
            font-size: 7.5pt;
            color: #94a3b8;
            margin-top: 2px;
        }

        /* === JOB CARD ID BANNER === */
        .jc-banner {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .jc-banner .jc-id {
            font-size: 14pt;
            font-weight: 800;
            color: #0f172a;
        }

        .jc-banner .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 9999px;
            font-size: 8pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .jc-banner .jc-meta {
            font-size: 8.5pt;
            color: #475569;
        }

        .jc-banner .jc-meta strong { color: #0f172a; }

        /* === MOTOR SPECS GRID === */
        .specs-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            margin-bottom: 16px;
            overflow: hidden;
        }

        .specs-grid .spec-cell {
            padding: 7px 10px;
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
        }

        .specs-grid .spec-cell:nth-child(3n) { border-right: none; }
        .specs-grid .spec-cell:nth-last-child(-n+3) { border-bottom: none; }

        .spec-cell .spec-label {
            font-size: 7pt;
            text-transform: uppercase;
            color: #94a3b8;
            font-weight: 600;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }

        .spec-cell .spec-value {
            font-size: 9.5pt;
            font-weight: 700;
            color: #0f172a;
        }

        /* === SECTION HEADERS === */
        .section-title {
            font-size: 11pt;
            font-weight: 700;
            color: #1e293b;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 3px;
            margin: 18px 0 10px 0;
            display: flex;
            align-items: center;
            gap: 6px;
            page-break-after: avoid;
        }

        .section-title .section-number {
            background: #2563eb;
            color: #fff;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 8pt;
            font-weight: 700;
            flex-shrink: 0;
        }

        /* === DATA ROWS (label : value) === */
        .data-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 12px;
        }

        .data-row {
            padding: 7px 10px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            flex-direction: column;
        }

        .data-row:nth-child(odd) { border-right: 1px solid #f1f5f9; }
        .data-row:nth-last-child(-n+2) { border-bottom: none; }

        .data-row .data-label {
            font-size: 7.5pt;
            text-transform: uppercase;
            color: #94a3b8;
            font-weight: 600;
            letter-spacing: 0.3px;
            margin-bottom: 2px;
        }

        .data-row .data-value {
            font-size: 9.5pt;
            color: #0f172a;
            font-weight: 500;
            white-space: pre-line;
            min-height: 14px;
        }

        .data-row.full-width {
            grid-column: 1 / -1;
            border-right: none;
        }

        .data-value.empty {
            color: #cbd5e1;
            font-style: italic;
            font-weight: 400;
        }

        /* === TABLES === */
        .print-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-bottom: 12px;
            page-break-inside: avoid;
        }

        .print-table th {
            background: #f1f5f9;
            color: #334155;
            font-weight: 700;
            text-align: left;
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            font-size: 7.5pt;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .print-table td {
            padding: 5px 8px;
            border: 1px solid #e2e8f0;
            color: #1e293b;
            vertical-align: top;
        }

        .print-table tr:nth-child(even) td {
            background: #fafbfc;
        }

        .print-table .empty-row td {
            text-align: center;
            color: #94a3b8;
            font-style: italic;
            padding: 14px 8px;
        }

        /* === STATUS BADGES FOR TABLES === */
        .badge-print {
            display: inline-block;
            padding: 1px 6px;
            border: 1px solid #94a3b8;
            border-radius: 3px;
            font-size: 7.5pt;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-pass { border-color: #10b981; color: #065f46; background: #ecfdf5; }
        .badge-fail { border-color: #ef4444; color: #991b1b; background: #fef2f2; }
        .badge-completed { border-color: #10b981; color: #065f46; }
        .badge-in-progress { border-color: #f59e0b; color: #92400e; }
        .badge-pending { border-color: #94a3b8; color: #475569; }

        /* === CANCELLED ALERT === */
        .cancelled-alert {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-left: 4px solid #dc2626;
            border-radius: 4px;
            padding: 10px 14px;
            margin-bottom: 14px;
        }

        .cancelled-alert strong {
            color: #dc2626;
            font-size: 10pt;
        }

        /* === INSPECTION BOX === */
        .inspection-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 12px 14px;
            margin-bottom: 14px;
        }

        .inspection-box .inspector {
            font-weight: 700;
            font-size: 10pt;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .inspection-box .insp-meta {
            font-size: 8pt;
            color: #64748b;
            margin-bottom: 6px;
        }

        /* === SIGNATURE FOOTER === */
        .signature-section {
            margin-top: 30px;
            border-top: 1px solid #cbd5e1;
            padding-top: 10px;
            page-break-inside: avoid;
        }

        .signature-section .sig-note {
            font-size: 7.5pt;
            color: #94a3b8;
            margin-bottom: 4px;
        }

        .signature-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 30px;
            margin-top: 45px;
        }

        .signature-box {
            border-top: 1px solid #1e293b;
            padding-top: 5px;
            text-align: center;
            font-size: 8.5pt;
            color: #475569;
            font-weight: 600;
        }

        /* === PRINT BUTTON (screen only) === */
        .print-toolbar {
            position: fixed;
            bottom: 20px;
            right: 20px;
            display: flex;
            gap: 8px;
            z-index: 1000;
        }

        .print-toolbar button {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 10pt;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transition: transform 0.15s;
        }

        .print-toolbar button:hover { transform: translateY(-1px); }

        .btn-print {
            background: #2563eb;
            color: #fff;
        }

        .btn-back {
            background: #fff;
            color: #475569;
            border: 1px solid #e2e8f0 !important;
        }
    </style>
</head>
<body>

{{-- Screen-only toolbar --}}
<div class="print-toolbar no-print">
    <button class="btn-back" onclick="window.close(); return false;">✕ Close</button>
    <button class="btn-print" onclick="window.print()">🖨️ Print Job Card</button>
</div>

<div class="print-page">

    {{-- ========== COMPANY HEADER ========== --}}
    <div class="company-header">
        <div>
            <div class="company-name">Kranti Engineers</div>
            <div class="company-sub">Motor Repair & Workshop Inventory Management</div>
        </div>
        <div class="doc-label">
            <div class="doc-title">Job Card</div>
            <div class="doc-date">Printed: {{ now()->format('d/m/Y, h:i A') }}</div>
        </div>
    </div>

    {{-- ========== JOB CARD BANNER ========== --}}
    <div class="jc-banner">
        <div>
            <span class="jc-id">{{ $jobCard->job_id }}</span>
            @php
                $statusColors = [
                    'open' => '#2563eb',
                    'in_progress' => '#d97706',
                    'completed' => '#059669',
                    'closed' => '#475569',
                    'cancelled' => '#dc2626',
                ];
                $color = $statusColors[$jobCard->status] ?? '#475569';
            @endphp
            <span class="status-badge" style="background: {{ $color }}15; color: {{ $color }}; border: 1px solid {{ $color }}55;">
                {{ strtoupper(str_replace('_', ' ', $jobCard->status)) }}
            </span>
            <span class="status-badge" style="background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0;">
                Stage: {{ $jobCard->motor?->status ?? 'UNKNOWN' }}
            </span>
        </div>
        <div class="jc-meta">
            Motor: <strong>{{ $jobCard->motor?->motor_id }}</strong>
            &bull; Barcode: <strong>{{ $jobCard->motor?->barcode }}</strong>
            &bull; Customer: <strong>{{ $jobCard->motor?->customer?->name }}</strong>
        </div>
    </div>

    {{-- ========== MOTOR TECHNICAL SPECS ========== --}}
    <div class="specs-grid">
        <div class="spec-cell">
            <div class="spec-label">Make / Model</div>
            <div class="spec-value">{{ $jobCard->motor?->make ?? '—' }} {{ $jobCard->motor?->model ?? '' }}</div>
        </div>
        <div class="spec-cell">
            <div class="spec-label">Power Rating</div>
            <div class="spec-value">
                {{ $jobCard->motor?->rating_hp ? $jobCard->motor->rating_hp . ' HP' : '—' }}
                {{ $jobCard->motor?->rating_kw ? '(' . $jobCard->motor->rating_kw . ' kW)' : '' }}
            </div>
        </div>
        <div class="spec-cell">
            <div class="spec-label">RPM / Voltage / Current</div>
            <div class="spec-value">{{ $jobCard->motor?->rpm ?? '—' }} RPM &bull; {{ $jobCard->motor?->voltage ?? '—' }}V &bull; {{ $jobCard->motor?->current_rating ?? '—' }}A</div>
        </div>
        <div class="spec-cell">
            <div class="spec-label">Frame Size / Customer Sr.</div>
            <div class="spec-value">{{ $jobCard->motor?->frame_size ?? '—' }} &bull; {{ $jobCard->motor?->customer_serial_no ?? '—' }}</div>
        </div>
        <div class="spec-cell">
            <div class="spec-label">Current Location</div>
            <div class="spec-value">{{ $jobCard->motor?->location?->name ?? 'Unassigned' }}</div>
        </div>
        <div class="spec-cell">
            <div class="spec-label">Inward Date</div>
            <div class="spec-value">{{ $jobCard->motor?->received_date?->format('d/m/Y, h:i A') ?? '—' }}</div>
        </div>
    </div>

    {{-- ========== CANCELLED ALERT ========== --}}
    @if($jobCard->status === 'cancelled')
    <div class="cancelled-alert">
        <strong>✕ JOB CARD CANCELLED</strong><br>
        <span style="font-size: 9pt;">Reason: {{ $jobCard->cancellationReason?->description ?? 'N/A' }}</span><br>
        <span style="font-size: 9pt;">Remarks: {{ $jobCard->cancellation_remarks }}</span>
    </div>
    @endif

    {{-- ========== SECTION 1: REPAIR & WORK DETAILS ========== --}}
    <div class="section-title">
        <span class="section-number">1</span> Repair & Work Details
    </div>

    <div class="data-grid">
        <div class="data-row">
            <span class="data-label">Customer Complaint / Initial Condition</span>
            <span class="data-value {{ empty($jobCard->initial_condition) ? 'empty' : '' }}">{{ $jobCard->initial_condition ?: 'Not recorded' }}</span>
        </div>
        <div class="data-row">
            <span class="data-label">Receiving Inspection Remarks</span>
            <span class="data-value {{ empty($jobCard->inspection_remarks) ? 'empty' : '' }}">{{ $jobCard->inspection_remarks ?: 'Not recorded' }}</span>
        </div>
        <div class="data-row">
            <span class="data-label">Dismantling Date</span>
            <span class="data-value {{ empty($jobCard->dismantling_date) ? 'empty' : '' }}">{{ $jobCard->dismantling_date?->format('d/m/Y') ?? 'Not set' }}</span>
        </div>
        <div class="data-row">
            <span class="data-label">Dismantling Technician</span>
            <span class="data-value {{ empty($jobCard->dismantlingTechnician) ? 'empty' : '' }}">{{ $jobCard->dismantlingTechnician?->name ?? 'Not assigned' }}</span>
        </div>
        <div class="data-row full-width">
            <span class="data-label">Dismantling Observations & Core/Bearing Condition</span>
            <span class="data-value {{ empty($jobCard->dismantling_observations) ? 'empty' : '' }}">{{ $jobCard->dismantling_observations ?: 'Not recorded' }}</span>
        </div>
        <div class="data-row full-width">
            <span class="data-label">Rewinding Specifications / Winding Data</span>
            @if(!empty($isRewindingUnlocked))
                <span class="data-value {{ empty($jobCard->winding_details) ? 'empty' : '' }}">{{ $jobCard->winding_details ?: 'Not recorded' }}</span>
            @else
                <span class="data-value empty">Locked (Password verification required)</span>
            @endif
        </div>
        <div class="data-row full-width">
            <span class="data-label">Mechanical Repairs & Machining Work</span>
            <span class="data-value {{ empty($jobCard->mechanical_work) ? 'empty' : '' }}">{{ $jobCard->mechanical_work ?: 'Not recorded' }}</span>
        </div>
    </div>

    {{-- ========== SECTION 2: PROCESS ACTIVITIES ========== --}}
    <div class="section-title">
        <span class="section-number">2</span> Process Activities ({{ $jobCard->processActivities->count() }})
    </div>

    <table class="print-table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 22%;">Process Stage</th>
                <th style="width: 12%;">Status</th>
                <th style="width: 15%;">Technician</th>
                <th style="width: 16%;">Started</th>
                <th style="width: 16%;">Completed</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @forelse($jobCard->processActivities as $i => $activity)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td><strong>{{ $activity->process?->name }}</strong></td>
                <td>
                    @php
                        $badgeMap = ['completed' => 'badge-completed', 'in_progress' => 'badge-in-progress', 'pending' => 'badge-pending'];
                    @endphp
                    <span class="badge-print {{ $badgeMap[$activity->status] ?? '' }}">{{ strtoupper(str_replace('_', ' ', $activity->status)) }}</span>
                </td>
                <td>{{ $activity->technician?->name ?? '—' }}</td>
                <td>{{ $activity->started_at ? $activity->started_at->format('d/m/Y, h:i A') : '—' }}</td>
                <td>{{ $activity->completed_at ? $activity->completed_at->format('d/m/Y, h:i A') : '—' }}</td>
                <td>{{ $activity->remarks ?? '—' }}</td>
            </tr>
            @empty
            <tr class="empty-row"><td colspan="7">No process activities logged.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- ========== SECTION 3: MATERIALS & CONSUMPTION ========== --}}
    <div class="section-title">
        <span class="section-number">3</span> Materials & Net Consumption ({{ count($consumptionRows) }})
    </div>

    <table class="print-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Material Name</th>
                <th>SWG / Gauge</th>
                <th>Lot Number</th>
                <th style="text-align: right;">Issued</th>
                <th style="text-align: right;">Returned</th>
                <th style="text-align: right;">Net Consumed</th>
                <th>Unit</th>
            </tr>
        </thead>
        <tbody>
            @forelse($consumptionRows as $i => $row)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td><strong>{{ $row['material'] }}</strong></td>
                <td>{{ $row['swg'] ?? '—' }}</td>
                <td>{{ $row['lot'] }}</td>
                <td style="text-align: right;">{{ number_format($row['issued'], 3) }}</td>
                <td style="text-align: right;">{{ number_format($row['returned'], 3) }}</td>
                <td style="text-align: right; font-weight: 700;">{{ number_format($row['consumed'], 3) }}</td>
                <td>{{ $row['unit'] }}</td>
            </tr>
            @empty
            <tr class="empty-row"><td colspan="8">No materials issued to this motor.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- Transaction Ledger --}}
    @if($jobCard->stockTransactions->count() > 0)
    <div style="margin-bottom: 14px;">
        <div style="font-size: 9pt; font-weight: 700; color: #475569; margin-bottom: 6px;">Transaction Ledger</div>
        <table class="print-table">
            <thead>
                <tr>
                    <th>Txn ID</th>
                    <th>Type</th>
                    <th>Material / Lot</th>
                    <th>Quantity</th>
                    <th>Date & Performer</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                @foreach($jobCard->stockTransactions as $st)
                <tr>
                    <td>{{ $st->transaction_id }}</td>
                    <td><span class="badge-print">{{ strtoupper($st->type) }}</span></td>
                    <td>{{ $st->material?->name }} ({{ $st->lot?->lot_number }})</td>
                    <td style="font-weight: 600;">{{ $st->type === 'issue' ? '-' : '+' }}{{ number_format($st->quantity, 3) }} {{ $st->material?->unit }}</td>
                    <td>{{ $st->transaction_date?->format('d/m/Y h:i A') }} — {{ $st->performer?->name }}</td>
                    <td>{{ $st->remarks ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- ========== SECTION 4: TESTING RECORDS ========== --}}
    <div class="section-title">
        <span class="section-number">4</span> Testing Records ({{ $jobCard->testRecords->count() }})
    </div>

    <table class="print-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Test Date</th>
                <th>Result</th>
                <th>Insulation Res.</th>
                <th>Winding Res.</th>
                <th>No Load Current</th>
                <th>RPM / Vibration</th>
                <th>Tester</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @forelse($jobCard->testRecords as $i => $test)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $test->tested_at?->format('d/m/Y, h:i A') }}</td>
                <td>
                    <span class="badge-print {{ $test->result === 'pass' ? 'badge-pass' : 'badge-fail' }}">
                        {{ strtoupper($test->result) }}
                    </span>
                </td>
                <td>{{ $test->insulation_resistance ?? '—' }}</td>
                <td>{{ $test->winding_resistance ?? '—' }}</td>
                <td>{{ $test->no_load_current ?? '—' }}</td>
                <td>{{ $test->rpm ?? '—' }} / {{ $test->vibration ?? '—' }}</td>
                <td>{{ $test->tester?->name }}</td>
                <td>{{ $test->remarks ?? '—' }}</td>
            </tr>
            @empty
            <tr class="empty-row"><td colspan="9">No test records logged.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- ========== SECTION 5: FINAL INSPECTION ========== --}}
    <div class="section-title">
        <span class="section-number">5</span> Final Inspection & Sign-Off
    </div>

    @if($jobCard->final_inspection_by)
    <div class="inspection-box">
        <div class="inspector">✓ Inspected by: {{ $jobCard->finalInspector?->name }}</div>
        <div class="insp-meta">Date: {{ $jobCard->final_inspection_date?->format('d/m/Y, h:i A') }}</div>
        <div style="font-size: 9pt;"><strong>Remarks:</strong> {{ $jobCard->final_inspection_remarks ?? '—' }}</div>
    </div>
    @else
    <div class="inspection-box" style="border-left: 3px solid #f59e0b;">
        <div style="font-size: 9pt; color: #92400e; font-weight: 600;">⏳ Final inspection not yet performed.</div>
    </div>
    @endif

    {{-- ========== SIGNATURE FOOTER ========== --}}
    <div class="signature-section">
        <div class="sig-note">{{ $jobCard->job_id }} &bull; {{ $jobCard->motor?->motor_id }} &bull; {{ $jobCard->motor?->customer?->name }}</div>
        <div class="signature-grid">
            <div class="signature-box">Technician Signature & Date</div>
            <div class="signature-box">Supervisor Signature & Date</div>
            <div class="signature-box">Customer / Authorized Signatory</div>
        </div>
    </div>

</div>{{-- .print-page --}}

<script>
    // Auto-trigger print when page loads
    window.addEventListener('load', function() {
        setTimeout(function() {
            window.print();
        }, 400);
    });
</script>

</body>
</html>
