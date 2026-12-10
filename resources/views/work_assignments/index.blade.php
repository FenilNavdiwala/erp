@extends('layout.app')

@section('title', 'Staff Regular Work & Daily Updates')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Staff Regular Work & Daily Updates</h1>
        <p class="page-subtitle">Assign regular or daily tasks to workshop staff and track their daily progress updates</p>
    </div>
    <div>
        @if($canAssign)
        <button type="button" class="btn-erp btn-erp-primary" onclick="openModal('assign-work-modal')">
            <i class="fa-solid fa-plus"></i> Assign Work
        </button>
        @endif
    </div>
</div>

<!-- Summary Strip -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 18px;">
    <div class="erp-card" style="padding: 14px 16px;">
        <div style="font-size: 0.78rem; color: var(--text-muted);">Pending Tasks</div>
        <div class="mono" style="font-size: 1.4rem; font-weight: 700; color: #b45309;">{{ $stats['pending'] }}</div>
    </div>
    <div class="erp-card" style="padding: 14px 16px;">
        <div style="font-size: 0.78rem; color: var(--text-muted);">In Progress</div>
        <div class="mono" style="font-size: 1.4rem; font-weight: 700; color: var(--primary);">{{ $stats['in_progress'] }}</div>
    </div>
    <div class="erp-card" style="padding: 14px 16px;">
        <div style="font-size: 0.78rem; color: var(--text-muted);">Completed</div>
        <div class="mono" style="font-size: 1.4rem; font-weight: 700; color: #047857;">{{ $stats['completed'] }}</div>
    </div>
    <div class="erp-card" style="padding: 14px 16px;">
        <div style="font-size: 0.78rem; color: var(--text-muted);">Updates Logged Today</div>
        <div class="mono" style="font-size: 1.4rem; font-weight: 700;">{{ $stats['updates_today'] }}</div>
    </div>
</div>

<div class="erp-card">
    <form method="GET" action="{{ route('work-assignments.index') }}" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
        @if($canAssign)
        <div style="width: 210px;">
            <select name="user_id" class="form-control-erp">
                <option value="">All Staff</option>
                @foreach($staff as $s)
                    <option value="{{ $s->id }}" {{ request('user_id') == $s->id ? 'selected' : '' }}>
                        {{ $s->employee_code ?? ('USR-' . $s->id) }} — {{ $s->name }}
                    </option>
                @endforeach
            </select>
        </div>
        @endif
        <div style="width: 160px;">
            <select name="status" class="form-control-erp">
                <option value="all">All Statuses</option>
                @foreach(\App\Models\StaffWorkAssignment::STATUSES as $val => $label)
                    <option value="{{ $val }}" {{ request('status') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div style="width: 170px;">
            <select name="work_type" class="form-control-erp">
                <option value="all">All Work Types</option>
                @foreach(\App\Models\StaffWorkAssignment::WORK_TYPES as $val => $label)
                    <option value="{{ $val }}" {{ request('work_type') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div style="width: 160px;">
            <input type="date" name="date" value="{{ request('date') }}" class="form-control-erp">
        </div>
        <button type="submit" class="btn-erp btn-erp-primary"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="{{ route('work-assignments.index') }}" class="btn-erp btn-erp-secondary"><i class="fa-solid fa-rotate-left"></i> Reset</a>
    </form>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Assigned Date</th>
                    <th>Staff</th>
                    <th>Work Title & Details</th>
                    <th>Type / Priority</th>
                    <th>Status</th>
                    <th>Latest Daily Update</th>
                    <th style="text-align: right; white-space: nowrap;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($assignments as $item)
                    <tr>
                        <td class="mono">
                            {{ $item->assigned_date->format('d M Y') }}
                            @if($item->due_date)
                                <div style="font-size: 0.72rem; color: var(--text-muted);">Due: {{ $item->due_date->format('d M') }}</div>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $item->user->name ?? '—' }}</strong>
                            <div style="font-size: 0.72rem; color: var(--text-muted);">{{ $item->user->designation ?? $item->user->employee_code ?? '' }}</div>
                        </td>
                        <td>
                            <div style="font-weight: 600; color: var(--text-primary);">{{ $item->title }}</div>
                            @if($item->jobCard)
                                <div style="font-size: 0.74rem; color: var(--primary);">Job Card: {{ $item->jobCard->job_id }}</div>
                            @endif
                            @if($item->description)
                                <div style="font-size: 0.76rem; color: var(--text-muted); max-width: 280px;">{{ \Illuminate\Support\Str::limit($item->description, 80) }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge-status">{{ \App\Models\StaffWorkAssignment::WORK_TYPES[$item->work_type] ?? $item->work_type }}</span>
                            <div style="font-size: 0.72rem; margin-top: 3px; color: {{ $item->priority === 'urgent' || $item->priority === 'high' ? '#b91c1c' : 'var(--text-muted)' }};">
                                Priority: {{ ucfirst($item->priority) }}
                            </div>
                        </td>
                        <td>
                            <span class="badge-status {{ $item->status === 'completed' ? 'status-FINISHED' : ($item->status === 'on_hold' ? 'status-CANCELLED' : 'status-TESTING') }}">
                                {{ \App\Models\StaffWorkAssignment::STATUSES[$item->status] ?? $item->status }}
                            </span>
                        </td>
                        <td style="max-width: 250px;">
                            @if($item->latestUpdate)
                                <div style="font-size: 0.78rem; color: var(--text-primary);">{{ \Illuminate\Support\Str::limit($item->latestUpdate->progress_note, 70) }}</div>
                                <div style="font-size: 0.7rem; color: var(--text-muted);">
                                    {{ $item->latestUpdate->update_date->format('d M Y') }} • {{ $item->latestUpdate->hours_worked }}h ({{ $item->updates_count }} updates)
                                </div>
                            @else
                                <span style="font-size: 0.76rem; color: var(--text-muted);">No updates yet</span>
                            @endif
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            @if(auth()->user()->hasAnyPermission(['work_assignments.edit', 'work_assignments.add']))
                            <button type="button" class="btn-erp btn-erp-primary btn-erp-sm" onclick='openUpdateModal(@json($item))' title="Post Daily Update">
                                <i class="fa-solid fa-pen-to-square"></i> Update
                            </button>
                            @endif
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="viewHistory({{ $item->id }})" title="View Update History">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </button>
                            @if(auth()->user()->hasPermission('work_assignments.delete'))
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="deleteAssignment({{ $item->id }})" title="Delete">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">{{ $assignments->links() }}</div>
</div>

<!-- Assign Work Modal -->
<div class="erp-modal-backdrop" id="assign-work-modal">
    <div class="erp-modal" style="max-width: 620px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title">Assign Regular / Daily Work</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('assign-work-modal')">&times;</button>
        </div>
        <form onsubmit="saveAssignment(event)">
            <div class="erp-modal-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label required">Staff Member</label>
                        <select name="user_id" class="form-control-erp" required>
                            <option value="">Select Staff...</option>
                            @foreach($staff as $s)
                                <option value="{{ $s->id }}">{{ $s->employee_code ?? ('USR-' . $s->id) }} — {{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Link Job Card (Optional)</label>
                        <select name="job_card_id" class="form-control-erp">
                            <option value="">— None (General Work) —</option>
                            @foreach($jobCards as $jc)
                                <option value="{{ $jc->id }}">{{ $jc->job_id }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label required">Work Title</label>
                    <input type="text" name="title" class="form-control-erp" required placeholder="e.g., Stator winding prep / Daily bay maintenance">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label required">Work Type</label>
                        <select name="work_type" class="form-control-erp" required>
                            @foreach(\App\Models\StaffWorkAssignment::WORK_TYPES as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Priority</label>
                        <select name="priority" class="form-control-erp" required>
                            @foreach(\App\Models\StaffWorkAssignment::PRIORITIES as $val => $label)
                                <option value="{{ $val }}" {{ $val === 'normal' ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Assigned Date</label>
                        <input type="date" name="assigned_date" class="form-control-erp" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Due Date</label>
                        <input type="date" name="due_date" class="form-control-erp">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Instructions / Description</label>
                    <textarea name="description" class="form-control-erp" rows="3" placeholder="Work instructions..."></textarea>
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('assign-work-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary">Assign Work</button>
            </div>
        </form>
    </div>
</div>

<!-- Post Daily Update Modal -->
<div class="erp-modal-backdrop" id="daily-update-modal">
    <div class="erp-modal" style="max-width: 520px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="update-modal-title">Post Daily Work Update</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('daily-update-modal')">&times;</button>
        </div>
        <form onsubmit="saveDailyUpdate(event)">
            <input type="hidden" id="upd-assignment-id">
            <div class="erp-modal-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr 120px; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label required">Update Date</label>
                        <input type="date" id="upd-date" name="update_date" class="form-control-erp" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Status</label>
                        <select id="upd-status" name="status" class="form-control-erp" required>
                            @foreach(\App\Models\StaffWorkAssignment::STATUSES as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Hours</label>
                        <input type="number" step="0.5" min="0" max="24" id="upd-hours" name="hours_worked" class="form-control-erp" value="0">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label required">Daily Progress Note</label>
                    <textarea id="upd-note" name="progress_note" class="form-control-erp" rows="3" required placeholder="What work was completed today? Any blockers?"></textarea>
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('daily-update-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary">Save Update</button>
            </div>
        </form>
    </div>
</div>

<!-- History Modal -->
<div class="erp-modal-backdrop" id="history-modal">
    <div class="erp-modal" style="max-width: 640px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="history-modal-title">Daily Update History</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('history-modal')">&times;</button>
        </div>
        <div class="erp-modal-body" id="history-modal-body" style="max-height: 65vh; overflow-y: auto;">
            Loading...
        </div>
        <div class="erp-modal-footer">
            <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('history-modal')">Close</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
async function saveAssignment(e) {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(e.target).entries());
    if (!payload.job_card_id) payload.job_card_id = null;
    try {
        const res = await fetch(`{{ url('/work-assignments') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Failed');
        Swal.fire('Assigned!', data.message, 'success').then(() => location.reload());
    } catch (err) {
        Swal.fire('Error', err.message, 'error');
    }
}

function openUpdateModal(item) {
    document.getElementById('update-modal-title').textContent = 'Daily Update — ' + item.title;
    document.getElementById('upd-assignment-id').value = item.id;
    document.getElementById('upd-status').value = item.status === 'pending' ? 'in_progress' : item.status;
    document.getElementById('upd-hours').value = '0';
    document.getElementById('upd-note').value = '';
    openModal('daily-update-modal');
}

async function saveDailyUpdate(e) {
    e.preventDefault();
    const id = document.getElementById('upd-assignment-id').value;
    const payload = Object.fromEntries(new FormData(e.target).entries());
    try {
        const res = await fetch(`{{ url('/work-assignments') }}/${id}/updates`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Failed');
        Swal.fire('Saved!', data.message, 'success').then(() => location.reload());
    } catch (err) {
        Swal.fire('Error', err.message, 'error');
    }
}

async function viewHistory(id) {
    document.getElementById('history-modal-body').innerHTML = 'Loading...';
    openModal('history-modal');
    try {
        const res = await fetch(`{{ url('/work-assignments') }}/${id}/history`, {
            headers: { 'Accept': 'application/json' }
        });
        const json = await res.json();
        const data = (json && json.data && json.data.updates) ? json.data : json;
        document.getElementById('history-modal-title').textContent = 'History — ' + (data.title || '');
        if (!data.updates || data.updates.length === 0) {
            document.getElementById('history-modal-body').innerHTML = '<p style="color: var(--text-muted);">No daily updates recorded yet.</p>';
            return;
        }
        const html = data.updates.map(u => `
            <div style="border-left: 3px solid var(--primary); padding: 8px 12px; margin-bottom: 12px; background: #f8fafc; border-radius: 4px;">
                <div style="display: flex; justify-content: space-between; font-size: 0.78rem; color: var(--text-muted); margin-bottom: 4px;">
                    <strong>${String(u.update_date).substring(0, 10)} • ${u.user?.name || 'Staff'}</strong>
                    <span>${u.status.replace('_', ' ').toUpperCase()} • ${u.hours_worked} hrs</span>
                </div>
                <div style="font-size: 0.88rem; color: var(--text-primary);">${u.progress_note}</div>
            </div>
        `).join('');
        document.getElementById('history-modal-body').innerHTML = html;
    } catch (err) {
        document.getElementById('history-modal-body').innerHTML = '<p style="color: #b91c1c;">Failed to load history.</p>';
    }
}

async function deleteAssignment(id) {
    const confirm = await Swal.fire({
        title: 'Delete this work assignment?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete'
    });
    if (!confirm.isConfirmed) return;
    try {
        const res = await fetch(`{{ url('/work-assignments') }}/${id}`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Failed');
        location.reload();
    } catch (err) {
        Swal.fire('Error', err.message, 'error');
    }
}
</script>
@endpush
