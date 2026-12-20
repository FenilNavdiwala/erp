@extends('layout.app')

@section('title', 'Copper Master')

@section('content')
@php
    $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;
@endphp
<div class="page-header">
    <div>
        <h1 class="page-title">Copper Master (SWG / Gauge)</h1>
        <p class="page-subtitle">Dedicated copper wire definitions by SWG, diameter, and reorder levels.</p>
    </div>
    <div>
        <button type="button" class="btn-erp btn-erp-primary" onclick="openAddCopperModal()">
            <i class="fa-solid fa-plus"></i> Add Copper SWG
        </button>
    </div>
</div>

<div class="erp-card">
    <form method="GET" action="{{ url('/copper') }}" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
        <div style="width: 220px;">
            <input type="text" name="search" class="form-control-erp" placeholder="Search SWG / name..." value="{{ request('search') }}">
        </div>
        <div style="width: 160px;">
            @php $currentStatus = request('status', 'active'); @endphp
            <select name="status" class="form-control-erp">
                <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>● Active</option>
                <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>○ Inactive</option>
                <option value="all" {{ $currentStatus === 'all' ? 'selected' : '' }}>All Statuses</option>
            </select>
        </div>
        <button type="submit" class="btn-erp btn-erp-primary"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="{{ url('/copper') }}" class="btn-erp btn-erp-secondary"><i class="fa-solid fa-rotate-left"></i> Reset</a>
    </form>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Copper Code</th>
                    <th>Description</th>
                    <th>SWG / Gauge</th>
                    <th>Diameter (mm)</th>
                    <th>Unit</th>
                    <th>Current Stock</th>
                    <th>Reorder</th>
                    @if($isSuperAdmin)
                        <th>Rate (₹ / kg)</th>
                    @endif
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($materials as $material)
                    <tr>
                        <td class="mono"><strong>{{ $material->code }}</strong></td>
                        <td style="font-weight: 600;">{{ $material->name }}</td>
                        <td class="mono" style="font-weight: 700;">{{ $material->swg_gauge ?? '—' }}</td>
                        <td class="mono">{{ $material->diameter ?? '—' }}</td>
                        <td>{{ $material->unit }}</td>
                        <td class="mono" style="font-weight: 700; color: {{ $material->current_stock <= $material->reorder_level ? 'var(--danger)' : 'inherit' }};">
                            {{ number_format($material->current_stock, 3) }} {{ $material->unit }}
                        </td>
                        <td class="mono">{{ number_format($material->reorder_level, 2) }}</td>
                        @if($isSuperAdmin)
                            <td class="mono">₹ {{ number_format((float) ($material->unit_rate ?? 0), 2) }}</td>
                        @endif
                        <td>
                            <span class="badge-status {{ $material->is_active ? 'status-FINISHED' : 'status-CANCELLED' }}">
                                {{ $material->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td style="text-align:right; white-space:nowrap;">
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick='editCopper(@json($material))'>
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="toggleCopperStatus({{ $material->id }})">
                                <i class="fa-solid {{ $material->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $isSuperAdmin ? 10 : 9 }}" style="text-align:center; padding:24px; color:var(--text-muted);">No copper SWG masters yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top: 16px;">{{ $materials->links() }}</div>
</div>

<div class="erp-modal-backdrop" id="copper-modal">
    <div class="erp-modal">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="copper-modal-title">Add Copper SWG</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('copper-modal')">&times;</button>
        </div>
        <form id="copper-form" onsubmit="saveCopper(event)">
            <input type="hidden" id="copper-id">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="cu-name">Copper Description</label>
                    <input type="text" id="cu-name" class="form-control-erp" required placeholder="e.g., Enamelled Copper Wire SWG 19">
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="form-group">
                        <label class="form-label required" for="cu-swg">SWG / Gauge</label>
                        <input type="text" id="cu-swg" class="form-control-erp" required placeholder="19">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="cu-diameter">Diameter (mm)</label>
                        <input type="number" step="0.001" id="cu-diameter" class="form-control-erp" placeholder="1.016">
                    </div>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="form-group">
                        <label class="form-label" for="cu-reorder">Reorder Level (kg)</label>
                        <input type="number" step="0.01" id="cu-reorder" class="form-control-erp" value="25">
                    </div>
                    @if($isSuperAdmin)
                        <div class="form-group">
                            <label class="form-label" for="cu-rate">Rate (₹ / kg)</label>
                            <input type="number" step="0.01" id="cu-rate" class="form-control-erp" value="0">
                        </div>
                    @endif
                    <div class="form-group">
                        <label class="form-label" for="cu-min">Min Stock (kg)</label>
                        <input type="number" step="0.01" id="cu-min" class="form-control-erp" value="10">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="cu-desc">Notes</label>
                    <textarea id="cu-desc" class="form-control-erp" rows="2"></textarea>
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('copper-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary" id="save-copper-btn">Save Copper</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openAddCopperModal() {
    document.getElementById('copper-modal-title').innerText = 'Add Copper SWG';
    document.getElementById('copper-form').reset();
    document.getElementById('copper-id').value = '';
    openModal('copper-modal');
}

function editCopper(mat) {
    document.getElementById('copper-modal-title').innerText = 'Edit Copper — ' + mat.code;
    document.getElementById('copper-id').value = mat.id;
    document.getElementById('cu-name').value = mat.name;
    document.getElementById('cu-swg').value = mat.swg_gauge || '';
    document.getElementById('cu-diameter').value = mat.diameter || '';
    document.getElementById('cu-reorder').value = mat.reorder_level || '';
    const rateInput = document.getElementById('cu-rate');
    if (rateInput) rateInput.value = mat.unit_rate || '';
    document.getElementById('cu-min').value = mat.min_stock_level || '';
    document.getElementById('cu-desc').value = mat.description || '';
    openModal('copper-modal');
}

async function saveCopper(e) {
    e.preventDefault();
    const id = document.getElementById('copper-id').value;
    const url = id ? `${APP_URL}/api/copper/${id}` : `${APP_URL}/api/copper`;
    const method = id ? 'PUT' : 'POST';
    const payload = {
        name: document.getElementById('cu-name').value,
        swg_gauge: document.getElementById('cu-swg').value,
        diameter: document.getElementById('cu-diameter').value || null,
        unit: 'kg',
        reorder_level: document.getElementById('cu-reorder').value || 0,
        min_stock_level: document.getElementById('cu-min').value || 0,
        description: document.getElementById('cu-desc').value || null,
    };
    const rateInput = document.getElementById('cu-rate');
    if (rateInput) {
        payload.unit_rate = rateInput.value || 0;
    }
    const btn = document.getElementById('save-copper-btn');
    btn.disabled = true;
    try {
        const res = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (res.ok) {
            closeModal('copper-modal');
            showToast(data.message || 'Saved');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(data.message || 'Save failed', 'error');
        }
    } catch (err) {
        showToast('Network error', 'error');
    } finally {
        btn.disabled = false;
    }
}

async function toggleCopperStatus(id) {
    const result = await swalConfirm('Toggle Status', 'Toggle this copper master active/inactive?');
    if (!result.isConfirmed) return;
    const res = await fetch(`${APP_URL}/api/copper/${id}/toggle-status`, {
        method: 'PATCH',
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
    });
    const data = await res.json();
    if (res.ok) {
        showToast(data.message);
        setTimeout(() => location.reload(), 400);
    } else {
        showToast(data.message || 'Error', 'error');
    }
}
</script>
@endpush
