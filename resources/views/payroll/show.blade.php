@extends('layout.app')

@section('title', 'Payroll Run — ' . $payrollRun->payroll_number)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ $payrollRun->payroll_number }} ({{ $payrollRun->period_label }})</h1>
        <p class="page-subtitle">
            Status: <strong>{{ strtoupper($payrollRun->status) }}</strong>
            • Working Days: {{ $payrollRun->working_days }}
        </p>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <a href="{{ route('payroll.index') }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-arrow-left"></i> All Runs
        </a>
        <a href="{{ route('payroll.export-csv', $payrollRun) }}" class="btn-erp btn-erp-secondary">
            <i class="fa-solid fa-file-csv"></i> Bank CSV
        </a>
        @if($payrollRun->status === 'draft' && auth()->user()->hasPermission('payroll.edit'))
        <form method="POST" action="{{ route('payroll.approve', $payrollRun) }}" style="display: inline;">
            @csrf
            <button type="submit" class="btn-erp btn-erp-primary">
                <i class="fa-solid fa-check"></i> Approve Payroll
            </button>
        </form>
        @endif
        @if($payrollRun->status === 'approved' && auth()->user()->hasPermission('payroll.edit'))
        <button type="button" class="btn-erp btn-erp-primary" onclick="openModal('mark-paid-modal')">
            <i class="fa-solid fa-money-bill-wave"></i> Mark as Paid
        </button>
        @endif
    </div>
</div>

@if(session('success'))
    <div class="erp-card" style="background: #ecfdf5; border-color: #6ee7b7; color: #065f46; margin-bottom: 16px; padding: 12px 16px;">
        <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="erp-card" style="background: #fef2f2; border-color: #fca5a5; color: #991b1b; margin-bottom: 16px; padding: 12px 16px;">
        <i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}
    </div>
@endif

<!-- Summary Strip -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-bottom: 18px;">
    <div class="erp-card" style="padding: 16px;">
        <div style="font-size: 0.78rem; color: var(--text-muted);">Total Gross</div>
        <div class="mono" style="font-size: 1.35rem; font-weight: 700;">₹{{ number_format($payrollRun->total_gross, 2) }}</div>
    </div>
    <div class="erp-card" style="padding: 16px;">
        <div style="font-size: 0.78rem; color: var(--text-muted);">Total Deductions (PF/ESIC/PT/TDS/Adv)</div>
        <div class="mono" style="font-size: 1.35rem; font-weight: 700; color: #b91c1c;">₹{{ number_format($payrollRun->total_deductions, 2) }}</div>
    </div>
    <div class="erp-card" style="padding: 16px;">
        <div style="font-size: 0.78rem; color: var(--text-muted);">Net Payable</div>
        <div class="mono" style="font-size: 1.35rem; font-weight: 700; color: #047857;">₹{{ number_format($payrollRun->total_net, 2) }}</div>
    </div>
</div>

<div class="erp-card">
    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th style="text-align: center;">Days</th>
                    <th style="text-align: center;">OT Hrs</th>
                    <th style="text-align: right;">Gross</th>
                    <th style="text-align: right;">PF (Emp)</th>
                    <th style="text-align: right;">ESIC</th>
                    <th style="text-align: right;">PT + TDS</th>
                    <th style="text-align: right;">Advance</th>
                    <th style="text-align: right;">Net Pay</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($payrollRun->payslips as $slip)
                    <tr>
                        <td>
                            <strong>{{ $slip->employee->name ?? '—' }}</strong>
                            <div style="font-size: 0.72rem; color: var(--text-muted);">{{ $slip->employee->employee_code ?? '' }}</div>
                        </td>
                        <td class="mono" style="text-align: center;">{{ $slip->days_worked }} / {{ $slip->working_days }}</td>
                        <td class="mono" style="text-align: center;">{{ $slip->overtime_hours }}</td>
                        <td class="mono" style="text-align: right;">₹{{ number_format($slip->gross_salary, 2) }}</td>
                        <td class="mono" style="text-align: right;">₹{{ number_format($slip->pf_employee, 2) }}</td>
                        <td class="mono" style="text-align: right;">₹{{ number_format($slip->esic_employee, 2) }}</td>
                        <td class="mono" style="text-align: right;">₹{{ number_format($slip->professional_tax + $slip->tds, 2) }}</td>
                        <td class="mono" style="text-align: right;">₹{{ number_format($slip->advance_deduction, 2) }}</td>
                        <td class="mono" style="text-align: right; font-weight: 700;">₹{{ number_format($slip->net_salary, 2) }}</td>
                        <td style="text-align: right; white-space: nowrap;">
                            @if($payrollRun->status === 'draft' && auth()->user()->hasPermission('payroll.edit'))
                            <button type="button" class="btn-erp btn-erp-secondary btn-erp-sm" onclick='editPayslip(@json($slip))' title="Adjust Payslip">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            @endif
                            <a href="{{ route('payroll.payslip.print', $slip) }}" target="_blank" class="btn-erp btn-erp-secondary btn-erp-sm" title="Print Payslip">
                                <i class="fa-solid fa-print"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Edit Draft Payslip Modal -->
<div class="erp-modal-backdrop" id="payslip-modal">
    <div class="erp-modal" style="max-width: 560px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title" id="payslip-modal-title">Adjust Payslip</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('payslip-modal')">&times;</button>
        </div>
        <form onsubmit="savePayslip(event)">
            <input type="hidden" id="ps-id">
            <div class="erp-modal-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label required">Days Worked</label>
                        <input type="number" step="0.5" min="0" max="31" id="ps-days" name="days_worked" class="form-control-erp" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">OT Hours</label>
                        <input type="number" step="0.5" min="0" id="ps-ot" name="overtime_hours" class="form-control-erp" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Bonus (₹)</label>
                        <input type="number" step="0.01" min="0" id="ps-bonus" name="bonus" class="form-control-erp">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label">Professional Tax (₹)</label>
                        <input type="number" step="0.01" min="0" id="ps-pt" name="professional_tax" class="form-control-erp">
                    </div>
                    <div class="form-group">
                        <label class="form-label">TDS (₹)</label>
                        <input type="number" step="0.01" min="0" id="ps-tds" name="tds" class="form-control-erp">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label">Advance Deduction (₹)</label>
                        <input type="number" step="0.01" min="0" id="ps-adv" name="advance_deduction" class="form-control-erp">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Other Deduction (₹)</label>
                        <input type="number" step="0.01" min="0" id="ps-other-ded" name="other_deduction" class="form-control-erp">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Remarks</label>
                    <input type="text" id="ps-remarks" name="remarks" class="form-control-erp">
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('payslip-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary">Recalculate & Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Mark Paid Modal -->
<div class="erp-modal-backdrop" id="mark-paid-modal">
    <div class="erp-modal" style="max-width: 440px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title">Mark Payroll as Paid</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('mark-paid-modal')">&times;</button>
        </div>
        <form method="POST" action="{{ route('payroll.mark-paid', $payrollRun) }}">
            @csrf
            <div class="erp-modal-body">
                <div class="form-group">
                    <label class="form-label required">Payment Mode</label>
                    <select name="payment_mode" class="form-control-erp" required>
                        <option value="bank_transfer">Bank Transfer / NEFT / IMPS</option>
                        <option value="cash">Cash</option>
                        <option value="upi">UPI</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Batch / UTR Reference</label>
                    <input type="text" name="payment_reference" class="form-control-erp" placeholder="e.g., NEFT-BATCH-DEC26">
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('mark-paid-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary">Confirm Payment</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function editPayslip(slip) {
    document.getElementById('payslip-modal-title').textContent = 'Adjust Payslip — ' + (slip.employee?.name || '');
    document.getElementById('ps-id').value = slip.id;
    document.getElementById('ps-days').value = slip.days_worked;
    document.getElementById('ps-ot').value = slip.overtime_hours;
    document.getElementById('ps-bonus').value = slip.bonus;
    document.getElementById('ps-pt').value = slip.professional_tax;
    document.getElementById('ps-tds').value = slip.tds;
    document.getElementById('ps-adv').value = slip.advance_deduction;
    document.getElementById('ps-other-ded').value = slip.other_deduction;
    document.getElementById('ps-remarks').value = slip.remarks || '';
    openModal('payslip-modal');
}

async function savePayslip(e) {
    e.preventDefault();
    const id = document.getElementById('ps-id').value;
    const payload = Object.fromEntries(new FormData(e.target).entries());
    try {
        const res = await fetch(`{{ url('/payroll/payslips') }}/${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(payload)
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
