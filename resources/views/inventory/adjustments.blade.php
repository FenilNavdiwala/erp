@extends('layout.app')

@section('title', 'Stock Adjustments')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Stock Adjustments & Scrap Management</h1>
        <p class="page-subtitle">Authorized stock corrections, manual write-offs, and burnt copper scrap logging</p>
    </div>
    <div>
        <button type="button" class="btn-erp btn-erp-primary" onclick="openModal('adjustment-modal')">
            <i class="fa-solid fa-plus"></i> Record Adjustment / Scrap
        </button>
    </div>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Txn ID</th>
                        <th>Type</th>
                        <th>Material</th>
                        <th>Lot Number</th>
                        <th>Adjustment Qty</th>
                        <th>Balance After</th>
                        <th>Reason</th>
                        <th>Authorized By</th>
                        <th>Date</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($adjustments as $adj)
                    <tr style="{{ $adj->is_cancelled ? 'opacity:0.55;' : '' }}">
                        <td class="mono"><strong>{{ $adj->transaction_id }}</strong></td>
                        <td>
                            <span class="user-badge" style="background: {{ $adj->type === 'scrap' ? '#fef2f2' : '#fffbeb' }}; color: {{ $adj->type === 'scrap' ? 'var(--danger)' : 'var(--warning)' }};">
                                {{ strtoupper($adj->type) }}{{ $adj->is_cancelled ? ' / CXL' : '' }}
                            </span>
                        </td>
                        <td>{{ $adj->material->name ?? '—' }}</td>
                        <td class="mono">{{ $adj->lot->lot_number ?? '—' }}</td>
                        <td class="mono" style="font-weight: 700; color: {{ $adj->quantity < 0 ? 'var(--danger)' : 'var(--success)' }};">
                            {{ $adj->quantity > 0 ? '+' : '' }}{{ number_format($adj->quantity, 3) }} {{ $adj->material->unit ?? '' }}
                        </td>
                        <td class="mono">{{ number_format($adj->balance_after, 3) }}</td>
                        <td>{{ $adj->reason->description ?? $adj->remarks }}</td>
                        <td>{{ $adj->approver->name ?? 'Admin' }}</td>
                        <td>{{ $adj->transaction_date->format('d/m/Y, H:i') }}</td>
                        <td>
                            @if(!$adj->is_cancelled)
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="cancelAdjTxn({{ $adj->id }}, '{{ $adj->transaction_id }}')">
                                <i class="fa-solid fa-ban"></i>
                            </button>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $adjustments->links() }}
    </div>
</div>

<!-- Modal -->
<div class="erp-modal-backdrop" id="adjustment-modal">
    <div class="erp-modal">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title">Record Stock Adjustment</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('adjustment-modal')">&times;</button>
        </div>
        <form action="{{ route('stock-adjustments.store') }}" method="POST">
            @csrf
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="material_lot_id">Select Material Lot</label>
                    <select name="material_lot_id" id="material_lot_id" class="form-control-erp" required>
                        @foreach($lots as $lot)
                            <option value="{{ $lot->id }}">
                                {{ $lot->lot_number }} — {{ $lot->material->name }} (Current: {{ $lot->current_weight }} {{ $lot->material->unit }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label required" for="type">Adjustment Type</label>
                        <select name="type" id="type" class="form-control-erp" required>
                            <option value="adjustment">Stock Adjustment (Variance)</option>
                            <option value="scrap">Material Scrap</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label required" for="quantity">Adjustment Delta (+/- Qty)</label>
                        <input type="number" step="0.001" name="quantity" id="quantity" class="form-control-erp" required placeholder="-1.500 or +2.000">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label required" for="reason_id">Controlled Reason</label>
                    <div style="display: flex; gap: 0; align-items: stretch; width: 100%;">
                        <div style="flex: 1; min-width: 0;">
                            <select name="reason_id" id="reason_id" class="form-control-erp" required>
                                @foreach($reasons as $r)
                                    <option value="{{ $r->id }}">[{{ ucfirst($r->type) }}] {{ $r->description }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if(auth()->user()->hasPermission('reasons.add'))
                        <button type="button" class="btn-erp btn-erp-primary" onclick="openQuickReasonModal('quick-reason-modal', 'adjustment')" title="Add Reason" style="width: 44px; min-width: 44px; height: 44px; padding: 0;">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                        @endif
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label required" for="remarks">Audit Remarks</label>
                    <textarea name="remarks" id="remarks" class="form-control-erp" rows="2" required placeholder="Reason for inventory correction..."></textarea>
                </div>
            </div>

            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('adjustment-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary">Confirm Adjustment</button>
            </div>
        </form>
    </div>
</div>
@include('partials.quick-add-reason', [
    'selectId' => 'reason_id',
    'modalId' => 'quick-reason-modal',
    'defaultType' => 'adjustment',
    'allowedTypes' => ['adjustment', 'scrap'],
])
@endsection

@push('scripts')
<script>
async function cancelAdjTxn(id, txnId) {
    const reason = prompt('Cancel adjustment ' + txnId + '?\nEnter reason (history is preserved):');
    if (reason === null) return;
    if (!reason.trim()) {
        showToast('Cancellation reason is required.', 'error');
        return;
    }
    try {
        const res = await fetch(`${APP_URL}/stock-transactions/${id}/cancel`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ cancellation_reason: reason.trim() })
        });
        const data = await res.json();
        if (res.ok) {
            showToast(data.message || 'Cancelled');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(data.message || 'Cancel failed', 'error');
        }
    } catch (e) {
        showToast('Network error', 'error');
    }
}
</script>
@endpush
