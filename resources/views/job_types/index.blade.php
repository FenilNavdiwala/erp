@extends('layout.app')

@section('title', 'Job Types')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Job Type List</h1>
        <p class="page-subtitle">Manage the job types used on Motor Inward and Job Creation</p>
    </div>
    <div>
        <button type="button" class="btn-erp btn-erp-primary" onclick="openAddJobTypeModal()">
            <i class="fa-solid fa-plus"></i> Add Job Type
        </button>
    </div>
</div>

<div class="erp-card">
    <form method="GET" action="{{ url('/job-types') }}" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
        <div style="width: 240px;">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control-erp" placeholder="Search job type">
        </div>
        <div style="width: 160px;">
            <select name="status" class="form-control-erp">
                <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>● Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>○ Inactive</option>
            </select>
        </div>
        <button type="submit" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="{{ url('/job-types') }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-rotate-left"></i> Reset
        </a>
    </form>

    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Job Type</th>
                    <th>Code</th>
                    <th>Motors</th>
                    <th>Status</th>
                    <th style="text-align: right; width: 110px; white-space: nowrap;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($jobTypes as $jobType)
                    <tr>
                        <td>
                            <div style="font-weight: 600;">{{ $jobType->name }}</div>
                        </td>
                        <td>
                            <span class="mono" style="color: var(--text-muted);">{{ $jobType->code }}</span>
                        </td>
                        <td>{{ $jobType->motors_count }}</td>
                        <td>
                            <span class="badge-status {{ $jobType->is_active ? 'status-FINISHED' : 'status-CANCELLED' }}">
                                {{ $jobType->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick='editJobType(@json($jobType))' title="Edit">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="deleteJobType({{ $jobType->id }}, {{ $jobType->motors_count }})" title="Delete">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <p class="erp-table-empty">No job types match this filter.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $jobTypes->links() }}
    </div>
</div>

<div class="erp-modal-backdrop" id="job-type-modal">
    <div class="erp-modal" style="max-width: 480px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="job-type-modal-title">Add Job Type</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('job-type-modal')">&times;</button>
        </div>
        <form id="job-type-form" onsubmit="saveJobType(event)">
            <input type="hidden" id="job-type-id">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="job-type-name">Job Type</label>
                    <input type="text" id="job-type-name" class="form-control-erp" required maxlength="100" placeholder="e.g., Balancing">
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('job-type-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="save-job-type-btn">Save Job Type</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openAddJobTypeModal() {
        document.getElementById('job-type-modal-title').innerText = 'Add Job Type';
        document.getElementById('job-type-form').reset();
        document.getElementById('job-type-id').value = '';
        openModal('job-type-modal');
    }

    function editJobType(jobType) {
        document.getElementById('job-type-modal-title').innerText = 'Edit Job Type';
        document.getElementById('job-type-id').value = jobType.id;
        document.getElementById('job-type-name').value = jobType.name;
        openModal('job-type-modal');
    }

    async function saveJobType(e) {
        e.preventDefault();
        const id = document.getElementById('job-type-id').value;
        const url = id ? `${APP_URL}/api/job-types/${id}` : `${APP_URL}/api/job-types`;
        const method = id ? 'PUT' : 'POST';
        const btn = document.getElementById('save-job-type-btn');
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
                body: JSON.stringify({
                    name: document.getElementById('job-type-name').value.trim()
                })
            });
            const data = await res.json();
            if (res.ok) {
                closeModal('job-type-modal');
                showToast(data.message || 'Saved successfully!');
                setTimeout(() => window.location.reload(), 600);
            } else {
                const message = data.errors
                    ? Object.values(data.errors).flat()[0]
                    : (data.message || 'Error saving job type');
                showToast(message, 'error');
            }
        } catch (err) {
            showToast('Network error while saving.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Save Job Type';
        }
    }

    async function deleteJobType(id, motorsCount) {
        if (motorsCount > 0) {
            showToast('This job type is used on motors and cannot be deleted.', 'error');
            return;
        }

        const result = await swalConfirm('Delete Job Type', 'Delete this job type? This cannot be undone.');
        if (!result.isConfirmed) return;

        try {
            const res = await fetch(`${APP_URL}/api/job-types/${id}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (res.ok) {
                showToast(data.message);
                setTimeout(() => window.location.reload(), 500);
            } else {
                showToast(data.message || 'Could not delete job type', 'error');
            }
        } catch (e) {
            showToast('Network error.', 'error');
        }
    }
</script>
@endpush
