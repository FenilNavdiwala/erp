@extends('layout.app')

@section('title', 'Stock Reconciliation')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Daily Stock Audit & Reconciliation</h1>
        <p class="page-subtitle">Compare physical material counts and motor presence against software stock</p>
    </div>
    <div>
        <button type="button" class="btn-erp btn-erp-primary" onclick="openModal('reconciliation-modal')">
            <i class="fa-solid fa-plus"></i> New Stock Count
        </button>
    </div>
</div>

<div class="erp-card">
    <div class="card-header-custom">
        <div class="card-title-custom">
            <i class="fa-solid fa-scale-balanced" style="color: var(--primary);"></i>
            Past Stock Reconciliations
        </div>
    </div>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Audit Date</th>
                    <th>Status</th>
                    <th>Counted Items</th>
                    <th>Mismatches</th>
                    <th>Audited By</th>
                    <th>Approved By</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reconciliations as $rec)
                    @php
                        $mismatch = $rec->items->where('is_matched', false)->count();
                        $statusColor = match($rec->status) {
                            'draft' => 'status-REWORK',
                            'approved' => 'status-FINISHED',
                            default => 'status-TESTING',
                        };
                    @endphp
                    <tr>
                        <td class="mono"><strong>{{ $rec->reconciliation_date->format('d/m/Y') }}</strong></td>
                        <td><span class="badge-status {{ $statusColor }}">{{ strtoupper($rec->status) }}</span></td>
                        <td>{{ $rec->items->count() }} items</td>
                        <td style="font-weight: 700; color: {{ $mismatch > 0 ? 'var(--danger)' : 'var(--success)' }};">{{ $mismatch }}</td>
                        <td>{{ $rec->performer->name ?? '—' }}</td>
                        <td>{{ $rec->approver->name ?? ($rec->status === 'draft' ? 'Pending' : '—') }}</td>
                        <td>
                            <a href="{{ route('stock-reconciliation.show', $rec->id) }}" class="btn-erp btn-erp-secondary btn-erp-sm">
                                <i class="fa-regular fa-eye"></i> View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 24px; color: var(--text-muted);">No stock audits yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $reconciliations->links() }}
    </div>
</div>

<!-- Modal: New Draft Audit -->
<div class="erp-modal-backdrop" id="reconciliation-modal">
    <div class="erp-modal" style="max-width: 820px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title">New Daily Physical Stock Count (Draft)</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('reconciliation-modal')">&times;</button>
        </div>
        <form action="{{ route('stock-reconciliation.store') }}" method="POST">
            @csrf
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="reconciliation_date">Audit Date</label>
                    <input type="date" name="reconciliation_date" id="reconciliation_date" class="form-control-erp" value="{{ date('Y-m-d') }}" required>
                </div>

                <div class="form-group">
                    <label class="form-label">1. Material / Copper Physical Counts</label>
                    <div style="max-height: 220px; overflow-y: auto; border: 1px solid var(--surface-border); border-radius: 8px; padding: 10px;">
                        @forelse($activeLots as $i => $lot)
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid var(--surface-border-subtle);">
                                <div>
                                    <input type="hidden" name="items[{{ $i }}][material_lot_id]" value="{{ $lot->id }}">
                                    <div style="font-weight: 600; font-size: 0.85rem;">{{ $lot->material->name ?? 'Material' }}</div>
                                    <div class="mono" style="font-size: 0.72rem; color: var(--text-muted);">
                                        Lot: {{ $lot->lot_number }} • System: {{ number_format($lot->current_weight, 3) }} {{ $lot->material->unit ?? '' }}
                                    </div>
                                </div>
                                <div style="width: 140px;">
                                    <input type="number" step="0.001" name="items[{{ $i }}][physical_quantity]" class="form-control-erp" value="{{ $lot->current_weight }}" required placeholder="Counted">
                                </div>
                            </div>
                        @empty
                            <p style="color: var(--text-muted); font-size: 0.85rem;">No active material lots.</p>
                        @endforelse
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">2. Motor Presence Scan / Checklist</label>
                    <p style="font-size: 0.78rem; color: var(--text-muted); margin-bottom: 8px;">
                        Tick motors physically present in workshop / finished area. Unticked motors are recorded as missing.
                    </p>
                    <div style="margin-bottom: 10px;">
                        <div class="barcode-scanner-box" style="display: flex; align-items: center; gap: 10px; padding: 10px 12px; border: 1px dashed var(--primary); border-radius: 8px;">
                            <i class="fa-solid fa-barcode" style="color: var(--primary);"></i>
                            <input type="text" id="motor-presence-scan" class="form-control-erp" placeholder="Scan motor barcode / Motor ID to mark present..." style="border: none; box-shadow: none;">
                        </div>
                    </div>
                    <div style="max-height: 220px; overflow-y: auto; border: 1px solid var(--surface-border); border-radius: 8px; padding: 10px;">
                        @forelse($motorsInWorkshop as $mi => $motor)
                            <label style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid var(--surface-border-subtle); cursor: pointer;">
                                <div>
                                    <input type="hidden" name="motors[{{ $mi }}][motor_id]" value="{{ $motor->id }}">
                                    <input type="hidden" name="motors[{{ $mi }}][is_present]" value="0" class="motor-present-hidden" data-motor-id="{{ $motor->id }}" data-barcode="{{ $motor->barcode }}" data-motor-code="{{ $motor->motor_id }}">
                                    <div style="font-weight: 600; font-size: 0.85rem;" class="mono">{{ $motor->motor_id }}</div>
                                    <div style="font-size: 0.72rem; color: var(--text-muted);">
                                        {{ $motor->customer->name ?? '—' }} • {{ $motor->location->name ?? 'Unassigned' }} • {{ str_replace('_', ' ', $motor->status) }}
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span class="motor-present-badge" data-motor-id="{{ $motor->id }}" style="font-size: 0.72rem; font-weight: 700; color: var(--danger);">MISSING</span>
                                    <input type="checkbox" class="motor-present-check" data-motor-id="{{ $motor->id }}" data-barcode="{{ $motor->barcode }}" data-motor-code="{{ $motor->motor_id }}" onchange="toggleMotorPresent(this)">
                                </div>
                            </label>
                        @empty
                            <p style="color: var(--text-muted); font-size: 0.85rem;">No motors currently in workshop.</p>
                        @endforelse
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="audit-remarks">Remarks</label>
                    <textarea name="remarks" id="audit-remarks" class="form-control-erp" rows="2" placeholder="Daily closing count remarks..."></textarea>
                </div>

                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 10px 12px; font-size: 0.82rem; color: #92400e;">
                    <i class="fa-solid fa-info-circle"></i>
                    This creates a <strong>DRAFT</strong> audit. Stock is adjusted only after supervisor/admin approval.
                </div>
            </div>

            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('reconciliation-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary">Save Draft Audit</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleMotorPresent(checkbox) {
    const id = checkbox.getAttribute('data-motor-id');
    const hidden = document.querySelector('.motor-present-hidden[data-motor-id="' + id + '"]');
    const badge = document.querySelector('.motor-present-badge[data-motor-id="' + id + '"]');
    if (hidden) hidden.value = checkbox.checked ? '1' : '0';
    if (badge) {
        badge.textContent = checkbox.checked ? 'PRESENT' : 'MISSING';
        badge.style.color = checkbox.checked ? 'var(--success)' : 'var(--danger)';
    }
}

document.getElementById('motor-presence-scan')?.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const code = this.value.trim();
    if (!code) return;

    const checks = document.querySelectorAll('.motor-present-check');
    let found = false;
    checks.forEach(function (cb) {
        const barcode = (cb.getAttribute('data-barcode') || '').toLowerCase();
        const motorCode = (cb.getAttribute('data-motor-code') || '').toLowerCase();
        if (barcode === code.toLowerCase() || motorCode === code.toLowerCase()) {
            cb.checked = true;
            toggleMotorPresent(cb);
            found = true;
        }
    });

    if (found) {
        if (typeof showToast === 'function') showToast('Motor marked PRESENT: ' + code, 'success');
    } else {
        if (typeof showToast === 'function') showToast('Motor not found in workshop list: ' + code, 'error');
    }
    this.value = '';
    this.focus();
});
</script>
@endpush
