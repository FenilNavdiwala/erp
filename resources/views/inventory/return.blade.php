@extends('layout.app')

@section('title', 'Material Return')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Material Return from Job</h1>
        <p class="page-subtitle">Return unused copper wire spool remainder or surplus insulation back to stock balance</p>
    </div>
</div>

<div class="erp-ops-grid">
    <!-- Return Form -->
    <div class="erp-card">
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-rotate-left" style="color: var(--success);"></i>
                Record Return
            </div>
        </div>

        <form action="{{ route('materials.return.store') }}" method="POST">
            @csrf

            <div class="form-group">
                <label class="form-label required" for="motor_id">Select Motor Job</label>
                <select name="motor_id" id="motor_id" class="form-control-erp" required onchange="loadIssuedMaterials(this.value)">
                    <option value="">Select Motor Job...</option>
                    @foreach($activeMotors as $m)
                        <option value="{{ $m->id }}">{{ $m->motor_id }} — {{ $m->customer->name ?? '' }} ({{ $m->make }})</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label class="form-label required" for="material_lot_id">Select Issued Material / Lot</label>
                <select name="material_lot_id" id="material_lot_id" class="form-control-erp" required>
                    <option value="">Select Motor First...</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label required" for="quantity">Return Quantity / Weight</label>
                <input type="number" step="0.001" name="quantity" id="quantity" class="form-control-erp" required placeholder="e.g. 1.150">
            </div>

            <div class="form-group">
                <label class="form-label" for="remarks">Reason / Remarks</label>
                <textarea name="remarks" id="remarks" class="form-control-erp" rows="2" placeholder="e.g. Leftover reel after coil winding..."></textarea>
            </div>

            <button type="submit" class="btn-erp btn-erp-primary" style="width: 100%; padding: 12px;">
                <i class="fa-solid fa-arrow-left"></i> Return to Store Stock
            </button>
        </form>
    </div>

    <!-- Recent Returns -->
    <div class="erp-card">
        <div class="card-header-custom">
            <div class="card-title-custom">
                <i class="fa-solid fa-clock-rotate-left" style="color: var(--secondary);"></i>
                Recent Returns to Store
            </div>
        </div>

        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Txn / Motor</th>
                        <th>Material</th>
                        <th>Qty Returned</th>
                        <th>Date & Time</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentReturns as $ret)
                        <tr style="{{ $ret->is_cancelled ? 'opacity:0.55;' : '' }}">
                            <td>
                                <div class="mono" style="font-size:0.72rem;color:var(--text-muted);">{{ $ret->transaction_id }}</div>
                                <strong class="mono">{{ $ret->motor->motor_id ?? 'N/A' }}</strong>
                                @if($ret->is_cancelled)<div class="badge-status status-CANCELLED">CANCELLED</div>@endif
                            </td>
                            <td>{{ $ret->material->name ?? '—' }}</td>
                            <td class="mono" style="font-weight: 700; color: var(--success);">
                                +{{ number_format($ret->quantity, 3) }} {{ $ret->material->unit ?? '' }}
                            </td>
                            <td>{{ $ret->transaction_date->format('d/m/Y, H:i') }}</td>
                            <td>
                                @if(!$ret->is_cancelled && Auth::user()?->hasPermission('materials.adjust'))
                                <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="cancelReturnTxn({{ $ret->id }}, '{{ $ret->transaction_id }}')">
                                    <i class="fa-solid fa-ban"></i>
                                </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 20px; color: var(--text-muted);">
                                No material returns logged yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let currentIssuedLots = [];

    async function loadIssuedMaterials(motorId) {
        const lotSelect = document.getElementById('material_lot_id');
        const qtyInput = document.getElementById('quantity');
        const helperText = document.getElementById('return-qty-helper');
        if (helperText) helperText.remove();

        lotSelect.innerHTML = '<option value="">Loading issued materials...</option>';
        if (!motorId) return;

        try {
            const res = await fetch(`${APP_URL}/api/motors/${motorId}/issued-lots`, {
                headers: { 'Accept': 'application/json' }
            });
            currentIssuedLots = await res.json();
            
            lotSelect.innerHTML = '<option value="">Select Material Lot...</option>';
            if (!currentIssuedLots || currentIssuedLots.length === 0) {
                lotSelect.innerHTML = '<option value="">No returnable materials for this motor</option>';
                return;
            }

            currentIssuedLots.forEach(item => {
                const opt = document.createElement('option');
                opt.value = item.material_lot_id;
                opt.innerText = `${item.material_name} (${item.swg || 'Standard'}) — Lot: ${item.lot_number} [Max Returnable: ${item.remaining_returnable} ${item.unit}]`;
                lotSelect.appendChild(opt);
            });
        } catch (e) {
            lotSelect.innerHTML = '<option value="">Error loading materials</option>';
        }
    }

    document.getElementById('material_lot_id')?.addEventListener('change', function() {
        const selectedLotId = parseInt(this.value);
        const lot = currentIssuedLots.find(l => l.material_lot_id === selectedLotId);
        const qtyInput = document.getElementById('quantity');
        
        let helper = document.getElementById('return-qty-helper');
        if (!helper) {
            helper = document.createElement('div');
            helper.id = 'return-qty-helper';
            helper.style.fontSize = '0.8rem';
            helper.style.marginTop = '4px';
            qtyInput.parentNode.appendChild(helper);
        }

        if (lot) {
            qtyInput.max = lot.remaining_returnable;
            qtyInput.value = lot.remaining_returnable;
            helper.innerHTML = `<span style="color: #059669; font-weight: 600;"><i class="fa-solid fa-circle-check"></i> Max returnable: ${lot.remaining_returnable} ${lot.unit}</span> (Total Issued: ${lot.issued_quantity} ${lot.unit}, Already Returned: ${(parseFloat(lot.issued_quantity) - parseFloat(lot.remaining_returnable)).toFixed(3)} ${lot.unit})`;
        } else {
            qtyInput.removeAttribute('max');
            qtyInput.value = '';
            helper.innerHTML = '';
        }
    });

    async function cancelReturnTxn(id, txnId) {
        const reason = prompt('Cancel return ' + txnId + '?\nEnter reason (history is preserved):');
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
