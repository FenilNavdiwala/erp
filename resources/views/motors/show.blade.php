@extends('layout.app')

@section('title', 'Motor 360° History — ' . $motor->motor_id)

@section('content')
<div class="page-header">
    <div>
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 4px;">
            <h1 class="page-title">{{ $motor->motor_id }}</h1>
            <span class="badge-status status-{{ $motor->status }}" style="font-size: 0.85rem; padding: 6px 14px;">
                {{ str_replace('_', ' ', $motor->status) }}
            </span>
        </div>
        <p class="page-subtitle">Barcode: <strong class="mono">{{ $motor->barcode }}</strong> • Job Card: <strong class="mono">{{ $motor->jobCard->job_id ?? 'N/A' }}</strong></p>
    </div>
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        @if($motor->jobCard)
        <a href="{{ url('/job-cards/' . $motor->jobCard->id) }}" class="btn-erp btn-erp-primary" style="background: #2563eb;">
            <i class="fa-solid fa-clipboard-list"></i> Open Job Card
        </a>
        @endif
        <button type="button" class="btn-erp btn-erp-secondary" onclick="printBarcodeTag()">
            <i class="fa-solid fa-print"></i> Print Label
        </button>
        @if(auth()->user()->hasPermission('motors.edit'))
        <a href="{{ route('motors.edit', $motor) }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-pen"></i> Correct details
        </a>
        @endif
        @php
            $latestQuotation = $motor->quotations()->latest('id')->first();
        @endphp
        @if($latestQuotation && auth()->user()->hasAnyPermission(['quotations.view', 'quotations.manage']))
        <a href="{{ route('quotations.show', $latestQuotation) }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-file-signature"></i> Quotation ({{ $latestQuotation->quotation_no }})
        </a>
        @elseif($motor->jobCard && auth()->user()->hasPermission('job_cards.update_work'))
        <form method="POST" action="{{ route('job-cards.generate-quotation', $motor->jobCard) }}" style="display: inline;">
            @csrf
            <button type="submit" class="btn-erp btn-erp-secondary">
                <i class="fa-solid fa-file-signature"></i> Quotation
            </button>
        </form>
        @elseif(auth()->user()->hasPermission('quotations.manage'))
        <a href="{{ route('quotations.create', ['motor_id' => $motor->id]) }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-file-signature"></i> Quotation
        </a>
        @endif
        @if(auth()->user()->hasPermission('invoices.manage'))
        <a href="{{ route('invoices.create', ['motor_id' => $motor->id]) }}" class="btn-erp btn-erp-secondary">Invoice</a>
        @endif
        @if($motor->testRecords->isNotEmpty())
        <a href="{{ route('testing.certificate', $motor) }}" target="_blank" class="btn-erp btn-erp-secondary">Test certificate</a>
        @endif
        @if($motor->dispatch)
        <a href="{{ route('dispatch.print', $motor->dispatch) }}" target="_blank" class="btn-erp btn-erp-secondary">Gate pass</a>
        @endif
        @php
            $canMove = in_array(Auth::user()?->role?->name ?? 'admin', ['admin', 'supervisor', 'technician']);
        @endphp
        @if($canMove)
        <a href="{{ url('/motors/movement?barcode=' . $motor->motor_id) }}" class="btn-erp btn-erp-primary">
            <i class="fa-solid fa-arrows-split-up-and-left"></i> Move Stage
        </a>
        @endif
    </div>
</div>

@php $prior = $motor->warrantyPredecessor(); @endphp
@if($prior)
<div class="erp-card" style="border-left:4px solid #d97706;margin-bottom:16px;">
    Repeat failure inside the warranty of <a href="{{ route('motors.show', $prior) }}">{{ $prior->motor_id }}</a>, which runs until {{ $prior->warranty_until?->format('d/m/Y') }}.
</div>
@endif

<!-- Motor Details & Technical Specs Grid -->
<div class="erp-dashboard-split" style="margin-bottom: 24px;">
    <div class="erp-card" style="margin-bottom: 0;">
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-circle-info" style="color: var(--primary);"></i>
                Motor Specifications & Job Information
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; font-size: 0.88rem;">
            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Customer Name</div>
                <div style="font-weight: 700; font-size: 1rem; color: var(--text-primary);">{{ $motor->customer->name ?? '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Customer Serial No.</div>
                <div class="mono" style="font-weight: 600;">{{ $motor->customer_serial_no ?? '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Vendor Number</div>
                <div style="font-weight: 600;">{{ $motor->vendor_number ?: '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Gate Pass Number</div>
                <div style="font-weight: 600;">{{ $motor->gate_pass_number ?: '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Plant / Area</div>
                <div style="font-weight: 600;">{{ $motor->plant_area ?: '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Vendor Code</div>
                <div class="mono" style="font-weight: 600;">{{ $motor->vendor_code ?: '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Work Order Number</div>
                <div style="font-weight: 600;">{{ $motor->work_order_number ?: '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Work Order Date</div>
                <div style="font-weight: 600;">{{ $motor->work_order_date?->format('d/m/Y') ?: '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Gate Pass Date</div>
                <div style="font-weight: 600;">{{ $motor->gate_pass_date?->format('d/m/Y') ?: '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Motor Sr. No.</div>
                <div class="mono" style="font-weight: 600;">{{ $motor->motor_serial_no ?: '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Party Item Code</div>
                <div class="mono" style="font-weight: 600;">{{ $motor->party_item_code ?: '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Bearing Number (DE)</div>
                <div style="font-weight: 600;">{{ $motor->bearing_number ?: '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Bearing Number (NDE)</div>
                <div style="font-weight: 600;">{{ $motor->bearing_number_nde ?: '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Bearing Type</div>
                <div style="font-weight: 600;">{{ $motor->bearing_type ?: '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Insulation Class</div>
                <div style="font-weight: 600;">{{ $motor->insulation_class ?: '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Make & Model</div>
                <div style="font-weight: 600;">{{ $motor->make }} {{ $motor->model }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Power Rating</div>
                <div style="font-weight: 600;">
                    {{ $motor->rating_hp ? "{$motor->rating_hp} HP" : '' }}
                    {{ $motor->rating_kw ? "({$motor->rating_kw} kW)" : '' }}
                    {{ !$motor->rating_hp && !$motor->rating_kw ? '—' : '' }}
                </div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Speed / RPM</div>
                <div style="font-weight: 600;">{{ $motor->rpm ? "{$motor->rpm} RPM" : '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Voltage & Current</div>
                <div style="font-weight: 600;">{{ $motor->voltage ?? '—' }} • {{ $motor->current_rating ?? '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Job Scope</div>
                <div style="font-weight: 600;">{{ $motor->jobTypeLabel() }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Phase / poles / mounting</div>
                <div style="font-weight: 600;">
                    {{ $motor->phase ? $motor->phase.' ph' : '—' }}
                    · {{ $motor->poles ? $motor->poles.' poles' : '—' }}
                    · {{ $motor->frequency ?: '—' }}
                    · {{ $motor->mounting ?: '—' }}
                </div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Promised date</div>
                <div style="font-weight: 600;">{{ $motor->promised_date?->format('d/m/Y') ?: '—' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Warranty</div>
                <div style="font-weight: 600;">{{ $motor->warranty_until?->format('d/m/Y') ?: 'Not set' }}</div>
            </div>

            <div>
                <div style="color: var(--text-muted); font-size: 0.78rem;">Current Bay</div>
                <div style="font-weight: 600;">{{ $motor->location->name ?? 'Unassigned' }}</div>
            </div>
        </div>

        @if($motor->extra_details)
        <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--surface-border-subtle);">
            <div style="color: var(--text-muted); font-size: 0.78rem; margin-bottom: 4px;">Extra Details</div>
            <div style="background: #f8fafc; padding: 10px 14px; border-radius: 8px; font-size: 0.86rem; color: var(--text-secondary);">
                {{ $motor->extra_details }}
            </div>
        </div>
        @endif

        @if($motor->technical_specifications)
        <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--surface-border-subtle);">
            <div style="color: var(--text-muted); font-size: 0.78rem; margin-bottom: 4px;">Technical Specifications</div>
            <div style="background: #f8fafc; padding: 10px 14px; border-radius: 8px; font-size: 0.86rem; color: var(--text-secondary);">
                {{ $motor->technical_specifications }}
            </div>
        </div>
        @endif

        <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--surface-border-subtle);">
            <div style="color: var(--text-muted); font-size: 0.78rem; margin-bottom: 4px;">Initial Complaint & Condition:</div>
            <div style="background: #f8fafc; padding: 10px 14px; border-radius: 8px; font-size: 0.86rem; color: var(--text-secondary);">
                {{ $motor->complaint }}
            </div>
        </div>
        @if($motor->accessories)
        <div style="margin-top: 12px;">
            <div style="color: var(--text-muted); font-size: 0.78rem; margin-bottom: 4px;">Accessories received</div>
            <ul style="margin:0;padding-left:18px;">
                @foreach($motor->accessories as $item)
                    <li>{{ !empty($item['item_code']) ? $item['item_code'].' — ' : '' }}{{ $item['name'] ?? '' }} × {{ $item['quantity'] ?? '1' }} {{ !empty($item['returned']) ? '(returned)' : '' }}</li>
                @endforeach
            </ul>
        </div>
        @endif
        @if($motor->photos)
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;">
            @foreach($motor->photos as $photo)
                <a href="{{ $photo }}" target="_blank"><img src="{{ $photo }}" alt="Nameplate or motor" style="width:110px;height:110px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0;"></a>
            @endforeach
        </div>
        @endif
    </div>

    <!-- Digital Tracking Identifiers Card -->
    <div class="erp-card" style="margin-bottom: 0;">
        <div class="card-header-custom" style="margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid var(--surface-border-subtle);">
            <div class="card-title-custom" style="font-size: 0.95rem;">
                <i class="fa-solid fa-qrcode" style="color: var(--primary);"></i>
                Tracking Identifiers
            </div>
            <span style="font-size: 0.72rem; background: #eff6ff; color: #1d4ed8; font-weight: 700; padding: 3px 8px; border-radius: 999px;">
                Identical Scan
            </span>
        </div>

        <!-- Explanatory Notice -->
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: 3px solid var(--primary); padding: 10px 12px; border-radius: 6px; margin-bottom: 14px; font-size: 0.78rem; color: #475569; line-height: 1.45;">
            <strong style="color: #0f172a;"><i class="fa-solid fa-circle-check" style="color: #059669;"></i> Universal Scan:</strong>
            Scanning <strong>either</strong> code performs the exact same operation — pulling motor details, stage moves, or material issues.
        </div>

        <div style="display: flex; flex-direction: column; gap: 12px;">
            <!-- Section 1: 1D Linear Barcode -->
            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; background: #fff;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <div style="display: flex; align-items: center; gap: 6px; font-size: 0.78rem; font-weight: 700; color: #0f172a;">
                        <i class="fa-solid fa-barcode" style="color: var(--primary);"></i> 1D Linear Barcode
                    </div>
                    <span style="font-size: 0.7rem; color: #64748b; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;">Laser Gun (PC)</span>
                </div>

                <div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 6px; padding: 8px 4px; display: flex; justify-content: center; align-items: center; overflow: hidden; margin-bottom: 8px;">
                    <svg id="motor-barcode-svg" style="max-width: 100%; height: auto;"></svg>
                </div>

                <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="printSingleBarcode()" style="width: 100%; font-size: 0.78rem;">
                    <i class="fa-solid fa-print"></i> Print Barcode
                </button>
            </div>

            <!-- Section 2: 2D QR Code -->
            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; background: #fff;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <div style="display: flex; align-items: center; gap: 6px; font-size: 0.78rem; font-weight: 700; color: #0f172a;">
                        <i class="fa-solid fa-qrcode" style="color: #7c3aed;"></i> 2D QR Code
                    </div>
                    <span style="font-size: 0.7rem; color: #64748b; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;">Phone / Tablet</span>
                </div>

                <div style="display: flex; align-items: center; gap: 14px; background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 6px; padding: 10px 14px; margin-bottom: 8px;">
                    <div id="motor-qrcode" style="flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: #fff; padding: 2px; border: 1px solid #e2e8f0; border-radius: 4px;"></div>
                    <div style="flex: 1; min-width: 0;">
                        <div style="font-size: 0.72rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Motor ID Code</div>
                        <div class="mono" style="font-weight: 800; font-size: 0.92rem; color: #0f172a; word-break: break-all;">{{ $motor->motor_id }}</div>
                        <div style="font-size: 0.72rem; color: #94a3b8; margin-top: 2px;">Omnidirectional 360° scan</div>
                    </div>
                </div>

                <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="printSingleQr()" style="width: 100%; font-size: 0.78rem;">
                    <i class="fa-solid fa-print"></i> Print QR Code
                </button>
            </div>
        </div>

        <!-- Section 3: Combined Workshop Sticker Tag -->
        <div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--surface-border-subtle); text-align: center;">
            <button type="button" class="btn-erp btn-erp-primary btn-erp-sm" onclick="printBarcodeTag()" style="width: 100%; padding: 9px 12px; font-weight: 700; font-size: 0.82rem; box-shadow: var(--shadow-sm);">
                <i class="fa-solid fa-tag"></i> Print Combined Workshop Tag (Both)
            </button>
            <div style="font-size: 0.72rem; color: #94a3b8; margin-top: 6px;">
                Standard adhesive label tag for motor body
            </div>
        </div>
    </div>
</div>

<div class="erp-card">
    <div class="card-header-custom">
        <div class="card-title-custom">
            <i class="fa-solid fa-clock-rotate-left" style="color: var(--primary);"></i>
            Detail Change History
        </div>
    </div>
    <p style="color: var(--text-muted); font-size: 0.82rem; margin: 0 0 12px;">Customer references, nameplate details, and accessories. Each row keeps the previous value, the updated value, when it changed, and who changed it.</p>
    @if($motor->changeHistories->isNotEmpty())
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Date &amp; time</th>
                        <th>User</th>
                        <th>Section</th>
                        <th>Field</th>
                        <th>Previous value</th>
                        <th>Updated value</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($motor->changeHistories as $change)
                        <tr>
                            <td>{{ $change->changed_at?->format('d/m/Y, H:i') }}</td>
                            <td>{{ $change->changedBy->name ?? '—' }}</td>
                            <td>{{ ucfirst($change->section) }}</td>
                            <td>{{ $change->field_name }}</td>
                            <td>{{ $change->previous_value ?: '—' }}</td>
                            <td>{{ $change->updated_value ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p style="color: var(--text-muted); font-size: 0.85rem; padding: 12px 0;">No detail changes recorded yet.</p>
    @endif
</div>

<!-- Material Issued & Consumed for this Motor -->
<div class="erp-card">
    <div class="card-header-custom">
        <div class="card-title-custom">
            <i class="fa-solid fa-boxes-stacked" style="color: var(--warning);"></i>
            Material Consumed for this Motor Job
        </div>
        <a href="{{ url('/materials/issue?barcode=' . ($motor->barcode ?: $motor->motor_id)) }}" class="btn-erp btn-erp-secondary btn-erp-sm">
            <i class="fa-solid fa-plus"></i> Issue Material
        </a>
    </div>

    @if($motor->stockTransactions->count() > 0)
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Transaction ID</th>
                        <th>Type</th>
                        <th>Material</th>
                        <th>Lot Number</th>
                        <th>Quantity</th>
                        <th>Date & Time</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($motor->stockTransactions as $txn)
                        <tr>
                            <td class="mono"><strong>{{ $txn->transaction_id }}</strong></td>
                            <td>
                                <span class="user-badge" style="background: {{ $txn->type === 'issue' ? '#eff6ff' : '#ecfdf5' }}; color: {{ $txn->type === 'issue' ? 'var(--primary)' : 'var(--success)' }};">
                                    {{ ucfirst($txn->type) }}
                                </span>
                            </td>
                            <td>{{ $txn->material->name ?? '—' }}</td>
                            <td class="mono">{{ $txn->lot->lot_number ?? '—' }}</td>
                            <td class="mono" style="font-weight: 700;">
                                {{ abs($txn->quantity) }} {{ $txn->material->unit ?? '' }}
                            </td>
                            <td>{{ $txn->transaction_date->format('d/m/Y, H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p style="color: var(--text-muted); font-size: 0.85rem; padding: 12px 0;">No materials issued to this motor yet.</p>
    @endif
</div>

<!-- Quality Test Records -->
<div class="erp-card">
    <div class="card-header-custom">
        <div class="card-title-custom">
            <i class="fa-solid fa-microscope" style="color: var(--info);"></i>
            Quality Assurance & Testing Log
        </div>
        <a href="{{ url('/testing?barcode=' . ($motor->barcode ?: $motor->motor_id)) }}" class="btn-erp btn-erp-secondary btn-erp-sm">
            <i class="fa-solid fa-plus"></i> Record Test
        </a>
    </div>

    @if($motor->testRecords->count() > 0)
        <div class="table-responsive">
            <table class="erp-table">
                <thead>
                    <tr>
                        <th>Test Date</th>
                        <th>Result</th>
                        <th>IR (MΩ)</th>
                        <th>Winding Res. (Ω)</th>
                        <th>No-Load (A)</th>
                        <th>HV Test</th>
                        <th>Tested By</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($motor->testRecords as $test)
                        <tr>
                            <td>{{ $test->tested_at->format('d/m/Y, H:i') }}</td>
                            <td>
                                <span class="badge-status {{ $test->result === 'pass' ? 'status-FINISHED' : 'status-REWORK' }}">
                                    {{ strtoupper($test->result) }}
                                </span>
                            </td>
                            <td>{{ $test->insulation_resistance ?? '—' }}</td>
                            <td>{{ $test->winding_resistance ?? '—' }}</td>
                            <td>{{ $test->no_load_current ?? '—' }}</td>
                            <td>{{ $test->high_voltage_test ?? '—' }}</td>
                            <td>{{ $test->tester->name ?? '—' }}</td>
                            <td>{{ $test->remarks ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p style="color: var(--text-muted); font-size: 0.85rem; padding: 12px 0;">No quality test records logged yet.</p>
    @endif
</div>

<!-- Movement Timeline -->
<div class="erp-card">
    <div class="card-header-custom">
        <div class="card-title-custom">
            <i class="fa-solid fa-timeline" style="color: var(--purple);"></i>
            Workshop Stage & Location Timeline
        </div>
    </div>

    <div style="display: flex; flex-direction: column; gap: 14px; position: relative; padding-left: 20px;">
        @foreach($motor->movements as $m)
            <div style="position: relative; padding-left: 20px; border-left: 2px solid #cbd5e1;">
                <div style="position: absolute; left: -7px; top: 0; width: 12px; height: 12px; border-radius: 50%; background: var(--primary);"></div>
                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                    <div>
                        <span class="badge-status status-{{ $m->to_status }}">{{ str_replace('_', ' ', $m->to_status) }}</span>
                        @if($m->toLocation)
                            <span style="font-size: 0.85rem; font-weight: 600; margin-left: 8px;">at {{ $m->toLocation->name }}</span>
                        @endif
                    </div>
                    <div style="font-size: 0.78rem; color: var(--text-muted);">{{ $m->moved_at->format('d/m/Y, H:i') }}</div>
                </div>
                @if($m->remarks)
                    <div style="font-size: 0.82rem; color: var(--text-secondary); margin-top: 4px;">{{ $m->remarks }}</div>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const barcodeValue = "{{ $motor->barcode ?: $motor->motor_id }}";
        if (barcodeValue && typeof JsBarcode !== 'undefined') {
            try {
                JsBarcode("#motor-barcode-svg", barcodeValue, {
                    format: "CODE128",
                    lineColor: "#000000",
                    width: 1.6,
                    height: 48,
                    displayValue: true,
                    fontSize: 12,
                    fontOptions: "bold",
                    font: "'JetBrains Mono', monospace",
                    textMargin: 3,
                    margin: 2
                });
            } catch (e) {
                console.error("Barcode generation error:", e);
            }
        }

        const qrContainer = document.getElementById("motor-qrcode");
        if (qrContainer && typeof QRCode !== 'undefined') {
            try {
                qrContainer.innerHTML = '';
                new QRCode(qrContainer, {
                    text: barcodeValue,
                    width: 60,
                    height: 60,
                    colorDark: "#000000",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.M
                });
            } catch (e) {
                console.error("QR Code generation error:", e);
            }
        }
    });

    function printBarcodeTag() {
        const svgElement = document.getElementById('motor-barcode-svg');
        const svgHtml = svgElement ? svgElement.outerHTML : '';

        const qrImg = document.querySelector('#motor-qrcode img');
        const qrCanvas = document.querySelector('#motor-qrcode canvas');
        const qrHtml = qrImg
            ? qrImg.outerHTML
            : (qrCanvas ? '<img src="' + qrCanvas.toDataURL() + '" style="width:72px;height:72px;" />' : '');

        if (!svgHtml && !qrHtml) {
            alert('Barcode / QR code is not ready yet. Please wait a moment and try again.');
            return;
        }

        const printWindow = window.open('', '_blank', 'width=480,height=480');
        if (!printWindow) {
            alert('Please allow popups to print the barcode label.');
            return;
        }

        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="utf-8">
                <title>Barcode Tag - {{ $motor->motor_id }}</title>
                <style>
                    @page {
                        size: auto;
                        margin: 2mm;
                    }
                    * {
                        box-sizing: border-box;
                    }
                    body {
                        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
                        margin: 0;
                        padding: 6px;
                        display: flex;
                        justify-content: center;
                        align-items: center;
                        background: #ffffff;
                        -webkit-print-color-adjust: exact;
                        print-color-adjust: exact;
                    }
                    .tag-wrapper {
                        border: 2px solid #000;
                        padding: 10px 14px;
                        border-radius: 6px;
                        text-align: center;
                        width: 300px;
                        background: #fff;
                    }
                    .header-row {
                        display: flex;
                        justify-content: space-between;
                        align-items: baseline;
                        border-bottom: 1.5px solid #000;
                        padding-bottom: 2px;
                        margin-bottom: 8px;
                    }
                    .company-name {
                        font-size: 13px;
                        font-weight: 900;
                        letter-spacing: 0.5px;
                        color: #000;
                    }
                    .tag-sub {
                        font-size: 8px;
                        font-weight: 700;
                        color: #000;
                        text-transform: uppercase;
                        letter-spacing: 0.05em;
                    }
                    .codes-stack {
                        display: flex;
                        flex-direction: column;
                        align-items: center;
                        margin: 4px 0 8px;
                    }
                    .barcode-block {
                        display: flex;
                        justify-content: center;
                        width: 100%;
                    }
                    .barcode-block svg {
                        max-width: 100%;
                        height: auto;
                    }
                    .codes-gap {
                        height: 14px;
                        width: 100%;
                        border-bottom: 1px dashed #999;
                        margin: 10px 0 12px;
                    }
                    .qr-wrap {
                        display: flex;
                        align-items: center;
                        justify-content: center;
                    }
                    .qr-wrap img, .qr-wrap canvas {
                        width: 72px !important;
                        height: 72px !important;
                        display: block;
                    }
                    .tag-footer {
                        display: flex;
                        justify-content: space-between;
                        align-items: center;
                        font-size: 11px;
                        font-weight: 800;
                        margin-top: 8px;
                        padding-top: 6px;
                        border-top: 1.5px dashed #000;
                    }
                    .meta-row {
                        font-size: 9px;
                        font-weight: 600;
                        color: #222;
                        margin-top: 3px;
                        display: flex;
                        justify-content: space-between;
                        gap: 8px;
                    }
                </style>
            </head>
            <body>
                <div class="tag-wrapper">
                    <div class="header-row">
                        <span class="company-name">KRANTI ENGINEERS</span>
                        <span class="tag-sub">Workshop Tag</span>
                    </div>
                    <div class="codes-stack">
                        ${svgHtml ? `<div class="barcode-block">${svgHtml}</div>` : ''}
                        ${svgHtml && qrHtml ? '<div class="codes-gap"></div>' : ''}
                        ${qrHtml ? `<div class="qr-wrap">${qrHtml}</div>` : ''}
                    </div>
                    <div class="tag-footer">
                        <span style="font-family: monospace;">{{ $motor->motor_id }}</span>
                        <span>{{ \Illuminate\Support\Str::limit($motor->customer->name ?? 'General', 18) }}</span>
                    </div>
                    <div class="meta-row">
                        <span>Inward: {{ $motor->received_date->format('d/m/Y') }}</span>
                        <span>{{ $motor->make }} {{ $motor->rating_hp ? '• ' . $motor->rating_hp . ' HP' : ($motor->rating_kw ? '• ' . $motor->rating_kw . ' kW' : '') }}</span>
                    </div>
                </div>
                <script>
                    window.onload = function() {
                        window.focus();
                        window.print();
                        setTimeout(function() { window.close(); }, 500);
                    };
                <\/script>
            </body>
            </html>
        `);
        printWindow.document.close();
    }

    function printSingleBarcode() {
        const svgElement = document.getElementById('motor-barcode-svg');
        if (!svgElement) return;
        const svgHtml = svgElement.outerHTML;

        const printWindow = window.open('', '_blank', 'width=420,height=300');
        if (!printWindow) { alert('Please allow popups to print.'); return; }
        printWindow.document.write(`
            <!DOCTYPE html><html><head><meta charset="utf-8"><title>Barcode - {{ $motor->motor_id }}</title>
            <style>
                @page { size: auto; margin: 2mm; }
                body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; padding: 10px; margin: 0; background: #fff; }
                .box { border: 2px solid #000; padding: 8px 14px; text-align: center; border-radius: 6px; width: 280px; }
                .title { font-size: 11px; font-weight: 800; letter-spacing: 0.5px; margin-bottom: 4px; }
                .footer { font-size: 10px; font-weight: 700; margin-top: 4px; border-top: 1px dashed #000; padding-top: 3px; display: flex; justify-content: space-between; }
            </style>
            </head><body>
            <div class="box">
                <div class="title">KRANTI ENGINEERS</div>
                ${svgHtml}
                <div class="footer"><span>{{ $motor->motor_id }}</span><span>{{ \Illuminate\Support\Str::limit($motor->customer->name ?? '', 18) }}</span></div>
            </div>
            <script>window.onload = function() { window.focus(); window.print(); setTimeout(() => window.close(), 500); };<\/script>
            </body></html>
        `);
        printWindow.document.close();
    }

    function printSingleQr() {
        const qrImg = document.querySelector('#motor-qrcode img');
        const qrCanvas = document.querySelector('#motor-qrcode canvas');
        const qrHtml = qrImg ? qrImg.outerHTML : (qrCanvas ? '<img src="' + qrCanvas.toDataURL() + '" style="width:110px;height:110px;" />' : '');

        const printWindow = window.open('', '_blank', 'width=380,height=340');
        if (!printWindow) { alert('Please allow popups to print.'); return; }
        printWindow.document.write(`
            <!DOCTYPE html><html><head><meta charset="utf-8"><title>QR Code - {{ $motor->motor_id }}</title>
            <style>
                @page { size: auto; margin: 2mm; }
                body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; padding: 10px; margin: 0; background: #fff; }
                .box { border: 2px solid #000; padding: 10px 14px; text-align: center; border-radius: 6px; width: 220px; }
                .title { font-size: 11px; font-weight: 800; letter-spacing: 0.5px; margin-bottom: 6px; }
                .footer { font-size: 11px; font-weight: 800; margin-top: 6px; border-top: 1px dashed #000; padding-top: 4px; }
                .sub { font-size: 9px; color: #555; margin-top: 2px; }
            </style>
            </head><body>
            <div class="box">
                <div class="title">KRANTI ENGINEERS</div>
                <div style="display:flex; justify-content:center; padding: 4px 0;">${qrHtml}</div>
                <div class="footer">{{ $motor->motor_id }}</div>
                <div class="sub">{{ \Illuminate\Support\Str::limit($motor->customer->name ?? '', 20) }}</div>
            </div>
            <script>window.onload = function() { window.focus(); window.print(); setTimeout(() => window.close(), 500); };<\/script>
            </body></html>
        `);
        printWindow.document.close();
    }
</script>
@endpush
