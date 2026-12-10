<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffWorkUpdate extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'organization_id',
        'staff_work_assignment_id',
        'user_id',
        'update_date',
        'status',
        'hours_worked',
        'progress_note',
    ];

    protected $casts = [
        'update_date' => 'date',
        'hours_worked' => 'decimal:2',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(StaffWorkAssignment::class, 'staff_work_assignment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
