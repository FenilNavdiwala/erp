<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StaffWorkAssignment extends Model
{
    use BelongsToOrganization;

    public const WORK_TYPES = [
        'regular' => 'Regular Work',
        'daily' => 'Daily Routine',
        'job_card' => 'Job Card Task',
        'maintenance' => 'Workshop Maintenance',
    ];

    public const STATUSES = [
        'pending' => 'Pending',
        'in_progress' => 'In Progress',
        'completed' => 'Completed',
        'on_hold' => 'On Hold',
    ];

    public const PRIORITIES = [
        'low' => 'Low',
        'normal' => 'Normal',
        'high' => 'High',
        'urgent' => 'Urgent',
    ];

    protected $fillable = [
        'organization_id',
        'user_id',
        'assigned_by',
        'job_card_id',
        'title',
        'description',
        'work_type',
        'priority',
        'assigned_date',
        'due_date',
        'status',
    ];

    protected $casts = [
        'assigned_date' => 'date',
        'due_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(StaffWorkUpdate::class)->orderByDesc('update_date')->orderByDesc('id');
    }

    public function latestUpdate(): HasOne
    {
        return $this->hasOne(StaffWorkUpdate::class)->latestOfMany();
    }
}
