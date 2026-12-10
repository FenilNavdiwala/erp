@extends('layout.app')

@section('title', 'Job Cards')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Job Card Work Records</h1>
        <p class="page-subtitle">Central workshop repair file for motor dismantling, winding details, mechanical progress, and inspection sign-off</p>
    </div>
    @php
        $canInward = in_array(Auth::user()?->role?->name ?? 'admin', ['admin', 'supervisor', 'storekeeper']);
    @endphp
    @if($canInward)
    <div style="display: flex; gap: 10px;">
        <a href="{{ url('/motors/inward') }}" class="btn-erp btn-erp-primary">
            <i class="fa-solid fa-plus"></i> New Inward & Job Card
        </a>
    </div>
    @endif
</div>

<div class="erp-card">
    <!-- Filter bar -->
    <form id="jc-filter-form" onsubmit="event.preventDefault(); loadJobCards();" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
        <div style="flex: 1; min-width: 240px;">
            <input type="text" id="jc-search" name="search" class="form-control-erp" placeholder="Search Job ID, Motor ID, Barcode, Customer..." value="{{ request('search') }}">
        </div>
        <div style="width: 180px;">
            <select id="jc-status" name="status" class="form-control-erp">
                <option value="">All Statuses</option>
                <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed (Dispatched)</option>
                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
        </div>
        <div style="width: 200px;">
            <select id="jc-tech" name="technician_id" class="form-control-erp">
                <option value="">All Technicians</option>
                @foreach($technicians as $tech)
                    <option value="{{ $tech->id }}" {{ request('technician_id') == $tech->id ? 'selected' : '' }}>{{ $tech->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <button type="button" class="btn-erp btn-erp-secondary" onclick="resetJobCardFilters()">Reset</button>
    </form>

    <div class="table-responsive">
        <table class="erp-table" id="job-cards-table">
            <thead>
                <tr>
                    <th>Job Card ID</th>
                    <th>Motor ID & Barcode</th>
                    <th>Customer</th>
                    <th>Motor Make & Specs</th>
                    <th>Status</th>
                    <th>Dismantling Tech</th>
                    <th>Created At</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody id="job-cards-tbody">
                <tr>
                    <td colspan="8" style="text-align: center; padding: 32px; color: #64748b;">
                        <i class="fa-solid fa-spinner fa-spin"></i> Loading job cards...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div id="jc-pagination" style="margin-top: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;"></div>
</div>
@endsection

@push('scripts')
<script>
let jcDataTable = null;

function escHtml(val) {
    return String(val ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function formatDateTime(iso) {
    if (!iso) return { date: '—', time: '' };
    const d = new Date(iso);
    if (isNaN(d.getTime())) return { date: String(iso), time: '' };
    return {
        date: d.toLocaleDateString('en-GB'),
        time: d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' })
    };
}

function resetJobCardFilters() {
    document.getElementById('jc-search').value = '';
    document.getElementById('jc-status').value = '';
    document.getElementById('jc-tech').value = '';
    loadJobCards();
}

async function loadJobCards(page = 1) {
    const params = new URLSearchParams();
    const search = document.getElementById('jc-search').value.trim();
    const status = document.getElementById('jc-status').value;
    const tech = document.getElementById('jc-tech').value;
    if (search) params.set('search', search);
    if (status) params.set('status', status);
    if (tech) params.set('technician_id', tech);
    params.set('page', String(page));

    const tbody = document.getElementById('job-cards-tbody');
    const pagEl = document.getElementById('jc-pagination');
    try {
        const res = await erpApi(`${APP_URL}/api/job-cards?${params.toString()}`);
        if (!res.status) {
            throw new Error(res.message || 'Failed to load job cards');
        }

        const paginator = res.data || {};
        const rows = Array.isArray(paginator.data) ? paginator.data : (Array.isArray(res.data) ? res.data : []);
        if (jcDataTable) {
            jcDataTable.destroy();
            jcDataTable = null;
        }

        if (rows.length === 0) {
            tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; padding: 36px; color: #64748b;">No Job Cards found matching your search criteria.</td></tr>`;
            if (pagEl) pagEl.innerHTML = '';
            return;
        }

        const statusClasses = {
            open: 'badge-info',
            in_progress: 'badge-warning',
            completed: 'badge-success',
            closed: 'badge-secondary',
            cancelled: 'badge-danger'
        };

        tbody.innerHTML = rows.map(jc => {
            const motor = jc.motor || {};
            const customer = motor.customer || {};
            const loc = motor.location || {};
            const jobType = motor.job_type?.name || 'REPAIR';
            const specs = motor.rating_hp ? `${motor.rating_hp} HP` : (motor.rating_kw ? `${motor.rating_kw} kW` : '');
            const rpm = motor.rpm ? ` • ${motor.rpm} RPM` : '';
            const badge = statusClasses[jc.status] || 'badge-secondary';
            const dt = formatDateTime(jc.created_at);

            return `
                <tr>
                    <td>
                        <strong style="color: var(--primary-color, #1e40af); font-family: monospace; font-size: 1.05rem;">${escHtml(jc.job_id)}</strong>
                        <div style="font-size: 0.75rem; color: #64748b;">${escHtml(String(jobType).toUpperCase())}</div>
                    </td>
                    <td>
                        <a href="${APP_URL}/motors/${motor.id || ''}" style="font-weight: 600; text-decoration: none; color: inherit;">${escHtml(motor.motor_id || 'N/A')}</a>
                        <div style="font-size: 0.75rem; color: #64748b; font-family: monospace;">${escHtml(motor.barcode || '')}</div>
                    </td>
                    <td>
                        <strong>${escHtml(customer.name || 'N/A')}</strong>
                        <div style="font-size: 0.75rem; color: #64748b;">${escHtml(customer.phone || '')}</div>
                    </td>
                    <td>
                        <div>${escHtml(motor.make || '')} ${escHtml(motor.model || '')}</div>
                        <div style="font-size: 0.8rem; color: #64748b;">${escHtml(specs + rpm)}</div>
                    </td>
                    <td>
                        <span class="badge ${badge}" style="padding: 5px 10px; border-radius: 6px; font-weight: 600; text-transform: uppercase; font-size: 0.75rem;">
                            ${escHtml(String(jc.status || '').replace('_', ' '))}
                        </span>
                        <div style="font-size: 0.72rem; color: #64748b; margin-top: 3px;">Bay: ${escHtml(loc.name || 'Unassigned')}</div>
                    </td>
                    <td>${escHtml(jc.dismantling_technician?.name || 'Unassigned')}</td>
                    <td>
                        <div style="font-size: 0.85rem;">${escHtml(dt.date)}</div>
                        <div style="font-size: 0.75rem; color: #64748b;">${escHtml(dt.time)}</div>
                    </td>
                    <td style="text-align: right;">
                        <a href="${APP_URL}/job-cards/${jc.id}" class="btn-erp btn-erp-primary" style="padding: 6px 12px; font-size: 0.85rem;">
                            <i class="fa-solid fa-pen-to-square"></i> Open Job Card
                        </a>
                    </td>
                </tr>
            `;
        }).join('');

        if (window.jQuery && $.fn.DataTable) {
            jcDataTable = $('#job-cards-table').DataTable({
                paging: false,
                info: false,
                order: [],
                autoWidth: false
            });
        }

        if (pagEl && paginator.last_page) {
            const cur = paginator.current_page || 1;
            const last = paginator.last_page || 1;
            const total = paginator.total ?? rows.length;
            pagEl.innerHTML = `
                <div style="font-size: 0.85rem; color: #64748b;">
                    Page ${cur} of ${last} (${total} total records)
                </div>
                <div style="display: flex; gap: 6px;">
                    <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" ${cur <= 1 ? 'disabled' : ''} onclick="loadJobCards(${cur - 1})">Previous</button>
                    <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" ${cur >= last ? 'disabled' : ''} onclick="loadJobCards(${cur + 1})">Next</button>
                </div>
            `;
        }
    } catch (err) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; padding: 24px; color: #b91c1c;">${escHtml(err.message)}</td></tr>`;
    }
}

document.addEventListener('DOMContentLoaded', () => loadJobCards(1));
</script>
@endpush
