@extends('layout.app')

@section('title', 'Reason Master')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Controlled Reason Codes</h1>
        <p class="page-subtitle">Mandatory reasons for stock adjustments, scrapping, material returns, and rework</p>
    </div>
    <div>
        <button type="button" class="btn-erp btn-erp-primary" onclick="openAddReasonModal()">
            <i class="fa-solid fa-plus"></i> Add Reason Code
        </button>
    </div>
</div>

<div class="erp-card">
    <form method="GET" action="{{ url('/reasons') }}" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
        <div style="width: 240px;">
            <select name="type" class="form-control-erp">
                <option value="">All Exception Types</option>
                <option value="adjustment" {{ request('type') === 'adjustment' ? 'selected' : '' }}>Stock Adjustment</option>
                <option value="scrap" {{ request('type') === 'scrap' ? 'selected' : '' }}>Material Scrap</option>
                <option value="return" {{ request('type') === 'return' ? 'selected' : '' }}>Material Return</option>
                <option value="rework" {{ request('type') === 'rework' ? 'selected' : '' }}>Job Rework</option>
                <option value="cancellation" {{ request('type') === 'cancellation' ? 'selected' : '' }}>Cancellation</option>
                <option value="correction" {{ request('type') === 'correction' ? 'selected' : '' }}>Status Correction</option>
            </select>
        </div>
        <div style="width: 160px;">
            <select name="status" class="form-control-erp">
                <option value="active" {{ request('status', 'active') === 'active' ? 'selected' : '' }}>● Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>○ Inactive</option>
                <option value="all" {{ request('status') === 'all' ? 'selected' : '' }}>All Statuses</option>
            </select>
        </div>
        <button type="submit" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="{{ url('/reasons') }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-rotate-left"></i> Reset
        </a>
    </form>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th style="width: 180px;">Category Type</th>
                    <th>Reason Description</th>
                    <th>Status</th>
                    <th style="text-align: right; width: 90px; white-space: nowrap;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reasons as $reason)
                    <tr>
                        <td>
                            @php
                                $badgeStyle = match($reason->type) {
                                    'adjustment' => 'background: #fffbeb; color: #b45309;',
                                    'scrap' => 'background: #fef2f2; color: #b91c1c;',
                                    'return' => 'background: #ecfdf5; color: #047857;',
                                    'rework' => 'background: #fef2f2; color: #dc2626;',
                                    'cancellation' => 'background: #fee2e2; color: #991b1b;',
                                    default => 'background: #eff6ff; color: #1d4ed8;',
                                };
                            @endphp
                            <span class="user-badge" style="{{ $badgeStyle }}">
                                {{ ucfirst($reason->type) }}
                            </span>
                        </td>
                        <td>
                            <div style="font-weight: 600;">{{ $reason->description }}</div>
                        </td>
                        <td>
                            <span class="badge-status {{ $reason->is_active ? 'status-FINISHED' : 'status-CANCELLED' }}">
                                {{ $reason->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick='editReason(@json($reason))'>
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="toggleReasonStatus({{ $reason->id }})">
                                <i class="fa-solid {{ $reason->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $reasons->links() }}
    </div>
</div>

<!-- Reason Modal -->
<div class="erp-modal-backdrop" id="reason-modal">
    <div class="erp-modal">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="reason-modal-title">Add Reason Code</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('reason-modal')">&times;</button>
        </div>
        <form id="reason-form" onsubmit="saveReason(event)">
            <input type="hidden" id="reason-id" name="id">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="reason-type">Exception Category</label>
                    <select id="reason-type" name="type" class="form-control-erp" required>
                        <option value="adjustment">Stock Adjustment</option>
                        <option value="scrap">Material Scrap</option>
                        <option value="return">Material Return</option>
                        <option value="rework">Job Rework</option>
                        <option value="cancellation">Job Cancellation</option>
                        <option value="correction">Movement Correction</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label required" for="reason-desc">Reason Description</label>
                    <input type="text" id="reason-desc" name="description" class="form-control-erp" required placeholder="e.g., Physical count discrepancy during monthly audit">
                </div>
            </div>

            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('reason-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="save-reason-btn">Save Reason</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openAddReasonModal() {
        document.getElementById('reason-modal-title').innerText = 'Add Reason Code';
        document.getElementById('reason-form').reset();
        document.getElementById('reason-id').value = '';
        openModal('reason-modal');
    }

    function editReason(r) {
        document.getElementById('reason-modal-title').innerText = 'Edit Reason Code';
        document.getElementById('reason-id').value = r.id;
        document.getElementById('reason-type').value = r.type;
        document.getElementById('reason-desc').value = r.description;
        openModal('reason-modal');
    }

    async function saveReason(e) {
        e.preventDefault();
        const id = document.getElementById('reason-id').value;
        const url = id ? `${APP_URL}/api/reasons/${id}` : `${APP_URL}/api/reasons`;
        const method = id ? 'PUT' : 'POST';

        const payload = {
            type: document.getElementById('reason-type').value,
            description: document.getElementById('reason-desc').value,
        };

        const btn = document.getElementById('save-reason-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

        try {
            const res = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            const data = await res.json();
            if (res.ok) {
                closeModal('reason-modal');
                showToast(data.message || 'Saved successfully!');
                setTimeout(() => window.location.reload(), 600);
            } else {
                showToast(data.message || 'Error saving reason', 'error');
            }
        } catch (err) {
            showToast('Network error while saving.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Save Reason';
        }
    }

    async function toggleReasonStatus(id) {
        const result = await swalConfirm('Toggle Reason Status', 'Change the active status of this reason code?');
        if (!result.isConfirmed) return;
        try {
            const res = await fetch(`${APP_URL}/api/reasons/${id}/toggle-status`, {
                method: 'PATCH',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (res.ok) {
                showToast(data.message);
                setTimeout(() => window.location.reload(), 500);
            } else {
                showToast(data.message || 'Error', 'error');
            }
        } catch (e) {
            showToast('Network error.', 'error');
        }
    }
</script>
@endpush
