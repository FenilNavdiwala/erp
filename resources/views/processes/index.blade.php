@extends('layout.app')

@section('title', 'Process Stages')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Workshop Process Stages</h1>
        <p class="page-subtitle">Standard workflow milestones: Inspection, Dismantling, Rewinding, VPI, Testing</p>
    </div>
    <div>
        <button type="button" class="btn-erp btn-erp-primary" onclick="openAddProcessModal()">
            <i class="fa-solid fa-plus"></i> Add Process Stage
        </button>
    </div>
</div>

<div class="erp-card">
    <!-- Filter bar -->
    <form method="GET" action="{{ url('/processes') }}" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
        <div style="width: 170px;">
            @php
                $currentStatus = request('status', 'active');
            @endphp
            <select name="status" class="form-control-erp">
                <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>● Active</option>
                <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>○ Inactive</option>
                <option value="all" {{ $currentStatus === 'all' ? 'selected' : '' }}>All Statuses</option>
            </select>
        </div>

        <button type="submit" class="btn-erp btn-erp-primary">
            <i class="fa-solid fa-filter"></i> Filter
        </button>

        <a href="{{ url('/processes') }}" class="btn-erp btn-erp-secondary" title="Reset all filters to default">
            <i class="fa-solid fa-rotate-left"></i> Reset
        </a>
    </form>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th style="width: 80px;">Seq #</th>
                    <th>Process Stage Name</th>
                    <th>Status</th>
                    <th style="text-align: right; width: 90px; white-space: nowrap;">Actions</th>
                </tr>
            </thead>
            <tbody id="process-table-body">
                @foreach($processes as $process)
                    <tr data-id="{{ $process->id }}">
                        <td class="mono">
                            <span class="user-badge" style="background: #f1f5f9; color: #475569;">
                                #{{ $process->sequence_order }}
                            </span>
                        </td>
                        <td>
                            <div style="font-weight: 600; font-size: 0.95rem;">{{ $process->name }}</div>
                        </td>
                        <td>
                            <span class="badge-status {{ $process->is_active ? 'status-FINISHED' : 'status-CANCELLED' }}">
                                {{ $process->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick='editProcess(@json($process))'>
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="toggleProcessStatus({{ $process->id }})">
                                <i class="fa-solid {{ $process->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Process Modal -->
<div class="erp-modal-backdrop" id="process-modal">
    <div class="erp-modal">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="process-modal-title">Add Process Stage</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('process-modal')">&times;</button>
        </div>
        <form id="process-form" onsubmit="saveProcess(event)">
            <input type="hidden" id="proc-id" name="id">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="proc-name">Process Stage Name</label>
                    <input type="text" id="proc-name" name="name" class="form-control-erp" required placeholder="e.g., Dynamic Rotor Balancing">
                </div>

                <div class="form-group">
                    <label class="form-label" for="proc-seq">Sequence Order (Milestone order)</label>
                    <input type="number" id="proc-seq" name="sequence_order" class="form-control-erp" placeholder="e.g., 5">
                </div>
            </div>

            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('process-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="save-proc-btn">Save Stage</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openAddProcessModal() {
        document.getElementById('process-modal-title').innerText = 'Add Process Stage';
        document.getElementById('process-form').reset();
        document.getElementById('proc-id').value = '';
        openModal('process-modal');
    }

    function editProcess(p) {
        document.getElementById('process-modal-title').innerText = 'Edit Stage — ' + p.name;
        document.getElementById('proc-id').value = p.id;
        document.getElementById('proc-name').value = p.name;
        document.getElementById('proc-seq').value = p.sequence_order;
        openModal('process-modal');
    }

    async function saveProcess(e) {
        e.preventDefault();
        const id = document.getElementById('proc-id').value;
        const url = id ? `${APP_URL}/api/processes/${id}` : `${APP_URL}/api/processes`;
        const method = id ? 'PUT' : 'POST';

        const payload = {
            name: document.getElementById('proc-name').value,
            sequence_order: document.getElementById('proc-seq').value || null,
        };

        const btn = document.getElementById('save-proc-btn');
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
                closeModal('process-modal');
                showToast(data.message || 'Saved successfully!');
                setTimeout(() => window.location.reload(), 600);
            } else {
                showToast(data.message || 'Error saving process', 'error');
            }
        } catch (err) {
            showToast('Network error while saving.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Save Stage';
        }
    }

    async function toggleProcessStatus(id) {
        const result = await swalConfirm('Toggle Status', 'Change the active status of this process stage?');
        if (!result.isConfirmed) return;
        try {
            const res = await fetch(`${APP_URL}/api/processes/${id}/toggle-status`, {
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
