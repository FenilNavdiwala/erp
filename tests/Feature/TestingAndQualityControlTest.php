<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\JobCard;
use App\Models\Motor;
use App\Models\TestRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestingAndQualityControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAdmin();
    }

    public function test_logging_passed_test_advances_motor_to_finished_status(): void
    {
        $customer = Customer::create(['name' => 'Hindalco Aluminium']);
        $motor = Motor::create([
            'motor_id' => 'MTR-2026-000005',
            'barcode' => 'BC-MTR-2026-000005',
            'customer_id' => $customer->id,
            'make' => 'Siemens',
            'rating_kw' => 110.0,
            'job_type' => 'rewinding',
            'complaint' => 'Overhaul & rewinding',
            'status' => 'TESTING',
        ]);
        JobCard::create(['motor_id' => $motor->id, 'customer_id' => $customer->id]);

        $testData = [
            'motor_id' => $motor->id,
            'insulation_resistance' => '> 100 Megaohms (500V DC)',
            'winding_resistance' => '0.42 Ohms balanced across U-V-W',
            'no_load_current' => '14.2 A',
            'voltage' => '415 V',
            'current_phase_balance' => 'Balanced within 1%',
            'rpm' => '1490',
            'vibration' => '1.2 mm/s RMS (Good)',
            'temperature' => '42 deg C steady',
            'high_voltage_test' => '2.5 kV AC 1 min - Passed without breakdown',
            'result' => 'pass',
            'remarks' => 'All parameters within IS/IEC limits. Accepted.',
        ];

        $response = $this->postJson('/testing', $testData);
        $response->assertStatus(201);

        $motor->refresh();
        $this->assertEquals('FINISHED', $motor->status);

        $this->assertDatabaseHas('test_records', [
            'motor_id' => $motor->id,
            'result' => 'pass',
            'rpm' => '1490',
        ]);

        $this->assertDatabaseHas('motor_movements', [
            'motor_id' => $motor->id,
            'from_status' => 'TESTING',
            'to_status' => 'FINISHED',
        ]);
    }

    public function test_logging_failed_test_routes_motor_to_rework(): void
    {
        $customer = Customer::create(['name' => 'NTPC Power']);
        $motor = Motor::create([
            'motor_id' => 'MTR-2026-000006',
            'barcode' => 'BC-MTR-2026-000006',
            'customer_id' => $customer->id,
            'make' => 'BHEL',
            'rating_kw' => 150.0,
            'job_type' => 'rewinding',
            'complaint' => 'Testing required',
            'status' => 'TESTING',
        ]);
        JobCard::create(['motor_id' => $motor->id, 'customer_id' => $customer->id]);

        $testData = [
            'motor_id' => $motor->id,
            'insulation_resistance' => '0.2 Megaohms (Low IR)',
            'result' => 'rework',
            'remarks' => 'Moisture trapped or weak varnish. Requires re-baking and second VPI cycle.',
        ];

        $response = $this->postJson('/testing', $testData);
        $response->assertStatus(201);

        $motor->refresh();
        $this->assertEquals('REWORK', $motor->status);

        $this->assertDatabaseHas('motor_movements', [
            'motor_id' => $motor->id,
            'from_status' => 'TESTING',
            'to_status' => 'REWORK',
        ]);
    }
}
