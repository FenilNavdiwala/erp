@php
    $motor = $quotation->motor;
    $jc = $quotation->jobCard;
    $rr = is_array($jc?->repair_report_data) ? $jc->repair_report_data : [];
    $md = $rr['motor_details'] ?? [];
    $motorTypeLabel = $jc?->motor_type ? ($motorTypes[$jc->motor_type] ?? $jc->motor_type) : ($motor?->job_type ?? '—');
    $coverage = is_array($quotation->work_coverage) && count($quotation->work_coverage) > 0
        ? $quotation->work_coverage
        : \App\Services\RepairWorkDetailsConfig::defaultWorkCoverage();
    $exclusions = is_array($quotation->exclusions) && count($quotation->exclusions) > 0
        ? $quotation->exclusions
        : \App\Services\RepairWorkDetailsConfig::defaultExclusions();
    $terms = is_array($quotation->terms_conditions) && count($quotation->terms_conditions) > 0
        ? $quotation->terms_conditions
        : \App\Services\RepairWorkDetailsConfig::defaultTermsConditions();
    $refPhotos = array_slice(array_merge(
        is_array($jc?->initial_inspection_photos) ? $jc->initial_inspection_photos : [],
        is_array($jc?->dismantling_photos) ? $jc->dismantling_photos : [],
        is_array($motor?->photos) ? $motor->photos : []
    ), 0, 3);
    $catBg = [
        'Rewinding' => '#dbeafe',
        'Replacement' => '#fef3c7',
        'Machining' => '#dcfce7',
        'Service' => '#e0e7ff',
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $quotation->quotation_no }} — {{ config('erp.company_name') }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 0; padding: 14px; font-size: 11px; }
        .no-print { margin-bottom: 10px; display: flex; gap: 8px; }
        .btn { padding: 6px 12px; border: 1px solid #cbd5e1; background: #fff; cursor: pointer; border-radius: 4px; font-weight: 700; }
        .btn-primary { background: #0f4c81; color: #fff; border-color: #0f4c81; }
        .top-hdr { display: flex; justify-content: space-between; border-bottom: 2px solid #0f4c81; padding-bottom: 6px; margin-bottom: 8px; }
        .top-hdr h1 { margin: 0; font-size: 16px; color: #0f4c81; }
        .meta-box { display: grid; grid-template-columns: 1fr 1.2fr 1fr; gap: 10px; border: 1px solid #cbd5e1; padding: 8px; margin-bottom: 8px; border-radius: 4px; }
        .sec-hdr { background: #0f4c81; color: #fff; font-weight: 700; padding: 5px 8px; font-size: 11px; }
        .motor-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px 10px; padding: 6px 8px; border: 1px solid #cbd5e1; border-top: none; margin-bottom: 8px; background: #f8fafc; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; }
        th { background: #1e5f99; color: #fff; font-weight: 700; }
        .right { text-align: right; }
        .tot-row { background: #0f4c81; color: #fff; font-weight: 800; }
        .cards-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 8px; }
        .card { border: 1px solid #cbd5e1; border-radius: 4px; overflow: hidden; }
        .card ul { margin: 0; padding: 6px 8px 6px 18px; font-size: 10px; }
        .note-box { background: #fef9c3; border: 1px solid #eab308; padding: 7px 10px; border-radius: 4px; font-size: 10px; }
        .footer-row { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 10px; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        <a class="btn btn-primary" href="{{ route('quotations.pdf', $quotation) }}">Download PDF</a>
        <button class="btn" onclick="window.print()">Print</button>
        <button class="btn" onclick="window.close()">Close</button>
    </div>

    <div class="top-hdr">
        <div>
            <h1>{{ config('erp.company_name', 'Kranti Engineers') }}</h1>
            <div>Industrial Electric Motor Repair, Rewinding &amp; Engineering Services</div>
        </div>
        <div class="right">
            <strong style="font-size: 14px; color: #0f4c81;">QUOTATION — {{ $quotation->quotation_no }}</strong><br>
            Date: {{ $quotation->quotation_date?->format('d-M-Y') }}
            @if($quotation->valid_until) &bull; Valid Till: {{ $quotation->valid_until->format('d-M-Y') }} @endif
        </div>
    </div>

    <div class="meta-box">
        <div>
            <strong>To,</strong><br>
            <strong style="font-size: 12px;">{{ $quotation->customer?->name }}</strong><br>
            {{ $quotation->customer?->address }}
        </div>
        <div>
            <strong>Ref.:</strong> FIR No. {{ $quotation->fir_ref_no ?? $jc?->job_id ?? '—' }}<br>
            <strong>Your WO / Ref. No.:</strong> {{ $quotation->customer_ref_no ?? $motor?->work_order_number ?? '—' }}<br>
            <strong>Subject:</strong> {{ $quotation->subject ?? 'Quotation for Repair & Rewinding of LT Motor' }}
        </div>
        <div>
            <strong>Job Card No.:</strong> {{ $jc?->job_id ?? '—' }}<br>
            <strong>Motor Sr. No.:</strong> {{ $md['motor_serial_no'] ?? $motor?->motor_serial_no ?? '—' }}<br>
            <strong>Location / Plant:</strong> {{ $md['plant_area'] ?? $motor?->plant_area ?? '—' }}
            @if($quotation->supplier)
                <br><strong>Vendor Rate List:</strong> {{ $quotation->supplier->name }}
            @endif
        </div>
    </div>

    @if($motor)
    <div class="sec-hdr">Motor Details</div>
    <div class="motor-grid">
        <div><strong>Make:</strong> {{ $md['make'] ?? $motor->make ?? '—' }}</div>
        <div><strong>Rated Voltage:</strong> {{ $md['voltage'] ?? $motor->voltage ?? '—' }}</div>
        <div><strong>Frame Size:</strong> {{ $md['frame_size'] ?? $motor->frame_size ?? '—' }}</div>
        <div><strong>Enclosure (IP):</strong> {{ $md['enclosure_ip'] ?? 'IP55' }}</div>
        <div><strong>Type:</strong> {{ $motorTypeLabel }}</div>
        <div><strong>Rated Current:</strong> {{ $md['current_rating'] ?? $motor->current_rating ?? '—' }} A</div>
        <div><strong>Mounting:</strong> {{ $md['mounting'] ?? $motor->mounting ?? '—' }}</div>
        <div><strong>Ins. Class:</strong> {{ $md['insulation_class'] ?? $motor->insulation_class ?? '—' }}</div>
        <div><strong>Rated Power:</strong> {{ $md['rating_kw'] ?? $motor->rating_kw ?? '—' }} kW</div>
        <div><strong>RPM / Poles:</strong> {{ $md['rpm'] ?? $motor->rpm ?? '—' }} / {{ $md['poles'] ?? $motor->poles ?? '—' }}</div>
        <div style="grid-column: span 2;"><strong>Reported Fault:</strong> {{ $md['reported_problem'] ?? $jc?->initial_condition ?? $motor->complaint ?? '—' }}</div>
    </div>
    @endif

    <div class="sec-hdr">Scope of Work &amp; Quotation</div>
    <table>
        <thead>
            <tr>
                <th>Sr. No.</th>
                <th>Category</th>
                <th>Description of Work / Item</th>
                <th>FIR Observation / Reason</th>
                <th>Work Type</th>
                <th class="right">Qty.</th>
                <th>Unit</th>
                <th class="right">Rate (₹)</th>
                <th class="right">Amount (₹)</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quotation->items as $i => $item)
                @php $cat = $item->category ?? 'Service'; @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td style="background: {{ $catBg[$cat] ?? '#f1f5f9' }}; font-weight: 700;">{{ $cat }}</td>
                    <td><strong>{{ $item->description }}</strong></td>
                    <td>{{ $item->fir_observation ?? '—' }}</td>
                    <td>{{ $item->work_type ?? '—' }}</td>
                    <td class="right">{{ rtrim(rtrim((string) $item->quantity, '0'), '.') }}</td>
                    <td>{{ $item->unit }}</td>
                    <td class="right">{{ number_format($item->rate, 2) }}</td>
                    <td class="right">{{ number_format($item->amount, 2) }}</td>
                    <td>{{ $item->remarks ?? '' }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="7" rowspan="3" style="border: none;"></td>
                <td class="right"><strong>Sub Total</strong></td>
                <td class="right"><strong>{{ number_format($quotation->taxable_amount, 2) }}</strong></td>
                <td></td>
            </tr>
            <tr>
                <td class="right"><strong>GST ({{ (float) $quotation->gst_percent }}%)</strong></td>
                <td class="right"><strong>{{ number_format($quotation->gst_amount, 2) }}</strong></td>
                <td></td>
            </tr>
            <tr class="tot-row">
                <td class="right">Total Quotation Amount (₹)</td>
                <td class="right">{{ number_format($quotation->total, 2) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <div class="cards-4">
        <div class="card"><div class="sec-hdr">Work Coverage</div><ul>@foreach($coverage as $l)<li>{{ $l }}</li>@endforeach</ul></div>
        <div class="card"><div class="sec-hdr">Exclusions</div><ul>@foreach($exclusions as $l)<li>{{ $l }}</li>@endforeach</ul></div>
        <div class="card"><div class="sec-hdr">Terms &amp; Conditions</div><ul>@foreach($terms as $l)<li>{{ $l }}</li>@endforeach</ul></div>
        <div class="card">
            <div class="sec-hdr">Reference</div>
            <div style="padding: 6px;">
                <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                    @foreach($refPhotos as $p)
                        <img src="{{ $p }}" alt="FIR" style="width: 62px; height: 48px; object-fit: cover; border: 1px solid #cbd5e1;">
                    @endforeach
                </div>
                <div style="margin-top: 4px; font-weight: 700; font-size: 10px;">FIR Reference: {{ $quotation->fir_ref_no ?? $jc?->job_id ?? '—' }}</div>
            </div>
        </div>
    </div>

    <div class="footer-row">
        <div class="note-box" style="max-width: 72%; white-space: pre-line;"><strong>Note:</strong> {{ $quotation->notes ?: 'This quotation is based on the inspection and findings of the FIR.' }}</div>
        <div class="right" style="min-width: 180px;">
            <strong>For, {{ config('erp.company_name', 'Kranti Engineers') }}</strong><br><br><br>
            _________________________<br>
            Authorised Signatory
        </div>
    </div>
</body>
</html>
