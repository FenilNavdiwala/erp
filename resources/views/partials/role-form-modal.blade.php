<!-- System Role Create / Edit Modal -->
<div class="erp-modal-backdrop" id="role-form-modal" style="z-index: 2100;">
    <div class="erp-modal" style="max-width: 520px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="role-form-title">Add System Role</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('role-form-modal')">&times;</button>
        </div>
        <form id="role-form" onsubmit="saveRole(event)">
            <input type="hidden" id="role-form-id">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="role-display-name">Display Name</label>
                    <input type="text" id="role-display-name" class="form-control-erp" required placeholder="e.g., Billing Executive">
                </div>
                <div class="form-group">
                    <label class="form-label" for="role-code">Role Code</label>
                    <input type="text" id="role-code" class="form-control-erp" placeholder="Auto-generated if blank (e.g., billing_executive)">
                    <small style="color: var(--text-muted); font-size: 0.75rem;">Lowercase letters, numbers, dashes, or underscores.</small>
                </div>
                <div class="form-group">
                    <label class="form-label" for="role-description">Description</label>
                    <textarea id="role-description" class="form-control-erp" rows="2" placeholder="Describe what this role can do"></textarea>
                </div>
                <div class="form-group" style="display: flex; align-items: center; gap: 8px; margin-bottom: 0;">
                    <input type="checkbox" id="role-is-active" checked style="accent-color: var(--primary); width: 16px; height: 16px;">
                    <label for="role-is-active" style="margin: 0; font-weight: 600; font-size: 0.85rem;">Active (available in System Role dropdown)</label>
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('role-form-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="save-role-btn">Save Role</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openAddRoleModal() {
        document.getElementById('role-form-title').innerText = 'Add System Role';
        document.getElementById('role-form').reset();
        document.getElementById('role-form-id').value = '';
        const codeEl = document.getElementById('role-code');
        codeEl.disabled = false;
        codeEl.value = '';
        document.getElementById('role-is-active').checked = true;
        openModal('role-form-modal');
    }

    function editRole(role, isCore) {
        document.getElementById('role-form-title').innerText = `Edit Role — ${role.display_name}`;
        document.getElementById('role-form-id').value = role.id;
        document.getElementById('role-display-name').value = role.display_name || '';
        const codeEl = document.getElementById('role-code');
        codeEl.value = role.name || '';
        codeEl.disabled = Boolean(isCore);
        document.getElementById('role-description').value = role.description || '';
        document.getElementById('role-is-active').checked = Boolean(role.is_active);
        openModal('role-form-modal');
    }

    async function saveRole(e) {
        e.preventDefault();
        const id = document.getElementById('role-form-id').value;
        const url = id ? `${APP_URL}/api/roles/${id}` : `${APP_URL}/api/roles`;
        const method = id ? 'PUT' : 'POST';

        const codeEl = document.getElementById('role-code');
        const payload = {
            display_name: document.getElementById('role-display-name').value.trim(),
            description: document.getElementById('role-description').value.trim() || null,
            is_active: document.getElementById('role-is-active').checked,
        };
        if (!codeEl.disabled && codeEl.value.trim() !== '') {
            payload.name = codeEl.value.trim();
        }

        const btn = document.getElementById('save-role-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

        try {
            const res = await fetch(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            const data = await res.json();
            if (res.ok) {
                closeModal('role-form-modal');
                showToast(data.message || 'System role saved!');
                if (typeof window.onRoleSaved === 'function') {
                    window.onRoleSaved(data.role);
                } else {
                    setTimeout(() => window.location.reload(), 500);
                }
            } else {
                showToast(data.message || 'Failed to save role.', 'error');
            }
        } catch (err) {
            showToast('Network error while saving role.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Save Role';
        }
    }
</script>
@endpush
