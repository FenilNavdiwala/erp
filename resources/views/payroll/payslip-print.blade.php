<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payslip — {{ $payslip->employee->employee_code ?? '' }} — {{ $payslip->payrollRun->period_label }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #111827; margin: 24px; font-size: 13px; }
        .sheet { max-width: 780px; margin: 0 auto; border: 1px solid #d1d5db; padding: 24px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #111827; padding-bottom: 12px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: 700; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 24px; margin-bottom: 16px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #d1d5db; padding: 7px 10px; }
        th { background: #f3f4f6; text-align: left; }
        .num { text-align: right; font-family: monospace; }
        .net-box { background: #f3f4f6; padding: 12px; font-size: 15px; font-weight: 700; display: flex; justify-content: space-between; border: 1px solid #d1d5db; }
        .no-print { margin-bottom: 16px; text-align: right; }
        @media print { .no-print { display: none; } body { margin: 0; } .sheet { border: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding: 8px 16px; cursor: pointer;">Print / Save PDF</button>
    </div>
    <div class="sheet">
        <div class="header">
            <div>
                <div class="title">{{ $payslip->payrollRun->organization->name ?? 'Kranti Engineers' }}</div>
                <div>Salary Slip for {{ $payslip->payrollRun->period_label }}</div>
            </div>
            <div style="text-align: right;">
                <div><strong>Payroll #:</strong> {{ $payslip->payrollRun->payroll_number }}</div>
                <div><strong>Status:</strong> {{ strtoupper($payslip->payrollRun->status) }}</div>
            </div>
        </div>

        <div class="meta">
            <div><strong>Employee Name:</strong> {{ $payslip->employee->name ?? '—' }}</div>
            <div><strong>Employee Code:</strong> {{ $payslip->employee->employee_code ?? '—' }}</div>
            <div><strong>Designation:</strong> {{ $payslip->employee->designation ?? '—' }}</div>
            <div><strong>Department:</strong> {{ $payslip->employee->department ?? '—' }}</div>
            <div><strong>Days Worked:</strong> {{ $payslip->days_worked }} / {{ $payslip->working_days }}</div>
            <div><strong>Overtime Hours:</strong> {{ $payslip->overtime_hours }}</div>
            <div><strong>PAN / UAN:</strong> {{ $payslip->employee->pan_number ?? '—' }} / {{ $payslip->employee->uan_number ?? '—' }}</div>
            <div><strong>Bank A/C:</strong> {{ $payslip->employee->account_number ?? '—' }} ({{ $payslip->employee->ifsc_code ?? '—' }})</div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Earnings</th>
                    <th class="num">Amount (₹)</th>
                    <th>Deductions</th>
                    <th class="num">Amount (₹)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Basic Salary</td>
                    <td class="num">{{ number_format($payslip->basic_earned, 2) }}</td>
                    <td>Provident Fund (PF)</td>
                    <td class="num">{{ number_format($payslip->pf_employee, 2) }}</td>
                </tr>
                <tr>
                    <td>House Rent Allowance (HRA)</td>
                    <td class="num">{{ number_format($payslip->hra_earned, 2) }}</td>
                    <td>ESIC</td>
                    <td class="num">{{ number_format($payslip->esic_employee, 2) }}</td>
                </tr>
                <tr>
                    <td>Conveyance Allowance</td>
                    <td class="num">{{ number_format($payslip->conveyance_earned, 2) }}</td>
                    <td>Professional Tax (PT)</td>
                    <td class="num">{{ number_format($payslip->professional_tax, 2) }}</td>
                </tr>
                <tr>
                    <td>Other Allowance</td>
                    <td class="num">{{ number_format($payslip->other_allowance_earned, 2) }}</td>
                    <td>TDS</td>
                    <td class="num">{{ number_format($payslip->tds, 2) }}</td>
                </tr>
                <tr>
                    <td>Overtime Pay</td>
                    <td class="num">{{ number_format($payslip->overtime_pay, 2) }}</td>
                    <td>Advance Recovery</td>
                    <td class="num">{{ number_format($payslip->advance_deduction, 2) }}</td>
                </tr>
                <tr>
                    <td>Bonus / Incentive</td>
                    <td class="num">{{ number_format($payslip->bonus, 2) }}</td>
                    <td>Other Deduction</td>
                    <td class="num">{{ number_format($payslip->other_deduction, 2) }}</td>
                </tr>
                <tr style="font-weight: 700; background: #f9fafb;">
                    <td>Gross Earnings</td>
                    <td class="num">{{ number_format($payslip->gross_salary, 2) }}</td>
                    <td>Total Deductions</td>
                    <td class="num">{{ number_format($payslip->total_deductions, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="net-box">
            <span>Net Payable Salary</span>
            <span>₹{{ number_format($payslip->net_salary, 2) }}</span>
        </div>

        @if($payslip->remarks)
            <p style="margin-top: 12px; font-size: 12px;"><strong>Remarks:</strong> {{ $payslip->remarks }}</p>
        @endif

        <div style="margin-top: 36px; display: flex; justify-content: space-between; font-size: 12px;">
            <div>Employee Signature</div>
            <div>Authorized Signatory</div>
        </div>
    </div>
</body>
</html>
