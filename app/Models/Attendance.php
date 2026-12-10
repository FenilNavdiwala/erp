<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use BelongsToOrganization;

    public const STATUSES = [
        'present' => 'Present',
        'half_day' => 'Half Day',
        'absent' => 'Absent',
        'leave' => 'Leave',
        'holiday' => 'Holiday',
    ];

    protected $fillable = [
        'organization_id',
        'user_id',
        'attendance_date',
        'status',
        'overtime_hours',
        'remarks',
        'marked_by',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'overtime_hours' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
