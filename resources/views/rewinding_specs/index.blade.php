@extends('layout.app')

@section('title', 'Rewinding Specifications')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Rewinding Specifications</h1>
        <p class="page-subtitle">Centralized password-protected view of all Job Card rewinding specifications and coil data</p>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        @if($isUnlocked)
            <a href="{{ route('rewinding-specs.export.excel', request()->query()) }}" class="btn-erp btn-erp-secondary">
                <i class="fa-solid fa-file-excel" style="color: #15803d;"></i> Export to Excel
            </a>
            <a href="{{ route('rewinding-specs.export.pdf', request()->query()) }}" target="_blank" class="btn-erp btn-erp-secondary">
                <i class="fa-solid fa-file-pdf" style="color: #dc2626;"></i> Download as PDF
            </a>
            @if($canChangePassword)
                <button type="button" class="btn-erp btn-erp-secondary" onclick="openModuleChangePasswordModal()">
                    <i class="fa-solid fa-key"></i> Change Password
                </button>
            @endif
            <form method="POST" action="{{ route('rewinding-specs.lock') }}" style="display: inline;">
                @csrf
                <button type="submit" class="btn-erp btn-erp-secondary">
                    <i class="fa-solid fa-lock"></i> Lock
                </button>
            </form>
        @else
            <button type="button" class="btn-erp btn-erp-primary" onclick="openModulePasswordModal()">
                <i class="fa-solid fa-unlock-keyhole"></i> Enter Password
            </button>
            @if($canChangePassword)
                <button type="button" class="btn-erp btn-erp-secondary" onclick="openModuleChangePasswordModal()">
                    <i class="fa-solid fa-key"></i> Change Password
                </button>
            @endif
        @endif
    </div>
</div>

@if(!$isUnlocked)
    <div class="erp-card" style="text-align: center; padding: 48px 24px; max-width: 560px; margin: 24px auto;">
        <div style="font-size: 2.5rem; color: #ea580c; margin-bottom: 12px;">
            <i class="fa-solid fa-lock"></i>
        </div>
        <h3 style="margin: 0 0 8px; color: #1e293b;">Password Verification Required</h3>
        <p style="margin: 0 0 20px; color: #64748b; font-size: 0.9rem;">
            Please enter the Rewinding Specifications password to view, search, filter, or export rewinding records.
        </p>
        <div style="display: inline-flex; gap: 10px; flex-wrap: wrap; justify-content: center;">
            <button type="button" class="btn-erp btn-erp-primary" onclick="openModulePasswordModal()">
                <i class="fa-solid fa-unlock-keyhole"></i> Enter Password
            </button>
            @if($canChangePassword)
                <button type="button" class="btn-erp btn-erp-secondary" onclick="openModuleChangePasswordModal()">
                    <i class="fa-solid fa-key"></i> Change Password
                </button>
            @endif
        </div>
    </div>
@else
    <!-- Advanced Filters & Search -->
    <div class="erp-card" style="margin-bottom: 18px;">
        <form method="GET" action="{{ route('rewinding-specs.index') }}">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-search">Keyword Search</label>
                    <input type="text" id="f-search" name="search" class="form-control-erp" value="{{ request('search') }}" placeholder="Job, Motor, Customer, Winding...">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-job-id">Job Card Number</label>
                    <input type="text" id="f-job-id" name="job_id" class="form-control-erp" value="{{ request('job_id') }}" placeholder="e.g. JOB-2026-000001">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-motor-type">Motor Type</label>
                    <select id="f-motor-type" name="motor_type" class="form-control-erp">
                        <option value="">All Motor Types</option>
                        @foreach($motorTypes as $code => $label)
                            <option value="{{ $code }}" @selected(request('motor_type') === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-serial">Motor Serial Number</label>
                    <input type="text" id="f-serial" name="motor_serial_no" class="form-control-erp" value="{{ request('motor_serial_no') }}" placeholder="Serial No...">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-customer">Customer Name</label>
                    <select id="f-customer" name="customer_id" class="form-control-erp">
                        <option value="">All Customers</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" @selected((string) request('customer_id') === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-vendor">Vendor Code</label>
                    <input type="text" id="f-vendor" name="vendor_code" class="form-control-erp" value="{{ request('vendor_code') }}" placeholder="Vendor code...">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-date-from">Date From</label>
                    <input type="date" id="f-date-from" name="date_from" class="form-control-erp" value="{{ request('date_from') }}">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-date-to">Date To</label>
                    <input type="date" id="f-date-to" name="date_to" class="form-control-erp" value="{{ request('date_to') }}">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-rewind-status">Rewinding Status</label>
                    <select id="f-rewind-status" name="rewinding_status" class="form-control-erp">
                        <option value="">All</option>
                        <option value="yes" @selected(request('rewinding_status') === 'yes')>Rewinding Required (Yes)</option>
                        <option value="no" @selected(request('rewinding_status') === 'no')>Not Required (No)</option>
                        <option value="unset" @selected(request('rewinding_status') === 'unset')>Not Set</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-job-status">Job Card Status</label>
                    <select id="f-job-status" name="job_status" class="form-control-erp">
                        <option value="">All Statuses</option>
                        <option value="open" @selected(request('job_status') === 'open')>Open</option>
                        <option value="in_progress" @selected(request('job_status') === 'in_progress')>In Progress</option>
                        <option value="completed" @selected(request('job_status') === 'completed')>Completed</option>
                        <option value="closed" @selected(request('job_status') === 'closed')>Closed</option>
                        <option value="cancelled" @selected(request('job_status') === 'cancelled')>Cancelled</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-gauge">Gauge Size</label>
                    <input type="text" id="f-gauge" name="gauge_size" class="form-control-erp" value="{{ request('gauge_size') }}" placeholder="e.g. SWG 21">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-connection">Connection</label>
                    <input type="text" id="f-connection" name="connection" class="form-control-erp" value="{{ request('connection') }}" placeholder="e.g. Star / Delta">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-kw-hp">kW / HP</label>
                    <input type="text" id="f-kw-hp" name="kw_hp" class="form-control-erp" value="{{ request('kw_hp') }}" placeholder="e.g. 37 / 50">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-rpm">RPM</label>
                    <input type="text" id="f-rpm" name="rpm" class="form-control-erp" value="{{ request('rpm') }}" placeholder="e.g. 1440">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-make">Make</label>
                    <input type="text" id="f-make" name="make" class="form-control-erp" value="{{ request('make') }}" placeholder="e.g. Siemens, ABB">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="f-frame">Frame</label>
                    <input type="text" id="f-frame" name="frame" class="form-control-erp" value="{{ request('frame') }}" placeholder="e.g. 132M">
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px;">
                <a href="{{ route('rewinding-specs.index') }}" class="btn-erp btn-erp-secondary btn-erp-sm">Reset</a>
                <button type="submit" class="btn-erp btn-erp-primary btn-erp-sm">
                    <i class="fa-solid fa-filter"></i> Apply Filters
                </button>
            </div>
        </form>
    </div>

    <!-- Structured Table -->
    <div class="erp-card">
        <div class="table-responsive">
            <table class="erp-table erp-datatable">
                <thead>
                    <tr>
                        <th>Job Card</th>
                        <th>Date</th>
                        <th>Customer &amp; Vendor</th>
                        <th>Motor &amp; Type</th>
                        <th>Rewinding Status</th>
                        <th>Winding Data &amp; Specs</th>
                        <th>Came / Rewinding Sheet</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jobCards as $jc)
                        @php
                            $m = $jc->motor;
                            $rd = is_array($jc->rewinding_data) ? $jc->rewinding_data : [];
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('job-cards.show', ['jobCard' => $jc->id, 'tab' => 'rewinding']) }}" class="mono" style="font-weight: 700; color: var(--primary);">
                                    {{ $jc->job_id }}
                                </a>
                                <div style="font-size: 0.75rem; color: #64748b;">{{ strtoupper(str_replace('_', ' ', $jc->status)) }}</div>
                            </td>
                            <td class="mono" style="font-size: 0.82rem;">{{ $jc->created_at?->format('d/m/Y') }}</td>
                            <td>
                                <div style="font-weight: 600;">{{ $rd['company_name'] ?? $m?->customer?->name ?? '—' }}</div>
                                <div style="font-size: 0.75rem; color: #64748b;">
                                    Vendor: {{ $m?->vendor_code ?: ($m?->customer?->vendor_code ?: '—') }}
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 600;">{{ $jc->motor_type ? ($motorTypes[$jc->motor_type] ?? $jc->motor_type) : '—' }}</div>
                                <div style="font-size: 0.75rem; color: #64748b;">
                                    {{ $m?->motor_id }} &bull; Sr: {{ $rd['sr_no'] ?? ($m?->motor_serial_no ?: '—') }}
                                </div>
                                <div style="font-size: 0.75rem; color: #64748b;">
                                    {{ $rd['make'] ?? $m?->make }} &bull; {{ $m?->rating_hp ? $m->rating_hp.' HP' : '' }} {{ $m?->rating_kw ? '/ '.$m->rating_kw.' kW' : '' }}
                                </div>
                            </td>
                            <td>
                                @if($jc->rewinding_required === true)
                                    <span class="badge-status status-IN_PROGRESS">Required (Yes)</span>
                                @elseif($jc->rewinding_required === false)
                                    <span class="badge-status status-FINISHED">Not Required (No)</span>
                                @else
                                    <span style="color: #64748b; font-size: 0.8rem;">Not Set</span>
                                @endif
                            </td>
                            <td style="max-width: 220px; font-size: 0.82rem; color: #334155;">
                                {{ \Illuminate\Support\Str::limit($jc->winding_details ?: '—', 90) }}
                            </td>
                            <td style="font-size: 0.78rem; color: #334155;">
                                <div><strong>Gauge:</strong> {{ $rd['rewind_gauge_size'] ?? ($rd['came_gauge_size'] ?? '—') }} &bull; <strong>Turns:</strong> {{ $rd['rewind_turns'] ?? ($rd['came_turns'] ?? '—') }}</div>
                                <div><strong>Conn:</strong> {{ $rd['rewind_connection'] ?? ($rd['came_connection'] ?? '—') }} &bull; <strong>Pitch:</strong> {{ $rd['rewind_slot_pitch'] ?? ($rd['came_slot_pitch'] ?? '—') }}</div>
                                <div><strong>Total Wt:</strong> {{ $rd['rewind_total_coil_wt'] ?? '—' }} &bull; <strong>Scrap Wt:</strong> {{ $rd['came_old_scrap_weight'] ?? '—' }}</div>
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('job-cards.show', ['jobCard' => $jc->id, 'tab' => 'rewinding']) }}" class="btn-erp btn-erp-secondary btn-erp-sm">
                                    Open
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 32px; color: #64748b;">No matching Rewinding Specifications records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($jobCards->hasPages())
            <div style="margin-top: 16px;">
                {{ $jobCards->links() }}
            </div>
        @endif
    </div>
@endif

<!-- Password Verification Modal -->
<div class="erp-modal-backdrop" id="rewinding-module-password-modal">
    <div class="erp-modal" style="max-width: 420px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title"><i class="fa-solid fa-lock" style="color: #ea580c;"></i> Rewinding Specifications Password</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('rewinding-module-password-modal')">&times;</button>
        </div>
        <form onsubmit="submitModulePassword(event)">
            <div class="erp-modal-body">
                <p style="font-size: 0.85rem; color: #64748b; margin-top: 0;">
                    Enter the password to access the Rewinding Specifications module.
                </p>
                <div class="form-group">
                    <label class="form-label required" for="rewinding-module-password-input">Password</label>
                    <input type="password" id="rewinding-module-password-input" class="form-control-erp" required autocomplete="current-password" placeholder="Enter password">
                </div>
                <div id="rewinding-module-password-error" style="display: none; color: #dc2626; font-size: 0.82rem; font-weight: 600;"></div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('rewinding-module-password-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="rewinding-module-unlock-btn">
                    <i class="fa-solid fa-unlock"></i> Unlock
                </button>
            </div>
        </form>
    </div>
</div>

@if($canChangePassword)
<!-- Change Password Modal -->
<div class="erp-modal-backdrop" id="rewinding-module-change-password-modal">
    <div class="erp-modal" style="max-width: 440px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title"><i class="fa-solid fa-key" style="color: var(--primary);"></i> Change Rewinding Password</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('rewinding-module-change-password-modal')">&times;</button>
        </div>
        <form id="rewinding-module-change-password-form" onsubmit="submitModulePasswordChange(event)">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="mod-current-password">Current Password</label>
                    <input type="password" id="mod-current-password" class="form-control-erp" required autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label class="form-label required" for="mod-new-password">New Password</label>
                    <input type="password" id="mod-new-password" class="form-control-erp" required minlength="6" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label class="form-label required" for="mod-new-password-confirm">Confirm New Password</label>
                    <input type="password" id="mod-new-password-confirm" class="form-control-erp" required minlength="6" autocomplete="new-password">
                </div>
                <div id="rewinding-module-change-error" style="display: none; color: #dc2626; font-size: 0.82rem; font-weight: 600;"></div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('rewinding-module-change-password-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="rewinding-module-change-btn">Update Password</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    function openModulePasswordModal() {
        const input = document.getElementById('rewinding-module-password-input');
        const err = document.getElementById('rewinding-module-password-error');
        if (err) { err.style.display = 'none'; err.textContent = ''; }
        if (input) input.value = '';
        openModal('rewinding-module-password-modal');
        setTimeout(() => { if (input) input.focus(); }, 100);
    }

    async function submitModulePassword(event) {
        event.preventDefault();
        const input = document.getElementById('rewinding-module-password-input');
        const err = document.getElementById('rewinding-module-password-error');
        const btn = document.getElementById('rewinding-module-unlock-btn');
        if (err) { err.style.display = 'none'; err.textContent = ''; }
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Verifying...';

        try {
            const res = await fetch(`{{ route('rewinding-specs.verify') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ password: input ? input.value : '' })
            });
            const data = await res.json();
            if (!res.ok) {
                if (err) {
                    err.textContent = data.message || 'Incorrect password.';
                    err.style.display = 'block';
                }
                return;
            }
            const params = new URLSearchParams(window.location.search);
            if (params.has('lock')) {
                params.delete('lock');
                const qs = params.toString();
                window.location.href = window.location.pathname + (qs ? '?' + qs : '');
            } else {
                window.location.reload();
            }
        } catch (e) {
            if (err) {
                err.textContent = 'Network error while verifying password.';
                err.style.display = 'block';
            }
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-unlock"></i> Unlock';
        }
    }

    function openModuleChangePasswordModal() {
        const form = document.getElementById('rewinding-module-change-password-form');
        const err = document.getElementById('rewinding-module-change-error');
        if (form) form.reset();
        if (err) { err.style.display = 'none'; err.textContent = ''; }
        openModal('rewinding-module-change-password-modal');
    }

    async function submitModulePasswordChange(event) {
        event.preventDefault();
        const err = document.getElementById('rewinding-module-change-error');
        const btn = document.getElementById('rewinding-module-change-btn');
        if (err) { err.style.display = 'none'; err.textContent = ''; }
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Updating...';

        try {
            const res = await fetch(`{{ route('job-cards.rewinding.change-password') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    current_password: document.getElementById('mod-current-password').value,
                    new_password: document.getElementById('mod-new-password').value,
                    new_password_confirmation: document.getElementById('mod-new-password-confirm').value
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
            closeModal('rewinding-module-change-password-modal');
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

    @if(!$isUnlocked)
    document.addEventListener('DOMContentLoaded', function () {
        openModulePasswordModal();
    });
    @endif
</script>
@endpush
