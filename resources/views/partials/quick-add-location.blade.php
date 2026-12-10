@php
    $selectId = $selectId ?? 'location_id';
    $modalId = $modalId ?? 'quick-location-modal';
@endphp
@if(auth()->user()->hasPermission('locations.add'))
<div class="erp-modal-backdrop" id="{{ $modalId }}" style="z-index: 2100;">
    <div class="erp-modal" style="max-width: 520px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title">Add Workshop Location</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('{{ $modalId }}')">&times;</button>
        </div>
        <form id="{{ $modalId }}-form" onsubmit="saveQuickLocation(event, '{{ $modalId }}', '{{ $selectId }}')">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="{{ $modalId }}-code">Location Code</label>
                    <input type="text" id="{{ $modalId }}-code" class="form-control-erp" required placeholder="e.g., LOC-BAY01" style="text-transform: uppercase;">
                </div>
                <div class="form-group">
                    <label class="form-label required" for="{{ $modalId }}-name">Location / Bay Name</label>
                    <input type="text" id="{{ $modalId }}-name" class="form-control-erp" required placeholder="e.g., Workshop Bay 1">
                </div>
                <div class="form-group">
                    <label class="form-label" for="{{ $modalId }}-desc">Description</label>
                    <textarea id="{{ $modalId }}-desc" class="form-control-erp" rows="2" placeholder="Crane capacity, bay assignment..."></textarea>
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('{{ $modalId }}')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="{{ $modalId }}-save-btn">Save Location</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    if (typeof window.openQuickLocationModal !== 'function') {
        window.openQuickLocationModal = function (modalId) {
            modalId = modalId || 'quick-location-modal';
            document.getElementById(modalId + '-form').reset();
            openModal(modalId);
        };

        window.saveQuickLocation = async function (event, modalId, selectId) {
            event.preventDefault();
            const btn = document.getElementById(modalId + '-save-btn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
            try {
                const res = await fetch(`${APP_URL}/api/locations`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        code: document.getElementById(modalId + '-code').value.toUpperCase(),
                        name: document.getElementById(modalId + '-name').value,
                        description: document.getElementById(modalId + '-desc').value || null
                    })
                });
                const data = await res.json();
                if (!res.ok) {
                    const message = data.errors
                        ? Object.values(data.errors).flat()[0]
                        : (data.message || 'Error saving location');
                    showToast(message, 'error');
                    return;
                }
                const location = data.location;
                const select = document.getElementById(selectId);
                if (select) {
                    const option = document.createElement('option');
                    option.value = location.id;
                    option.textContent = location.code ? `${location.name} (${location.code})` : location.name;
                    select.appendChild(option);
                    select.value = String(location.id);
                }
                closeModal(modalId);
                showToast(data.message || 'Location added.');
            } catch (error) {
                showToast('Network error while saving.', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Save Location';
            }
        };
    }
</script>
@endpush
@endif
