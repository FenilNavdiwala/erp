@extends('layout.app')

@section('title', 'Payroll Runs')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Payroll Runs</h1>
        <p class="page-subtitle">Generate monthly payroll from attendance, overtime, statutory deductions, and advances</p>
    </div>
    <div>
        @if(auth()->user()->hasPermission('payroll.add'))
        <button type="button" class="btn-erp btn-erp-primary" onclick="openModal('generate-payroll-modal')">
            <i class="fa-solid fa-calculator"></i> Generate Monthly Payroll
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

<div class="erp-card">
    <div class="table-responsive">
        <table class="erp-table erp-datatable">
            <thead>
                <tr>
                    <th>Payroll #</th>
                    <th>Period</th>
                    <th style="text-align: center;">Employees</th>
                    <th style="text-align: right;">Total Gross</th>
                    <th style="text-align: right;">Total Deductions</th>
                    <th style="text-align: right;">Net Payable</th>
                    <th>Status</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($runs as $run)
                    <tr>
                        <td class="mono"><strong>{{ $run->payroll_number }}</strong></td>
                        <td>{{ $run->period_label }}</td>
                        <td class="mono" style="text-align: center;">{{ $run->payslips_count }}</td>
                        <td class="mono" style="text-align: right;">₹{{ number_format($run->total_gross, 2) }}</td>
                        <td class="mono" style="text-align: right;">₹{{ number_format($run->total_deductions, 2) }}</td>
                        <td class="mono" style="text-align: right; font-weight: 700;">₹{{ number_format($run->total_net, 2) }}</td>
                        <td>
                            <span class="badge-status {{ $run->status === 'paid' ? 'status-FINISHED' : ($run->status === 'approved' ? 'status-TESTING' : '') }}">
                                {{ ucfirst($run->status) }}
                            </span>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <a href="{{ route('payroll.show', $run) }}" class="btn-erp btn-erp-primary btn-erp-sm">
                                <i class="fa-solid fa-eye"></i> Open
                            </a>
                            <a href="{{ route('payroll.export-csv', $run) }}" class="btn-erp btn-erp-secondary btn-erp-sm" title="Bank Transfer CSV">
                                <i class="fa-solid fa-file-csv"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="margin-top: 16px;">{{ $runs->links() }}</div>
</div>

<!-- Generate Payroll Modal -->
<div class="erp-modal-backdrop" id="generate-payroll-modal">
    <div class="erp-modal" style="max-width: 520px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title">Generate Monthly Payroll</h3>
            <button type="button" class="erp-modal-close" onclick="closeModal('generate-payroll-modal')">&times;</button>
        </div>
        <form method="POST" action="{{ route('payroll.store') }}">
            @csrf
            <div class="erp-modal-body">
                <div style="display: grid; grid-template-columns: 1fr 120px 120px; gap: 12px;">
                    <div class="form-group">
                        <label class="form-label required">Month</label>
                        <select name="month" class="form-control-erp" required>
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ (int) date('n') === $m ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::createFromDate(2026, $m, 1)->format('F') }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Year</label>
                        <input type="number" name="year" value="{{ date('Y') }}" min="2020" max="2099" class="form-control-erp" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Working Days</label>
                        <input type="number" step="0.5" name="working_days" value="26" min="1" max="31" class="form-control-erp" required>
                    </div>
                </div>
                <div class="form-group" style="margin-top: 8px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="use_attendance" value="1" checked>
                        Pull Days Worked & Overtime Hours from Attendance records (defaults to full working days if unmarked)
                    </label>
                </div>
                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control-erp" rows="2" placeholder="Optional run notes..."></textarea>
                </div>
            </div>
            <div class="erp-modal-footer">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeModal('generate-payroll-modal')">Cancel</button>
                <button type="submit" class="btn-erp btn-erp-primary">Generate Draft</button>
            </div>
        </form>
    </div>
</div>
@endsection
