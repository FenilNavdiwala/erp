@php
    $selectId = $selectId ?? 'reason_id';
    $modalId = $modalId ?? 'quick-reason-modal';
    $defaultType = $defaultType ?? 'adjustment';
    $allowedTypes = $allowedTypes ?? ['adjustment', 'scrap', 'return', 'rework', 'cancellation', 'correction'];
    $typeLabels = [
        'adjustment' => 'Stock Adjustment',
        'scrap' => 'Material Scrap',
        'return' => 'Material Return',
        'rework' => 'Job Rework',
        'cancellation' => 'Job Cancellation',
        'correction' => 'Movement Correction',
    ];
@endphp
@if(auth()->user()->hasPermission('reasons.add'))
<div class="erp-modal-backdrop" id="{{ $modalId }}" style="z-index: 10050;">
    <div class="erp-modal" style="max-width: 520px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title">Add Reason Code</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('{{ $modalId }}')">&times;</button>
        </div>
        <form id="{{ $modalId }}-form" onsubmit="saveQuickReason(event, '{{ $modalId }}', '{{ $selectId }}')">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="{{ $modalId }}-type">Exception Category</label>
                    <select id="{{ $modalId }}-type" class="form-control-erp" required>
                        @foreach($allowedTypes as $type)
                            <option value="{{ $type }}" @selected($type === $defaultType)>{{ $typeLabels[$type] ?? ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label required" for="{{ $modalId }}-desc">Reason Description</label>
                    <input type="text" id="{{ $modalId }}-desc" class="form-control-erp" required placeholder="e.g., Physical count discrepancy">
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('{{ $modalId }}')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="{{ $modalId }}-save-btn">Save Reason</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    if (typeof window.openQuickReasonModal !== 'function') {
        window.openQuickReasonModal = function (modalId, defaultType) {
            modalId = modalId || 'quick-reason-modal';
            document.getElementById(modalId + '-form').reset();
            const typeSelect = document.getElementById(modalId + '-type');
            if (defaultType && [...typeSelect.options].some(option => option.value === defaultType)) {
                typeSelect.value = defaultType;
            }
            openModal(modalId);
        };

        window.saveQuickReason = async function (event, modalId, selectId) {
            event.preventDefault();
            const btn = document.getElementById(modalId + '-save-btn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
            try {
                const type = document.getElementById(modalId + '-type').value;
                const description = document.getElementById(modalId + '-desc').value;
                const res = await fetch(`${APP_URL}/api/reasons`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ type: type, description: description })
                });
                const data = await res.json();
                if (!res.ok) {
                    const message = data.errors
                        ? Object.values(data.errors).flat()[0]
                        : (data.message || 'Error saving reason');
                    showToast(message, 'error');
                    return;
                }
                const reason = data.reason;
                const select = document.getElementById(selectId);
                if (select) {
                    const option = document.createElement('option');
                    option.value = reason.id;
                    if (reason.type) option.dataset.type = reason.type;
                    const typeLabel = reason.type ? reason.type.charAt(0).toUpperCase() + reason.type.slice(1) : '';
                    option.textContent = reason.code
                        ? `${reason.description} (${reason.code})`
                        : `[${typeLabel}] ${reason.description}`;
                    select.appendChild(option);
                    select.value = String(reason.id);
                }
                closeModal(modalId);
                showToast(data.message || 'Reason added.');
            } catch (error) {
                showToast('Network error while saving.', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Save Reason';
            }
        };
    }
</script>
@endpush
@endif
