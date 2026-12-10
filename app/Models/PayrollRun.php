<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRun extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'organization_id',
        'payroll_number',
        'month',
        'year',
        'working_days',
        'status',
        'total_gross',
        'total_deductions',
        'total_net',
        'notes',
        'processed_by',
        'approved_by',
        'approved_at',
        'paid_at',
    ];

    protected $casts = [
        'month' => 'integer',
        'year' => 'integer',
        'working_days' => 'decimal:2',
        'total_gross' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'total_net' => 'decimal:2',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getPeriodLabelAttribute(): string
    {
        return Carbon::createFromDate($this->year, $this->month, 1)->format('F Y');
    }

    public function recalculateTotals(): void
    {
        $this->load('payslips');
        $this->update([
            'total_gross' => $this->payslips->sum('gross_salary'),
            'total_deductions' => $this->payslips->sum('total_deductions'),
            'total_net' => $this->payslips->sum('net_salary'),
        ]);
    }
}
