<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\EmployeeAdvance;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\User;
use App\Services\AuditService;
use App\Support\OrganizationContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollController extends Controller
{
    public function index(): View
    {
        $runs = PayrollRun::withCount('payslips')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->orderByDesc('id')
            ->paginate(20);

        return view('payroll.index', compact('runs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'year' => ['required', 'integer', 'min:2020', 'max:2099'],
            'working_days' => ['required', 'numeric', 'min:1', 'max:31'],
            'use_attendance' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $month = (int) $data['month'];
        $year = (int) $data['year'];
        $workingDays = (float) $data['working_days'];
        $useAttendance = $request->boolean('use_attendance', true);

        $start = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $orgId = OrganizationContext::activeId();
        $employees = User::where('is_active', true)
            ->when($orgId, fn ($q) => $q->where('organization_id', $orgId))
            ->whereDoesntHave('role', fn ($q) => $q->where('name', 'superadmin'))
            ->orderBy('name')
            ->get();
        if ($employees->isEmpty()) {
            return back()->with('error', 'No active staff found to generate payroll.');
        }

        $attendances = $useAttendance
            ? Attendance::whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
                ->get()
                ->groupBy('user_id')
            : collect();

        $run = DB::transaction(function () use ($month, $year, $workingDays, $employees, $attendances, $data) {
            $seq = PayrollRun::withoutGlobalScope('organization')->count() + 1;
            $payrollNumber = sprintf('PAY-%04d%02d-%03d', $year, $month, $seq);

            $run = PayrollRun::create([
                'payroll_number' => $payrollNumber,
                'month' => $month,
                'year' => $year,
                'working_days' => $workingDays,
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'processed_by' => Auth::id(),
            ]);

            foreach ($employees as $emp) {
                $empAtt = $attendances->get($emp->id, collect());

                if ($empAtt->isNotEmpty()) {
                    $present = $empAtt->where('status', 'present')->count();
                    $halfDay = $empAtt->where('status', 'half_day')->count();
                    $leave = $empAtt->where('status', 'leave')->count();
                    $holiday = $empAtt->where('status', 'holiday')->count();
                    $daysWorked = $present + ($halfDay * 0.5) + $leave + $holiday;
                    $otHours = (float) $empAtt->sum('overtime_hours');
                } else {
                    $daysWorked = $workingDays;
                    $otHours = 0.0;
                }

                $calc = $this->calculatePayslipNumbers($emp, $workingDays, $daysWorked, $otHours, 0, 0);

                // Auto-calculate active advance EMI
                $advanceDue = (float) EmployeeAdvance::where('user_id', $emp->id)
                    ->where('status', 'active')
                    ->get()
                    ->sum(function ($adv) {
                        /** @var EmployeeAdvance $adv */
                        $remaining = max(0, (float) $adv->amount - (float) $adv->recovered_amount);
                        return min((float) $adv->monthly_deduction, $remaining);
                    });

                $maxDeductible = max(0, $calc['gross_salary'] - $calc['total_deductions']);
                $advanceDeduction = min($advanceDue, $maxDeductible);

                $totalDeductions = round($calc['total_deductions'] + $advanceDeduction, 2);
                $netSalary = max(0, round($calc['gross_salary'] - $totalDeductions, 2));

                Payslip::create([
                    'payroll_run_id' => $run->id,
                    'user_id' => $emp->id,
                    'working_days' => $workingDays,
                    'days_worked' => $daysWorked,
                    'overtime_hours' => $otHours,
                    'basic_earned' => $calc['basic_earned'],
                    'hra_earned' => $calc['hra_earned'],
                    'conveyance_earned' => $calc['conveyance_earned'],
                    'other_allowance_earned' => $calc['other_allowance_earned'],
                    'overtime_pay' => $calc['overtime_pay'],
                    'bonus' => 0,
                    'gross_salary' => $calc['gross_salary'],
                    'pf_employee' => $calc['pf_employee'],
                    'pf_employer' => $calc['pf_employer'],
                    'esic_employee' => $calc['esic_employee'],
                    'esic_employer' => $calc['esic_employer'],
                    'professional_tax' => $calc['professional_tax'],
                    'tds' => $calc['tds'],
                    'advance_deduction' => round($advanceDeduction, 2),
                    'other_deduction' => 0,
                    'total_deductions' => $totalDeductions,
                    'net_salary' => $netSalary,
                ]);
            }

            $run->recalculateTotals();
            return $run;
        });

        AuditService::log(
            action: 'create',
            module: 'payroll',
            recordType: PayrollRun::class,
            recordId: $run->id,
            newValues: $run->toArray()
        );

        return redirect()
            ->route('payroll.show', $run)
            ->with('success', 'Payroll run ' . $run->payroll_number . ' generated in draft mode.');
    }

    public function show(PayrollRun $payrollRun): View
    {
        $payrollRun->load(['payslips.employee', 'processor', 'approver']);
        return view('payroll.show', compact('payrollRun'));
    }

    public function updatePayslip(Request $request, Payslip $payslip): JsonResponse
    {
        $run = $payslip->payrollRun;
        if ($run->status !== 'draft') {
            return response()->json(['message' => 'Only draft payroll runs can be edited.'], 422);
        }

        $data = $request->validate([
            'days_worked' => ['required', 'numeric', 'min:0', 'max:31'],
            'overtime_hours' => ['required', 'numeric', 'min:0', 'max:300'],
            'bonus' => ['nullable', 'numeric', 'min:0'],
            'advance_deduction' => ['nullable', 'numeric', 'min:0'],
            'other_deduction' => ['nullable', 'numeric', 'min:0'],
            'tds' => ['nullable', 'numeric', 'min:0'],
            'professional_tax' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $emp = $payslip->employee;
        $bonus = (float) ($data['bonus'] ?? 0);
        $otherDeduction = (float) ($data['other_deduction'] ?? 0);
        $calc = $this->calculatePayslipNumbers(
            $emp,
            (float) $payslip->working_days,
            (float) $data['days_worked'],
            (float) $data['overtime_hours'],
            $bonus,
            $otherDeduction
        );

        $pt = $request->filled('professional_tax') ? (float) $data['professional_tax'] : $calc['professional_tax'];
        $tds = $request->filled('tds') ? (float) $data['tds'] : $calc['tds'];
        $adv = (float) ($data['advance_deduction'] ?? $payslip->advance_deduction);

        $totalDeductions = round(
            $calc['pf_employee'] + $calc['esic_employee'] + $pt + $tds + $adv + $otherDeduction,
            2
        );
        $netSalary = max(0, round($calc['gross_salary'] - $totalDeductions, 2));

        $payslip->update([
            'days_worked' => $data['days_worked'],
            'overtime_hours' => $data['overtime_hours'],
            'basic_earned' => $calc['basic_earned'],
            'hra_earned' => $calc['hra_earned'],
            'conveyance_earned' => $calc['conveyance_earned'],
            'other_allowance_earned' => $calc['other_allowance_earned'],
            'overtime_pay' => $calc['overtime_pay'],
            'bonus' => $bonus,
            'gross_salary' => $calc['gross_salary'],
            'pf_employee' => $calc['pf_employee'],
            'pf_employer' => $calc['pf_employer'],
            'esic_employee' => $calc['esic_employee'],
            'esic_employer' => $calc['esic_employer'],
            'professional_tax' => $pt,
            'tds' => $tds,
            'advance_deduction' => $adv,
            'other_deduction' => $otherDeduction,
            'total_deductions' => $totalDeductions,
            'net_salary' => $netSalary,
            'remarks' => $data['remarks'] ?? null,
        ]);

        $run->recalculateTotals();

        return response()->json([
            'message' => 'Payslip updated.',
            'payslip' => $payslip->fresh('employee'),
        ]);
    }

    public function approve(PayrollRun $payrollRun): RedirectResponse
    {
        if ($payrollRun->status !== 'draft') {
            return back()->with('error', 'Only draft payroll runs can be approved.');
        }

        $payrollRun->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        AuditService::log(
            action: 'approve',
            module: 'payroll',
            recordType: PayrollRun::class,
            recordId: $payrollRun->id,
            newValues: ['status' => 'approved']
        );

        return back()->with('success', 'Payroll run approved.');
    }

    public function markPaid(Request $request, PayrollRun $payrollRun): RedirectResponse
    {
        if ($payrollRun->status !== 'approved') {
            return back()->with('error', 'Payroll run must be approved before marking as paid.');
        }

        $data = $request->validate([
            'payment_mode' => ['required', 'in:bank_transfer,cash,upi,cheque'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($payrollRun, $data) {
            $now = now();
            $payrollRun->load('payslips');

            foreach ($payrollRun->payslips as $payslip) {
                $payslip->update([
                    'payment_mode' => $data['payment_mode'],
                    'payment_reference' => $data['payment_reference'] ?? null,
                    'is_paid' => true,
                    'paid_at' => $now,
                ]);

                // Apply advance recovery
                $toRecover = (float) $payslip->advance_deduction;
                if ($toRecover > 0) {
                    $advances = EmployeeAdvance::where('user_id', $payslip->user_id)
                        ->where('status', 'active')
                        ->orderBy('advance_date')
                        ->get();

                    foreach ($advances as $adv) {
                        if ($toRecover <= 0) {
                            break;
                        }
                        $remaining = max(0, (float) $adv->amount - (float) $adv->recovered_amount);
                        $apply = min($toRecover, $remaining);
                        if ($apply > 0) {
                            $newRecovered = round((float) $adv->recovered_amount + $apply, 2);
                            $adv->update([
                                'recovered_amount' => $newRecovered,
                                'status' => $newRecovered >= (float) $adv->amount ? 'settled' : 'active',
                            ]);
                            $toRecover = round($toRecover - $apply, 2);
                        }
                    }
                }
            }

            $payrollRun->update([
                'status' => 'paid',
                'paid_at' => $now,
            ]);
        });

        AuditService::log(
            action: 'update',
            module: 'payroll',
            recordType: PayrollRun::class,
            recordId: $payrollRun->id,
            newValues: ['status' => 'paid', 'payment_mode' => $data['payment_mode']]
        );

        return back()->with('success', 'Payroll marked as Paid and salary advance balances updated.');
    }

    public function exportBankCsv(PayrollRun $payrollRun): StreamedResponse
    {
        $payrollRun->load('payslips.employee');
        $filename = $payrollRun->payroll_number . '-bank-transfer.csv';

        return response()->streamDownload(function () use ($payrollRun) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Employee Code',
                'Employee Name',
                'Bank Name',
                'Account Number',
                'IFSC Code',
                'Gross Salary',
                'Total Deductions',
                'Net Payable',
            ]);

            foreach ($payrollRun->payslips as $slip) {
                $emp = $slip->employee;
                fputcsv($out, [
                    $emp->employee_code ?? '',
                    $emp->name ?? '',
                    $emp->bank_name ?? '',
                    $emp->account_number ?? '',
                    $emp->ifsc_code ?? '',
                    number_format((float) $slip->gross_salary, 2, '.', ''),
                    number_format((float) $slip->total_deductions, 2, '.', ''),
                    number_format((float) $slip->net_salary, 2, '.', ''),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function printPayslip(Payslip $payslip): View
    {
        $payslip->load(['employee', 'payrollRun.organization']);
        return view('payroll.payslip-print', compact('payslip'));
    }

    protected function calculatePayslipNumbers(
        User $emp,
        float $workingDays,
        float $daysWorked,
        float $otHours,
        float $bonus = 0,
        float $otherDeduction = 0
    ): array {
        $ratio = $workingDays > 0 ? min(1, max(0, $daysWorked / $workingDays)) : 0;

        if ($emp->salary_type === 'daily') {
            $basicEarned = round((float) $emp->basic_salary * $daysWorked, 2);
        } else {
            $basicEarned = round((float) $emp->basic_salary * $ratio, 2);
        }

        $hraEarned = round((float) $emp->hra * $ratio, 2);
        $convEarned = round((float) $emp->conveyance_allowance * $ratio, 2);
        $otherEarned = round((float) $emp->other_allowance * $ratio, 2);
        $otPay = round($otHours * (float) $emp->overtime_hourly_rate, 2);

        $gross = round($basicEarned + $hraEarned + $convEarned + $otherEarned + $otPay + $bonus, 2);

        $pfWage = min($basicEarned, 15000);
        $pfEmp = $emp->pf_applicable ? round($pfWage * 0.12, 2) : 0.0;
        $pfEmpr = $emp->pf_applicable ? round($pfWage * 0.12, 2) : 0.0;

        $esicEligible = $emp->esic_applicable && $gross > 0 && $gross <= 21000;
        $esicEmp = $esicEligible ? (float) ceil($gross * 0.0075) : 0.0;
        $esicEmpr = $esicEligible ? (float) ceil($gross * 0.0325) : 0.0;

        $pt = ($emp->pt_applicable && $gross > 12000) ? 200.0 : 0.0;
        $tds = (float) $emp->tds_monthly;

        $totalDeductions = round($pfEmp + $esicEmp + $pt + $tds + $otherDeduction, 2);

        return [
            'basic_earned' => $basicEarned,
            'hra_earned' => $hraEarned,
            'conveyance_earned' => $convEarned,
            'other_allowance_earned' => $otherEarned,
            'overtime_pay' => $otPay,
            'gross_salary' => $gross,
            'pf_employee' => $pfEmp,
            'pf_employer' => $pfEmpr,
            'esic_employee' => $esicEmp,
            'esic_employer' => $esicEmpr,
            'professional_tax' => $pt,
            'tds' => $tds,
            'total_deductions' => $totalDeductions,
        ];
    }
}
