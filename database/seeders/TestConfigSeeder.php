<?php

namespace Database\Seeders;

use App\Models\TestConfig;
use Illuminate\Database\Seeder;

class TestConfigSeeder extends Seeder
{
    public function run(): void
    {
        $fields = TestConfig::fields();
        $jobTypes = [
            'rewinding' => ['insulation_resistance', 'winding_resistance', 'high_voltage_test'],
            'repair' => ['insulation_resistance', 'vibration'],
            'overhaul' => ['insulation_resistance', 'winding_resistance', 'no_load_current', 'vibration', 'high_voltage_test'],
        ];

        foreach ($jobTypes as $jobType => $mandatory) {
            $order = 1;
            foreach ($fields as $field => $label) {
                TestConfig::updateOrCreate(
                    ['job_type' => $jobType, 'field_name' => $field],
                    [
                        'label' => $label,
                        'is_mandatory' => in_array($field, $mandatory, true),
                        'sort_order' => $order++,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
