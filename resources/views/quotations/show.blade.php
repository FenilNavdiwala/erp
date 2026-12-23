@extends('layout.app')
@section('title', $quotation->quotation_no)
@section('content')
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
    $catStyles = [
        'Rewinding' => 'background:#dbeafe;color:#1e40af;',
        'Replacement' => 'background:#fef3c7;color:#92400e;',
        'Machining' => 'background:#dcfce7;color:#166534;',
        'Service' => 'background:#e0e7ff;color:#3730a3;',
    ];
    $canEdit = auth()->user()->hasPermission('quotations.manage');
@endphp

<style>
.qt-wrap { display: flex; flex-direction: column; gap: 14px; }
.qt-card { background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; }
.qt-hdr { background: #0f4c81; color: #fff; font-weight: 700; font-size: 0.88rem; padding: 8px 12px; display: flex; align-items: center; gap: 8px; }
.qt-meta-grid { display: grid; grid-template-columns: 1.1fr 1.3fr 1fr; gap: 14px; padding: 14px; font-size: 0.82rem; }
.qt-motor-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px 14px; padding: 10px 14px; font-size: 0.8rem; background: #f8fafc; }
.qt-tbl { width: 100%; border-collapse: collapse; font-size: 0.79rem; }
.qt-tbl th { background: #1e5f99; color: #fff; padding: 7px 8px; border: 1px solid #cbd5e1; text-align: left; }
.qt-tbl td { padding: 5px 7px; border: 1px solid #cbd5e1; vertical-align: middle; }
.qt-tbl input, .qt-tbl select { width: 100%; height: 28px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 2px 6px; font-size: 0.78rem; }
.qt-cat-badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-weight: 700; font-size: 0.74rem; }
.qt-4col { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
.qt-4col ul { margin: 0; padding: 10px 12px 10px 24px; font-size: 0.77rem; color: #1e293b; }
.qt-4col li { margin-bottom: 4px; }
.qt-note { background: #fef9c3; border: 1px solid #eab308; border-radius: 8px; padding: 10px 14px; font-size: 0.8rem; color: #713f12; }
@media (max-width: 1100px) {
    .qt-meta-grid, .qt-motor-grid, .qt-4col { grid-template-columns: 1fr; }
}
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">{{ $quotation->quotation_no }}</h1>
        <p class="page-subtitle">{{ $quotation->customer?->name }} · {{ strtoupper($quotation->status) }} · ₹{{ number_format($quotation->total, 2) }}</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        @if($jc)
            <a class="btn-erp btn-erp-secondary" href="{{ route('job-cards.show', $jc) }}">Back to Job Card ({{ $jc->job_id }})</a>
        @endif
        <a class="btn-erp btn-erp-secondary" href="{{ route('quotations.pdf', $quotation) }}"><i class="fa-solid fa-file-pdf"></i> Download PDF</a>
        <a class="btn-erp btn-erp-secondary" target="_blank" href="{{ route('quotations.print', $quotation) }}"><i class="fa-solid fa-print"></i> Print</a>
        <a class="btn-erp btn-erp-secondary" href="{{ route('quotations.index') }}">All Quotations</a>
    </div>
</div>

<form method="POST" action="{{ route('quotations.update', $quotation) }}" class="qt-wrap">
    @csrf
    @method('PUT')

    <!-- Top Customer & Reference Header -->
    <div class="qt-card">
        <div class="qt-meta-grid">
            <div>
                <div style="font-size: 0.74rem; color: #64748b; font-weight: 700;">To,</div>
                <div style="font-weight: 800; font-size: 0.96rem; color: #0f172a;">{{ $quotation->customer?->name }}</div>
                <div style="color: #475569; margin-top: 2px;">{{ $quotation->customer?->address }}</div>
            </div>
            <div style="display: grid; grid-template-columns: 130px 1fr; gap: 6px; align-items: center;">
                <strong>Ref. (FIR No.):</strong>
                <input type="text" name="fir_ref_no" class="form-control-erp" style="height: 28px;" value="{{ old('fir_ref_no', $quotation->fir_ref_no ?? $jc?->job_id) }}" {{ $canEdit ? '' : 'readonly' }}>
                <strong>Your WO / Ref. No.:</strong>
                <input type="text" name="customer_ref_no" class="form-control-erp" style="height: 28px;" value="{{ old('customer_ref_no', $quotation->customer_ref_no ?? $motor?->work_order_number) }}" {{ $canEdit ? '' : 'readonly' }}>
                <strong>Subject:</strong>
                <input type="text" name="subject" class="form-control-erp" style="height: 28px;" value="{{ old('subject', $quotation->subject ?? 'Quotation for Repair & Rewinding of LT Motor') }}" {{ $canEdit ? '' : 'readonly' }}>
            </div>
            <div style="display: grid; grid-template-columns: 115px 1fr; gap: 6px; align-items: center;">
                <strong>Quotation Date:</strong>
                <input type="date" name="quotation_date" class="form-control-erp" style="height: 28px;" value="{{ old('quotation_date', $quotation->quotation_date?->format('Y-m-d')) }}" {{ $canEdit ? '' : 'readonly' }}>
                <strong>Valid Till:</strong>
                <input type="date" name="valid_until" class="form-control-erp" style="height: 28px;" value="{{ old('valid_until', $quotation->valid_until?->format('Y-m-d')) }}" {{ $canEdit ? '' : 'readonly' }}>
                <strong>Job Card / Sr No.:</strong>
                <span>{{ $jc?->job_id ?? '—' }} / {{ $motor?->motor_serial_no ?? '—' }}</span>
                <strong>Location / Plant:</strong>
                <span>{{ $md['plant_area'] ?? $motor?->plant_area ?? '—' }}</span>
                @if($quotation->supplier)
                    <strong>Vendor rates:</strong>
                    <span>{{ $quotation->supplier->name }} — approved pre-list</span>
                @endif
            </div>
        </div>
    </div>

    <!-- Motor Details -->
    @if($motor)
    <div class="qt-card">
        <div class="qt-hdr"><i class="fa-solid fa-cogs"></i> Motor Details</div>
        <div class="qt-motor-grid">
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
    </div>
    @endif

    <!-- Scope of Work & Quotation Table -->
    <div class="qt-card">
        <div class="qt-hdr" style="justify-content: space-between;">
            <span><i class="fa-solid fa-wrench"></i> Scope of Work &amp; Quotation</span>
            @if($canEdit && !$quotation->supplier_id)
                <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="qtAddLine()" style="height: 26px; font-size: 0.74rem;">
                    <i class="fa-solid fa-plus"></i> Add Row
                </button>
            @endif
        </div>
        <div class="table-responsive">
            <table class="qt-tbl" id="qt-items-table">
                <thead>
                    <tr>
                        <th style="width: 42px;">Sr.</th>
                        <th style="width: 115px;">Category</th>
                        <th style="width: 22%;">Description of Work / Item</th>
                        <th style="width: 18%;">FIR Observation / Reason</th>
                        <th style="width: 110px;">Work Type</th>
                        <th style="width: 70px;">Qty.</th>
                        <th style="width: 70px;">Unit</th>
                        <th style="width: 100px;">Rate (₹)</th>
                        <th style="width: 100px; text-align: right;">Amount (₹)</th>
                        <th>Remarks</th>
                        @if($canEdit)<th style="width: 38px;"></th>@endif
                    </tr>
                </thead>
                <tbody id="qt-items-body">
                    @foreach($quotation->items as $idx => $item)
                        @php
                            $cat = $item->category ?? 'Service';
                            $isVendorPriced = $item->vendor_work_price_id !== null;
                        @endphp
                        <tr>
                            <td style="text-align: center; font-weight: 700;">
                                {{ $idx + 1 }}
                                <input type="hidden" name="lines[{{ $idx }}][vendor_work_price_id]" value="{{ $item->vendor_work_price_id }}">
                            </td>
                            <td>
                                @if($canEdit && !$isVendorPriced)
                                    <select name="lines[{{ $idx }}][category]">
                                        @foreach(['Rewinding', 'Replacement', 'Machining', 'Service'] as $c)
                                            <option value="{{ $c }}" @selected($cat === $c)>{{ $c }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <span class="qt-cat-badge" style="{{ $catStyles[$cat] ?? 'background:#f1f5f9;color:#1e293b;' }}">{{ $cat }}</span>
                                @endif
                            </td>
                            <td><input type="text" name="lines[{{ $idx }}][description]" value="{{ $item->description }}" {{ $canEdit && !$isVendorPriced ? '' : 'readonly' }}></td>
                            <td><input type="text" name="lines[{{ $idx }}][fir_observation]" value="{{ $item->fir_observation }}" {{ $canEdit ? '' : 'readonly' }}></td>
                            <td><input type="text" name="lines[{{ $idx }}][work_type]" value="{{ $item->work_type }}" {{ $canEdit ? '' : 'readonly' }}></td>
                            <td><input type="number" step="0.001" min="0" class="qt-qty" name="lines[{{ $idx }}][quantity]" value="{{ (float) $item->quantity }}" oninput="qtRecalc()" {{ $canEdit && !$isVendorPriced ? '' : 'readonly' }}></td>
                            <td><input type="text" name="lines[{{ $idx }}][unit]" value="{{ $item->unit }}" {{ $canEdit ? '' : 'readonly' }}></td>
                            <td><input type="number" step="0.01" min="0" class="qt-rate" name="lines[{{ $idx }}][rate]" value="{{ (float) $item->rate }}" oninput="qtRecalc()" {{ $canEdit && !$isVendorPriced ? '' : 'readonly' }}></td>
                            <td class="qt-amt" style="text-align: right; font-weight: 700;">{{ number_format($item->amount, 2) }}</td>
                            <td><input type="text" name="lines[{{ $idx }}][remarks]" value="{{ $item->remarks }}" {{ $canEdit ? '' : 'readonly' }}></td>
                            @if($canEdit && !$quotation->supplier_id)
                                <td style="text-align: center;">
                                    <button type="button" onclick="this.closest('tr').remove(); qtRecalc();" style="background:#fee2e2;color:#dc2626;border:none;border-radius:4px;padding:2px 6px;cursor:pointer;">&times;</button>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="7" rowspan="3" style="vertical-align: top; padding: 10px;">
                            <label style="font-size: 0.76rem; font-weight: 700; display: block; margin-bottom: 4px;">Note / Special Remarks</label>
                            <textarea name="notes" rows="3" style="width: 100%; border: 1px solid #cbd5e1; border-radius: 5px; padding: 6px; font-size: 0.78rem;" {{ $canEdit ? '' : 'readonly' }}>{{ old('notes', $quotation->notes) }}</textarea>
                        </td>
                        <td style="text-align: right; font-weight: 700; background: #f8fafc;">Sub Total</td>
                        <td id="qt-subtotal" style="text-align: right; font-weight: 700;">{{ number_format($quotation->taxable_amount, 2) }}</td>
                        <td colspan="{{ $canEdit ? 2 : 1 }}"></td>
                    </tr>
                    <tr>
                        <td style="text-align: right; font-weight: 700; background: #f8fafc;">
                            GST (<input type="number" step="0.1" min="0" max="100" id="qt-gst-pct" name="gst_percent" value="{{ (float) $quotation->gst_percent }}" oninput="qtRecalc()" style="width: 48px; height: 22px; display: inline-block;" {{ $canEdit ? '' : 'readonly' }}>%)
                        </td>
                        <td id="qt-gst-amt" style="text-align: right; font-weight: 700;">{{ number_format($quotation->gst_amount, 2) }}</td>
                        <td colspan="{{ $canEdit ? 2 : 1 }}"></td>
                    </tr>
                    <tr style="background: #0f4c81; color: #fff;">
                        <td style="text-align: right; font-weight: 800;">Total Quotation Amount (₹)</td>
                        <td id="qt-grand-total" style="text-align: right; font-weight: 800; font-size: 0.92rem;">{{ number_format($quotation->total, 2) }}</td>
                        <td colspan="{{ $canEdit ? 2 : 1 }}"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- 4-Column Bottom Cards: Work Coverage | Exclusions | Terms & Conditions | Reference -->
    <div class="qt-4col">
        <div class="qt-card">
            <div class="qt-hdr"><i class="fa-solid fa-gear"></i> Work Coverage</div>
            <ul>@foreach($coverage as $line)<li>{{ $line }}</li>@endforeach</ul>
        </div>
        <div class="qt-card">
            <div class="qt-hdr"><i class="fa-solid fa-circle-xmark"></i> Exclusions</div>
            <ul>@foreach($exclusions as $line)<li>{{ $line }}</li>@endforeach</ul>
        </div>
        <div class="qt-card">
            <div class="qt-hdr"><i class="fa-solid fa-file-lines"></i> Terms &amp; Conditions</div>
            <ul>@foreach($terms as $line)<li>{{ $line }}</li>@endforeach</ul>
        </div>
        <div class="qt-card">
            <div class="qt-hdr"><i class="fa-solid fa-camera"></i> Reference</div>
            <div style="padding: 10px;">
                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                    @forelse($refPhotos as $p)
                        <a href="{{ $p }}" target="_blank"><img src="{{ $p }}" alt="FIR Ref" style="width: 72px; height: 58px; object-fit: cover; border-radius: 5px; border: 1px solid #cbd5e1;"></a>
                    @empty
                        <span style="font-size: 0.76rem; color: #64748b;">No reference photos attached.</span>
                    @endforelse
                </div>
                <div style="margin-top: 8px; font-size: 0.76rem; font-weight: 700; color: #1e293b;">
                    FIR Reference: {{ $quotation->fir_ref_no ?? $jc?->job_id ?? '—' }}
                </div>
            </div>
        </div>
    </div>

    @if($canEdit)
        <div style="display: flex; justify-content: flex-end; gap: 10px;">
            <button type="submit" class="btn-erp btn-erp-primary"><i class="fa-solid fa-floppy-disk"></i> Save Quotation</button>
        </div>
    @endif
</form>

@if($canEdit)
    <form method="POST" action="{{ route('quotations.status', $quotation) }}" style="display:flex;gap:8px;margin-top:12px;">
        @csrf
        @foreach(['sent' => 'Mark Sent', 'approved' => 'Approve', 'rejected' => 'Reject'] as $status => $label)
            <button class="btn-erp btn-erp-secondary" name="status" value="{{ $status }}" type="submit">{{ $label }}</button>
        @endforeach
    </form>
@endif

<script>
let qtRowIdx = {{ $quotation->items->count() }};
window.qtAddLine = function () {
    const tbody = document.getElementById('qt-items-body');
    if (!tbody) return;
    const i = qtRowIdx++;
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td style="text-align:center;font-weight:700;">${tbody.children.length + 1}</td>
        <td><select name="lines[${i}][category]"><option>Rewinding</option><option>Replacement</option><option>Machining</option><option selected>Service</option></select></td>
        <td><input type="text" name="lines[${i}][description]" placeholder="Work / item description"></td>
        <td><input type="text" name="lines[${i}][fir_observation]" placeholder="Observation / reason"></td>
        <td><input type="text" name="lines[${i}][work_type]" placeholder="Work type"></td>
        <td><input type="number" step="0.01" min="0" class="qt-qty" name="lines[${i}][quantity]" value="1" oninput="qtRecalc()"></td>
        <td><input type="text" name="lines[${i}][unit]" value="Job"></td>
        <td><input type="number" step="0.01" min="0" class="qt-rate" name="lines[${i}][rate]" value="0" oninput="qtRecalc()"></td>
        <td class="qt-amt" style="text-align:right;font-weight:700;">0.00</td>
        <td><input type="text" name="lines[${i}][remarks]" placeholder="Remarks"></td>
        <td style="text-align:center;"><button type="button" onclick="this.closest('tr').remove(); qtRecalc();" style="background:#fee2e2;color:#dc2626;border:none;border-radius:4px;padding:2px 6px;cursor:pointer;">&times;</button></td>
    `;
    tbody.appendChild(tr);
};

window.qtRecalc = function () {
    let sub = 0;
    document.querySelectorAll('#qt-items-body tr').forEach((tr, idx) => {
        if (tr.children[0]) tr.children[0].textContent = String(idx + 1);
        const q = parseFloat(tr.querySelector('.qt-qty')?.value || '0') || 0;
        const r = parseFloat(tr.querySelector('.qt-rate')?.value || '0') || 0;
        const amt = q * r;
        sub += amt;
        const cell = tr.querySelector('.qt-amt');
        if (cell) cell.textContent = amt.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    });
    const gstPct = parseFloat(document.getElementById('qt-gst-pct')?.value || '0') || 0;
    const gst = sub * (gstPct / 100);
    const total = sub + gst;
    const fmt = (n) => n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('qt-subtotal').textContent = fmt(sub);
    document.getElementById('qt-gst-amt').textContent = fmt(gst);
    document.getElementById('qt-grand-total').textContent = fmt(total);
};
</script>
@endsection
