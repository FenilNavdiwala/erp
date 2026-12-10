@extends('layout.app')

@section('title', 'Salary Advances')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Salary Advances & Loans</h1>
        <p class="page-subtitle">Track staff salary advances and automatic monthly EMI deductions during payroll runs</p>
    </div>
    <div>
        @if(auth()->user()->hasPermission('payroll.add'))
        <button type="button" class="btn-erp btn-erp-primary" onclick="openModal('advance-modal')">
            <i class="fa-solid fa-plus"></i> Issue Advance
        </button>
        @endif
    </div>
</div>

<div class="erp-card">
    <form method="GET" action="{{ url('/employee-advances') }}" style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
        <div style="width: 240px;">
            <select name="user_id" class="form-control-erp">
                <option value="">All Staff</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}" {{ request('user_id') == $emp->id ? 'selected' : '' }}>
                        {{ $emp->employee_code ?? ('USR-' . $emp->id) }} — {{ $emp->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div style="width: 160px;">
            <select name="status" class="form-control-erp">
                <option value="all">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="settled" {{ request('status') === 'settled' ? 'selected' : '' }}>Settled</option>
                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
        </div>
        <button type="submit" class="btn-erp btn-erp-primary"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="{{ url('/employee-advances') }}" class="btn-erp btn-erp-secondary"><i class="fa-solid fa-rotate-left"></i> Reset</a>
    </form>

    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Employee</th>
                    <th style="text-align: right;">Advance Amount</th>
                    <th style="text-align: right;">Monthly EMI</th>
                    <th style="text-align: right;">Recovered</th>
                    <th style="text-align: right;">Balance</th>
                    <th>Mode</th>
                    <th>Status</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($advances as $adv)
                    <tr>
                        <td class="mono">{{ $adv->advance_date->format('d M Y') }}</td>
                        <td>
                            <strong>{{ $adv->employee->name ?? '—' }}</strong>
                            <div style="font-size: 0.72rem; color: var(--text-muted);">{{ $adv->employee->employee_code ?? '' }}</div>
                        </td>
                        <td class="mono" style="text-align: right;">₹{{ number_format($adv->amount, 2) }}</td>
                        <td class="mono" style="text-align: right;">₹{{ number_format($adv->monthly_deduction, 2) }}</td>
                        <td class="mono" style="text-align: right;">₹{{ number_format($adv->recovered_amount, 2) }}</td>
                        <td class="mono" style="text-align: right; font-weight: 600;">₹{{ number_format($adv->remaining_amount, 2) }}</td>
                        <td>{{ $adv->payment_mode ? strtoupper(str_replace('_', ' ', $adv->payment_mode)) : '—' }}</td>
                        <td>
                            <span class="badge-status {{ $adv->status === 'settled' ? 'status-FINISHED' : ($adv->status === 'cancelled' ? 'status-CANCELLED' : '') }}">
                                {{ ucfirst($adv->status) }}
                            </span>
                        </td>
                        <td style="text-align: right;">
                            @if($adv->status === 'active' && auth()->user()->hasPermission('payroll.edit'))
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick="cancelAdvance({{ $adv->id }})" title="Cancel Advance">
                                <i class="fa-solid fa-ban"></i>
                            </button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">{{ $advances->links() }}</div>
</div>

<!-- Advance Modal -->
<div class="erp-modal-backdrop" id="advance-modal">
    <div class="erp-modal" style="max-width: 540px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title">Issue Salary Advance</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('advance-modal')">&times;</button>
        </div>
        <form onsubmit="saveAdvance(event)">
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required" for="adv-emp">Staff / Employee</label>
                    <select id="adv-emp" name="user_id" class="form-control-erp" required>
                        <option value="">Select Staff...</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->employee_code ?? ('USR-' . $emp->id) }} — {{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label required" for="adv-date">Advance Date</label>
                        <input type="date" id="adv-date" name="advance_date" class="form-control-erp" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="adv-mode">Payment Mode</label>
                        <select id="adv-mode" name="payment_mode" class="form-control-erp">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="upi">UPI</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label required" for="adv-amount">Advance Amount (₹)</label>
                        <input type="number" step="0.01" min="1" id="adv-amount" name="amount" class="form-control-erp" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required" for="adv-emi">Monthly Deduction (₹)</label>
                        <input type="number" step="0.01" min="0" id="adv-emi" name="monthly_deduction" class="form-control-erp" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="adv-notes">Notes / Reason</label>
                    <textarea id="adv-notes" name="notes" class="form-control-erp" rows="2"></textarea>
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('advance-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary">Save Advance</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
async function saveAdvance(e) {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(e.target).entries());
    try {
        const res = await fetch(`{{ url('/employee-advances') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Failed to save');
        Swal.fire('Saved!', data.message, 'success').then(() => location.reload());
    } catch (err) {
        Swal.fire('Error', err.message, 'error');
    }
}

async function cancelAdvance(id) {
    const confirm = await Swal.fire({
        title: 'Cancel this advance?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, cancel it'
    });
    if (!confirm.isConfirmed) return;

    try {
        const res = await fetch(`{{ url('/employee-advances') }}/${id}/cancel`, {
            method: 'POST',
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
