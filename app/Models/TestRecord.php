<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TestRecord extends Model
{
    use HasFactory, BelongsToOrganization;

    protected $fillable = [
        'job_card_id',
        'motor_id',
        'insulation_resistance',
        'winding_resistance',
        'no_load_current',
        'voltage',
        'current_phase_balance',
        'rpm',
        'vibration',
        'temperature',
        'high_voltage_test',
        'remarks',
        'result',
        'tested_by',
        'tested_at',
    ];

    protected function casts(): array
    {
        return [
            'tested_at' => 'datetime',
        ];
    }

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function motor(): BelongsTo
    {
        return $this->belongsTo(Motor::class);
    }

    public function tester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tested_by');
    }
}
