<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;

use Illuminate\Database\Eloquent\Model;

class TestConfig extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'job_type',
        'field_name',
        'label',
        'is_mandatory',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_mandatory' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public static function fields(): array
    {
        return [
            'insulation_resistance' => 'Insulation Resistance',
            'winding_resistance' => 'Winding Resistance',
            'no_load_current' => 'No-Load Current',
            'voltage' => 'Voltage',
            'current_phase_balance' => 'Current / Phase Balance',
            'rpm' => 'RPM',
            'vibration' => 'Vibration',
            'temperature' => 'Temperature',
            'high_voltage_test' => 'High-Voltage Test',
        ];
    }

    public static function forJobType(string $jobType)
    {
        return static::where('job_type', $jobType)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }
}
