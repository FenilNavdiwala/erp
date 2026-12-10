@extends('layout.app')

@section('title', 'User Management')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">System Users & Workshop Staff</h1>
        <p class="page-subtitle">Configure technicians, testing engineers, supervisors, and assign system access roles</p>
    </div>
    <div>
        <button type="button" class="btn-erp btn-erp-primary" onclick="openAddUserModal()">
            <i class="fa-solid fa-user-plus"></i> Add New User
        </button>
    </div>
</div>

<div class="erp-card">
    <form method="GET" action="{{ url('/users') }}" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap;">
        <div style="width: 220px;">
            <select name="role_id" class="form-control-erp">
                <option value="">All Roles</option>
                @foreach($roles as $r)
                    <option value="{{ $r->id }}" {{ request('role_id') == $r->id ? 'selected' : '' }}>{{ $r->display_name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        @if(request()->filled('role_id'))
            <a href="{{ url('/users') }}" class="btn-erp btn-erp-secondary">Reset</a>
        @endif
    </form>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>User / Staff</th>
                    <th>Email / Login</th>
                    <th>Phone</th>
                    <th>Organization</th>
                    <th>Assigned Role</th>
                    <th>Salary Package</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th style="text-align: right; width: 90px; white-space: nowrap;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                    <tr>
                        <td>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div class="user-avatar" style="width: 32px; height: 32px; font-size: 0.8rem;">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div style="font-weight: 600;">{{ $user->name }}</div>
                                    <div style="font-size: 0.72rem; color: var(--text-muted);">
                                        <span class="mono">{{ $user->employee_code ?? '—' }}</span>
                                        @if($user->designation) • {{ $user->designation }} @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($user->can_login ?? true)
                                {{ $user->email ?? '—' }}
                            @else
                                <span class="badge-status" style="background: #f1f5f9; color: #475569;">Payroll Only (No Login)</span>
                            @endif
                        </td>
                        <td class="mono">{{ $user->phone ?? '—' }}</td>
                        <td>
                            @if($user->organization)
                                <span class="user-badge" style="background: #f1f5f9; color: var(--secondary);">
                                    {{ $user->organization->name }} ({{ $user->organization->code }})
                                </span>
                            @else
                                <span style="color: var(--text-muted); font-size: 0.8rem;">All / Global</span>
                            @endif
                        </td>
                        <td>
                            @if($user->role)
                                <span class="user-badge" style="background: #eff6ff; color: var(--primary);">
                                    {{ $user->role->display_name }}
                                </span>
                            @else
                                <span style="color: var(--text-muted); font-size: 0.8rem;">—</span>
                            @endif
                        </td>
                        <td class="mono" style="font-weight: 600;">
                            ₹{{ number_format($user->gross_package, 2) }}
                            <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 400;">{{ ucfirst($user->salary_type ?? 'monthly') }}</div>
                        </td>
                        <td>
                            <span class="badge-status {{ $user->is_active ? 'status-FINISHED' : 'status-CANCELLED' }}">
                                {{ $user->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>{{ $user->created_at->format('d/m/Y') }}</td>
                        <td style="text-align: right; white-space: nowrap;">
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick='editUser(@json($user))'>
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="toggleUserStatus({{ $user->id }})">
                                <i class="fa-solid {{ $user->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $users->links() }}
    </div>
</div>

<div class="erp-card">
    <div class="page-header" style="margin-bottom: 16px;">
        <div>
            <h2 class="page-title" style="font-size: 1.15rem;">Customer Master</h2>
            <p class="page-subtitle">Check a box to give that user Add, Edit, Delete, View, or Print</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Role</th>
                    @foreach($customerActions as $label)
                        <th style="text-align: center;">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($customerUsers as $customerUser)
                    <tr>
                        <td style="font-weight: 600;">{{ $customerUser->name }}</td>
                        <td>{{ $customerUser->role->display_name ?? 'No Role' }}</td>
                        @foreach($customerActions as $permission => $label)
                            <td style="text-align: center;">
                                <input
                                    type="checkbox"
                                    class="customer-perm-checkbox"
                                    data-user="{{ $customerUser->id }}"
                                    data-permission="{{ $permission }}"
                                    @checked($customerUser->isSuperAdmin() || $customerUser->permissions->contains('name', $permission))
                                    @disabled($customerUser->isSuperAdmin())
                                    onchange="saveCustomerPermission(this)"
                                    style="accent-color: var(--primary); width: 16px; height: 16px;"
                                    aria-label="{{ $label }} for {{ $customerUser->name }}"
                                >
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@if(Auth::user()?->isSuperAdmin())
@php
    $adminUsersForRewinding = $customerUsers->filter(fn ($u) => $u->hasRole('admin') && !$u->isSuperAdmin());
@endphp
<div class="erp-card" style="margin-top: 24px;">
    <div class="page-header" style="margin-bottom: 16px;">
        <div>
            <h2 class="page-title" style="font-size: 1.15rem;">Rewinding Specifications Access (Admin Users)</h2>
            <p class="page-subtitle">Only Super Admin can grant or revoke access to the Rewinding Specifications module for individual Admin users.</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Admin User</th>
                    <th>Email</th>
                    <th style="text-align: center;">Allow Rewinding Specifications</th>
                </tr>
            </thead>
            <tbody>
                @forelse($adminUsersForRewinding as $adminUser)
                    <tr>
                        <td style="font-weight: 600;">{{ $adminUser->name }}</td>
                        <td>{{ $adminUser->email }}</td>
                        <td style="text-align: center;">
                            <input
                                type="checkbox"
                                data-user="{{ $adminUser->id }}"
                                @checked($adminUser->permissions->contains('name', \App\Models\User::REWINDING_SPECS_PERMISSION))
                                onchange="saveRewindingPermission(this)"
                                style="accent-color: var(--primary); width: 16px; height: 16px;"
                                aria-label="Allow Rewinding Specifications for {{ $adminUser->name }}"
                            >
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" style="text-align: center; color: var(--text-muted); padding: 16px;">No Admin users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

<!-- User Modal -->
<div class="erp-modal-backdrop" id="user-modal">
    <div class="erp-modal" style="max-width: 820px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="user-modal-title">Add New Staff / User</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('user-modal')">&times;</button>
        </div>
        <form id="user-form" onsubmit="saveUser(event)">
            <input type="hidden" id="user-id" name="id">
            <div class="erp-modal-body" style="max-height: 75vh; overflow-y: auto;">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 14px; margin-bottom: 10px;">
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label class="form-label required" for="user-name">Full Name</label>
                        <input type="text" id="user-name" name="name" class="form-control-erp" required placeholder="e.g., Rajesh Sharma">
                    </div>
                    <div style="padding-top: 20px;">
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 600;">
                            <input type="checkbox" id="user-can-login" name="can_login" value="1" checked onchange="toggleLoginFields()">
                            Allow ERP Login
                        </label>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <label class="form-label required" id="user-email-label" for="user-email">Email Address</label>
                        <input type="email" id="user-email" name="email" class="form-control-erp" required placeholder="rajesh@krantierp.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="user-phone">Phone Number</label>
                        <input type="text" id="user-phone" name="phone" class="form-control-erp" placeholder="+91 9876543210">
                    </div>
                </div>

                <div id="user-login-fields" style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <label class="form-label required" id="user-role-label" for="user-role">System Role</label>
                            @if(Auth::user()?->hasAnyPermission(['roles.add', 'roles.manage']))
                                <button type="button" onclick="openAddRoleModal()" style="background: none; border: none; padding: 0; color: var(--primary); cursor: pointer; font-size: 0.75rem; font-weight: 600;">+ Manage Roles</button>
                            @endif
                        </div>
                        <select id="user-role" name="role_id" class="form-control-erp" required>
                            <option value="">— Select Role —</option>
                            @foreach($roles as $r)
                                <option value="{{ $r->id }}">{{ $r->display_name }} ({{ $r->name }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" id="user-pwd-label" for="user-password">Password</label>
                        <input type="password" id="user-password" name="password" class="form-control-erp" placeholder="Min 8 characters">
                    </div>
                </div>
                @if(Auth::user()?->isSuperAdmin())
                <div class="form-group">
                    <label class="form-label" for="user-organization">Organization</label>
                    <select id="user-organization" name="organization_id" class="form-control-erp">
                        <option value="">All / Global (Superadmin)</option>
                        @foreach($organizations ?? collect() as $org)
                            <option value="{{ $org->id }}">{{ $org->name }} ({{ $org->code }})</option>
                        @endforeach
                    </select>
                </div>
                @endif

                <hr style="margin: 14px 0; border-color: var(--border-color);">
                <h4 style="font-size: 0.88rem; font-weight: 700; margin-bottom: 10px;">HR & Payroll Details</h4>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label" for="user-designation">Designation</label>
                        <input type="text" id="user-designation" name="designation" class="form-control-erp" placeholder="e.g., Winder">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="user-department">Department</label>
                        <input type="text" id="user-department" name="department" class="form-control-erp" placeholder="e.g., Rewinding">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="user-joining">Joining Date</label>
                        <input type="date" id="user-joining" name="joining_date" class="form-control-erp">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 130px 1fr 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label" for="user-salary-type">Salary Type</label>
                        <select id="user-salary-type" name="salary_type" class="form-control-erp">
                            <option value="monthly">Monthly</option>
                            <option value="daily">Daily Rate</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="user-basic">Basic (₹)</label>
                        <input type="number" step="0.01" min="0" id="user-basic" name="basic_salary" class="form-control-erp" value="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="user-hra">HRA (₹)</label>
                        <input type="number" step="0.01" min="0" id="user-hra" name="hra" class="form-control-erp" value="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="user-conveyance">Conveyance (₹)</label>
                        <input type="number" step="0.01" min="0" id="user-conveyance" name="conveyance_allowance" class="form-control-erp" value="0">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label" for="user-other-allow">Other Allowance (₹)</label>
                        <input type="number" step="0.01" min="0" id="user-other-allow" name="other_allowance" class="form-control-erp" value="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="user-ot-rate">OT Rate / Hr (₹)</label>
                        <input type="number" step="0.01" min="0" id="user-ot-rate" name="overtime_hourly_rate" class="form-control-erp" value="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="user-tds">Monthly TDS (₹)</label>
                        <input type="number" step="0.01" min="0" id="user-tds" name="tds_monthly" class="form-control-erp" value="0">
                    </div>
                </div>

                <div style="display: flex; gap: 18px; margin: 6px 0 12px; flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                        <input type="checkbox" id="user-pf" name="pf_applicable" value="1" checked> PF (12%)
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                        <input type="checkbox" id="user-esic" name="esic_applicable" value="1" checked> ESIC (0.75% ≤ ₹21k)
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                        <input type="checkbox" id="user-pt" name="pt_applicable" value="1" checked> Professional Tax
                    </label>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label" for="user-bank">Bank Name</label>
                        <input type="text" id="user-bank" name="bank_name" class="form-control-erp">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="user-acc">Account Number</label>
                        <input type="text" id="user-acc" name="account_number" class="form-control-erp">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="user-ifsc">IFSC Code</label>
                        <input type="text" id="user-ifsc" name="ifsc_code" class="form-control-erp">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label" for="user-pan">PAN Number</label>
                        <input type="text" id="user-pan" name="pan_number" class="form-control-erp">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="user-uan">PF UAN</label>
                        <input type="text" id="user-uan" name="uan_number" class="form-control-erp">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="user-esic-no">ESIC Number</label>
                        <input type="text" id="user-esic-no" name="esic_number" class="form-control-erp">
                    </div>
                </div>
            </div>

            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('user-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="save-user-btn">Save User</button>
            </div>
        </form>
    </div>
</div>

@include('partials.role-form-modal')
@endsection

@push('scripts')
<script>
    window.onRoleSaved = function (role) {
        if (!role || !role.id) return;
        const userRoleSelect = document.getElementById('user-role');
        if (userRoleSelect && role.is_active) {
            const opt = new Option(`${role.display_name} (${role.name})`, String(role.id), true, true);
            userRoleSelect.add(opt);
            userRoleSelect.value = String(role.id);
        }
        const filterRoleSelect = document.querySelector('select[name="role_id"]');
        if (filterRoleSelect && role.is_active) {
            filterRoleSelect.add(new Option(role.display_name, String(role.id)));
        }
    };
    function toggleLoginFields() {
        const canLogin = document.getElementById('user-can-login').checked;
        const isNew = !document.getElementById('user-id').value;
        document.getElementById('user-email').required = canLogin;
        document.getElementById('user-role').required = canLogin;
        document.getElementById('user-password').required = canLogin && isNew;
        document.getElementById('user-email-label').classList.toggle('required', canLogin);
        document.getElementById('user-role-label').classList.toggle('required', canLogin);
        document.getElementById('user-login-fields').style.opacity = canLogin ? '1' : '0.55';
    }

    function openAddUserModal() {
        document.getElementById('user-modal-title').innerText = 'Add New Staff / User';
        document.getElementById('user-form').reset();
        document.getElementById('user-id').value = '';
        document.getElementById('user-can-login').checked = true;
        document.getElementById('user-pf').checked = true;
        document.getElementById('user-esic').checked = true;
        document.getElementById('user-pt').checked = true;
        document.getElementById('user-pwd-label').innerHTML = 'Password *';
        toggleLoginFields();
        openModal('user-modal');
    }

    function editUser(u) {
        document.getElementById('user-modal-title').innerText = 'Edit Staff / User — ' + u.name;
        document.getElementById('user-id').value = u.id;
        document.getElementById('user-name').value = u.name;
        document.getElementById('user-can-login').checked = u.can_login !== undefined ? !!u.can_login : true;
        document.getElementById('user-email').value = u.email || '';
        document.getElementById('user-phone').value = u.phone || '';
        document.getElementById('user-role').value = u.role_id || '';
        const orgEl = document.getElementById('user-organization');
        if (orgEl) orgEl.value = u.organization_id ? String(u.organization_id) : '';
        document.getElementById('user-password').value = '';
        document.getElementById('user-pwd-label').innerHTML = 'Password (Leave blank to keep current)';

        document.getElementById('user-designation').value = u.designation || '';
        document.getElementById('user-department').value = u.department || '';
        document.getElementById('user-joining').value = u.joining_date ? String(u.joining_date).substring(0, 10) : '';
        document.getElementById('user-salary-type').value = u.salary_type || 'monthly';
        document.getElementById('user-basic').value = u.basic_salary ?? 0;
        document.getElementById('user-hra').value = u.hra ?? 0;
        document.getElementById('user-conveyance').value = u.conveyance_allowance ?? 0;
        document.getElementById('user-other-allow').value = u.other_allowance ?? 0;
        document.getElementById('user-ot-rate').value = u.overtime_hourly_rate ?? 0;
        document.getElementById('user-tds').value = u.tds_monthly ?? 0;
        document.getElementById('user-pf').checked = u.pf_applicable !== undefined ? !!u.pf_applicable : true;
        document.getElementById('user-esic').checked = u.esic_applicable !== undefined ? !!u.esic_applicable : true;
        document.getElementById('user-pt').checked = u.pt_applicable !== undefined ? !!u.pt_applicable : true;
        document.getElementById('user-bank').value = u.bank_name || '';
        document.getElementById('user-acc').value = u.account_number || '';
        document.getElementById('user-ifsc').value = u.ifsc_code || '';
        document.getElementById('user-pan').value = u.pan_number || '';
        document.getElementById('user-uan').value = u.uan_number || '';
        document.getElementById('user-esic-no').value = u.esic_number || '';

        toggleLoginFields();
        openModal('user-modal');
    }

    async function saveUser(e) {
        e.preventDefault();
        const id = document.getElementById('user-id').value;
        const url = id ? `${APP_URL}/api/users/${id}` : `${APP_URL}/api/users`;
        const method = id ? 'PUT' : 'POST';

        const payload = {
            name: document.getElementById('user-name').value,
            can_login: document.getElementById('user-can-login').checked ? 1 : 0,
            email: document.getElementById('user-email').value || null,
            phone: document.getElementById('user-phone').value || null,
            role_id: document.getElementById('user-role').value || null,
            designation: document.getElementById('user-designation').value || null,
            department: document.getElementById('user-department').value || null,
            joining_date: document.getElementById('user-joining').value || null,
            salary_type: document.getElementById('user-salary-type').value,
            basic_salary: document.getElementById('user-basic').value || 0,
            hra: document.getElementById('user-hra').value || 0,
            conveyance_allowance: document.getElementById('user-conveyance').value || 0,
            other_allowance: document.getElementById('user-other-allow').value || 0,
            overtime_hourly_rate: document.getElementById('user-ot-rate').value || 0,
            tds_monthly: document.getElementById('user-tds').value || 0,
            pf_applicable: document.getElementById('user-pf').checked ? 1 : 0,
            esic_applicable: document.getElementById('user-esic').checked ? 1 : 0,
            pt_applicable: document.getElementById('user-pt').checked ? 1 : 0,
            bank_name: document.getElementById('user-bank').value || null,
            account_number: document.getElementById('user-acc').value || null,
            ifsc_code: document.getElementById('user-ifsc').value || null,
            pan_number: document.getElementById('user-pan').value || null,
            uan_number: document.getElementById('user-uan').value || null,
            esic_number: document.getElementById('user-esic-no').value || null,
        };
        const orgEl = document.getElementById('user-organization');
        if (orgEl) {
            payload.organization_id = orgEl.value || null;
        }

        const pwd = document.getElementById('user-password').value;
        if (pwd) payload.password = pwd;

        const btn = document.getElementById('save-user-btn');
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
                closeModal('user-modal');
                showToast(data.message || 'Saved successfully!');
                setTimeout(() => window.location.reload(), 600);
            } else {
                showToast(data.message || 'Error saving user', 'error');
            }
        } catch (err) {
            showToast('Network error while saving.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Save User';
        }
    }

    async function toggleUserStatus(id) {
        const result = await swalConfirm('Toggle User Status', 'Change the active status of this user account?');
        if (!result.isConfirmed) return;
        try {
            const res = await fetch(`${APP_URL}/api/users/${id}/toggle-status`, {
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
    async function saveCustomerPermission(checkbox) {
        const granted = checkbox.checked;
        checkbox.disabled = true;
        try {
            const res = await fetch(`${APP_URL}/api/users/${checkbox.dataset.user}/customer-permission`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    permission: checkbox.dataset.permission,
                    granted: granted
                })
            });
            const data = await res.json();
            if (res.ok) {
                showToast(data.message || 'Permission updated.');
            } else {
                checkbox.checked = !granted;
                showToast(data.message || 'Could not update permission', 'error');
            }
        } catch (e) {
            checkbox.checked = !granted;
            showToast('Network error.', 'error');
        } finally {
            checkbox.disabled = false;
        }
    }

    async function saveRewindingPermission(checkbox) {
        const granted = checkbox.checked;
        checkbox.disabled = true;
        try {
            const res = await fetch(`${APP_URL}/api/users/${checkbox.dataset.user}/rewinding-permission`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ granted: granted })
            });
            const data = await res.json();
            if (res.ok) {
                showToast(data.message || 'Rewinding permission updated.');
            } else {
                checkbox.checked = !granted;
                showToast(data.message || 'Could not update permission', 'error');
            }
        } catch (e) {
            checkbox.checked = !granted;
            showToast('Network error.', 'error');
        } finally {
            checkbox.disabled = false;
        }
    }
</script>
@endpush
