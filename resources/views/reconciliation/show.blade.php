@extends('layout.app')

@section('title', 'Stock Audit #' . $reconciliation->id)

@section('content')
@php
    $user = Auth::user();
    $canApprove = $user && $user->hasPermission('stock_reconciliation.approve') && $reconciliation->status === 'draft';
    $mismatches = $reconciliation->items->where('is_matched', false);
@endphp

<div class="page-header">
    <div>
        <h1 class="page-title">Stock Audit #{{ $reconciliation->id }}</h1>
        <p class="page-subtitle">
            Date: <strong>{{ $reconciliation->reconciliation_date->format('d/m/Y') }}</strong>
            • Status: <span class="badge-status {{ $reconciliation->status === 'approved' ? 'status-FINISHED' : 'status-REWORK' }}">{{ strtoupper($reconciliation->status) }}</span>
        </p>
    </div>
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="{{ route('stock-reconciliation.index') }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
        @if($canApprove)
        <form action="{{ route('stock-reconciliation.approve', $reconciliation->id) }}" method="POST" onsubmit="return confirm('Approve this audit and apply material stock adjustments?');">
            @csrf
            <button type="submit" class="btn-erp btn-erp-primary" style="background: #059669;">
                <i class="fa-solid fa-check"></i> Approve & Apply Adjustments
            </button>
        </form>
        @endif
    </div>
</div>

<div class="erp-ops-grid" style="grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 20px;">
    <div class="erp-card" style="margin-bottom: 0;">
        <div style="font-size: 0.75rem; color: var(--text-muted);">Performed By</div>
        <div style="font-weight: 700;">{{ $reconciliation->performer->name ?? '—' }}</div>
    </div>
    <div class="erp-card" style="margin-bottom: 0;">
        <div style="font-size: 0.75rem; color: var(--text-muted);">Approved By</div>
        <div style="font-weight: 700;">{{ $reconciliation->approver->name ?? 'Pending approval' }}</div>
        @if($reconciliation->approved_at)
            <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $reconciliation->approved_at->format('d/m/Y, H:i') }}</div>
        @endif
    </div>
    <div class="erp-card" style="margin-bottom: 0;">
        <div style="font-size: 0.75rem; color: var(--text-muted);">Variances</div>
        <div style="font-weight: 700; color: {{ $mismatches->count() ? 'var(--danger)' : 'var(--success)' }};">{{ $mismatches->count() }} mismatch(es)</div>
    </div>
</div>

@if($reconciliation->remarks)
<div class="erp-card">
    <strong>Remarks:</strong> {{ $reconciliation->remarks }}
</div>
@endif

<div class="erp-card">
    <div class="card-header-custom">
        <div class="card-title-custom"><i class="fa-solid fa-boxes-stacked" style="color: var(--warning);"></i> Material Counts</div>
    </div>
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Material</th>
                    <th>Lot</th>
                    <th>System Qty</th>
                    <th>Physical Qty</th>
                    <th>Difference</th>
                    <th>Match</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reconciliation->items->where('item_type', 'material') as $item)
                    <tr>
                        <td>{{ $item->materialLot->material->name ?? '—' }}</td>
                        <td class="mono">{{ $item->materialLot->lot_number ?? '—' }}</td>
                        <td class="mono">{{ number_format($item->system_quantity, 3) }}</td>
                        <td class="mono">{{ number_format($item->physical_quantity, 3) }}</td>
                        <td class="mono" style="font-weight: 700; color: {{ abs($item->difference) >= 0.001 ? 'var(--danger)' : 'var(--success)' }};">
                            {{ $item->difference > 0 ? '+' : '' }}{{ number_format($item->difference, 3) }}
                        </td>
                        <td>{{ $item->is_matched ? '✓' : '✗' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center; color: var(--text-muted);">No material lines.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="erp-card">
    <div class="card-header-custom">
        <div class="card-title-custom"><i class="fa-solid fa-industry" style="color: var(--primary);"></i> Motor Presence Checklist</div>
    </div>
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Motor ID</th>
                    <th>Customer</th>
                    <th>Location</th>
                    <th>Expected</th>
                    <th>Found</th>
                    <th>Result</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reconciliation->items->where('item_type', 'motor') as $item)
                    <tr>
                        <td class="mono"><strong>{{ $item->motor->motor_id ?? '—' }}</strong></td>
                        <td>{{ $item->motor->customer->name ?? '—' }}</td>
                        <td>{{ $item->motor->location->name ?? '—' }}</td>
                        <td>In workshop</td>
                        <td>{{ (float) $item->physical_quantity >= 1 ? 'PRESENT' : 'MISSING' }}</td>
                        <td style="font-weight: 700; color: {{ $item->is_matched ? 'var(--success)' : 'var(--danger)' }};">
                            {{ $item->is_matched ? 'Matched' : 'Investigate' }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center; color: var(--text-muted);">No motor presence lines.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
