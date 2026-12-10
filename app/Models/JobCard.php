<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JobCard extends Model
{
    use HasFactory, BelongsToOrganization;

    protected $fillable = [
        'job_id',
        'motor_id',
        'motor_type',
        'initial_condition',
        'inspection_remarks',
        'initial_inspection_done',
        'initial_inspection_photos',
        'dismantling_date',
        'dismantling_technician_id',
        'dismantling_observations',
        'dismantling_required',
        'dismantling_photos',
        'winding_details',
        'rewinding_data',
        'rewinding_required',
        'winding_photos',
        'mechanical_work',
        'mechanical_repair_required',
        'section_checklist',
        'repair_report_data',
        'mechanical_photos',
        'final_inspection_remarks',
        'final_inspection_by',
        'final_inspection_date',
        'status',
        'cancellation_reason_id',
        'cancellation_remarks',
        'assigned_technician_id',
        'warranty_days',
        'warranty_until',
        'created_by',
        'closed_at',
    ];

    protected static function booted(): void
    {
        static::creating(function ($jobCard) {
            if (empty($jobCard->job_id)) {
                $jobCard->job_id = \App\Services\CodeGenerator::next('job_cards', 'job_id', 'JOB');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'initial_inspection_done' => 'boolean',
            'dismantling_required' => 'boolean',
            'rewinding_required' => 'boolean',
            'mechanical_repair_required' => 'boolean',
            'section_checklist' => 'array',
            'repair_report_data' => 'array',
            'rewinding_data' => 'array',
            'initial_inspection_photos' => 'array',
            'dismantling_photos' => 'array',
            'winding_photos' => 'array',
            'mechanical_photos' => 'array',
            'dismantling_date' => 'datetime',
            'final_inspection_date' => 'datetime',
            'warranty_until' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    public function motor(): BelongsTo
    {
        return $this->belongsTo(Motor::class);
    }

    public function dismantlingTechnician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dismantling_technician_id');
    }

    public function assignedTechnician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_technician_id');
    }

    public function finalInspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'final_inspection_by');
    }

    public function cancellationReason(): BelongsTo
    {
        return $this->belongsTo(Reason::class, 'cancellation_reason_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function processActivities(): HasMany
    {
        return $this->hasMany(ProcessActivity::class);
    }

    public function stockTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function testRecords(): HasMany
    {
        return $this->hasMany(TestRecord::class);
    }

    public function dispatch(): HasOne
    {
        return $this->hasOne(Dispatch::class);
    }

    public function hasFinalInspection(): bool
    {
        return !empty($this->final_inspection_by) && !empty($this->final_inspection_date);
    }
}
