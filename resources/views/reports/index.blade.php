@extends('layout.app')

@section('title', 'Workshop Reports & Analytics')

@section('content')
<div class="page-header" style="margin-bottom: 1.5rem;">
    <div>
        <h1 class="page-title">Workshop Reports & Registers</h1>
        <p class="page-subtitle">Real-time inventory balances, copper gauge ledger, technician work logs, aging, and consumption registers</p>
    </div>
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="{{ url('/reports/export') }}?type={{ $reportType }}&from_date={{ $fromDate }}&to_date={{ $toDate }}" class="btn-erp btn-erp-primary" style="background: #059669;">
            <i class="fa-solid fa-file-csv"></i> Export CSV
        </a>
        <a href="{{ url('/reports/pdf') }}?type={{ $reportType }}&from_date={{ $fromDate }}&to_date={{ $toDate }}" class="btn-erp btn-erp-secondary" target="_blank">
            <i class="fa-solid fa-file-pdf"></i> Print / PDF
        </a>
    </div>
</div>

<!-- Report Navigation Tabs -->
<div style="display: flex; gap: 8px; margin-bottom: 20px; flex-wrap: wrap; background: white; padding: 12px; border-radius: 8px; border: 1px solid #e2e8f0;">
    @php
        $reportsList = [
            'motor_stock' => ['icon' => 'fa-industry', 'label' => 'Motor Stock'],
            'copper_stock' => ['icon' => 'fa-ring', 'label' => 'Copper Ledger'],
            'daily_inward' => ['icon' => 'fa-truck-ramp-box', 'label' => 'Daily Inward'],
            'daily_dispatch' => ['icon' => 'fa-truck-fast', 'label' => 'Daily Dispatch'],
            'motor_pending' => ['icon' => 'fa-clock-rotate-left', 'label' => 'Pending & Aging'],
            'material_stock' => ['icon' => 'fa-warehouse', 'label' => 'Material Stock'],
            'motor_consumption' => ['icon' => 'fa-chart-pie', 'label' => 'Net Consumption'],
            'technician_work' => ['icon' => 'fa-user-gear', 'label' => 'Technician Work'],
            'rework_report' => ['icon' => 'fa-rotate-left', 'label' => 'Rework & Failures'],
            'low_stock' => ['icon' => 'fa-triangle-exclamation', 'label' => 'Low Stock Alert'],
            'stock_adjustment' => ['icon' => 'fa-sliders', 'label' => 'Stock Adjustments'],
            'completed_not_dispatched' => ['icon' => 'fa-boxes-packing', 'label' => 'Ready Awaiting Dispatch'],
        ];
    @endphp

    @foreach($reportsList as $key => $meta)
        <a href="{{ url('/reports?type=' . $key) }}" 
           class="btn-erp {{ $reportType === $key ? 'btn-erp-primary' : 'btn-erp-secondary' }}" 
           style="font-size: 0.82rem; padding: 6px 12px;">
            <i class="fa-solid {{ $meta['icon'] }}"></i> {{ $meta['label'] }}
        </a>
    @endforeach
</div>

<!-- Date / Filter Controls where applicable -->
@if(in_array($reportType, ['daily_inward', 'daily_dispatch', 'motor_stock', 'motor_pending']))
<div class="erp-card" style="padding: 14px 20px; margin-bottom: 20px;">
    <form method="GET" action="{{ url('/reports') }}" style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap;">
        <input type="hidden" name="type" value="{{ $reportType }}">
        
        @if(in_array($reportType, ['daily_inward', 'daily_dispatch']))
            <div style="display: flex; align-items: center; gap: 8px;">
                <label style="font-weight: 600; font-size: 0.85rem;">From:</label>
                <input type="date" name="from_date" class="form-control-erp" value="{{ $fromDate }}">
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <label style="font-weight: 600; font-size: 0.85rem;">To:</label>
                <input type="date" name="to_date" class="form-control-erp" value="{{ $toDate }}">
            </div>
        @endif

        @if($reportType === 'motor_stock' && isset($data['customers']))
            <div style="display: flex; align-items: center; gap: 8px;">
                <label style="font-weight: 600; font-size: 0.85rem;">Customer:</label>
                <select name="customer_id" class="form-control-erp" style="width: 220px;">
                    <option value="">All Customers</option>
                    @foreach($data['customers'] as $c)
                        <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <label style="font-weight: 600; font-size: 0.85rem;">Status:</label>
                <select name="status" class="form-control-erp" style="width: 180px;">
                    <option value="">All Statuses</option>
                    <option value="RECEIVED" {{ request('status') === 'RECEIVED' ? 'selected' : '' }}>Received</option>
                    <option value="DISMANTLING" {{ request('status') === 'DISMANTLING' ? 'selected' : '' }}>Dismantling</option>
                    <option value="REWINDING" {{ request('status') === 'REWINDING' ? 'selected' : '' }}>Rewinding</option>
                    <option value="TESTING" {{ request('status') === 'TESTING' ? 'selected' : '' }}>Testing</option>
                    <option value="REWORK" {{ request('status') === 'REWORK' ? 'selected' : '' }}>Rework</option>
                    <option value="FINISHED" {{ request('status') === 'FINISHED' ? 'selected' : '' }}>Finished</option>
                    <option value="READY_FOR_DISPATCH" {{ request('status') === 'READY_FOR_DISPATCH' ? 'selected' : '' }}>Ready for Dispatch</option>
                </select>
            </div>
        @endif

        @if($reportType === 'motor_pending')
            <div style="display: flex; align-items: center; gap: 8px;">
                <label style="font-weight: 600; font-size: 0.85rem;">Stage:</label>
                <select name="stage" class="form-control-erp" style="width: 200px;">
                    <option value="">All Active Stages</option>
                    <option value="RECEIVED" {{ request('stage') === 'RECEIVED' ? 'selected' : '' }}>Received</option>
                    <option value="INSPECTION" {{ request('stage') === 'INSPECTION' ? 'selected' : '' }}>Inspection</option>
                    <option value="DISMANTLING" {{ request('stage') === 'DISMANTLING' ? 'selected' : '' }}>Dismantling</option>
                    <option value="REWINDING" {{ request('stage') === 'REWINDING' ? 'selected' : '' }}>Rewinding</option>
                    <option value="MECHANICAL_REPAIR" {{ request('stage') === 'MECHANICAL_REPAIR' ? 'selected' : '' }}>Mechanical Repair</option>
                    <option value="TESTING" {{ request('stage') === 'TESTING' ? 'selected' : '' }}>Testing</option>
                    <option value="REWORK" {{ request('stage') === 'REWORK' ? 'selected' : '' }}>Rework</option>
                </select>
            </div>
        @endif

        <button type="submit" class="btn-erp btn-erp-primary btn-erp-sm">
            <i class="fa-solid fa-filter"></i> Apply Filter
        </button>
    </form>
</div>
@endif

<div class="erp-card">
    <!-- 1. Motor Stock -->
    @if($reportType === 'motor_stock')
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-industry" style="color: var(--primary);"></i>
                Active Motor Stock in Workshop ({{ count($data['motors']) }})
            </div>
        </div>
        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Motor ID & Barcode</th>
                        <th>Customer</th>
                        <th>Make / Specs</th>
                        <th>Job Type</th>
                        <th>Status</th>
                        <th>Bay Location</th>
                        <th>Days in Workshop</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['motors'] as $m)
                        <tr>
                            <td>
                                <a href="{{ url('/motors/' . $m->id) }}" style="font-weight: 700; color: inherit; text-decoration: none;">
                                    {{ $m->motor_id }}
                                </a>
                                <div style="font-size: 0.75rem; color: #64748b; font-family: monospace;">{{ $m->barcode }}</div>
                            </td>
                            <td>{{ $m->customer->name ?? '—' }}</td>
                            <td>
                                <div>{{ $m->make }} {{ $m->model }}</div>
                                <div style="font-size: 0.8rem; color: #64748b;">
                                    {{ $m->rating_hp ? $m->rating_hp . ' HP' : '' }} {{ $m->rating_kw ? '(' . $m->rating_kw . ' kW)' : '' }}
                                </div>
                            </td>
                            <td>{{ ucfirst($m->job_type) }}</td>
                            <td>
                                <span class="badge-status status-{{ $m->status }}">{{ str_replace('_', ' ', $m->status) }}</span>
                            </td>
                            <td>{{ $m->location->name ?? 'Unassigned' }}</td>
                            <td class="mono" style="font-weight: 600;">
                                {{ (int) now()->diffInDays($m->received_date) }} days
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align: center; padding: 24px;">No motors in workshop matching filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    <!-- 2. Copper Stock Ledger by SWG -->
    @elseif($reportType === 'copper_stock')
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-ring" style="color: #b45309;"></i>
                Copper Wire Stock Position & Ledger by SWG
            </div>
        </div>
        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>SWG / Gauge</th>
                        <th>Diameter</th>
                        <th>Item Description</th>
                        <th style="text-align: right;">Total Inward (kg)</th>
                        <th style="text-align: right;">Total Issued (kg)</th>
                        <th style="text-align: right;">Total Returned (kg)</th>
                        <th style="text-align: right;">Current Stock (kg)</th>
                        <th style="text-align: right;">Reorder Level</th>
                        <th>Health</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($data['copper'] as $cop)
                        <tr>
                            <td class="mono" style="font-weight: 800; font-size: 1rem; color: #b45309;">SWG {{ $cop['swg_gauge'] }}</td>
                            <td class="mono">{{ $cop['diameter'] }} mm</td>
                            <td><strong>{{ $cop['name'] }}</strong></td>
                            <td class="mono" style="text-align: right; color: #059669; font-weight: 600;">+{{ number_format($cop['inward_total'], 3) }}</td>
                            <td class="mono" style="text-align: right; color: #dc2626; font-weight: 600;">-{{ number_format($cop['issued_total'], 3) }}</td>
                            <td class="mono" style="text-align: right; color: #2563eb; font-weight: 600;">+{{ number_format($cop['returned_total'], 3) }}</td>
                            <td class="mono" style="text-align: right; font-weight: 800; font-size: 1.05rem;">{{ number_format($cop['current_stock'], 3) }}</td>
                            <td class="mono" style="text-align: right; color: #64748b;">{{ number_format($cop['reorder_level'], 3) }}</td>
                            <td>
                                <span class="badge {{ $cop['status'] === 'LOW STOCK' ? 'badge-danger' : 'badge-success' }}" style="padding: 4px 8px; font-size: 0.75rem;">
                                    {{ $cop['status'] }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

    <!-- 3. Daily Inward Register -->
    @elseif($reportType === 'daily_inward')
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-truck-ramp-box" style="color: var(--primary);"></i>
                Daily Inward Register ({{ count($data['motors']) }} Motors, {{ count($data['materials']) }} Material Lots)
            </div>
        </div>
        <h4 style="margin: 12px 0; color: #1e293b;">Motors Received</h4>
        <div class="table-responsive" style="margin-bottom: 24px;">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Motor ID</th>
                        <th>Customer</th>
                        <th>Make & Specs</th>
                        <th>Job Type</th>
                        <th>Receiver</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['motors'] as $m)
                        <tr>
                            <td>{{ $m->received_date?->format('d/m/Y, h:i A') }}</td>
                            <td class="mono"><strong><a href="{{ url('/motors/' . $m->id) }}">{{ $m->motor_id }}</a></strong></td>
                            <td>{{ $m->customer?->name }}</td>
                            <td>{{ $m->make }} {{ $m->model }} ({{ $m->rating_hp }} HP)</td>
                            <td>{{ ucfirst($m->job_type) }}</td>
                            <td>{{ $m->receiver?->name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align: center; color: #64748b;">No motors received in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h4 style="margin: 12px 0; color: #1e293b;">Material & Copper Lots Inwarded</h4>
        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Inward Date</th>
                        <th>Lot Number</th>
                        <th>Material</th>
                        <th>Supplier</th>
                        <th>Opening Qty</th>
                        <th>Purchase Ref</th>
                        <th>Received By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['materials'] as $l)
                        <tr>
                            <td>{{ $l->inward_date?->format('d/m/Y, h:i A') }}</td>
                            <td class="mono"><strong>{{ $l->lot_number }}</strong></td>
                            <td>{{ $l->material?->name }}</td>
                            <td>{{ $l->supplier?->name ?? 'Direct' }}</td>
                            <td class="mono" style="font-weight: 700;">{{ number_format($l->opening_weight, 3) }} {{ $l->material?->unit }}</td>
                            <td>{{ $l->purchase_reference ?? '—' }}</td>
                            <td>{{ $l->receiver?->name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align: center; color: #64748b;">No material lots inwarded in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    <!-- 4. Daily Dispatch Register -->
    @elseif($reportType === 'daily_dispatch')
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-truck-fast" style="color: var(--primary);"></i>
                Daily Outward Dispatch Register ({{ count($data['dispatches']) }})
            </div>
        </div>
        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Dispatch Date</th>
                        <th>Dispatch ID</th>
                        <th>Motor ID</th>
                        <th>Customer</th>
                        <th>Make & Specs</th>
                        <th>Challan No</th>
                        <th>Transporter</th>
                        <th>Dispatched By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['dispatches'] as $d)
                        <tr>
                            <td>{{ $d->dispatched_at?->format('d/m/Y, h:i A') }}</td>
                            <td class="mono"><strong>{{ $d->dispatch_id }}</strong></td>
                            <td class="mono"><a href="{{ url('/motors/' . ($d->motor_id ?? '')) }}">{{ $d->motor?->motor_id }}</a></td>
                            <td>{{ $d->customer?->name }}</td>
                            <td>{{ $d->motor?->make }} ({{ $d->motor?->rating_hp }} HP)</td>
                            <td><strong>{{ $d->challan_number ?? '—' }}</strong></td>
                            <td>{{ $d->transporter ?? 'Self' }} {{ $d->vehicle_number ? "({$d->vehicle_number})" : '' }}</td>
                            <td>{{ $d->dispatcher?->name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" style="text-align: center; padding: 24px;">No dispatches in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    <!-- 5. Motor Pending by Stage & Aging -->
    @elseif($reportType === 'motor_pending')
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-clock-rotate-left" style="color: #ea580c;"></i>
                Pending Motors by Stage & Workshop Aging
            </div>
        </div>
        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Motor ID</th>
                        <th>Job ID</th>
                        <th>Customer</th>
                        <th>Make & Specs</th>
                        <th>Current Stage</th>
                        <th>Bay Location</th>
                        <th>Inward Date</th>
                        <th>Days in Workshop</th>
                        <th>Aging Urgency</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['motors'] as $m)
                        @php
                            $days = (int) now()->diffInDays($m->received_date);
                            $missedPromise = $m->promised_date && $m->promised_date->lt(today());
                            $urgencyColor = $missedPromise || $days > 14 ? '#dc2626' : ($days > 7 ? '#d97706' : '#059669');
                            $urgencyText = $missedPromise
                                ? 'MISSED PROMISE '.$m->promised_date->format('d/m/Y')
                                : ($days > 14 ? 'OVERDUE (>14d)' : ($days > 7 ? 'CAUTION (>7d)' : 'NORMAL'));
                        @endphp
                        <tr>
                            <td class="mono"><strong><a href="{{ url('/motors/' . $m->id) }}">{{ $m->motor_id }}</a></strong></td>
                            <td class="mono"><a href="{{ url('/job-cards/' . ($m->jobCard?->id ?? '')) }}">{{ $m->jobCard?->job_id ?? '—' }}</a></td>
                            <td>{{ $m->customer?->name }}</td>
                            <td>{{ $m->make }} {{ $m->model }} ({{ $m->rating_hp }} HP)</td>
                            <td><span class="badge-status status-{{ $m->status }}">{{ str_replace('_', ' ', $m->status) }}</span></td>
                            <td>{{ $m->location?->name ?? 'Unassigned' }}</td>
                            <td>{{ $m->received_date?->format('d/m/Y') }}</td>
                            <td class="mono" style="font-weight: 700;">{{ $days }} days</td>
                            <td>
                                <span style="background: {{ $urgencyColor }}15; color: {{ $urgencyColor }}; border: 1px solid {{ $urgencyColor }}40; padding: 4px 8px; border-radius: 4px; font-weight: 700; font-size: 0.75rem;">
                                    {{ $urgencyText }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" style="text-align: center; padding: 24px;">No pending motors in workshop.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    <!-- 6. Complete Material Stock -->
    @elseif($reportType === 'material_stock')
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-warehouse" style="color: var(--primary);"></i>
                Comprehensive Material & Consumable Inventory
            </div>
        </div>
        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Material Name</th>
                        <th>Category</th>
                        <th>SWG / Specs</th>
                        <th style="text-align: right;">Current Stock</th>
                        <th>Unit</th>
                        <th style="text-align: right;">Reorder Level</th>
                        <th style="text-align: right;">Deficit</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($data['materials'] as $mat)
                        <tr>
                            <td><strong>{{ $mat->name }}</strong></td>
                            <td><span class="badge badge-secondary" style="text-transform: uppercase;">{{ $mat->category }}</span></td>
                            <td>{{ $mat->swg_gauge ? 'SWG ' . $mat->swg_gauge : ($mat->specification ?? '—') }}</td>
                            <td class="mono" style="text-align: right; font-weight: 700;">{{ number_format($mat->current_stock, 3) }}</td>
                            <td>{{ $mat->unit }}</td>
                            <td class="mono" style="text-align: right; color: #64748b;">{{ number_format($mat->reorder_level, 3) }}</td>
                            <td class="mono" style="text-align: right; color: {{ $mat->deficit > 0 ? '#dc2626' : '#64748b' }}; font-weight: 600;">
                                {{ $mat->deficit > 0 ? number_format($mat->deficit, 3) : '—' }}
                            </td>
                            <td>
                                <span class="badge {{ $mat->health === 'LOW' ? 'badge-danger' : 'badge-success' }}">
                                    {{ $mat->health === 'LOW' ? 'LOW STOCK' : 'IN STOCK' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

    <!-- 7. Motor-Wise Net Consumption -->
    @elseif(in_array($reportType, ['motor_consumption', 'material_consumption'], true))
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-chart-pie" style="color: var(--primary);"></i>
                Motor-Wise Net Consumption Register
            </div>
        </div>
        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Motor ID</th>
                        <th>Job ID</th>
                        <th>Customer</th>
                        <th>Material Name</th>
                        <th>SWG</th>
                        <th>Lot No</th>
                        <th style="text-align: right;">Issued Qty</th>
                        <th style="text-align: right;">Returned Qty</th>
                        <th style="text-align: right;">Net Consumed</th>
                        <th>Unit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['rows'] as $r)
                        <tr>
                            <td class="mono"><strong>{{ $r['motor_id'] }}</strong></td>
                            <td class="mono">{{ $r['job_id'] }}</td>
                            <td>{{ $r['customer'] }}</td>
                            <td>{{ $r['material'] }}</td>
                            <td>{{ $r['swg'] }}</td>
                            <td class="mono">{{ $r['lot'] }}</td>
                            <td class="mono" style="text-align: right; color: #0284c7; font-weight: 600;">{{ number_format($r['issued'], 3) }}</td>
                            <td class="mono" style="text-align: right; color: #10b981; font-weight: 600;">{{ number_format($r['returned'], 3) }}</td>
                            <td class="mono" style="text-align: right; font-weight: 800; font-size: 1rem; color: #0f172a;">
                                {{ number_format($r['consumed'], 3) }}
                            </td>
                            <td>{{ $r['unit'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" style="text-align: center; padding: 24px;">No material consumption records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    <!-- 8. Technician Work Progress -->
    @elseif($reportType === 'technician_work')
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-user-gear" style="color: var(--primary);"></i>
                Technician Work Progress & Stage Activities
            </div>
        </div>
        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Technician</th>
                        <th>Process Stage</th>
                        <th>Motor ID</th>
                        <th>Job Card</th>
                        <th>Customer</th>
                        <th>Status</th>
                        <th>Started At</th>
                        <th>Completed At</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['activities'] as $act)
                        <tr>
                            <td><strong>{{ $act->technician?->name ?? 'Unassigned' }}</strong></td>
                            <td><span class="badge badge-info">{{ $act->process?->name }}</span></td>
                            <td class="mono"><a href="{{ url('/motors/' . ($act->jobCard?->motor_id ?? '')) }}">{{ $act->jobCard?->motor?->motor_id }}</a></td>
                            <td class="mono"><a href="{{ url('/job-cards/' . ($act->job_card_id ?? '')) }}">{{ $act->jobCard?->job_id }}</a></td>
                            <td>{{ $act->jobCard?->motor?->customer?->name }}</td>
                            <td>
                                <span class="badge {{ $act->status === 'completed' ? 'badge-success' : 'badge-warning' }}" style="text-transform: uppercase;">
                                    {{ $act->status }}
                                </span>
                            </td>
                            <td>{{ $act->started_at?->format('d/m/Y, h:i A') ?? '—' }}</td>
                            <td>{{ $act->completed_at?->format('d/m/Y, h:i A') ?? '—' }}</td>
                            <td>{{ $act->remarks ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" style="text-align: center; padding: 24px;">No process stage logs recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top: 16px;">
            {{ $data['activities']->links() }}
        </div>

    <!-- 9. Rework & Quality Failures -->
    @elseif($reportType === 'rework_report')
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-rotate-left" style="color: #dc2626;"></i>
                Rework Motors & Testing Failures
            </div>
        </div>
        <h4 style="margin: 12px 0; color: #dc2626;">Motors Currently in REWORK Status</h4>
        <div class="table-responsive" style="margin-bottom: 24px;">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Motor ID</th>
                        <th>Customer</th>
                        <th>Make & Specs</th>
                        <th>Current Location</th>
                        <th>Job Card</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['rework_motors'] as $rm)
                        <tr>
                            <td class="mono"><strong><a href="{{ url('/motors/' . $rm->id) }}">{{ $rm->motor_id }}</a></strong></td>
                            <td>{{ $rm->customer?->name }}</td>
                            <td>{{ $rm->make }} {{ $rm->model }} ({{ $rm->rating_hp }} HP)</td>
                            <td>{{ $rm->location?->name ?? 'Rework Bay' }}</td>
                            <td class="mono">{{ $rm->jobCard?->job_id }}</td>
                            <td>
                                <a href="{{ url('/job-cards/' . ($rm->jobCard?->id ?? '')) }}" class="btn-erp btn-erp-primary btn-erp-sm">
                                    Open Job Card
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align: center; color: #64748b;">No motors currently in Rework status.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h4 style="margin: 12px 0; color: #1e293b;">Failed Quality Test Records</h4>
        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Test Date</th>
                        <th>Motor ID</th>
                        <th>Customer</th>
                        <th>Result</th>
                        <th>Insulation Res.</th>
                        <th>Winding Res.</th>
                        <th>Tester</th>
                        <th>Failure Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['test_failures'] as $tf)
                        <tr>
                            <td>{{ $tf->tested_at?->format('d/m/Y, h:i A') }}</td>
                            <td class="mono"><a href="{{ url('/motors/' . $tf->motor_id) }}">{{ $tf->motor?->motor_id }}</a></td>
                            <td>{{ $tf->motor?->customer?->name }}</td>
                            <td><span class="badge badge-danger" style="text-transform: uppercase;">{{ $tf->result }}</span></td>
                            <td>{{ $tf->insulation_resistance ?? '—' }}</td>
                            <td>{{ $tf->winding_resistance ?? '—' }}</td>
                            <td>{{ $tf->tester?->name }}</td>
                            <td>{{ $tf->remarks ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" style="text-align: center; color: #64748b;">No test failures logged.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    <!-- 10. Low Stock Alerts -->
    @elseif($reportType === 'low_stock')
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-triangle-exclamation" style="color: #dc2626;"></i>
                Materials Below Minimum Reorder Level
            </div>
        </div>
        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Material Name</th>
                        <th>Category</th>
                        <th>SWG / Specification</th>
                        <th style="text-align: right;">Current Stock</th>
                        <th>Unit</th>
                        <th style="text-align: right;">Minimum Reorder Level</th>
                        <th style="text-align: right;">Deficit Quantity</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['low_materials'] as $lm)
                        <tr>
                            <td><strong>{{ $lm->name }}</strong></td>
                            <td><span class="badge badge-secondary" style="text-transform: uppercase;">{{ $lm->category }}</span></td>
                            <td>{{ $lm->swg_gauge ? 'SWG ' . $lm->swg_gauge : ($lm->specification ?? '—') }}</td>
                            <td class="mono" style="text-align: right; font-weight: 700; color: #dc2626;">{{ number_format($lm->current_stock, 3) }}</td>
                            <td>{{ $lm->unit }}</td>
                            <td class="mono" style="text-align: right;">{{ number_format($lm->reorder_level, 3) }}</td>
                            <td class="mono" style="text-align: right; font-weight: 700; color: #dc2626;">-{{ number_format($lm->deficit, 3) }}</td>
                            <td>
                                <a href="{{ url('/materials/inward') }}" class="btn-erp btn-erp-primary btn-erp-sm">
                                    <i class="fa-solid fa-plus"></i> Inward Stock
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" style="text-align: center; padding: 24px; color: #059669; font-weight: 600;">All materials are adequately stocked above reorder levels!</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    <!-- 11. Stock Adjustments & Scraps -->
    @elseif($reportType === 'stock_adjustment')
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-sliders" style="color: var(--primary);"></i>
                Stock Adjustments & Write-Off Audit Register 
            </div>
        </div>
        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Txn ID</th>
                        <th>Type</th>
                        <th>Material</th>
                        <th>Lot Number</th>
                        <th style="text-align: right;">Quantity</th>
                        <th>Reason Code</th>
                        <th>Approved By</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['adjustments'] as $adj)
                        <tr>
                            <td>{{ $adj->transaction_date?->format('d/m/Y, h:i A') }}</td>
                            <td class="mono"><code>{{ $adj->transaction_id }}</code></td>
                            <td><span class="badge {{ $adj->type === 'scrap' ? 'badge-danger' : 'badge-warning' }}" style="text-transform: uppercase;">{{ $adj->type }}</span></td>
                            <td>{{ $adj->material?->name }}</td>
                            <td class="mono">{{ $adj->lot?->lot_number }}</td>
                            <td class="mono" style="text-align: right; font-weight: 700; color: {{ $adj->quantity < 0 ? '#dc2626' : '#059669' }};">
                                {{ $adj->quantity > 0 ? '+' : '' }}{{ number_format($adj->quantity, 3) }} {{ $adj->material?->unit }}
                            </td>
                            <td><strong>{{ $adj->reason?->description ?? '—' }}</strong></td>
                            <td>{{ $adj->approver?->name ?? 'Supervisor' }}</td>
                            <td>{{ $adj->remarks }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" style="text-align: center; padding: 24px;">No stock adjustments or scrap write-offs recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top: 16px;">
            {{ $data['adjustments']->links() }}
        </div>

    <!-- 12. Completed / Ready Awaiting Dispatch -->
    @elseif($reportType === 'completed_not_dispatched')
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-boxes-packing" style="color: #059669;"></i>
                Completed / Ready Motors Awaiting Dispatch
            </div>
        </div>
        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Motor ID</th>
                        <th>Job Card</th>
                        <th>Customer</th>
                        <th>Customer Contact</th>
                        <th>Make & Specs</th>
                        <th>Status</th>
                        <th>Store Location</th>
                        <th>Waiting Time</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['motors'] as $m)
                        <tr>
                            <td class="mono"><strong><a href="{{ url('/motors/' . $m->id) }}">{{ $m->motor_id }}</a></strong></td>
                            <td class="mono"><a href="{{ url('/job-cards/' . ($m->jobCard?->id ?? '')) }}">{{ $m->jobCard?->job_id ?? '—' }}</a></td>
                            <td><strong>{{ $m->customer?->name }}</strong></td>
                            <td>{{ $m->customer?->phone ?? '—' }}</td>
                            <td>{{ $m->make }} {{ $m->model }} ({{ $m->rating_hp }} HP)</td>
                            <td><span class="badge-status status-{{ $m->status }}">{{ str_replace('_', ' ', $m->status) }}</span></td>
                            <td>{{ $m->location?->name ?? 'Finished Store' }}</td>
                            <td class="mono" style="font-weight: 600;">{{ (int) now()->diffInDays($m->updated_at) }} days</td>
                            <td>
                                <a href="{{ url('/dispatch') }}?motor_id={{ $m->id }}" class="btn-erp btn-erp-primary btn-erp-sm">
                                    <i class="fa-solid fa-truck-fast"></i> Outward Dispatch
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" style="text-align: center; padding: 24px;">No completed motors awaiting dispatch.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
