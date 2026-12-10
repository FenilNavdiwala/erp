@extends('layout.app')

@section('title', 'Organizations')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Organizations & Workshop Units</h1>
        <p class="page-subtitle">Manage multi-organization units and switch active workspace as Super Administrator</p>
    </div>
    <div>
        <button type="button" class="btn-erp btn-erp-primary" onclick="openAddOrgModal()">
            <i class="fa-solid fa-plus"></i> Add New Organization
        </button>
    </div>
</div>

<div class="erp-card">
    <form method="GET" action="{{ url('/organizations') }}" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
        <div style="flex: 1; min-width: 220px; max-width: 320px;">
            <input type="text" name="search" class="form-control-erp" value="{{ request('search') }}" placeholder="Search code or organization name...">
        </div>
        <div style="width: 170px;">
            @php $currentStatus = request('status', 'active'); @endphp
            <select name="status" class="form-control-erp">
                <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>● Active</option>
                <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>○ Inactive</option>
                <option value="all" {{ $currentStatus === 'all' ? 'selected' : '' }}>All Statuses</option>
            </select>
        </div>
        <button type="submit" class="btn-erp btn-erp-primary">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="{{ url('/organizations') }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-rotate-left"></i> Reset
        </a>
    </form>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Organization Name</th>
                    <th>Contact</th>
                    <th>Users</th>
                    <th>Bays</th>
                    <th>Motors</th>
                    <th>Status</th>
                    <th style="text-align: right; white-space: nowrap;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($organizations as $org)
                    <tr>
                        <td class="mono"><strong>{{ $org->code }}</strong></td>
                        <td>
                            <div style="font-weight: 600;">{{ $org->name }}</div>
                            @if($activeOrganizationId === $org->id)
                                <span class="badge-status status-FINISHED" style="font-size: 0.68rem;">Active View</span>
                            @endif
                        </td>
                        <td>
                            <div>{{ $org->phone ?? '—' }}</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $org->email ?? '' }}</div>
                        </td>
                        <td><span class="user-badge">{{ $org->users_count }} users</span></td>
                        <td><span class="user-badge">{{ $org->locations_count }} bays</span></td>
                        <td><span class="user-badge">{{ $org->motors_count }} motors</span></td>
                        <td>
                            <span class="badge-status {{ $org->is_active ? 'status-FINISHED' : 'status-CANCELLED' }}">
                                {{ $org->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            @if($org->is_active)
                                <form action="{{ route('organizations.switch') }}" method="POST" style="display: inline;">
                                    @csrf
                                    <input type="hidden" name="organization_id" value="{{ $org->id }}">
                                    <button type="submit" class="btn-erp btn-erp-secondary btn-erp-sm" title="Switch to {{ $org->name }}">
                                        <i class="fa-solid fa-right-left"></i>
                                    </button>
                                </form>
                            @endif
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick='editOrg(@json($org))' title="Edit">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="toggleOrgStatus({{ $org->id }})" title="Toggle Status">
                                <i class="fa-solid {{ $org->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $organizations->links() }}
    </div>
</div>

<!-- Organization Modal -->
<div class="erp-modal-backdrop" id="org-modal">
    <div class="erp-modal">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="org-modal-title">Add Organization</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('org-modal')">&times;</button>
        </div>
        <form id="org-form" onsubmit="saveOrg(event)">
            <input type="hidden" id="org-id" name="id">
            <div class="erp-modal-body">
                <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label required" for="org-code">Code</label>
                        <input type="text" id="org-code" class="form-control-erp" required placeholder="e.g., ORG-PUNE" style="text-transform: uppercase;">
                    </div>
                    <div class="form-group">
                        <label class="form-label required" for="org-name">Organization Name</label>
                        <input type="text" id="org-name" class="form-control-erp" required placeholder="e.g., Kranti Engineers - Pune">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label" for="org-phone">Phone</label>
                        <input type="text" id="org-phone" class="form-control-erp" placeholder="+91 ...">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="org-email">Email</label>
                        <input type="email" id="org-email" class="form-control-erp" placeholder="unit@krantierp.com">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="org-gst">GST Number</label>
                    <input type="text" id="org-gst" class="form-control-erp" placeholder="27AAAC...">
                </div>
                <div class="form-group">
                    <label class="form-label" for="org-address">Address</label>
                    <textarea id="org-address" class="form-control-erp" rows="2" placeholder="Workshop address..."></textarea>
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('org-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="save-org-btn">Save Organization</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openAddOrgModal() {
        document.getElementById('org-modal-title').innerText = 'Add Organization';
        document.getElementById('org-form').reset();
        document.getElementById('org-id').value = '';
        openModal('org-modal');
    }

    function editOrg(org) {
        document.getElementById('org-modal-title').innerText = 'Edit Organization — ' + org.code;
        document.getElementById('org-id').value = org.id;
        document.getElementById('org-code').value = org.code;
        document.getElementById('org-name').value = org.name;
        document.getElementById('org-phone').value = org.phone || '';
        document.getElementById('org-email').value = org.email || '';
        document.getElementById('org-gst').value = org.gst_number || '';
        document.getElementById('org-address').value = org.address || '';
        openModal('org-modal');
    }

    async function saveOrg(e) {
        e.preventDefault();
        const id = document.getElementById('org-id').value;
        const url = id ? `${APP_URL}/api/organizations/${id}` : `${APP_URL}/api/organizations`;
        const method = id ? 'PUT' : 'POST';

        const payload = {
            code: document.getElementById('org-code').value.toUpperCase(),
            name: document.getElementById('org-name').value,
            phone: document.getElementById('org-phone').value || null,
            email: document.getElementById('org-email').value || null,
            gst_number: document.getElementById('org-gst').value || null,
            address: document.getElementById('org-address').value || null,
        };

        const btn = document.getElementById('save-org-btn');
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
                closeModal('org-modal');
                showToast(data.message || 'Saved successfully!');
                setTimeout(() => window.location.reload(), 600);
            } else {
                const msg = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Error saving organization');
                showToast(msg, 'error');
            }
        } catch (err) {
            showToast('Network error while saving.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Save Organization';
        }
    }

    async function toggleOrgStatus(id) {
        const result = await swalConfirm('Toggle Organization Status', 'Change the active status of this organization?');
        if (!result.isConfirmed) return;
        try {
            const res = await fetch(`${APP_URL}/api/organizations/${id}/toggle-status`, {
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
