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
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $quotation->quotation_no }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 10px; margin: 0; }
        h1 { margin: 0; font-size: 16px; color: #0f4c81; }
        .muted { color: #475569; }
        .right { text-align: right; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 5px; text-align: left; vertical-align: top; }
        th { background: #1e5f99; color: #fff; font-weight: 700; }
        .sec { background: #0f4c81; color: #fff; font-weight: 700; padding: 4px 6px; }
        .tot { background: #0f4c81; color: #fff; font-weight: 700; }
        .note { background: #fef9c3; border: 1px solid #eab308; padding: 6px; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td style="border: none; width: 60%;">
                <h1>{{ config('erp.company_name', 'Kranti Engineers') }}</h1>
                <div class="muted">Industrial Electric Motor Repair, Rewinding &amp; Engineering Services</div>
            </td>
            <td style="border: none;" class="right">
                <strong style="font-size: 13px; color: #0f4c81;">QUOTATION — {{ $quotation->quotation_no }}</strong><br>
                Date: {{ $quotation->quotation_date?->format('d-M-Y') }}
                @if($quotation->valid_until) | Valid Till: {{ $quotation->valid_until->format('d-M-Y') }} @endif
            </td>
        </tr>
    </table>

    <table>
        <tr>
            <td style="width: 34%;">
                <strong>To,</strong><br>
                <strong>{{ $quotation->customer?->name }}</strong><br>
                {{ $quotation->customer?->address }}
            </td>
            <td style="width: 38%;">
                <strong>Ref.:</strong> FIR No. {{ $quotation->fir_ref_no ?? $jc?->job_id ?? '—' }}<br>
                <strong>Your WO / Ref. No.:</strong> {{ $quotation->customer_ref_no ?? $motor?->work_order_number ?? '—' }}<br>
                <strong>Subject:</strong> {{ $quotation->subject ?? 'Quotation for Repair & Rewinding of LT Motor' }}
            </td>
            <td>
                <strong>Job Card No.:</strong> {{ $jc?->job_id ?? '—' }}<br>
                <strong>Motor Sr. No.:</strong> {{ $md['motor_serial_no'] ?? $motor?->motor_serial_no ?? '—' }}<br>
                <strong>Location / Plant:</strong> {{ $md['plant_area'] ?? $motor?->plant_area ?? '—' }}
                @if($quotation->supplier)
                    <br><strong>Vendor Rate List:</strong> {{ $quotation->supplier->name }}
                @endif
            </td>
        </tr>
    </table>

    @if($motor)
    <div class="sec">Motor Details</div>
    <table>
        <tr>
            <td><strong>Make:</strong> {{ $md['make'] ?? $motor->make ?? '—' }}</td>
            <td><strong>Rated Voltage:</strong> {{ $md['voltage'] ?? $motor->voltage ?? '—' }}</td>
            <td><strong>Frame Size:</strong> {{ $md['frame_size'] ?? $motor->frame_size ?? '—' }}</td>
            <td><strong>Enclosure:</strong> {{ $md['enclosure_ip'] ?? 'IP55' }}</td>
        </tr>
        <tr>
            <td><strong>Type:</strong> {{ $motorTypeLabel }}</td>
            <td><strong>Rated Current:</strong> {{ $md['current_rating'] ?? $motor->current_rating ?? '—' }} A</td>
            <td><strong>Mounting:</strong> {{ $md['mounting'] ?? $motor->mounting ?? '—' }}</td>
            <td><strong>Ins. Class:</strong> {{ $md['insulation_class'] ?? $motor->insulation_class ?? '—' }}</td>
        </tr>
        <tr>
            <td><strong>Rated Power:</strong> {{ $md['rating_kw'] ?? $motor->rating_kw ?? '—' }} kW</td>
            <td><strong>RPM / Poles:</strong> {{ $md['rpm'] ?? $motor->rpm ?? '—' }} / {{ $md['poles'] ?? $motor->poles ?? '—' }}</td>
            <td colspan="2"><strong>Reported Fault:</strong> {{ $md['reported_problem'] ?? $jc?->initial_condition ?? $motor->complaint ?? '—' }}</td>
        </tr>
    </table>
    @endif

    <div class="sec">Scope of Work &amp; Quotation</div>
    <table>
        <thead>
            <tr>
                <th>Sr.</th>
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
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $item->category ?? 'Service' }}</td>
                    <td><strong>{{ $item->description }}</strong></td>
                    <td>{{ $item->fir_observation ?? '—' }}</td>
                    <td>{{ $item->work_type ?? '—' }}</td>
                    <td class="right">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }}</td>
                    <td>{{ $item->unit }}</td>
                    <td class="right">{{ number_format((float) $item->rate, 2) }}</td>
                    <td class="right">{{ number_format((float) $item->amount, 2) }}</td>
                    <td>{{ $item->remarks ?? '' }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="7"></td>
                <td class="right"><strong>Sub Total</strong></td>
                <td class="right"><strong>{{ number_format((float) $quotation->taxable_amount, 2) }}</strong></td>
                <td></td>
            </tr>
            <tr>
                <td colspan="7"></td>
                <td class="right"><strong>GST ({{ (float) $quotation->gst_percent }}%)</strong></td>
                <td class="right"><strong>{{ number_format((float) $quotation->gst_amount, 2) }}</strong></td>
                <td></td>
            </tr>
            <tr class="tot">
                <td colspan="7"></td>
                <td class="right">Total Quotation Amount (₹)</td>
                <td class="right">{{ number_format((float) $quotation->total, 2) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <table>
        <tr>
            <td style="width: 25%; vertical-align: top;">
                <div class="sec">Work Coverage</div>
                <ul>@foreach($coverage as $line)<li>{{ $line }}</li>@endforeach</ul>
            </td>
            <td style="width: 25%; vertical-align: top;">
                <div class="sec">Exclusions</div>
                <ul>@foreach($exclusions as $line)<li>{{ $line }}</li>@endforeach</ul>
            </td>
            <td style="width: 25%; vertical-align: top;">
                <div class="sec">Terms &amp; Conditions</div>
                <ul>@foreach($terms as $line)<li>{{ $line }}</li>@endforeach</ul>
            </td>
            <td style="width: 25%; vertical-align: top;">
                <div class="sec">Reference</div>
                <div style="padding: 6px;"><strong>FIR Reference:</strong> {{ $quotation->fir_ref_no ?? $jc?->job_id ?? '—' }}</div>
            </td>
        </tr>
    </table>

    <table>
        <tr>
            <td class="note" style="width: 70%;">
                <strong>Note:</strong> {{ $quotation->notes ?: 'This quotation is based on the inspection and findings of the FIR.' }}
            </td>
            <td class="right">
                <strong>For, {{ config('erp.company_name', 'Kranti Engineers') }}</strong><br><br><br>
                _________________________<br>
                Authorised Signatory
            </td>
        </tr>
    </table>
</body>
</html>
