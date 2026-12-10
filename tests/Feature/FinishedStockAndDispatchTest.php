<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\JobCard;
use App\Models\Location;
use App\Models\Motor;
use App\Models\TestRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinishedStockAndDispatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAdmin();
    }

    public function test_can_mark_finished_motor_ready_for_dispatch(): void
    {
        $customer = Customer::create(['name' => 'Adani Power']);
        $fgLocation = Location::create(['name' => 'Finished Goods Bay', 'code' => 'BAY-FG']);

        $motor = Motor::create([
            'motor_id' => 'MTR-2026-000007',
            'barcode' => 'BC-MTR-2026-000007',
            'customer_id' => $customer->id,
            'make' => 'Siemens',
            'rating_kw' => 75.0,
            'job_type' => 'rewinding',
            'complaint' => 'Overhaul completed',
            'status' => 'FINISHED',
        ]);

        $response = $this->postJson("/finished-stock/{$motor->id}/mark-ready", [
            'location_id' => $fgLocation->id,
        ]);
        $response->assertStatus(200);

        $motor->refresh();
        $this->assertEquals('READY_FOR_DISPATCH', $motor->status);
        $this->assertEquals($fgLocation->id, $motor->location_id);
    }

    public function test_dispatch_records_challan_closes_job_and_removes_motor_from_active_stock(): void
    {
        $customer = Customer::create(['name' => 'JSW Steel']);
        $motor = Motor::create([
            'motor_id' => 'MTR-2026-000008',
            'barcode' => 'BC-MTR-2026-000008',
            'customer_id' => $customer->id,
            'make' => 'ABB',
            'rating_kw' => 90.0,
            'job_type' => 'repair',
            'complaint' => 'Bearing replacement',
            'status' => 'READY_FOR_DISPATCH',
        ]);
        $jobCard = JobCard::create([
            'motor_id' => $motor->id,
            'customer_id' => $customer->id,
            'status' => 'open',
        ]);

        TestRecord::create([
            'job_card_id' => $jobCard->id,
            'motor_id' => $motor->id,
            'tested_by' => auth()->id(),
            'result' => 'pass',
            'tested_at' => now(),
        ]);

        $dispatchData = [
            'motor_id' => $motor->id,
            'challan_number' => 'DC-2026-0451',
            'transporter' => 'VRL Logistics',
            'vehicle_number' => 'MH-12-PQ-9988',
            'remarks' => 'Dispatched with test certificate and delivery challan',
        ];

        $response = $this->postJson('/dispatch', $dispatchData);
        $response->assertStatus(201);

        $motor->refresh();
        $this->assertEquals('DISPATCHED', $motor->status);
        $this->assertNull($motor->location_id);

        $jobCard->refresh();
        $this->assertEquals('closed', $jobCard->status);
        $this->assertNotNull($jobCard->closed_at);

        $this->assertDatabaseHas('dispatches', [
            'motor_id' => $motor->id,
            'challan_number' => 'DC-2026-0451',
            'transporter' => 'VRL Logistics',
            'vehicle_number' => 'MH-12-PQ-9988',
        ]);

        // Dispatched motors must NOT be present in active workshop stock query
        $activeMotorsCount = Motor::whereNotIn('status', ['DISPATCHED', 'CANCELLED'])->where('id', $motor->id)->count();
        $this->assertEquals(0, $activeMotorsCount);
    }
}
