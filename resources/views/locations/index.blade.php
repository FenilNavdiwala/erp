@extends('layout.app')

@section('title', 'Workshop Locations')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Workshop Locations & Storage Bays</h1>
        <p class="page-subtitle">Physical bays, inspection stations, rewinding shop, VPI plant, and storage racks</p>
    </div>
    <div>
        <button type="button" class="btn-erp btn-erp-primary" onclick="openAddLocationModal()">
            <i class="fa-solid fa-plus"></i> Add New Location
        </button>
    </div>
</div>

<div class="erp-card">
    <!-- Filter bar -->
    <form method="GET" action="{{ url('/locations') }}" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
        <div style="flex: 1; min-width: 220px; max-width: 320px;">
            <input type="text" name="search" class="form-control-erp" value="{{ request('search') }}" placeholder="Search location code or name...">
        </div>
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

        <a href="{{ url('/locations') }}" class="btn-erp btn-erp-secondary" title="Reset all filters to default">
            <i class="fa-solid fa-rotate-left"></i> Reset
        </a>
    </form>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Location Code</th>
                    <th>Location Name</th>
                    <th>Description</th>
                    <th>Current Motors</th>
                    <th>Material Lots</th>
                    <th>Status</th>
                    <th style="text-align: right; width: 90px; white-space: nowrap;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($locations as $loc)
                    <tr>
                        <td class="mono"><strong>{{ $loc->code }}</strong></td>
                        <td>
                            <div style="font-weight: 600;">{{ $loc->name }}</div>
                        </td>
                        <td>{{ $loc->description ?? '—' }}</td>
                        <td>
                            <a href="{{ url('/motors?location_id=' . $loc->id) }}" class="user-badge" style="background: #eff6ff; color: var(--primary); text-decoration: none;" title="View motors in {{ $loc->name }}">
                                {{ $loc->motors_count }} motors
                            </a>
                        </td>
                        <td>
                            <span class="user-badge" style="background: #f1f5f9; color: var(--secondary);">
                                {{ $loc->material_lots_count }} lots
                            </span>
                        </td>
                        <td>
                            <span class="badge-status {{ $loc->is_active ? 'status-FINISHED' : 'status-CANCELLED' }}">
                                {{ $loc->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick='editLocation(@json($loc))'>
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="toggleLocationStatus({{ $loc->id }})">
                                <i class="fa-solid {{ $loc->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $locations->links() }}
    </div>
</div>

<!-- Location Modal -->
<div class="erp-modal-backdrop" id="location-modal">
    <div class="erp-modal">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="location-modal-title">Add Workshop Location</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('location-modal')">&times;</button>
        </div>
        <form id="location-form" onsubmit="saveLocation(event)">
            <input type="hidden" id="loc-id" name="id">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="loc-code">Location Code</label>
                    <input type="text" id="loc-code" name="code" class="form-control-erp" required placeholder="e.g., LOC-BAY01" style="text-transform: uppercase;">
                </div>

                <div class="form-group">
                    <label class="form-label required" for="loc-name">Location / Bay Name</label>
                    <input type="text" id="loc-name" name="name" class="form-control-erp" required placeholder="e.g., Workshop Bay 1 (Heavy Rewind)">
                </div>

                <div class="form-group">
                    <label class="form-label" for="loc-desc">Description</label>
                    <textarea id="loc-desc" name="description" class="form-control-erp" rows="2" placeholder="Crane capacity, bay assignment..."></textarea>
                </div>
            </div>

            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('location-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="save-loc-btn">Save Location</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openAddLocationModal() {
        document.getElementById('location-modal-title').innerText = 'Add Workshop Location';
        document.getElementById('location-form').reset();
        document.getElementById('loc-id').value = '';
        openModal('location-modal');
    }

    function editLocation(loc) {
        document.getElementById('location-modal-title').innerText = 'Edit Location — ' + loc.code;
        document.getElementById('loc-id').value = loc.id;
        document.getElementById('loc-code').value = loc.code;
        document.getElementById('loc-name').value = loc.name;
        document.getElementById('loc-desc').value = loc.description || '';
        openModal('location-modal');
    }

    async function saveLocation(e) {
        e.preventDefault();
        const id = document.getElementById('loc-id').value;
        const url = id ? `${APP_URL}/api/locations/${id}` : `${APP_URL}/api/locations`;
        const method = id ? 'PUT' : 'POST';

        const payload = {
            code: document.getElementById('loc-code').value.toUpperCase(),
            name: document.getElementById('loc-name').value,
            description: document.getElementById('loc-desc').value || null,
        };

        const btn = document.getElementById('save-loc-btn');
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
                closeModal('location-modal');
                showToast(data.message || 'Saved successfully!');
                setTimeout(() => window.location.reload(), 600);
            } else {
                const msg = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Error saving location');
                showToast(msg, 'error');
            }
        } catch (err) {
            showToast('Network error while saving.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Save Location';
        }
    }

    async function toggleLocationStatus(id) {
        const result = await swalConfirm('Toggle Location Status', 'Change the active status of this location?');
        if (!result.isConfirmed) return;
        try {
            const res = await fetch(`${APP_URL}/api/locations/${id}/toggle-status`, {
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
