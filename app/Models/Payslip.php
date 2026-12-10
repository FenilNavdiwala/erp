<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payslip extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'organization_id',
        'payroll_run_id',
        'user_id',
        'working_days',
        'days_worked',
        'overtime_hours',
        'basic_earned',
        'hra_earned',
        'conveyance_earned',
        'other_allowance_earned',
        'overtime_pay',
        'bonus',
        'gross_salary',
        'pf_employee',
        'pf_employer',
        'esic_employee',
        'esic_employer',
        'professional_tax',
        'tds',
        'advance_deduction',
        'other_deduction',
        'total_deductions',
        'net_salary',
        'payment_mode',
        'payment_reference',
        'is_paid',
        'paid_at',
        'remarks',
    ];

    protected $casts = [
        'working_days' => 'decimal:2',
        'days_worked' => 'decimal:2',
        'overtime_hours' => 'decimal:2',
        'basic_earned' => 'decimal:2',
        'hra_earned' => 'decimal:2',
        'conveyance_earned' => 'decimal:2',
        'other_allowance_earned' => 'decimal:2',
        'overtime_pay' => 'decimal:2',
        'bonus' => 'decimal:2',
        'gross_salary' => 'decimal:2',
        'pf_employee' => 'decimal:2',
        'pf_employer' => 'decimal:2',
        'esic_employee' => 'decimal:2',
        'esic_employer' => 'decimal:2',
        'professional_tax' => 'decimal:2',
        'tds' => 'decimal:2',
        'advance_deduction' => 'decimal:2',
        'other_deduction' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'net_salary' => 'decimal:2',
        'is_paid' => 'boolean',
        'paid_at' => 'datetime',
    ];

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
