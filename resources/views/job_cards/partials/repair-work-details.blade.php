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

    $selectedMotorType = old('motor_type', $jobCard->motor_type ?? 'squirrel_cage');
    $selectedJobScopes = old('repair_report.motor_details.job_scope', (array) ($md['job_scope'] ?? []));
    $selectedShaftItems = old('repair_report.shaft_repair_scope.items', (array) ($sr['items'] ?? []));

    $visualItems = \App\Services\RepairWorkDetailsConfig::visualInspectionItems();
    $dismantlingItems = \App\Services\RepairWorkDetailsConfig::dismantlingMechanicalItems();
    $measurementParams = \App\Services\RepairWorkDetailsConfig::mechanicalMeasurementParams();
    $shaftScopeOptions = \App\Services\RepairWorkDetailsConfig::shaftRepairScopeOptions();
    $jobScopeOptions = \App\Services\RepairWorkDetailsConfig::jobScopeOptions();
@endphp

<style>
    .rw-sheet,
    .rw-sheet * {
        box-sizing: border-box;
    }

    .rw-sheet {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .rw-box {
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        overflow: hidden;
    }

    .rw-hdr {
        background: #0f4c81;
        color: #fff;
        font-weight: 700;
        font-size: 0.86rem;
        padding: 8px 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .rw-add-btn {
        margin-left: auto;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        background: rgba(255, 255, 255, 0.18);
        color: #fff;
        border: 1px solid rgba(255, 255, 255, 0.45);
        border-radius: 5px;
        padding: 2px 8px;
        font-size: 0.75rem;
        font-weight: 700;
        cursor: pointer;
        line-height: 1.3;
        transition: background 0.15s ease;
    }

    .rw-add-btn:hover {
        background: rgba(255, 255, 255, 0.3);
    }

    .rw-del-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 4px;
        border: 1px solid #fecaca;
        background: #fef2f2;
        color: #dc2626;
        font-size: 0.75rem;
        cursor: pointer;
        flex-shrink: 0;
    }

    .rw-del-btn:hover {
        background: #fee2e2;
    }

    .rw-custom-cell {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .rw-custom-core-row {
        display: grid;
        grid-template-columns: 1.4fr 0.8fr 0.85fr 1.2fr auto;
        gap: 6px;
        align-items: center;
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px dashed #cbd5e1;
    }

    .rw-body {
        padding: 12px;
    }

    .rw-grid-top {
        display: grid;
        grid-template-columns: 1.8fr 1.15fr 1fr 1.65fr 1fr 1fr 1fr 0.7fr 0.55fr;
        gap: 8px;
        margin-bottom: 10px;
    }

    .rw-grid-mid {
        display: grid;
        grid-template-columns: 1.8fr 1fr 1fr 0.75fr 0.85fr 1.2fr 1.4fr;
        gap: 8px;
        margin-bottom: 10px;
    }

    .rw-grid-bot {
        display: grid;
        grid-template-columns: 1.5fr 2fr 1fr;
        gap: 12px;
        align-items: end;
    }

    .rw-field {
        min-width: 0;
    }

    .rw-field label {
        display: block;
        font-size: 0.72rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 3px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .rw-field .req {
        color: #dc2626;
    }

    .rw-input,
    .rw-select {
        width: 100%;
        min-width: 0;
        height: 32px;
        border: 1px solid #cbd5e1;
        border-radius: 5px;
        padding: 2px 7px;
        font-size: 0.78rem;
        background: #fff;
        color: #0f172a;
    }

    .rw-input-group {
        display: flex;
        align-items: center;
        min-width: 0;
    }

    .rw-input-group .rw-input {
        border-top-right-radius: 0;
        border-bottom-right-radius: 0;
        flex: 1;
        min-width: 0;
    }

    .rw-unit {
        height: 32px;
        display: inline-flex;
        align-items: center;
        padding: 0 7px;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        border-left: none;
        border-radius: 0 5px 5px 0;
        font-size: 0.74rem;
        color: #475569;
        font-weight: 600;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .rw-checks {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        padding: 5px 0;
    }

    .rw-check-item {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.78rem;
        color: #1e293b;
        cursor: pointer;
    }

    .rw-row-3 {
        display: grid;
        grid-template-columns: 1.15fr 1.15fr 0.85fr;
        gap: 12px;
        align-items: start;
    }

    .rw-row-3-b {
        display: grid;
        grid-template-columns: 1.15fr 1.15fr 0.9fr;
        gap: 12px;
        align-items: start;
    }

    .rw-row-2 {
        display: grid;
        grid-template-columns: 1fr 1.15fr;
        gap: 12px;
        align-items: start;
    }

    .rw-tbl {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.76rem;
    }

    .rw-tbl th {
        background: #1e5f99;
        color: #fff;
        font-weight: 700;
        padding: 6px 7px;
        text-align: left;
        border: 1px solid #cbd5e1;
    }

    .rw-tbl td {
        padding: 3px 5px;
        border: 1px solid #cbd5e1;
        vertical-align: middle;
    }

    .rw-tbl td.lbl {
        font-weight: 600;
        color: #1e293b;
        background: #f8fafc;
        padding: 4px 7px;
    }

    .rw-tbl select,
    .rw-tbl input {
        width: 100%;
        height: 26px;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        padding: 1px 5px;
        font-size: 0.75rem;
        background: #fff;
    }

    .rw-tbl input[type="checkbox"] {
        width: 15px;
        height: 15px;
        cursor: pointer;
    }

    .rw-tbl th.rw-fq-th {
        background: #fef08a !important;
        color: #713f12 !important;
        text-align: center;
        width: 72px;
        white-space: nowrap;
    }

    .rw-tbl td.rw-fq-td {
        background: #fefce8;
        text-align: center;
    }

    .rw-bal-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px 14px;
    }

    .rw-q-highlight {
        background: #fef08a;
        border: 1px solid #eab308;
        border-radius: 6px;
        padding: 6px 10px;
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 700;
        font-size: 0.8rem;
        color: #713f12;
        margin-bottom: 10px;
    }

    .rw-et-sub {
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        overflow: hidden;
        margin-bottom: 10px;
        background: #fff;
    }

    .rw-et-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        background: #f8fafc;
        border-bottom: 1px solid #cbd5e1;
    }

    .rw-et-title {
        background: #0f4c81;
        color: #fff;
        font-weight: 700;
        font-size: 0.78rem;
        padding: 6px 12px;
        border-radius: 0 0 10px 0;
    }

    .rw-et-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        padding: 4px 10px;
        font-size: 0.74rem;
        font-weight: 700;
        color: #1e293b;
    }

    .rw-et-meta input,
    .rw-et-meta select {
        height: 24px;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        padding: 1px 6px;
        font-size: 0.74rem;
        width: 110px;
        font-weight: 400;
    }

    .rw-et-tbl {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.74rem;
    }

    .rw-et-tbl th {
        background: #dbeafe;
        color: #0f172a;
        font-weight: 700;
        padding: 4px 6px;
        border: 1px solid #cbd5e1;
        text-align: center;
    }

    .rw-et-tbl td {
        padding: 4px 5px;
        border: 1px solid #cbd5e1;
        vertical-align: middle;
    }

    .rw-et-tbl td.lbl {
        background: #f8fafc;
        font-weight: 700;
        color: #0f172a;
        padding: 4px 8px;
    }

    .rw-et-tbl input[type="text"],
    .rw-et-tbl input[type="number"] {
        width: 100%;
        height: 24px;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        padding: 1px 5px;
        font-size: 0.74rem;
        text-align: center;
    }

    .rw-et-res {
        display: flex;
        justify-content: center;
        gap: 8px;
        flex-wrap: wrap;
        white-space: nowrap;
    }

    .rw-et-res label {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 0.73rem;
        font-weight: 600;
        cursor: pointer;
        margin: 0;
    }

    .rw-et-foot {
        display: grid;
        grid-template-columns: 1.5fr 1fr 1fr 1fr;
        gap: 10px;
        align-items: center;
        padding-top: 6px;
    }

    @media (max-width: 1100px) {
        .rw-et-foot {
            grid-template-columns: 1fr;
        }
    }

    .rw-remark-box {
        background: #fef9c3;
        border: 1px solid #fde047;
        border-radius: 8px;
        padding: 10px;
        margin-top: 12px;
    }

    .rw-remark-box label {
        display: flex;
        align-items: center;
        gap: 6px;
        font-weight: 700;
        font-size: 0.82rem;
        color: #854d0e;
        margin-bottom: 6px;
    }

    .rw-remark-box textarea {
        width: 100%;
        border: 1px solid #eab308;
        border-radius: 6px;
        padding: 6px 8px;
        font-size: 0.78rem;
        background: #fff;
    }

    .rw-scope-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
        padding: 10px 12px;
    }

    .rw-kv-row {
        display: grid;
        grid-template-columns: 1.15fr 1fr;
        gap: 8px;
        align-items: center;
        margin-bottom: 6px;
    }

    .rw-kv-row label {
        font-size: 0.76rem;
        font-weight: 600;
        color: #1e293b;
        margin: 0;
    }

    .rw-photo-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }

    .rw-photo-thumb {
        position: relative;
        width: 110px;
        height: 84px;
        border-radius: 6px;
        overflow: hidden;
        border: 1px solid #cbd5e1;
    }

    .rw-photo-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .rw-photo-del {
        position: absolute;
        top: 4px;
        right: 4px;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: #dc2626;
        color: #fff;
        border: none;
        font-size: 11px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .rw-add-photo {
        width: 110px;
        height: 84px;
        border: 1.5px dashed #94a3b8;
        border-radius: 6px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 4px;
        color: #475569;
        font-size: 0.76rem;
        font-weight: 600;
        cursor: pointer;
        background: #f8fafc;
    }

    .rw-footer-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 10px;
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 10px 12px;
    }

    @media (max-width: 1280px) {

        .rw-grid-top,
        .rw-grid-mid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 1100px) {

        .rw-grid-bot,
        .rw-row-3,
        .rw-row-3-b,
        .rw-row-2,
        .rw-footer-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 680px) {

        .rw-grid-top,
        .rw-grid-mid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 768px) {
        .rw-et-tbl {
            min-width: 620px;
        }
        .rw-tbl {
            min-width: 480px;
        }
        .rw-et-meta {
            width: 100%;
            gap: 8px;
        }
        .rw-et-meta input,
        .rw-et-meta select {
            width: auto;
            min-width: 80px;
            max-width: 140px;
        }
    }
</style>

<div class="rw-sheet">
    <!-- A. Motor & Job Details -->
    <div class="rw-box">
        <div class="rw-hdr"><i class="fa-solid fa-sliders"></i> A. Motor &amp; Job Details</div>
        <div class="rw-body">
            <div class="rw-grid-top">
                <div class="rw-field">
                    <label>Customer <span class="req">*</span></label>
                    <select name="repair_report[motor_details][customer_id]" class="rw-select">
                        <option value="">Select Customer</option>
                        @foreach ($customers as $cust)
                            <option value="{{ $cust->id }}" @selected((int) old('repair_report.motor_details.customer_id', $md['customer_id'] ?? $motor?->customer_id) === (int) $cust->id)>
                                {{ $cust->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="rw-field">
                    <label>Work Order No.</label>
                    <input type="text" name="repair_report[motor_details][work_order_number]" class="rw-input"
                        placeholder="Enter WO No."
                        value="{{ old('repair_report.motor_details.work_order_number', $md['work_order_number'] ?? $motor?->work_order_number) }}">
                </div>
                <div class="rw-field">
                    <label>Motor Make</label>
                    <input type="text" name="repair_report[motor_details][make]" class="rw-input"
                        placeholder="e.g. ABB, Siemens"
                        value="{{ old('repair_report.motor_details.make', $md['make'] ?? $motor?->make) }}">
                </div>
                <div class="rw-field">
                    <label>Motor Type</label>
                    <select name="motor_type" id="jc-motor-type" class="rw-select">
                        @foreach ($motorTypes as $typeCode => $typeLabel)
                            <option value="{{ $typeCode }}" @selected($selectedMotorType === $typeCode)>{{ $typeLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="rw-field">
                    <label>Rated Power</label>
                    <div class="rw-input-group">
                        <input type="text" name="repair_report[motor_details][rating_kw]" class="rw-input"
                            value="{{ old('repair_report.motor_details.rating_kw', $md['rating_kw'] ?? $motor?->rating_kw) }}">
                        <span class="rw-unit">kW</span>
                    </div>
                </div>
                <div class="rw-field">
                    <label>Rated Voltage</label>
                    <div class="rw-input-group">
                        <input type="text" name="repair_report[motor_details][voltage]" class="rw-input"
                            value="{{ old('repair_report.motor_details.voltage', $md['voltage'] ?? $motor?->voltage) }}">
                        <span class="rw-unit">V</span>
                    </div>
                </div>
                <div class="rw-field">
                    <label>Rated Current</label>
                    <div class="rw-input-group">
                        <input type="text" name="repair_report[motor_details][current_rating]" class="rw-input"
                            value="{{ old('repair_report.motor_details.current_rating', $md['current_rating'] ?? $motor?->current_rating) }}">
                        <span class="rw-unit">A</span>
                    </div>
                </div>
                <div class="rw-field">
                    <label>RPM</label>
                    <input type="text" name="repair_report[motor_details][rpm]" class="rw-input"
                        value="{{ old('repair_report.motor_details.rpm', $md['rpm'] ?? $motor?->rpm) }}">
                </div>
                <div class="rw-field">
                    <label>Poles</label>
                    <input type="text" name="repair_report[motor_details][poles]" class="rw-input"
                        value="{{ old('repair_report.motor_details.poles', $md['poles'] ?? $motor?->poles) }}">
                </div>
            </div>

            <div class="rw-grid-mid">
                <div class="rw-field">
                    <label>Motor Sr. No.</label>
                    <input type="text" name="repair_report[motor_details][motor_serial_no]" class="rw-input"
                        placeholder="Enter Serial No."
                        value="{{ old('repair_report.motor_details.motor_serial_no', $md['motor_serial_no'] ?? $motor?->motor_serial_no) }}">
                </div>
                <div class="rw-field">
                    <label>Frame Size</label>
                    <input type="text" name="repair_report[motor_details][frame_size]" class="rw-input"
                        placeholder="e.g. 132M"
                        value="{{ old('repair_report.motor_details.frame_size', $md['frame_size'] ?? $motor?->frame_size) }}">
                </div>
                <div class="rw-field">
                    <label>Mounting</label>
                    <input type="text" name="repair_report[motor_details][mounting]" class="rw-input"
                        placeholder="Foot / Flange"
                        value="{{ old('repair_report.motor_details.mounting', $md['mounting'] ?? $motor?->mounting) }}">
                </div>
                <div class="rw-field">
                    <label>Ins. Class</label>
                    <select name="repair_report[motor_details][insulation_class]" class="rw-select">
                        @php $ins = old('repair_report.motor_details.insulation_class', $md['insulation_class'] ?? $motor?->insulation_class ?? 'F'); @endphp
                        @foreach (['B', 'F', 'H', 'A', 'E'] as $ic)
                            <option value="{{ $ic }}" @selected($ins === $ic)>{{ $ic }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="rw-field">
                    <label>Enclosure (IP)</label>
                    <input type="text" name="repair_report[motor_details][enclosure_ip]" class="rw-input"
                        value="{{ old('repair_report.motor_details.enclosure_ip', $md['enclosure_ip'] ?? 'IP55') }}">
                </div>
                <div class="rw-field">
                    <label>Location / Plant</label>
                    <input type="text" name="repair_report[motor_details][plant_area]" class="rw-input"
                        placeholder="Enter Location"
                        value="{{ old('repair_report.motor_details.plant_area', $md['plant_area'] ?? $motor?->plant_area) }}">
                </div>
                <div class="rw-field">
                    <label>Received Date</label>
                    <input type="date" name="repair_report[motor_details][received_date]" class="rw-input"
                        value="{{ old('repair_report.motor_details.received_date', $md['received_date'] ?? $motor?->received_date?->format('Y-m-d')) }}">
                </div>
            </div>

            <div class="rw-grid-bot">
                <div class="rw-field">
                    <label>Reported Problem (Customer) <span class="req">*</span></label>
                    <input type="text" name="repair_report[motor_details][reported_problem]" class="rw-input"
                        placeholder="Select / Enter Problem"
                        value="{{ old('repair_report.motor_details.reported_problem', $md['reported_problem'] ?? ($jobCard->initial_condition ?? $motor?->complaint)) }}">
                </div>
                <div class="rw-field">
                    <label>Inspection Type / Job Scope <span class="req">*</span></label>
                    <div class="rw-checks">
                        @foreach ($jobScopeOptions as $scopeKey => $scopeLabel)
                            <label class="rw-check-item">
                                <input type="checkbox" name="repair_report[motor_details][job_scope][]"
                                    value="{{ $scopeKey }}" @checked(in_array($scopeKey, $selectedJobScopes, true))>
                                {{ $scopeLabel }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="rw-field">
                    <label>Previous Repair History</label>
                    @php $prevRepair = old('repair_report.motor_details.previous_repair_history', $md['previous_repair_history'] ?? ''); @endphp
                    <select name="repair_report[motor_details][previous_repair_history]" class="rw-select">
                        <option value="">Yes / No</option>
                        <option value="Yes" @selected($prevRepair === 'Yes')>Yes</option>
                        <option value="No" @selected($prevRepair === 'No')>No</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 2: B. Visual Inspection | D. Core Test & Remark -->
    <div class="rw-row-2" style="grid-template-columns: 1.45fr 1fr;">
        <!-- B. Visual Inspection Before Dismantling -->
        <div class="rw-box">
            <div class="rw-hdr">
                <i class="fa-solid fa-eye"></i> B. Visual Inspection Before Dismantling
                <button type="button" class="rw-add-btn" onclick="rwAddVisualRow()" title="Add visual inspection item">
                    <i class="fa-solid fa-plus"></i>
                </button>
            </div>
            <div class="table-responsive">
            <table class="rw-tbl">
                <thead>
                    <tr>
                        <th style="width: 34%;">Item</th>
                        <th style="width: 22%;">Condition</th>
                        <th style="width: 32%;">Observation / Reason</th>
                        <th class="rw-fq-th">For Quotation</th>
                    </tr>
                </thead>
                <tbody id="rw-visual-tbody">
                    @foreach ($visualItems as $itemKey => $cfg)
                        @php
                            $cond = old(
                                "repair_report.visual_inspection.{$itemKey}.condition",
                                $vi[$itemKey]['condition'] ?? '',
                            );
                            $fq = old(
                                "repair_report.visual_inspection.{$itemKey}.for_quotation",
                                $vi[$itemKey]['for_quotation'] ?? false,
                            );
                        @endphp
                        <tr>
                            <td class="lbl">{{ $cfg['label'] }}</td>
                            <td>
                                <select name="repair_report[visual_inspection][{{ $itemKey }}][condition]">
                                    <option value="">Select</option>
                                    @foreach ($cfg['options'] as $opt)
                                        <option value="{{ $opt }}" @selected($cond === $opt)>
                                            {{ $opt }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="text"
                                    name="repair_report[visual_inspection][{{ $itemKey }}][observation]"
                                    value="{{ old("repair_report.visual_inspection.{$itemKey}.observation", $vi[$itemKey]['observation'] ?? '') }}">
                            </td>
                            <td class="rw-fq-td">
                                <input type="checkbox" class="rw-fq-chk" data-fq-section="Visual"
                                    data-fq-label="{{ $cfg['label'] }}"
                                    name="repair_report[visual_inspection][{{ $itemKey }}][for_quotation]"
                                    value="1" @checked(!empty($fq)) onchange="rwUpdateQuotationCount()">
                            </td>
                        </tr>
                    @endforeach
                    @php
                        $viCustom = old('repair_report.visual_inspection.custom', $vi['custom'] ?? []);
                        $viCustom = is_array($viCustom) ? array_values($viCustom) : [];
                    @endphp
                    @foreach ($viCustom as $cIdx => $cRow)
                        <tr class="rw-custom-row">
                            <td>
                                <div class="rw-custom-cell">
                                    <button type="button" class="rw-del-btn" onclick="rwRemoveRow(this)" title="Remove row">&times;</button>
                                    <input type="text"
                                        name="repair_report[visual_inspection][custom][{{ $cIdx }}][label]"
                                        value="{{ $cRow['label'] ?? '' }}"
                                        placeholder="Custom item..."
                                        oninput="rwSyncCustomFqLabel(this)">
                                </div>
                            </td>
                            <td>
                                <select name="repair_report[visual_inspection][custom][{{ $cIdx }}][condition]">
                                    <option value="">Select</option>
                                    @foreach (['OK', 'Damage', 'Crack', 'Missing', 'Burnt', 'Tight', 'Jam', 'Noise', 'Brittle', 'Rusted', 'NA'] as $opt)
                                        <option value="{{ $opt }}" @selected(($cRow['condition'] ?? '') === $opt)>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="text"
                                    name="repair_report[visual_inspection][custom][{{ $cIdx }}][observation]"
                                    value="{{ $cRow['observation'] ?? '' }}">
                            </td>
                            <td class="rw-fq-td">
                                <input type="checkbox" class="rw-fq-chk" data-fq-section="Visual"
                                    data-fq-label="{{ $cRow['label'] ?? 'Custom Visual Item' }}"
                                    name="repair_report[visual_inspection][custom][{{ $cIdx }}][for_quotation]"
                                    value="1" @checked(!empty($cRow['for_quotation'])) onchange="rwUpdateQuotationCount()">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        </div>

        <!-- D. Core Test + Inspection Remark / Disposition -->
        <div>
            <div class="rw-box">
                <div class="rw-hdr">
                    <i class="fa-solid fa-table-cells"></i> D. Core Test (If Applicable)
                    <button type="button" class="rw-add-btn" onclick="rwAddCoreTestRow()" title="Add core test entry">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                </div>
                <div class="rw-body">
                    <div class="rw-kv-row">
                        <label>Core Loop Test</label>
                        @php $coreLoop = old('repair_report.core_test.core_loop_test', $ct['core_loop_test'] ?? ''); @endphp
                        <select name="repair_report[core_test][core_loop_test]" class="rw-select">
                            <option value="">Select</option>
                            <option value="Yes" @selected($coreLoop === 'Yes')>Yes</option>
                            <option value="No" @selected($coreLoop === 'No')>No</option>
                            <option value="NA" @selected($coreLoop === 'NA')>NA</option>
                        </select>
                    </div>
                    <div class="rw-kv-row">
                        <label>Reading (A)</label>
                        <input type="text" name="repair_report[core_test][reading_a]" class="rw-input"
                            value="{{ old('repair_report.core_test.reading_a', $ct['reading_a'] ?? '') }}">
                    </div>
                    <div class="rw-kv-row" style="margin-bottom: 0;">
                        <label>Result</label>
                        @php $coreRes = old('repair_report.core_test.result', $ct['result'] ?? ''); @endphp
                        <select name="repair_report[core_test][result]" class="rw-select">
                            <option value="">Select</option>
                            <option value="Pass" @selected($coreRes === 'Pass')>Pass</option>
                            <option value="Fail" @selected($coreRes === 'Fail')>Fail</option>
                            <option value="NA" @selected($coreRes === 'NA')>NA</option>
                        </select>
                    </div>
                    @php
                        $ctCustom = old('repair_report.core_test.custom', $ct['custom'] ?? []);
                        $ctCustom = is_array($ctCustom) ? array_values($ctCustom) : [];
                    @endphp
                    <div id="rw-core-custom-list">
                        @foreach ($ctCustom as $cIdx => $cRow)
                            <div class="rw-custom-core-row rw-custom-row">
                                <input type="text" class="rw-input"
                                    name="repair_report[core_test][custom][{{ $cIdx }}][test_name]"
                                    value="{{ $cRow['test_name'] ?? '' }}" placeholder="Test / Location">
                                <input type="text" class="rw-input"
                                    name="repair_report[core_test][custom][{{ $cIdx }}][reading_a]"
                                    value="{{ $cRow['reading_a'] ?? '' }}" placeholder="Reading (A)">
                                <select name="repair_report[core_test][custom][{{ $cIdx }}][result]" class="rw-select">
                                    <option value="">Result</option>
                                    @foreach (['Pass', 'Fail', 'NA'] as $opt)
                                        <option value="{{ $opt }}" @selected(($cRow['result'] ?? '') === $opt)>{{ $opt }}</option>
                                    @endforeach
                                </select>
                                <input type="text" class="rw-input"
                                    name="repair_report[core_test][custom][{{ $cIdx }}][remarks]"
                                    value="{{ $cRow['remarks'] ?? '' }}" placeholder="Remarks">
                                <button type="button" class="rw-del-btn" onclick="rwRemoveRow(this)" title="Remove row">&times;</button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="rw-remark-box">
                <label><i class="fa-solid fa-triangle-exclamation"></i> Inspection Remark / Disposition</label>
                <textarea name="repair_report[core_test][inspection_remark]" rows="5"
                    placeholder="Enter inspection remark / disposition...">{{ old('repair_report.core_test.inspection_remark', $ct['inspection_remark'] ?? $jobCard->inspection_remarks) }}</textarea>
            </div>
        </div>
    </div>

    <!-- C. Incoming Electrical Tests (Pre-Repair) -->
    <div class="rw-box">
        <div class="rw-hdr">
            <i class="fa-solid fa-bolt"></i> C. Incoming Electrical Tests (Pre-Repair)
            <button type="button" class="rw-add-btn" onclick="rwAddElectricalRow()" title="Add electrical test entry">
                <i class="fa-solid fa-plus"></i>
            </button>
        </div>
        <div class="rw-body">
            @php
                $etVal = fn(string $path, string $default = '') => old(
                    "repair_report.electrical_tests.{$path}",
                    data_get($et, $path, $default),
                );
            @endphp

            <!-- 1. INSULATION RESISTANCE (IR) -->
            <div class="rw-et-sub">
                <div class="rw-et-bar">
                    <div class="rw-et-title">1. INSULATION RESISTANCE (IR)</div>
                    <div class="rw-et-meta">
                        <span>Test Instrument : <input type="text"
                                name="repair_report[electrical_tests][ir][instrument]"
                                value="{{ $etVal('ir.instrument') }}"></span>
                        <span>Test Voltage : <input type="text" name="repair_report[electrical_tests][ir][voltage]"
                                value="{{ $etVal('ir.voltage', '0') }}" style="width: 65px;"> V DC</span>
                        <span>Temp. : <input type="text" name="repair_report[electrical_tests][ir][temp]"
                                value="{{ $etVal('ir.temp') }}" style="width: 55px;"> °C</span>
                    </div>
                </div>
                <div class="table-responsive">
                <table class="rw-et-tbl">
                    <thead>
                        <tr>
                            <th rowspan="2" style="width: 14%;">Connection</th>
                            <th colspan="3">IR Reading (MΩ)</th>
                            <th rowspan="2" style="width: 13%;">Min. Limit<br><span
                                    style="font-weight:400;font-size:0.68rem;">(as per Procedure)</span></th>
                            <th rowspan="2" style="width: 18%;">Result</th>
                            <th rowspan="2" style="width: 18%;">Remarks</th>
                        </tr>
                        <tr>
                            <th>U (U1/E)</th>
                            <th>V (V1/E)</th>
                            <th>W (W1/E)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="lbl">Winding to Earth</td>
                            <td><input type="text" name="repair_report[electrical_tests][ir][earth_u]"
                                    value="{{ $etVal('ir.earth_u') }}"></td>
                            <td><input type="text" name="repair_report[electrical_tests][ir][earth_v]"
                                    value="{{ $etVal('ir.earth_v') }}"></td>
                            <td><input type="text" name="repair_report[electrical_tests][ir][earth_w]"
                                    value="{{ $etVal('ir.earth_w') }}"></td>
                            <td><input type="text" name="repair_report[electrical_tests][ir][earth_limit]"
                                    value="{{ $etVal('ir.earth_limit') }}"></td>
                            <td>
                                <div class="rw-et-res">
                                    @foreach (['Pass', 'Fail', 'N/A'] as $opt)
                                        <label><input type="radio"
                                                name="repair_report[electrical_tests][ir][earth_result]"
                                                value="{{ $opt }}" @checked($etVal('ir.earth_result') === $opt)>
                                            {{ $opt }}</label>
                                    @endforeach
                                </div>
                            </td>
                            <td><input type="text" name="repair_report[electrical_tests][ir][earth_remarks]"
                                    value="{{ $etVal('ir.earth_remarks') }}" style="text-align:left;"></td>
                        </tr>
                        <tr>
                            <th rowspan="2" class="lbl" style="text-align:left;">Phase to Phase</th>
                            <th>U – V</th>
                            <th>V – W</th>
                            <th>W – U</th>
                            <td rowspan="2"><input type="text"
                                    name="repair_report[electrical_tests][ir][phase_limit]"
                                    value="{{ $etVal('ir.phase_limit') }}"></td>
                            <td rowspan="2">
                                <div class="rw-et-res">
                                    @foreach (['Pass', 'Fail', 'N/A'] as $opt)
                                        <label><input type="radio"
                                                name="repair_report[electrical_tests][ir][phase_result]"
                                                value="{{ $opt }}" @checked($etVal('ir.phase_result') === $opt)>
                                            {{ $opt }}</label>
                                    @endforeach
                                </div>
                            </td>
                            <td rowspan="2"><input type="text"
                                    name="repair_report[electrical_tests][ir][phase_remarks]"
                                    value="{{ $etVal('ir.phase_remarks') }}" style="text-align:left;"></td>
                        </tr>
                        <tr>
                            <td><input type="text" name="repair_report[electrical_tests][ir][phase_uv]"
                                    value="{{ $etVal('ir.phase_uv') }}"></td>
                            <td><input type="text" name="repair_report[electrical_tests][ir][phase_vw]"
                                    value="{{ $etVal('ir.phase_vw') }}"></td>
                            <td><input type="text" name="repair_report[electrical_tests][ir][phase_wu]"
                                    value="{{ $etVal('ir.phase_wu') }}"></td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>

            <!-- 2. POLARIZATION INDEX (PI) -->
            <div class="rw-et-sub">
                <div class="rw-et-bar">
                    <div class="rw-et-title">2. POLARIZATION INDEX (PI)</div>
                    <div class="rw-et-meta">
                        <span>Test Instrument : <input type="text"
                                name="repair_report[electrical_tests][pi][instrument]"
                                value="{{ $etVal('pi.instrument') }}"></span>
                        <span>Test Voltage : <input type="text" name="repair_report[electrical_tests][pi][voltage]"
                                value="{{ $etVal('pi.voltage') }}" style="width: 65px;"> V DC</span>
                        <span>Temp. : <input type="text" name="repair_report[electrical_tests][pi][temp]"
                                value="{{ $etVal('pi.temp') }}" style="width: 55px;"> °C</span>
                    </div>
                </div>
                <div class="table-responsive">
                <table class="rw-et-tbl">
                    <thead>
                        <tr>
                            <th rowspan="2" style="width: 13%;">Connection</th>
                            <th colspan="3">IR at 1 Minute (MΩ)</th>
                            <th colspan="3">IR at 10 Minutes (MΩ)</th>
                            <th colspan="3">PI (10 Min / 1 Min)</th>
                            <th rowspan="2" style="width: 7%;">Min. Limit</th>
                            <th rowspan="2" style="width: 15%;">Result</th>
                            <th rowspan="2" style="width: 12%;">Remarks</th>
                        </tr>
                        <tr>
                            <th>U</th>
                            <th>V</th>
                            <th>W</th>
                            <th>U</th>
                            <th>V</th>
                            <th>W</th>
                            <th>U</th>
                            <th>V</th>
                            <th>W</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="lbl">Winding to Earth</td>
                            @foreach (['u', 'v', 'w'] as $ph)
                                <td><input type="text" id="rw-pi-1-{{ $ph }}"
                                        name="repair_report[electrical_tests][pi][ir1_{{ $ph }}]"
                                        value="{{ $etVal("pi.ir1_{$ph}") }}"
                                        oninput="rwCalcPi('{{ $ph }}')"></td>
                            @endforeach
                            @foreach (['u', 'v', 'w'] as $ph)
                                <td><input type="text" id="rw-pi-10-{{ $ph }}"
                                        name="repair_report[electrical_tests][pi][ir10_{{ $ph }}]"
                                        value="{{ $etVal("pi.ir10_{$ph}") }}"
                                        oninput="rwCalcPi('{{ $ph }}')"></td>
                            @endforeach
                            @foreach (['u', 'v', 'w'] as $ph)
                                <td><input type="text" id="rw-pi-val-{{ $ph }}"
                                        name="repair_report[electrical_tests][pi][pi_{{ $ph }}]"
                                        value="{{ $etVal("pi.pi_{$ph}") }}"></td>
                            @endforeach
                            <td><input type="text" name="repair_report[electrical_tests][pi][limit]"
                                    value="{{ $etVal('pi.limit') }}"></td>
                            <td>
                                <div class="rw-et-res">
                                    @foreach (['Pass', 'Fail', 'N/A'] as $opt)
                                        <label><input type="radio"
                                                name="repair_report[electrical_tests][pi][result]"
                                                value="{{ $opt }}" @checked($etVal('pi.result') === $opt)>
                                            {{ $opt }}</label>
                                    @endforeach
                                </div>
                            </td>
                            <td><input type="text" name="repair_report[electrical_tests][pi][remarks]"
                                    value="{{ $etVal('pi.remarks') }}" style="text-align:left;"></td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>

            <!-- 3. WINDING RESISTANCE (DC) -->
            <div class="rw-et-sub">
                <div class="rw-et-bar">
                    <div class="rw-et-title">3. WINDING RESISTANCE (DC)</div>
                    <div class="rw-et-meta">
                        <span>Test Instrument : <input type="text"
                                name="repair_report[electrical_tests][wr][instrument]"
                                value="{{ $etVal('wr.instrument') }}"></span>
                        <span>Test Current : <input type="text" name="repair_report[electrical_tests][wr][current]"
                                value="{{ $etVal('wr.current') }}" style="width: 65px;"> A</span>
                        <span>Temp. : <input type="text" name="repair_report[electrical_tests][wr][temp]"
                                value="{{ $etVal('wr.temp') }}" style="width: 55px;"> °C</span>
                    </div>
                </div>
                <div class="table-responsive">
                <table class="rw-et-tbl">
                    <thead>
                        <tr>
                            <th rowspan="2" style="width: 14%;">Winding / Phase</th>
                            <th colspan="3">Reading (Ω)</th>
                            <th rowspan="2" style="width: 9%;">Average (Ω)</th>
                            <th rowspan="2" style="width: 10%;">Max. Unbalance (%)</th>
                            <th rowspan="2" style="width: 10%;">Measured Unbalance (%)</th>
                            <th rowspan="2" style="width: 16%;">Result</th>
                            <th rowspan="2" style="width: 13%;">Remarks</th>
                        </tr>
                        <tr>
                            <th>U (U1 – U2)</th>
                            <th>V (V1 – V2)</th>
                            <th>W (W1 – W2)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="lbl">Winding Resistance</td>
                            <td><input type="text" id="rw-wr-u" name="repair_report[electrical_tests][wr][u]"
                                    value="{{ $etVal('wr.u') }}" oninput="rwCalcThreePhase('wr')"></td>
                            <td><input type="text" id="rw-wr-v" name="repair_report[electrical_tests][wr][v]"
                                    value="{{ $etVal('wr.v') }}" oninput="rwCalcThreePhase('wr')"></td>
                            <td><input type="text" id="rw-wr-w" name="repair_report[electrical_tests][wr][w]"
                                    value="{{ $etVal('wr.w') }}" oninput="rwCalcThreePhase('wr')"></td>
                            <td><input type="text" id="rw-wr-avg"
                                    name="repair_report[electrical_tests][wr][average]"
                                    value="{{ $etVal('wr.average') }}"></td>
                            <td><input type="text" name="repair_report[electrical_tests][wr][max_unbalance]"
                                    value="{{ $etVal('wr.max_unbalance') }}"></td>
                            <td><input type="text" id="rw-wr-unb"
                                    name="repair_report[electrical_tests][wr][measured_unbalance]"
                                    value="{{ $etVal('wr.measured_unbalance') }}"></td>
                            <td>
                                <div class="rw-et-res">
                                    @foreach (['Pass', 'Fail', 'N/A'] as $opt)
                                        <label><input type="radio"
                                                name="repair_report[electrical_tests][wr][result]"
                                                value="{{ $opt }}" @checked($etVal('wr.result') === $opt)>
                                            {{ $opt }}</label>
                                    @endforeach
                                </div>
                            </td>
                            <td><input type="text" name="repair_report[electrical_tests][wr][remarks]"
                                    value="{{ $etVal('wr.remarks') }}" style="text-align:left;"></td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>

            <!-- 4. INDUCTANCE TEST (at Rated Frequency) -->
            <div class="rw-et-sub">
                <div class="rw-et-bar">
                    <div class="rw-et-title">4. INDUCTANCE TEST (at Rated Frequency)</div>
                    <div class="rw-et-meta">
                        <span>Test Instrument : <input type="text"
                                name="repair_report[electrical_tests][inductance][instrument]"
                                value="{{ $etVal('inductance.instrument') }}"></span>
                        <span>Test Frequency : <input type="text"
                                name="repair_report[electrical_tests][inductance][frequency]"
                                value="{{ $etVal('inductance.frequency', '50') }}" style="width: 65px;"> Hz</span>
                    </div>
                </div>
                <div class="table-responsive">
                <table class="rw-et-tbl">
                    <thead>
                        <tr>
                            <th rowspan="2" style="width: 14%;">Winding / Phase</th>
                            <th colspan="3">Inductance (mH)</th>
                            <th rowspan="2" style="width: 9%;">Average (mH)</th>
                            <th rowspan="2" style="width: 10%;">Max. Unbalance (%)</th>
                            <th rowspan="2" style="width: 10%;">Measured Unbalance (%)</th>
                            <th rowspan="2" style="width: 16%;">Result</th>
                            <th rowspan="2" style="width: 13%;">Remarks</th>
                        </tr>
                        <tr>
                            <th>U (U1 – U2)</th>
                            <th>V (V1 – V2)</th>
                            <th>W (W1 – W2)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="lbl">Inductance</td>
                            <td><input type="text" id="rw-ind-u"
                                    name="repair_report[electrical_tests][inductance][u]"
                                    value="{{ $etVal('inductance.u') }}" oninput="rwCalcThreePhase('ind')"></td>
                            <td><input type="text" id="rw-ind-v"
                                    name="repair_report[electrical_tests][inductance][v]"
                                    value="{{ $etVal('inductance.v') }}" oninput="rwCalcThreePhase('ind')"></td>
                            <td><input type="text" id="rw-ind-w"
                                    name="repair_report[electrical_tests][inductance][w]"
                                    value="{{ $etVal('inductance.w') }}" oninput="rwCalcThreePhase('ind')"></td>
                            <td><input type="text" id="rw-ind-avg"
                                    name="repair_report[electrical_tests][inductance][average]"
                                    value="{{ $etVal('inductance.average') }}"></td>
                            <td><input type="text"
                                    name="repair_report[electrical_tests][inductance][max_unbalance]"
                                    value="{{ $etVal('inductance.max_unbalance') }}"></td>
                            <td><input type="text" id="rw-ind-unb"
                                    name="repair_report[electrical_tests][inductance][measured_unbalance]"
                                    value="{{ $etVal('inductance.measured_unbalance') }}"></td>
                            <td>
                                <div class="rw-et-res">
                                    @foreach (['Pass', 'Fail', 'N/A'] as $opt)
                                        <label><input type="radio"
                                                name="repair_report[electrical_tests][inductance][result]"
                                                value="{{ $opt }}" @checked($etVal('inductance.result') === $opt)>
                                            {{ $opt }}</label>
                                    @endforeach
                                </div>
                            </td>
                            <td><input type="text" name="repair_report[electrical_tests][inductance][remarks]"
                                    value="{{ $etVal('inductance.remarks') }}" style="text-align:left;"></td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>

            <!-- 5. SURGE COMPARISON TEST -->
            <div class="rw-et-sub">
                <div class="rw-et-bar">
                    <div class="rw-et-title">5. SURGE COMPARISON TEST</div>
                    <div class="rw-et-meta">
                        <span>Test Instrument : <input type="text"
                                name="repair_report[electrical_tests][surge][instrument]"
                                value="{{ $etVal('surge.instrument') }}"></span>
                        <span>Surge Test Voltage : <input type="text"
                                name="repair_report[electrical_tests][surge][voltage]"
                                value="{{ $etVal('surge.voltage') }}" style="width: 70px;"> V</span>
                        <span>Waveform Comparison :
                            <select name="repair_report[electrical_tests][surge][waveform]" style="width: 65px;">
                                <option value="Yes" @selected($etVal('surge.waveform', 'Yes') === 'Yes')>Yes</option>
                                <option value="No" @selected($etVal('surge.waveform') === 'No')>No</option>
                            </select>
                        </span>
                    </div>
                </div>
                <div class="table-responsive">
                <table class="rw-et-tbl">
                    <thead>
                        <tr>
                            <th rowspan="2" style="width: 14%;">Test Connection</th>
                            <th colspan="3">P % Deviation (or Area Ratio)</th>
                            <th rowspan="2" style="width: 11%;">Limit (%)</th>
                            <th rowspan="2" style="width: 18%;">Result</th>
                            <th rowspan="2" style="width: 18%;">Remarks</th>
                        </tr>
                        <tr>
                            <th>U – V</th>
                            <th>V – W</th>
                            <th>W – U</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="lbl">Surge Test</td>
                            <td><input type="text" name="repair_report[electrical_tests][surge][uv]"
                                    value="{{ $etVal('surge.uv') }}"></td>
                            <td><input type="text" name="repair_report[electrical_tests][surge][vw]"
                                    value="{{ $etVal('surge.vw') }}"></td>
                            <td><input type="text" name="repair_report[electrical_tests][surge][wu]"
                                    value="{{ $etVal('surge.wu') }}"></td>
                            <td><input type="text" name="repair_report[electrical_tests][surge][limit]"
                                    value="{{ $etVal('surge.limit') }}"></td>
                            <td>
                                <div class="rw-et-res">
                                    @foreach (['Pass', 'Fail', 'N/A'] as $opt)
                                        <label><input type="radio"
                                                name="repair_report[electrical_tests][surge][result]"
                                                value="{{ $opt }}" @checked($etVal('surge.result') === $opt)>
                                            {{ $opt }}</label>
                                    @endforeach
                                </div>
                            </td>
                            <td><input type="text" name="repair_report[electrical_tests][surge][remarks]"
                                    value="{{ $etVal('surge.remarks') }}" style="text-align:left;"></td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>

            @php
                $etCustom = old('repair_report.electrical_tests.custom', $et['custom'] ?? []);
                $etCustom = is_array($etCustom) ? array_values($etCustom) : [];
            @endphp
            <!-- Additional Electrical Test Entries -->
            <div class="rw-et-sub" id="rw-et-custom-wrap" style="{{ count($etCustom) === 0 ? 'display:none;' : '' }}">
                <div class="rw-et-bar">
                    <div class="rw-et-title">6. ADDITIONAL ELECTRICAL TEST ENTRIES</div>
                </div>
                <div class="table-responsive">
                <table class="rw-et-tbl">
                    <thead>
                        <tr>
                            <th style="width: 20%;">Test Name / Connection</th>
                            <th style="width: 16%;">Instrument / Voltage</th>
                            <th style="width: 20%;">Reading(s)</th>
                            <th style="width: 12%;">Limit</th>
                            <th style="width: 16%;">Result</th>
                            <th style="width: 16%;">Remarks</th>
                        </tr>
                    </thead>
                    <tbody id="rw-et-custom-tbody">
                        @foreach ($etCustom as $cIdx => $cRow)
                            <tr class="rw-custom-row">
                                <td>
                                    <div class="rw-custom-cell">
                                        <button type="button" class="rw-del-btn" onclick="rwRemoveElectricalRow(this)" title="Remove row">&times;</button>
                                        <input type="text"
                                            name="repair_report[electrical_tests][custom][{{ $cIdx }}][test_name]"
                                            value="{{ $cRow['test_name'] ?? '' }}" placeholder="Test name..." style="text-align:left;">
                                    </div>
                                </td>
                                <td>
                                    <input type="text"
                                        name="repair_report[electrical_tests][custom][{{ $cIdx }}][instrument]"
                                        value="{{ $cRow['instrument'] ?? '' }}" placeholder="Instrument / V" style="text-align:left;">
                                </td>
                                <td>
                                    <input type="text"
                                        name="repair_report[electrical_tests][custom][{{ $cIdx }}][readings]"
                                        value="{{ $cRow['readings'] ?? '' }}" placeholder="U / V / W or value">
                                </td>
                                <td>
                                    <input type="text"
                                        name="repair_report[electrical_tests][custom][{{ $cIdx }}][limit]"
                                        value="{{ $cRow['limit'] ?? '' }}" placeholder="Limit">
                                </td>
                                <td>
                                    <div class="rw-et-res">
                                        @foreach (['Pass', 'Fail', 'N/A'] as $opt)
                                            <label><input type="radio"
                                                    name="repair_report[electrical_tests][custom][{{ $cIdx }}][result]"
                                                    value="{{ $opt }}" @checked(($cRow['result'] ?? '') === $opt)>
                                                {{ $opt }}</label>
                                        @endforeach
                                    </div>
                                </td>
                                <td>
                                    <input type="text"
                                        name="repair_report[electrical_tests][custom][{{ $cIdx }}][remarks]"
                                        value="{{ $cRow['remarks'] ?? '' }}" style="text-align:left;">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </div>

            <!-- Overall Electrical Test Footer -->
            <div style="display: flex; align-items: center; padding-top: 6px;">
                <div
                    style="display: flex; align-items: center; gap: 10px; background: #eff6ff; border: 1px solid #93c5fd; border-radius: 5px; padding: 6px 12px; flex-wrap: wrap;">
                    <strong style="font-size: 0.76rem; color: #0f4c81;">Test Result (Overall) :</strong>
                    <div class="rw-et-res">
                        @foreach (['Pass', 'Fail', 'Not Applicable'] as $opt)
                            <label><input type="radio" name="repair_report[electrical_tests][overall_result]"
                                    value="{{ $opt }}" @checked($etVal('overall_result') === $opt)>
                                {{ $opt }}</label>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 3: E. Inspection After Dismantling | F. Mechanical Measurement | G & H -->
    <div class="rw-row-3-b">
        <!-- E. Inspection After Dismantling – Mechanical Condition -->
        <div class="rw-box">
            <div class="rw-hdr">
                <i class="fa-solid fa-gear"></i> E. Inspection After Dismantling – Mechanical Condition
                <button type="button" class="rw-add-btn" onclick="rwAddDismantlingRow()" title="Add mechanical condition item">
                    <i class="fa-solid fa-plus"></i>
                </button>
            </div>
            <div class="table-responsive">
            <table class="rw-tbl">
                <thead>
                    <tr>
                        <th style="width: 34%;">Item</th>
                        <th style="width: 22%;">Condition</th>
                        <th style="width: 32%;">Observation / Reason</th>
                        <th class="rw-fq-th">For Quotation</th>
                    </tr>
                </thead>
                <tbody id="rw-dismantling-tbody">
                    @foreach ($dismantlingItems as $itemKey => $cfg)
                        @php
                            $cond = old(
                                "repair_report.dismantling_mechanical.{$itemKey}.condition",
                                $dm[$itemKey]['condition'] ?? '',
                            );
                            $fq = old(
                                "repair_report.dismantling_mechanical.{$itemKey}.for_quotation",
                                $dm[$itemKey]['for_quotation'] ?? false,
                            );
                        @endphp
                        <tr>
                            <td class="lbl">{{ $cfg['label'] }}</td>
                            <td>
                                <select name="repair_report[dismantling_mechanical][{{ $itemKey }}][condition]">
                                    <option value="">Select</option>
                                    @foreach ($cfg['options'] as $opt)
                                        <option value="{{ $opt }}" @selected($cond === $opt)>
                                            {{ $opt }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="text"
                                    name="repair_report[dismantling_mechanical][{{ $itemKey }}][observation]"
                                    value="{{ old("repair_report.dismantling_mechanical.{$itemKey}.observation", $dm[$itemKey]['observation'] ?? '') }}">
                            </td>
                            <td class="rw-fq-td">
                                <input type="checkbox" class="rw-fq-chk" data-fq-section="Dismantling"
                                    data-fq-label="{{ $cfg['label'] }}"
                                    name="repair_report[dismantling_mechanical][{{ $itemKey }}][for_quotation]"
                                    value="1" @checked(!empty($fq)) onchange="rwUpdateQuotationCount()">
                            </td>
                        </tr>
                    @endforeach
                    @php
                        $viCustom = old('repair_report.visual_inspection.custom', $vi['custom'] ?? []);
                        $viCustom = is_array($viCustom) ? array_values($viCustom) : [];
                    @endphp
                    @foreach ($viCustom as $cIdx => $cRow)
                        <tr class="rw-custom-row">
                            <td>
                                <div class="rw-custom-cell">
                                    <button type="button" class="rw-del-btn" onclick="rwRemoveRow(this)" title="Remove row">&times;</button>
                                    <input type="text"
                                        name="repair_report[visual_inspection][custom][{{ $cIdx }}][label]"
                                        value="{{ $cRow['label'] ?? '' }}"
                                        placeholder="Custom item..."
                                        oninput="rwSyncCustomFqLabel(this)">
                                </div>
                            </td>
                            <td>
                                <select name="repair_report[visual_inspection][custom][{{ $cIdx }}][condition]">
                                    <option value="">Select</option>
                                    @foreach (['OK', 'Damage', 'Crack', 'Missing', 'Burnt', 'Tight', 'Jam', 'Noise', 'Brittle', 'Rusted', 'NA'] as $opt)
                                        <option value="{{ $opt }}" @selected(($cRow['condition'] ?? '') === $opt)>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="text"
                                    name="repair_report[visual_inspection][custom][{{ $cIdx }}][observation]"
                                    value="{{ $cRow['observation'] ?? '' }}">
                            </td>
                            <td class="rw-fq-td">
                                <input type="checkbox" class="rw-fq-chk" data-fq-section="Visual"
                                    data-fq-label="{{ $cRow['label'] ?? 'Custom Visual Item' }}"
                                    name="repair_report[visual_inspection][custom][{{ $cIdx }}][for_quotation]"
                                    value="1" @checked(!empty($cRow['for_quotation'])) onchange="rwUpdateQuotationCount()">
                            </td>
                        </tr>
                    @endforeach
                    @php
                        $dmCustom = old('repair_report.dismantling_mechanical.custom', $dm['custom'] ?? []);
                        $dmCustom = is_array($dmCustom) ? array_values($dmCustom) : [];
                    @endphp
                    @foreach ($dmCustom as $cIdx => $cRow)
                        <tr class="rw-custom-row">
                            <td>
                                <div class="rw-custom-cell">
                                    <button type="button" class="rw-del-btn" onclick="rwRemoveRow(this)" title="Remove row">&times;</button>
                                    <input type="text"
                                        name="repair_report[dismantling_mechanical][custom][{{ $cIdx }}][label]"
                                        value="{{ $cRow['label'] ?? '' }}"
                                        placeholder="Custom item..."
                                        oninput="rwSyncCustomFqLabel(this)">
                                </div>
                            </td>
                            <td>
                                <select name="repair_report[dismantling_mechanical][custom][{{ $cIdx }}][condition]">
                                    <option value="">Select</option>
                                    @foreach (['OK', 'Blast', 'Burnt', 'Damage', 'Needs Overhauling', 'Rubbed', 'Jam', 'Noise', 'Crack', 'Worn', 'Scored', 'Bent', 'Hot Spot', 'NA'] as $opt)
                                        <option value="{{ $opt }}" @selected(($cRow['condition'] ?? '') === $opt)>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="text"
                                    name="repair_report[dismantling_mechanical][custom][{{ $cIdx }}][observation]"
                                    value="{{ $cRow['observation'] ?? '' }}">
                            </td>
                            <td class="rw-fq-td">
                                <input type="checkbox" class="rw-fq-chk" data-fq-section="Dismantling"
                                    data-fq-label="{{ $cRow['label'] ?? 'Custom Dismantling Item' }}"
                                    name="repair_report[dismantling_mechanical][custom][{{ $cIdx }}][for_quotation]"
                                    value="1" @checked(!empty($cRow['for_quotation'])) onchange="rwUpdateQuotationCount()">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        </div>

        <!-- F. Mechanical Measurement Report -->
        <div class="rw-box">
            <div class="rw-hdr">
                <i class="fa-solid fa-wrench"></i> F. Mechanical Measurement Report
                <button type="button" class="rw-add-btn" onclick="rwAddMeasurementRow()" title="Add mechanical measurement">
                    <i class="fa-solid fa-plus"></i>
                </button>
            </div>
            <div class="table-responsive">
            <table class="rw-tbl">
                <thead>
                    <tr>
                        <th style="width: 40%;">Parameter</th>
                        <th style="width: 20%;">DE Side</th>
                        <th style="width: 20%;">NDE Side</th>
                        <th style="width: 20%;">Standard / Limit</th>
                    </tr>
                </thead>
                <tbody id="rw-measurement-tbody">
                    @foreach ($measurementParams as $paramKey => $paramLabel)
                        <tr>
                            <td class="lbl">{{ $paramLabel }}</td>
                            <td><input type="text"
                                    name="repair_report[mechanical_measurements][{{ $paramKey }}][de]"
                                    value="{{ old("repair_report.mechanical_measurements.{$paramKey}.de", $mm[$paramKey]['de'] ?? '') }}">
                            </td>
                            <td><input type="text"
                                    name="repair_report[mechanical_measurements][{{ $paramKey }}][nde]"
                                    value="{{ old("repair_report.mechanical_measurements.{$paramKey}.nde", $mm[$paramKey]['nde'] ?? '') }}">
                            </td>
                            <td><input type="text"
                                    name="repair_report[mechanical_measurements][{{ $paramKey }}][limit]"
                                    value="{{ old("repair_report.mechanical_measurements.{$paramKey}.limit", $mm[$paramKey]['limit'] ?? '') }}">
                            </td>
                        </tr>
                    @endforeach
                    @php
                        $viCustom = old('repair_report.visual_inspection.custom', $vi['custom'] ?? []);
                        $viCustom = is_array($viCustom) ? array_values($viCustom) : [];
                    @endphp
                    @foreach ($viCustom as $cIdx => $cRow)
                        <tr class="rw-custom-row">
                            <td>
                                <div class="rw-custom-cell">
                                    <button type="button" class="rw-del-btn" onclick="rwRemoveRow(this)" title="Remove row">&times;</button>
                                    <input type="text"
                                        name="repair_report[visual_inspection][custom][{{ $cIdx }}][label]"
                                        value="{{ $cRow['label'] ?? '' }}"
                                        placeholder="Custom item..."
                                        oninput="rwSyncCustomFqLabel(this)">
                                </div>
                            </td>
                            <td>
                                <select name="repair_report[visual_inspection][custom][{{ $cIdx }}][condition]">
                                    <option value="">Select</option>
                                    @foreach (['OK', 'Damage', 'Crack', 'Missing', 'Burnt', 'Tight', 'Jam', 'Noise', 'Brittle', 'Rusted', 'NA'] as $opt)
                                        <option value="{{ $opt }}" @selected(($cRow['condition'] ?? '') === $opt)>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="text"
                                    name="repair_report[visual_inspection][custom][{{ $cIdx }}][observation]"
                                    value="{{ $cRow['observation'] ?? '' }}">
                            </td>
                            <td class="rw-fq-td">
                                <input type="checkbox" class="rw-fq-chk" data-fq-section="Visual"
                                    data-fq-label="{{ $cRow['label'] ?? 'Custom Visual Item' }}"
                                    name="repair_report[visual_inspection][custom][{{ $cIdx }}][for_quotation]"
                                    value="1" @checked(!empty($cRow['for_quotation'])) onchange="rwUpdateQuotationCount()">
                            </td>
                        </tr>
                    @endforeach
                    @php
                        $mmCustom = old('repair_report.mechanical_measurements.custom', $mm['custom'] ?? []);
                        $mmCustom = is_array($mmCustom) ? array_values($mmCustom) : [];
                    @endphp
                    @foreach ($mmCustom as $cIdx => $cRow)
                        <tr class="rw-custom-row">
                            <td>
                                <div class="rw-custom-cell">
                                    <button type="button" class="rw-del-btn" onclick="rwRemoveRow(this)" title="Remove row">&times;</button>
                                    <input type="text"
                                        name="repair_report[mechanical_measurements][custom][{{ $cIdx }}][label]"
                                        value="{{ $cRow['label'] ?? '' }}"
                                        placeholder="Custom parameter...">
                                </div>
                            </td>
                            <td>
                                <input type="text"
                                    name="repair_report[mechanical_measurements][custom][{{ $cIdx }}][de]"
                                    value="{{ $cRow['de'] ?? '' }}">
                            </td>
                            <td>
                                <input type="text"
                                    name="repair_report[mechanical_measurements][custom][{{ $cIdx }}][nde]"
                                    value="{{ $cRow['nde'] ?? '' }}">
                            </td>
                            <td>
                                <input type="text"
                                    name="repair_report[mechanical_measurements][custom][{{ $cIdx }}][limit]"
                                    value="{{ $cRow['limit'] ?? '' }}">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        </div>

        <!-- G. Shaft & Component Repair Scope (AMNS) -->
        <div class="rw-box">
            <div class="rw-hdr">
                <i class="fa-solid fa-screwdriver-wrench"></i> G. Shaft &amp; Component Repair Scope
                <button type="button" class="rw-add-btn" onclick="rwAddShaftScopeRow()" title="Add repair scope item">
                    <i class="fa-solid fa-plus"></i>
                </button>
            </div>
            <div class="table-responsive">
            <table class="rw-tbl">
                <thead>
                    <tr>
                        <th>Repair Scope Item</th>
                        <th class="rw-fq-th">For Quotation</th>
                    </tr>
                </thead>
                <tbody id="rw-shaft-tbody">
                    @foreach ($shaftScopeOptions as $scopeKey => $scopeLabel)
                        @php $sfq = old("repair_report.shaft_repair_scope.for_quotation.{$scopeKey}", $sr['for_quotation'][$scopeKey] ?? false); @endphp
                        <tr>
                            <td>
                                <label class="rw-check-item" style="font-size: 0.75rem;">
                                    <input type="checkbox" name="repair_report[shaft_repair_scope][items][]"
                                        value="{{ $scopeKey }}" @checked(in_array($scopeKey, $selectedShaftItems, true))>
                                    {{ $scopeLabel }}
                                </label>
                            </td>
                            <td class="rw-fq-td">
                                <input type="checkbox" class="rw-fq-chk" data-fq-section="Shaft/Machining"
                                    data-fq-label="{{ $scopeLabel }}"
                                    name="repair_report[shaft_repair_scope][for_quotation][{{ $scopeKey }}]"
                                    value="1" @checked(!empty($sfq)) onchange="rwUpdateQuotationCount()">
                            </td>
                        </tr>
                    @endforeach
                    @php
                        $srCustom = old('repair_report.shaft_repair_scope.custom', $sr['custom'] ?? []);
                        $srCustom = is_array($srCustom) ? array_values($srCustom) : [];
                    @endphp
                    @foreach ($srCustom as $cIdx => $cRow)
                        <tr class="rw-custom-row">
                            <td>
                                <div class="rw-custom-cell">
                                    <button type="button" class="rw-del-btn" onclick="rwRemoveRow(this)" title="Remove row">&times;</button>
                                    <input type="checkbox"
                                        name="repair_report[shaft_repair_scope][custom][{{ $cIdx }}][checked]"
                                        value="1" @checked(!empty($cRow['checked']))>
                                    <input type="text"
                                        name="repair_report[shaft_repair_scope][custom][{{ $cIdx }}][label]"
                                        value="{{ $cRow['label'] ?? '' }}"
                                        placeholder="Custom repair scope..."
                                        oninput="rwSyncCustomFqLabel(this)"
                                        style="height: 24px;">
                                </div>
                            </td>
                            <td class="rw-fq-td">
                                <input type="checkbox" class="rw-fq-chk" data-fq-section="Shaft/Machining"
                                    data-fq-label="{{ $cRow['label'] ?? 'Custom Shaft Repair' }}"
                                    name="repair_report[shaft_repair_scope][custom][{{ $cIdx }}][for_quotation]"
                                    value="1" @checked(!empty($cRow['for_quotation'])) onchange="rwUpdateQuotationCount()">
                            </td>
                        </tr>
                    @endforeach
                    <tr id="rw-shaft-others-row">
                        <td>
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <span style="font-size: 0.74rem; font-weight: 600; white-space: nowrap;">Others
                                    (Specify):</span>
                                <input type="text" name="repair_report[shaft_repair_scope][others_text]"
                                    value="{{ old('repair_report.shaft_repair_scope.others_text', $sr['others_text'] ?? '') }}"
                                    style="height: 24px;">
                            </div>
                        </td>
                        <td class="rw-fq-td">
                            <input type="checkbox" class="rw-fq-chk" data-fq-section="Shaft/Machining"
                                data-fq-label="Others (Shaft Repair)"
                                name="repair_report[shaft_repair_scope][for_quotation][others]" value="1"
                                @checked(!empty($sr['for_quotation']['others'])) onchange="rwUpdateQuotationCount()">
                        </td>
                    </tr>
                </tbody>
            </table>
            </div>
        </div>
    </div>

    <!-- Row 4: H. Rotor Inspection & Dynamic Balancing | I. Photographs (Before / After) -->
    <div class="rw-row-2" style="grid-template-columns: 1.15fr 1fr;">
        <!-- H. Rotor Inspection & Dynamic Balancing -->
        <div class="rw-box">
            <div class="rw-hdr"><i class="fa-solid fa-scale-balanced"></i> H. Rotor Inspection &amp; Dynamic Balancing
            </div>
            <div class="rw-body">
                <div class="rw-bal-grid">
                    <div>
                        <div class="rw-kv-row">
                            <label>Balancing Required</label>
                            @php $balReq = old('repair_report.rotor_balancing.balancing_required', $rb['balancing_required'] ?? ''); @endphp
                            <select name="repair_report[rotor_balancing][balancing_required]" id="rw-bal-required"
                                class="rw-select" onchange="rwUpdateQuotationCount()">
                                <option value="">Yes / No</option>
                                <option value="Yes" @selected($balReq === 'Yes')>Yes</option>
                                <option value="No" @selected($balReq === 'No')>No</option>
                            </select>
                        </div>
                        <div class="rw-kv-row">
                            <label>Balancing Speed</label>
                            <div class="rw-input-group">
                                <input type="text" name="repair_report[rotor_balancing][balancing_speed]"
                                    class="rw-input"
                                    value="{{ old('repair_report.rotor_balancing.balancing_speed', $rb['balancing_speed'] ?? '') }}">
                                <span class="rw-unit">RPM</span>
                            </div>
                        </div>
                        <div class="rw-kv-row">
                            <label>Correction Plane</label>
                            @php $cPlane = old('repair_report.rotor_balancing.correction_plane', $rb['correction_plane'] ?? ''); @endphp
                            <select name="repair_report[rotor_balancing][correction_plane]" class="rw-select">
                                <option value="">Single / Two</option>
                                <option value="Single" @selected($cPlane === 'Single')>Single</option>
                                <option value="Two" @selected($cPlane === 'Two')>Two</option>
                            </select>
                        </div>
                        <div class="rw-kv-row" style="margin-bottom: 0;">
                            <label>Correction Weight</label>
                            <div class="rw-input-group">
                                <input type="text" name="repair_report[rotor_balancing][correction_weight]"
                                    class="rw-input"
                                    value="{{ old('repair_report.rotor_balancing.correction_weight', $rb['correction_weight'] ?? '') }}">
                                <span class="rw-unit">gram</span>
                            </div>
                        </div>
                    </div>
                    <div>
                        <div class="rw-kv-row">
                            <label>Primary Unbalance</label>
                            <div class="rw-input-group">
                                <input type="text" name="repair_report[rotor_balancing][primary_unbalance]"
                                    class="rw-input"
                                    value="{{ old('repair_report.rotor_balancing.primary_unbalance', $rb['primary_unbalance'] ?? '') }}">
                                <span class="rw-unit">g-mm</span>
                            </div>
                        </div>
                        <div class="rw-kv-row">
                            <label>Final Residual Unbalance</label>
                            <div class="rw-input-group">
                                <input type="text" name="repair_report[rotor_balancing][final_residual_unbalance]"
                                    class="rw-input"
                                    value="{{ old('repair_report.rotor_balancing.final_residual_unbalance', $rb['final_residual_unbalance'] ?? '') }}">
                                <span class="rw-unit">g-mm</span>
                            </div>
                        </div>
                        <div class="rw-kv-row">
                            <label>Final Degree of Unbalance</label>
                            <div class="rw-input-group">
                                <input type="text" name="repair_report[rotor_balancing][final_degree_unbalance]"
                                    class="rw-input"
                                    value="{{ old('repair_report.rotor_balancing.final_degree_unbalance', $rb['final_degree_unbalance'] ?? '') }}">
                                <span class="rw-unit">g-mm/kg</span>
                            </div>
                        </div>
                        <div class="rw-kv-row" style="margin-bottom: 0;">
                            <label>Balancing Result</label>
                            @php $balRes = old('repair_report.rotor_balancing.balancing_result', $rb['balancing_result'] ?? ''); @endphp
                            <select name="repair_report[rotor_balancing][balancing_result]" class="rw-select">
                                <option value="">Pass / Fail</option>
                                <option value="Pass" @selected($balRes === 'Pass')>Pass</option>
                                <option value="Fail" @selected($balRes === 'Fail')>Fail</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div style="margin-top: 10px; padding-top: 8px; border-top: 1px solid #e2e8f0;">
                    <label style="font-size: 0.74rem; font-weight: 700; display: block; margin-bottom: 6px;">
                        <i class="fa-solid fa-upload"></i> Balancing Report with Image (Upload / Camera)
                    </label>
                    @include('partials.image-uploader', [
                        'field' => 'balancing_report_image',
                        'multiple' => false,
                        'existing' => $rb['report_image'] ?? null,
                        'removeName' => 'remove_balancing_report_image',
                    ])
                </div>
            </div>
        </div>

        <!-- I. Photographs (Before / After) -->
        <div class="rw-box">
            <div class="rw-hdr"><i class="fa-solid fa-camera"></i> I. Photographs (Before / After)</div>
            <div class="rw-body">
                @php
                    $beforePhotos = is_array($jobCard->initial_inspection_photos)
                        ? $jobCard->initial_inspection_photos
                        : [];
                    $afterPhotos = is_array($jobCard->dismantling_photos) ? $jobCard->dismantling_photos : [];
                    $windingPhotos = is_array($jobCard->winding_photos) ? $jobCard->winding_photos : [];
                    $mechanicalPhotos = is_array($jobCard->mechanical_photos) ? $jobCard->mechanical_photos : [];
                @endphp
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    @foreach ([['Before Dismantling', 'initial_inspection_photos', $beforePhotos], ['After Dismantling', 'dismantling_photos', $afterPhotos], ['Rewinding', 'winding_photos', $windingPhotos], ['Mechanical & Machining', 'mechanical_photos', $mechanicalPhotos]] as [$pLabel, $pField, $pList])
                        <div>
                            <div style="font-size: 0.74rem; font-weight: 700; color: #475569; margin-bottom: 5px;">
                                {{ $pLabel }}</div>
                            @include('partials.image-uploader', [
                                'field' => $pField,
                                'multiple' => true,
                                'existing' => $pList,
                            ])
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Row 5: J. Recommended Action & Disposition | K. Quotation Integration -->
    <div class="rw-row-2" style="grid-template-columns: 1.35fr 1fr;">
        <!-- J. Recommended Action & Disposition -->
        <div class="rw-box">
            <div class="rw-hdr"><i class="fa-solid fa-clipboard-check"></i> J. Recommended Action &amp; Disposition
            </div>
            <div class="rw-body">
                <div style="display: grid; grid-template-columns: 0.9fr 1.2fr 0.9fr; gap: 10px; align-items: start;">
                    <div class="rw-field">
                        <label>Recommended Action <span class="req">*</span></label>
                        @php $recAct = old('repair_report.approval.recommended_action', $ap['recommended_action'] ?? ''); @endphp
                        <select name="repair_report[approval][recommended_action]" class="rw-select">
                            <option value="">Repair / Rewind / Overhaul / Reject</option>
                            @foreach (\App\Services\RepairWorkDetailsConfig::recommendedActions() as $act)
                                <option value="{{ $act }}" @selected($recAct === $act)>
                                    {{ $act }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="rw-field">
                        <label>Reason / Remarks</label>
                        <textarea name="repair_report[approval][reason_remarks]" rows="2"
                            style="width: 100%; border: 1px solid #cbd5e1; border-radius: 5px; padding: 5px 7px; font-size: 0.78rem;">{{ old('repair_report.approval.reason_remarks', $ap['reason_remarks'] ?? '') }}</textarea>
                    </div>
                    <div class="rw-field">
                        <label>Overall Disposition <span class="req">*</span></label>
                        @php $disp = old('repair_report.approval.overall_disposition', $ap['overall_disposition'] ?? ''); @endphp
                        <select name="repair_report[approval][overall_disposition]" class="rw-select">
                            <option value="">Select Disposition</option>
                            @foreach (\App\Services\RepairWorkDetailsConfig::overallDispositions() as $d)
                                <option value="{{ $d }}" @selected($disp === $d)>
                                    {{ $d }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        @if($canManageQuotations)
        <!-- K. Quotation Integration -->
        <div class="rw-box">
            <div class="rw-hdr"><i class="fa-solid fa-indian-rupee-sign"></i> K. Quotation Integration</div>
            <div class="rw-body">
                @php
                    $qtCfg = $report['quotation'] ?? [];
                    $genFromSel = old(
                        'repair_report.quotation.generate_from_selected',
                        $qtCfg['generate_from_selected'] ?? true,
                    );
                    $linkedQuotation = $jobCard->motor?->quotations()->latest('id')->first();
                @endphp
                <label class="rw-q-highlight" style="cursor: pointer;">
                    <input type="checkbox" name="repair_report[quotation][generate_from_selected]" value="1"
                        @checked(!empty($genFromSel))>
                    <span>Generate Quotation from Selected Items</span>
                </label>
                <div class="rw-field" style="margin: 8px 0;">
                    <label>Vendor price pre-list <span class="req">*</span></label>
                    <select name="supplier_id" class="rw-select" required>
                        <option value="">Select vendor</option>
                        @foreach($vendors as $vendor)
                            <option value="{{ $vendor->id }}" @selected((int) old('supplier_id') === (int) $vendor->id)>{{ $vendor->name }}</option>
                        @endforeach
                    </select>
                    <small>All generated quantities and rates will come from this vendor's active pre-list.</small>
                </div>
                <div
                    style="display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 6px; flex: 1; min-width: 180px;">
                        <label style="font-size: 0.74rem; font-weight: 700; white-space: nowrap; margin: 0;">Quotation
                            Ref. No.</label>
                        <input type="text" name="repair_report[quotation][ref_no]" class="rw-input"
                            placeholder="Auto / Manual"
                            value="{{ old('repair_report.quotation.ref_no', $qtCfg['ref_no'] ?? '') }}">
                    </div>
                    <button type="button" class="btn-erp btn-erp-primary btn-erp-sm"
                        onclick="rwOpenQuotationPreview()">
                        <i class="fa-solid fa-list-check"></i> View Quotation Items (<span id="rw-fq-count">0</span>)
                    </button>
                </div>
                @if ($linkedQuotation)
                    <div style="margin-top: 8px; font-size: 0.76rem; color: #0f4c81;">
                        Latest Linked Quotation: <a href="{{ route('quotations.show', $linkedQuotation) }}"
                            style="font-weight: 700; text-decoration: underline;">{{ $linkedQuotation->quotation_no }}</a>
                        ({{ strtoupper($linkedQuotation->status) }} ·
                        ₹{{ number_format($linkedQuotation->total, 2) }})
                    </div>
                @endif
            </div>
            @endif
        </div>
    </div>

    <!-- Stage Applicability Flags -->
    <div
        style="display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px 12px;">
        <div>@include('job_cards.partials.section-yes-no', [
            'field' => 'initial_inspection_done',
            'label' => 'Initial Inspection Completed?',
        ])</div>
        <div>@include('job_cards.partials.section-yes-no', [
            'field' => 'dismantling_required',
            'label' => 'Dismantling Required?',
        ])</div>
        <div>@include('job_cards.partials.section-yes-no', [
            'field' => 'rewinding_required',
            'label' => 'Rewinding Required?',
        ])</div>
        <div>@include('job_cards.partials.section-yes-no', [
            'field' => 'mechanical_repair_required',
            'label' => 'Mechanical Repair Required?',
        ])</div>
    </div>

    <!-- Bottom Approval & Action Bar -->
    <div class="rw-footer-grid" style="grid-template-columns: 1fr 1fr 1fr 1fr auto; align-items: end;">
        <div class="rw-field">
            <label>Inspected By <span class="req">*</span></label>
            @php $inspBy = old('repair_report.approval.inspected_by', $ap['inspected_by'] ?? auth()->id()); @endphp
            <select name="repair_report[approval][inspected_by]" class="rw-select">
                <option value="">Select</option>
                @foreach ($technicians as $tech)
                    <option value="{{ $tech->id }}" @selected((int) $inspBy === (int) $tech->id)>{{ $tech->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="rw-field">
            <label>Inspection Date &amp; Time <span class="req">*</span></label>
            <input type="datetime-local" name="repair_report[approval][inspection_datetime]" class="rw-input"
                value="{{ old('repair_report.approval.inspection_datetime', $ap['inspection_datetime'] ?? now()->format('Y-m-d\TH:i')) }}">
        </div>
        <div class="rw-field">
            <label>Checked By (Supervisor)</label>
            @php $chkBy = old('repair_report.approval.checked_by', $ap['checked_by'] ?? ''); @endphp
            <select name="repair_report[approval][checked_by]" class="rw-select">
                <option value="">Select</option>
                @foreach ($technicians as $tech)
                    <option value="{{ $tech->id }}" @selected((int) $chkBy === (int) $tech->id)>{{ $tech->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="rw-field">
            <label>Approved By (Department)</label>
            @php $appBy = old('repair_report.approval.approved_by', $ap['approved_by'] ?? ''); @endphp
            <select name="repair_report[approval][approved_by]" class="rw-select">
                <option value="">Select</option>
                @foreach ($technicians as $tech)
                    <option value="{{ $tech->id }}" @selected((int) $appBy === (int) $tech->id)>{{ $tech->name }}</option>
                @endforeach
            </select>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button type="submit" class="btn-erp btn-erp-primary btn-erp-sm" style="height: 32px;">
                <i class="fa-solid fa-floppy-disk"></i> Save FIR
            </button>
            @if($canManageQuotations)
            <button type="button" class="btn-erp btn-erp-primary btn-erp-sm"
                style="height: 32px; background: #0f4c81; border-color: #0f4c81;"
                onclick="rwSubmitGenerateQuotation(this)">
                <i class="fa-solid fa-indian-rupee-sign"></i> Generate Quotation
            </button>
            @endif
            <a href="{{ route('job-cards.pdf', $jobCard) }}"
                class="btn-erp btn-erp-secondary btn-erp-sm"
                style="height: 32px; display: inline-flex; align-items: center;">
                <i class="fa-solid fa-file-pdf"></i> Download FIR PDF
            </a>
        </div>
    </div>
</div>

@if($canManageQuotations)
<!-- Quotation Items Preview Modal -->
<div class="erp-modal-backdrop" id="rw-quotation-preview-modal">
    <div class="erp-modal" style="max-width: 680px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title"><i class="fa-solid fa-list-check" style="color: #0f4c81;"></i> Selected FIR
                Items for Quotation</h3>
            <button type="button" class="erp-modal-close"
                onclick="closeModal('rw-quotation-preview-modal')">&times;</button>
        </div>
        <div class="erp-modal-body">
            <div class="table-responsive">
            <table class="erp-table" id="rw-fq-preview-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Section</th>
                        <th>Work / Item</th>
                    </tr>
                </thead>
                <tbody id="rw-fq-preview-body"></tbody>
            </table>
            </div>
        </div>
        <div class="erp-modal-footer">
            <button type="button" class="btn-erp btn-erp-secondary"
                onclick="closeModal('rw-quotation-preview-modal')">Close</button>
            <button type="button" class="btn-erp btn-erp-primary"
                onclick="closeModal('rw-quotation-preview-modal'); rwSubmitGenerateQuotation(this);">
                <i class="fa-solid fa-indian-rupee-sign"></i> Generate Quotation
            </button>
        </div>
    </div>
</div>
@endif

<script>
    window.rwCollectQuotationItems = function() {
        const items = [];
        document.querySelectorAll('.rw-fq-chk:checked').forEach((chk) => {
            items.push({
                section: chk.dataset.fqSection || 'FIR',
                label: chk.dataset.fqLabel || 'Selected Item',
            });
        });
        const balEl = document.getElementById('rw-bal-required');
        if (balEl && balEl.value === 'Yes') {
            items.push({
                section: 'Dynamic Balancing',
                label: 'Dynamic Balancing of Rotor'
            });
        }
        return items;
    };

    window.rwUpdateQuotationCount = function() {
        const el = document.getElementById('rw-fq-count');
        if (el) el.textContent = String(window.rwCollectQuotationItems().length);
    };

    window.rwOpenQuotationPreview = function() {
        const body = document.getElementById('rw-fq-preview-body');
        const items = window.rwCollectQuotationItems();
        if (body) {
            if (items.length === 0) {
                body.innerHTML =
                    '<tr><td colspan="3" style="text-align:center;color:#64748b;padding:18px;">No items checked in "For Quotation" columns yet.</td></tr>';
            } else {
                body.innerHTML = items.map((it, i) =>
                        `<tr><td>${i + 1}</td><td>${it.section}</td><td><strong>${it.label}</strong></td></tr>`)
                    .join('');
            }
        }
        openModal('rw-quotation-preview-modal');
    };

    window.rwSubmitGenerateQuotation = function(btn) {
        const form = btn.closest('form') || document.querySelector('#tab-work-details form');
        if (!form) return;
        const methodInput = form.querySelector('input[name="_method"]');
        if (methodInput) methodInput.disabled = true;
        form.action = @json(route('job-cards.generate-quotation', $jobCard->id));
        form.method = 'POST';
        form.submit();
    };

    document.addEventListener('DOMContentLoaded', window.rwUpdateQuotationCount);

    window.rwCalcPi = function(ph) {
        const v1 = parseFloat(document.getElementById(`rw-pi-1-${ph}`)?.value || '');
        const v10 = parseFloat(document.getElementById(`rw-pi-10-${ph}`)?.value || '');
        const out = document.getElementById(`rw-pi-val-${ph}`);
        if (out && v1 > 0 && !isNaN(v10)) {
            out.value = (v10 / v1).toFixed(2);
        }
    };

    window.rwCalcThreePhase = function(prefix) {
        const u = parseFloat(document.getElementById(`rw-${prefix}-u`)?.value || '');
        const v = parseFloat(document.getElementById(`rw-${prefix}-v`)?.value || '');
        const w = parseFloat(document.getElementById(`rw-${prefix}-w`)?.value || '');
        const avgEl = document.getElementById(`rw-${prefix}-avg`);
        const unbEl = document.getElementById(`rw-${prefix}-unb`);
        if (isNaN(u) || isNaN(v) || isNaN(w)) return;
        const avg = (u + v + w) / 3;
        if (avgEl) avgEl.value = avg.toFixed(3);
        if (unbEl && avg > 0) {
            const maxDev = Math.max(Math.abs(u - avg), Math.abs(v - avg), Math.abs(w - avg));
            unbEl.value = ((maxDev / avg) * 100).toFixed(2);
        }
    };

    window.rwNextIdx = function(container, selector) {
        if (!container) return 0;
        let max = -1;
        container.querySelectorAll('input[name], select[name]').forEach((el) => {
            const m = el.name.match(/\[custom\]\[(\d+)\]/);
            if (m) {
                const n = parseInt(m[1], 10);
                if (!isNaN(n) && n > max) max = n;
            }
        });
        return max + 1;
    };

    window.rwRemoveRow = function(btn) {
        const row = btn.closest('.rw-custom-row');
        if (row) row.remove();
        if (typeof window.rwUpdateQuotationCount === 'function') {
            window.rwUpdateQuotationCount();
        }
    };

    window.rwRemoveElectricalRow = function(btn) {
        window.rwRemoveRow(btn);
        const tbody = document.getElementById('rw-et-custom-tbody');
        const wrap = document.getElementById('rw-et-custom-wrap');
        if (wrap && tbody && tbody.children.length === 0) {
            wrap.style.display = 'none';
        }
    };

    window.rwSyncCustomFqLabel = function(input) {
        const row = input.closest('tr');
        if (!row) return;
        const chk = row.querySelector('.rw-fq-chk');
        if (chk) {
            chk.dataset.fqLabel = input.value.trim() || 'Custom Item';
        }
    };

    window.rwAddVisualRow = function() {
        const tbody = document.getElementById('rw-visual-tbody');
        if (!tbody) return;
        const idx = window.rwNextIdx(tbody);
        const opts = ['OK', 'Damage', 'Crack', 'Missing', 'Burnt', 'Tight', 'Jam', 'Noise', 'Brittle', 'Rusted', 'NA']
            .map(o => `<option value="${o}">${o}</option>`).join('');
        const tr = document.createElement('tr');
        tr.className = 'rw-custom-row';
        tr.innerHTML = `
            <td>
                <div class="rw-custom-cell">
                    <button type="button" class="rw-del-btn" onclick="rwRemoveRow(this)" title="Remove row">&times;</button>
                    <input type="text" name="repair_report[visual_inspection][custom][${idx}][label]" placeholder="Custom item..." oninput="rwSyncCustomFqLabel(this)">
                </div>
            </td>
            <td>
                <select name="repair_report[visual_inspection][custom][${idx}][condition]">
                    <option value="">Select</option>
                    ${opts}
                </select>
            </td>
            <td><input type="text" name="repair_report[visual_inspection][custom][${idx}][observation]"></td>
            <td class="rw-fq-td">
                <input type="checkbox" class="rw-fq-chk" data-fq-section="Visual" data-fq-label="Custom Visual Item"
                    name="repair_report[visual_inspection][custom][${idx}][for_quotation]" value="1" onchange="rwUpdateQuotationCount()">
            </td>`;
        tbody.appendChild(tr);
        tr.querySelector('input[type="text"]')?.focus();
    };

    window.rwAddElectricalRow = function() {
        const wrap = document.getElementById('rw-et-custom-wrap');
        const tbody = document.getElementById('rw-et-custom-tbody');
        if (!tbody) return;
        if (wrap) wrap.style.display = '';
        const idx = window.rwNextIdx(tbody);
        const radios = ['Pass', 'Fail', 'N/A']
            .map(o => `<label><input type="radio" name="repair_report[electrical_tests][custom][${idx}][result]" value="${o}"> ${o}</label>`)
            .join('');
        const tr = document.createElement('tr');
        tr.className = 'rw-custom-row';
        tr.innerHTML = `
            <td>
                <div class="rw-custom-cell">
                    <button type="button" class="rw-del-btn" onclick="rwRemoveElectricalRow(this)" title="Remove row">&times;</button>
                    <input type="text" name="repair_report[electrical_tests][custom][${idx}][test_name]" placeholder="Test name..." style="text-align:left;">
                </div>
            </td>
            <td><input type="text" name="repair_report[electrical_tests][custom][${idx}][instrument]" placeholder="Instrument / V" style="text-align:left;"></td>
            <td><input type="text" name="repair_report[electrical_tests][custom][${idx}][readings]" placeholder="U / V / W or value"></td>
            <td><input type="text" name="repair_report[electrical_tests][custom][${idx}][limit]" placeholder="Limit"></td>
            <td><div class="rw-et-res">${radios}</div></td>
            <td><input type="text" name="repair_report[electrical_tests][custom][${idx}][remarks]" style="text-align:left;"></td>`;
        tbody.appendChild(tr);
        tr.querySelector('input[type="text"]')?.focus();
    };

    window.rwAddCoreTestRow = function() {
        const list = document.getElementById('rw-core-custom-list');
        if (!list) return;
        const idx = window.rwNextIdx(list);
        const div = document.createElement('div');
        div.className = 'rw-custom-core-row rw-custom-row';
        div.innerHTML = `
            <input type="text" class="rw-input" name="repair_report[core_test][custom][${idx}][test_name]" placeholder="Test / Location">
            <input type="text" class="rw-input" name="repair_report[core_test][custom][${idx}][reading_a]" placeholder="Reading (A)">
            <select name="repair_report[core_test][custom][${idx}][result]" class="rw-select">
                <option value="">Result</option>
                <option value="Pass">Pass</option>
                <option value="Fail">Fail</option>
                <option value="NA">NA</option>
            </select>
            <input type="text" class="rw-input" name="repair_report[core_test][custom][${idx}][remarks]" placeholder="Remarks">
            <button type="button" class="rw-del-btn" onclick="rwRemoveRow(this)" title="Remove row">&times;</button>`;
        list.appendChild(div);
        div.querySelector('input[type="text"]')?.focus();
    };

    window.rwAddDismantlingRow = function() {
        const tbody = document.getElementById('rw-dismantling-tbody');
        if (!tbody) return;
        const idx = window.rwNextIdx(tbody);
        const opts = ['OK', 'Blast', 'Burnt', 'Damage', 'Needs Overhauling', 'Rubbed', 'Jam', 'Noise', 'Crack', 'Worn', 'Scored', 'Bent', 'Hot Spot', 'NA']
            .map(o => `<option value="${o}">${o}</option>`).join('');
        const tr = document.createElement('tr');
        tr.className = 'rw-custom-row';
        tr.innerHTML = `
            <td>
                <div class="rw-custom-cell">
                    <button type="button" class="rw-del-btn" onclick="rwRemoveRow(this)" title="Remove row">&times;</button>
                    <input type="text" name="repair_report[dismantling_mechanical][custom][${idx}][label]" placeholder="Custom item..." oninput="rwSyncCustomFqLabel(this)">
                </div>
            </td>
            <td>
                <select name="repair_report[dismantling_mechanical][custom][${idx}][condition]">
                    <option value="">Select</option>
                    ${opts}
                </select>
            </td>
            <td><input type="text" name="repair_report[dismantling_mechanical][custom][${idx}][observation]"></td>
            <td class="rw-fq-td">
                <input type="checkbox" class="rw-fq-chk" data-fq-section="Dismantling" data-fq-label="Custom Dismantling Item"
                    name="repair_report[dismantling_mechanical][custom][${idx}][for_quotation]" value="1" onchange="rwUpdateQuotationCount()">
            </td>`;
        tbody.appendChild(tr);
        tr.querySelector('input[type="text"]')?.focus();
    };

    window.rwAddMeasurementRow = function() {
        const tbody = document.getElementById('rw-measurement-tbody');
        if (!tbody) return;
        const idx = window.rwNextIdx(tbody);
        const tr = document.createElement('tr');
        tr.className = 'rw-custom-row';
        tr.innerHTML = `
            <td>
                <div class="rw-custom-cell">
                    <button type="button" class="rw-del-btn" onclick="rwRemoveRow(this)" title="Remove row">&times;</button>
                    <input type="text" name="repair_report[mechanical_measurements][custom][${idx}][label]" placeholder="Custom parameter...">
                </div>
            </td>
            <td><input type="text" name="repair_report[mechanical_measurements][custom][${idx}][de]"></td>
            <td><input type="text" name="repair_report[mechanical_measurements][custom][${idx}][nde]"></td>
            <td><input type="text" name="repair_report[mechanical_measurements][custom][${idx}][limit]"></td>`;
        tbody.appendChild(tr);
        tr.querySelector('input[type="text"]')?.focus();
    };

    window.rwAddShaftScopeRow = function() {
        const tbody = document.getElementById('rw-shaft-tbody');
        if (!tbody) return;
        const idx = window.rwNextIdx(tbody);
        const othersRow = document.getElementById('rw-shaft-others-row');
        const tr = document.createElement('tr');
        tr.className = 'rw-custom-row';
        tr.innerHTML = `
            <td>
                <div class="rw-custom-cell">
                    <button type="button" class="rw-del-btn" onclick="rwRemoveRow(this)" title="Remove row">&times;</button>
                    <input type="checkbox" name="repair_report[shaft_repair_scope][custom][${idx}][checked]" value="1" checked>
                    <input type="text" name="repair_report[shaft_repair_scope][custom][${idx}][label]" placeholder="Custom repair scope..." oninput="rwSyncCustomFqLabel(this)" style="height: 24px;">
                </div>
            </td>
            <td class="rw-fq-td">
                <input type="checkbox" class="rw-fq-chk" data-fq-section="Shaft/Machining" data-fq-label="Custom Shaft Repair"
                    name="repair_report[shaft_repair_scope][custom][${idx}][for_quotation]" value="1" onchange="rwUpdateQuotationCount()">
            </td>`;
        if (othersRow) {
            tbody.insertBefore(tr, othersRow);
        } else {
            tbody.appendChild(tr);
        }
        tr.querySelector('input[type="text"]')?.focus();
    };
</script>
