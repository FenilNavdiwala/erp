@extends('layout.app')

@section('title', 'Motor Registry')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Motor Registry & Job Tracking</h1>
        <p class="page-subtitle">Track all motors currently inside the workshop or serviced historically</p>
    </div>
    @php
        $canInward = in_array(Auth::user()?->role?->name ?? 'admin', ['admin', 'supervisor', 'storekeeper']);
    @endphp
    @if($canInward)
    <div style="display: flex; gap: 10px;">
        <a href="{{ url('/motors/inward') }}" class="btn-erp btn-erp-primary">
            <i class="fa-solid fa-plus"></i> Inward New Motor
        </a>
    </div>
    @endif
</div>

<div class="erp-card">
    <!-- Filter bar -->
    <form method="GET" action="{{ url('/motors') }}" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap;">
        <div style="width: 200px;">
            <select name="status" class="form-control-erp">
                <option value="">All Statuses</option>
                <option value="RECEIVED" {{ request('status') === 'RECEIVED' ? 'selected' : '' }}>Received</option>
                <option value="INSPECTION" {{ request('status') === 'INSPECTION' ? 'selected' : '' }}>Inspection</option>
                <option value="DISMANTLING" {{ request('status') === 'DISMANTLING' ? 'selected' : '' }}>Dismantling</option>
                <option value="REWINDING" {{ request('status') === 'REWINDING' ? 'selected' : '' }}>Rewinding</option>
                <option value="MECHANICAL_REPAIR" {{ request('status') === 'MECHANICAL_REPAIR' ? 'selected' : '' }}>Mechanical Repair</option>
                <option value="TESTING" {{ request('status') === 'TESTING' ? 'selected' : '' }}>Testing</option>
                <option value="REWORK" {{ request('status') === 'REWORK' ? 'selected' : '' }}>Rework</option>
                <option value="FINISHED" {{ request('status') === 'FINISHED' ? 'selected' : '' }}>Finished</option>
                <option value="READY_FOR_DISPATCH" {{ request('status') === 'READY_FOR_DISPATCH' ? 'selected' : '' }}>Ready for Dispatch</option>
                <option value="DISPATCHED" {{ request('status') === 'DISPATCHED' ? 'selected' : '' }}>Dispatched</option>
            </select>
        </div>
        <div style="width: 200px;">
            <select name="customer_id" class="form-control-erp">
                <option value="">All Customers</option>
                @foreach($customers as $c)
                    <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        @if(request()->hasAny(['status', 'customer_id']))
            <a href="{{ url('/motors') }}" class="btn-erp btn-erp-secondary">Reset</a>
        @endif
    </form>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Motor ID & Barcode</th>
                    <th>Customer Name</th>
                    <th>Make & Specs</th>
                    <th>Job Type</th>
                    <th>Current Stage</th>
                    <th>Bay Location</th>
                    <th>Received Date</th>
                    <th style="text-align: right; width: 90px; white-space: nowrap;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($motors as $motor)
                    <tr>
                        <td>
                            <div class="mono" style="font-weight: 700; color: var(--primary);">{{ $motor->motor_id }}</div>
                            <div class="mono" style="font-size: 0.72rem; color: var(--text-muted);">{{ $motor->barcode }}</div>
                        </td>
                        <td>
                            <div style="font-weight: 600;">{{ $motor->customer->name ?? '—' }}</div>
                            @if($motor->customer_serial_no)
                                <div style="font-size: 0.72rem; color: var(--text-muted);">SN: {{ $motor->customer_serial_no }}</div>
                            @endif
                        </td>
                        <td>
                            <div>{{ $motor->make }} {{ $motor->model }}</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted);">
                                {{ $motor->rating_hp ? "{$motor->rating_hp} HP" : ($motor->rating_kw ? "{$motor->rating_kw} kW" : '') }}
                                {{ $motor->rpm ? "• {$motor->rpm} RPM" : '' }}
                            </div>
                        </td>
                        <td>
                            <span class="user-badge" style="background: #f1f5f9; color: var(--text-secondary);">
                                {{ $motor->jobTypeLabel() }}
                            </span>
                        </td>
                        <td>
                            <span class="badge-status status-{{ $motor->status }}">
                                {{ str_replace('_', ' ', $motor->status) }}
                            </span>
                        </td>
                        <td>{{ $motor->location->name ?? 'Receiving Area' }}</td>
                        <td>{{ $motor->received_date->format('d/m/Y') }}</td>
                        <td style="text-align: right; white-space: nowrap;">
                            <a href="{{ url('/motors/' . $motor->id) }}" class="btn-erp btn-erp-secondary btn-erp-sm">
                                <i class="fa-regular fa-eye"></i> View
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $motors->links() }}
    </div>
</div>
@endsection
