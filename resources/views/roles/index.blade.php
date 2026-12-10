@extends('layout.app')

@section('title', 'System Roles & Permissions')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">System Roles & Permission Matrix</h1>
        <p class="page-subtitle">Create dynamic system roles and configure granular access control per role</p>
    </div>
    @if(Auth::user()?->hasAnyPermission(['roles.add', 'roles.manage']))
    <div>
        <button type="button" class="btn-erp btn-erp-primary" onclick="openAddRoleModal()">
            <i class="fa-solid fa-plus"></i> Add System Role
        </button>
    </div>
    @endif
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Role Code</th>
                    <th>Display Name</th>
                    <th>Description</th>
                    <th>Assigned Staff</th>
                    <th>Permissions</th>
                    <th>Status</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($roles as $role)
                    <tr>
                        <td class="mono"><strong>{{ $role->name }}</strong></td>
                        <td>
                            <div style="font-weight: 700; color: var(--text-primary);">{{ $role->display_name }}</div>
                        </td>
                        <td style="color: var(--text-secondary); font-size: 0.82rem;">{{ $role->description }}</td>
                        <td>
                            <span class="user-badge" style="background: #f1f5f9; color: var(--secondary);">
                                {{ $role->users_count }} users
                            </span>
                        </td>
                        <td>
                            <span class="user-badge" style="background: #eff6ff; color: var(--primary);">
                                {{ $role->permissions->count() }} permissions
                            </span>
                        </td>
                        <td>
                            <span class="badge-status {{ $role->is_active ? 'status-FINISHED' : 'status-CANCELLED' }}">
                                {{ $role->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            @php
                                $coreRoles = ['superadmin', 'admin', 'management', 'supervisor', 'storekeeper', 'technician', 'testing', 'dispatch'];
                                $isCore = in_array($role->name, $coreRoles, true);
                                $canManageThisRole = $role->name !== 'superadmin' && ($role->name !== 'admin' || Auth::user()?->isSuperAdmin());
                            @endphp
                            @if($role->name === 'superadmin')
                                <span class="user-badge" style="background: #eff6ff; color: var(--primary);">Full System Access</span>
                            @elseif(!$canManageThisRole)
                                <span class="user-badge" style="background: #f1f5f9; color: var(--secondary);">Super Admin Only</span>
                            @else
                                <button type="button" class="btn-erp btn-erp-primary btn-erp-sm" onclick='openPermissionsModal(@json($role))'>
                                    <i class="fa-solid fa-key"></i> Permissions
                                </button>
                                <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick='editRole(@json($role), {{ $isCore ? "true" : "false" }})' title="Edit Role">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="toggleRoleStatus({{ $role->id }})" title="{{ $role->is_active ? 'Deactivate' : 'Activate' }}">
                                    <i class="fa-solid {{ $role->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                </button>
                                @if(!$isCore && $role->users_count === 0)
                                <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="deleteRole({{ $role->id }}, '{{ addslashes($role->display_name) }}')" title="Delete Role" style="color: var(--danger);">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                                @endif
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Permission Assignment Modal -->
<div class="erp-modal-backdrop" id="role-perm-modal">
    <div class="erp-modal" style="max-width: 920px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="role-perm-title">Edit Role Permissions</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('role-perm-modal')">&times;</button>
        </div>
        <form id="role-perm-form" onsubmit="saveRolePermissions(event)">
            <input type="hidden" id="edit-role-id">
            <div class="erp-modal-body">
                <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 16px;">
                    Check Add, Edit, Delete, View, or Print for each module. Users with this role receive the selected actions.
                </p>

                @php
                    $permissionsByName = $permissions->flatten(1)->keyBy('name');
                @endphp
                <div class="table-responsive">
                    <table class="erp-table">
                        <thead>
                            <tr>
                                <th>Module</th>
                                @foreach(\App\Support\PermissionMatrix::ACTIONS as $actionLabel)
                                    <th style="text-align: center; width: 80px;">{{ $actionLabel }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(\App\Support\PermissionMatrix::modules() as $module => $label)
                                <tr>
                                    <td style="font-weight: 600;">{{ $label }}</td>
                                    @foreach(\App\Support\PermissionMatrix::ACTIONS as $action => $actionLabel)
                                        @php $permissionName = $module.'.'.$action; @endphp
                                        <td style="text-align: center;">
                                            @if($permissionsByName->has($permissionName))
                                                <input type="checkbox" name="permissions[]" value="{{ $permissionsByName[$permissionName]->id }}" class="perm-checkbox" id="perm-{{ $permissionsByName[$permissionName]->id }}" aria-label="{{ $actionLabel }} {{ $label }}" style="accent-color: var(--primary); width: 16px; height: 16px;">
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('role-perm-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="save-perm-btn">Save Permissions</button>
            </div>
        </form>
    </div>
</div>

@include('partials.role-form-modal')
@endsection

@push('scripts')
<script>
    let currentRole = null;

    async function toggleRoleStatus(id) {
        try {
            const res = await fetch(`${APP_URL}/api/roles/${id}/toggle-status`, {
                method: 'PATCH',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            });
            const data = await res.json();
            if (res.ok) {
                showToast(data.message || 'Status updated');
                setTimeout(() => window.location.reload(), 500);
            } else {
                showToast(data.message || 'Failed to update status', 'error');
            }
        } catch (err) {
            showToast('Network error', 'error');
        }
    }

    async function deleteRole(id, name) {
        if (!confirm(`Delete system role "${name}"?`)) return;
        try {
            const res = await fetch(`${APP_URL}/api/roles/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            });
            const data = await res.json();
            if (res.ok) {
                showToast(data.message || 'Role deleted');
                setTimeout(() => window.location.reload(), 500);
            } else {
                showToast(data.message || 'Failed to delete role', 'error');
            }
        } catch (err) {
            showToast('Network error', 'error');
        }
    }

    function openPermissionsModal(role) {
        currentRole = role;
        document.getElementById('role-perm-title').innerText = `Configure Permissions — ${role.display_name}`;
        document.getElementById('edit-role-id').value = role.id;

        // Reset all checkboxes
        document.querySelectorAll('.perm-checkbox').forEach(cb => cb.checked = false);

        // Check active permissions for this role
        const activeIds = role.permissions.map(p => p.id);
        activeIds.forEach(id => {
            const cb = document.getElementById(`perm-${id}`);
            if (cb) cb.checked = true;
        });

        openModal('role-perm-modal');
    }

    async function saveRolePermissions(e) {
        e.preventDefault();
        const roleId = document.getElementById('edit-role-id').value;
        const selected = Array.from(document.querySelectorAll('.perm-checkbox:checked')).map(cb => parseInt(cb.value));

        const btn = document.getElementById('save-perm-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

        try {
            const res = await fetch(`${APP_URL}/api/roles/${roleId}/permissions`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ permission_ids: selected })
            });

            const data = await res.json();
            if (res.ok) {
                closeModal('role-perm-modal');
                showToast(data.message || 'Permissions updated successfully!');
                setTimeout(() => window.location.reload(), 600);
            } else {
                showToast(data.message || 'Error updating permissions', 'error');
            }
        } catch (err) {
            showToast('Network error while saving.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Save Permissions';
        }
    }
</script>
@endpush
