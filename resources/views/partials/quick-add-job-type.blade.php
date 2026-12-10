@php
    $selectId = $selectId ?? 'job_type';
    $modalId = $modalId ?? 'quick-job-type-modal';
@endphp
<div class="erp-modal-backdrop" id="{{ $modalId }}" style="z-index: 2100;">
    <div class="erp-modal" style="max-width: 480px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title">Add Job Type</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('{{ $modalId }}')">&times;</button>
        </div>
        <form id="{{ $modalId }}-form" onsubmit="saveQuickJobType(event, '{{ $modalId }}', '{{ $selectId }}')">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="{{ $modalId }}-name">Job Type</label>
                    <input type="text" id="{{ $modalId }}-name" class="form-control-erp" required placeholder="e.g., Balancing">
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('{{ $modalId }}')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="{{ $modalId }}-save-btn">Save Job Type</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    if (typeof window.openQuickJobTypeModal !== 'function') {
        window.openQuickJobTypeModal = function (modalId) {
            modalId = modalId || 'quick-job-type-modal';
            document.getElementById(modalId + '-form').reset();
            openModal(modalId);
        };

        window.saveQuickJobType = async function (event, modalId, selectId) {
            event.preventDefault();
            const btn = document.getElementById(modalId + '-save-btn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
            try {
                const res = await fetch(`${APP_URL}/api/job-types`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        name: document.getElementById(modalId + '-name').value.trim()
                    })
                });
                const data = await res.json();
                if (!res.ok) {
                    const message = data.errors
                        ? Object.values(data.errors).flat()[0]
                        : (data.message || 'Error saving job type');
                    showToast(message, 'error');
                    return;
                }
                const jobType = data.job_type;
                const select = document.getElementById(selectId);
                if (select && jobType) {
                    const option = document.createElement('option');
                    option.value = jobType.code;
                    option.textContent = jobType.name;
                    select.appendChild(option);
                    select.value = jobType.code;
                }
                closeModal(modalId);
                showToast(data.message || 'Job type added.');
            } catch (error) {
                showToast('Network error while saving.', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Save Job Type';
            }
        };
    }
</script>
@endpush
