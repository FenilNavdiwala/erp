@if(\App\Services\RewindingAccessService::canChangePassword(Auth::user()))
<div class="erp-modal-backdrop" id="rewinding-change-password-modal">
    <div class="erp-modal" style="max-width: 440px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title"><i class="fa-solid fa-key" style="color: var(--primary);"></i> Change Rewinding Password</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('rewinding-change-password-modal')">&times;</button>
        </div>
        <form id="rewinding-change-password-form" onsubmit="submitRewindingPasswordChange(event)">
            <div class="erp-modal-body">
                <p style="font-size: 0.85rem; color: #64748b; margin-top: 0;">
                    This password protects the Rewinding Specifications section on every job card.
                </p>
                <div class="form-group">
                    <label class="form-label required" for="rewinding-current-password">Current Password</label>
                    <input type="password" id="rewinding-current-password" class="form-control-erp" required autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label class="form-label required" for="rewinding-new-password">New Password</label>
                    <input type="password" id="rewinding-new-password" class="form-control-erp" required minlength="6" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label class="form-label required" for="rewinding-new-password-confirm">Confirm New Password</label>
                    <input type="password" id="rewinding-new-password-confirm" class="form-control-erp" required minlength="6" autocomplete="new-password">
                </div>
                <div id="rewinding-change-password-error" style="display: none; color: #dc2626; font-size: 0.82rem; font-weight: 600;"></div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('rewinding-change-password-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="rewinding-change-password-btn">Update Password</button>
            </div>
        </form>
    </div>
</div>
<script>
function openRewindingChangePasswordModal() {
    const form = document.getElementById('rewinding-change-password-form');
    const err = document.getElementById('rewinding-change-password-error');
    if (form) form.reset();
    if (err) {
        err.style.display = 'none';
        err.textContent = '';
    }
    openModal('rewinding-change-password-modal');
}

async function submitRewindingPasswordChange(event) {
    event.preventDefault();
    const err = document.getElementById('rewinding-change-password-error');
    const btn = document.getElementById('rewinding-change-password-btn');
    if (err) {
        err.style.display = 'none';
        err.textContent = '';
    }
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Updating...';

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    try {
        const res = await fetch(@json(route('job-cards.rewinding.change-password')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                current_password: document.getElementById('rewinding-current-password').value,
                new_password: document.getElementById('rewinding-new-password').value,
                new_password_confirmation: document.getElementById('rewinding-new-password-confirm').value
            })
        });
        const data = await res.json();
        if (!res.ok) {
            const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
            if (err) {
                err.textContent = firstErr || data.message || 'Unable to change password.';
                err.style.display = 'block';
            }
            return;
        }
        closeModal('rewinding-change-password-modal');
        showToast(data.message || 'Password updated successfully.');
        setTimeout(() => window.location.reload(), 600);
    } catch (e) {
        if (err) {
            err.textContent = 'Network error while updating password.';
            err.style.display = 'block';
        }
    } finally {
        btn.disabled = false;
        btn.innerHTML = 'Update Password';
    }
}
</script>
@endif
