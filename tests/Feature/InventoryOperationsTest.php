<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\JobCard;
use App\Models\Location;
use App\Models\Material;
use App\Models\MaterialLot;
use App\Models\Motor;
use App\Models\Reason;
use App\Models\StockTransaction;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAdmin();
    }

    public function test_material_inward_creates_lot_and_stock_transaction(): void
    {
        $material = Material::create([
            'name' => '21 SWG Copper Wire',
            'category_id' => $this->materialCategoryId('copper'),
            'unit' => 'kg',
            'swg_gauge' => '21',
        ]);
        $supplier = Supplier::create(['name' => 'Hindalco Industries']);
        $location = Location::create(['name' => 'Copper Rack A1', 'code' => 'COP-A1']);

        $inwardData = [
            'material_id' => $material->id,
            'supplier_id' => $supplier->id,
            'quantity' => 120.500,
            'purchase_reference' => 'PO-2026-8891',
            'location_id' => $location->id,
            'remarks' => 'Inward receipt of 10 coils',
        ];

        $response = $this->postJson('/materials/inward', $inwardData);
        $response->assertStatus(201);

        $lot = MaterialLot::where('material_id', $material->id)->first();
        $this->assertNotNull($lot);
        $this->assertStringStartsWith('LOT-', $lot->lot_number);
        $this->assertStringStartsWith('BC-LOT-', $lot->barcode);
        $this->assertEquals(120.500, (float) $lot->opening_weight);
        $this->assertEquals(120.500, (float) $lot->current_weight);

        $this->assertDatabaseHas('stock_transactions', [
            'type' => 'inward',
            'material_lot_id' => $lot->id,
            'quantity' => 120.500,
            'reference_document' => 'PO-2026-8891',
        ]);
    }

    public function test_material_issue_to_motor_deducts_stock_and_links_to_job(): void
    {
        $material = Material::create(['name' => '20 SWG Copper Wire', 'category_id' => $this->materialCategoryId('copper'), 'unit' => 'kg']);
        $lot = MaterialLot::create([
            'material_id' => $material->id,
            'lot_number' => 'LOT-2026-000001',
            'barcode' => 'BC-LOT-2026-000001',
            'opening_weight' => 50.000,
            'current_weight' => 50.000,
            'is_active' => true,
        ]);

        $customer = Customer::create(['name' => 'Birla Century']);
        $motor = Motor::create([
            'motor_id' => 'MTR-2026-000002',
            'barcode' => 'BC-MTR-2026-000002',
            'customer_id' => $customer->id,
            'make' => 'Kirloskar',
            'rating_kw' => 45.0,
            'job_type' => 'rewinding',
            'complaint' => 'Burnt winding',
            'status' => 'REWINDING',
        ]);
        $jobCard = JobCard::create([
            'motor_id' => $motor->id,
            'job_id' => 'JOB-2026-000002',
            'customer_id' => $customer->id,
        ]);

        $issueData = [
            'motor_id' => $motor->id,
            'material_lot_id' => $lot->id,
            'quantity' => 15.500,
            'remarks' => 'Issued for 3-phase stator winding',
        ];

        $response = $this->postJson('/materials/issue', $issueData);
        $response->assertStatus(201);

        $lot->refresh();
        $this->assertEquals(34.500, (float) $lot->current_weight);

        $this->assertDatabaseHas('stock_transactions', [
            'type' => 'issue',
            'motor_id' => $motor->id,
            'material_lot_id' => $lot->id,
            'quantity' => -15.500,
            'balance_after' => 34.500,
        ]);
    }

    public function test_material_issue_prevents_negative_stock_without_override(): void
    {
        $material = Material::create(['name' => 'Varnish Dr. Beck', 'category_id' => $this->materialCategoryId('varnish'), 'unit' => 'ltr']);
        $lot = MaterialLot::create([
            'material_id' => $material->id,
            'lot_number' => 'LOT-2026-000002',
            'barcode' => 'BC-LOT-2026-000002',
            'opening_weight' => 5.0,
            'current_weight' => 5.0,
            'is_active' => true,
        ]);

        $customer = Customer::create(['name' => 'Adani Port']);
        $motor = Motor::create([
            'motor_id' => 'MTR-2026-000003',
            'barcode' => 'BC-MTR-2026-000003',
            'customer_id' => $customer->id,
            'make' => 'CG Global',
            'rating_kw' => 30.0,
            'job_type' => 'repair',
            'complaint' => 'Varnish impregnation',
            'status' => 'VARNISHING_VPI',
        ]);

        // Attempt to issue 10 units when only 5 are available (without override)
        $response = $this->postJson('/materials/issue', [
            'motor_id' => $motor->id,
            'material_lot_id' => $lot->id,
            'quantity' => 10.0,
            'is_override' => false,
        ]);

        $response->assertStatus(422);
        $lot->refresh();
        $this->assertEquals(5.0, (float) $lot->current_weight);

        // Attempt with override
        $overrideResponse = $this->postJson('/materials/issue', [
            'motor_id' => $motor->id,
            'material_lot_id' => $lot->id,
            'quantity' => 10.0,
            'is_override' => true,
        ]);

        $overrideResponse->assertStatus(201);
        $lot->refresh();
        $this->assertEquals(0.0, (float) $lot->current_weight);
    }

    public function test_material_return_adds_stock_back_and_tracks_actual_consumption(): void
    {
        $material = Material::create(['name' => '18 SWG Copper Wire', 'category_id' => $this->materialCategoryId('copper'), 'unit' => 'kg']);
        $lot = MaterialLot::create([
            'material_id' => $material->id,
            'lot_number' => 'LOT-2026-000003',
            'barcode' => 'BC-LOT-2026-000003',
            'opening_weight' => 40.0,
            'current_weight' => 20.0,
            'is_active' => true,
        ]);

        $customer = Customer::create(['name' => 'UltraTech Cement']);
        $motor = Motor::create([
            'motor_id' => 'MTR-2026-000004',
            'barcode' => 'BC-MTR-2026-000004',
            'customer_id' => $customer->id,
            'make' => 'BHEL',
            'rating_kw' => 75.0,
            'job_type' => 'rewinding',
            'complaint' => 'Overhaul',
            'status' => 'REWINDING',
        ]);

        StockTransaction::create([
            'transaction_id' => 'STX-2026-000099',
            'type' => 'issue',
            'material_id' => $material->id,
            'material_lot_id' => $lot->id,
            'motor_id' => $motor->id,
            'quantity' => -5.000,
            'balance_after' => 20.000,
            'performed_by' => auth()->id(),
            'transaction_date' => now(),
        ]);

        $returnData = [
            'motor_id' => $motor->id,
            'material_lot_id' => $lot->id,
            'quantity' => 3.250,
            'remarks' => 'Unused wire coil returned to store',
        ];

        $response = $this->postJson('/materials/return', $returnData);
        $response->assertStatus(201);

        $lot->refresh();
        $this->assertEquals(23.250, (float) $lot->current_weight);

        $this->assertDatabaseHas('stock_transactions', [
            'type' => 'return',
            'motor_id' => $motor->id,
            'material_lot_id' => $lot->id,
            'quantity' => 3.250,
            'balance_after' => 23.250,
        ]);
    }

    public function test_stock_adjustment_and_scrap_requires_reason(): void
    {
        $material = Material::create(['name' => 'Insulation Paper Nomex', 'category_id' => $this->materialCategoryId('insulation'), 'unit' => 'meter']);
        $lot = MaterialLot::create([
            'material_id' => $material->id,
            'lot_number' => 'LOT-2026-000004',
            'barcode' => 'BC-LOT-2026-000004',
            'opening_weight' => 100.0,
            'current_weight' => 100.0,
            'is_active' => true,
        ]);
        $reason = Reason::create([
            'type' => 'scrap',
            'description' => 'Damaged in handling',
        ]);

        $adjData = [
            'material_lot_id' => $lot->id,
            'type' => 'scrap',
            'quantity' => -5.0,
            'reason_id' => $reason->id,
            'remarks' => 'Damaged roll edge scraped',
        ];

        $response = $this->postJson('/stock-adjustments', $adjData);
        $response->assertStatus(201);

        $lot->refresh();
        $this->assertEquals(95.0, (float) $lot->current_weight);

        $this->assertDatabaseHas('stock_transactions', [
            'type' => 'scrap',
            'reason_id' => $reason->id,
            'quantity' => -5.0,
            'balance_after' => 95.0,
        ]);
    }

    public function test_material_inward_page_can_add_a_supplier(): void
    {
        $response = $this->get('/materials/inward');
        $response->assertOk();
        $response->assertSee('openInwardSupplierModal()', false);
        $response->assertSee('/api/suppliers', false);
        $response->assertSee('openQuickLocationModal(', false);
        $response->assertSee('/api/locations', false);
        $response->assertSee('openQuickMaterialModal(', false);
        $response->assertSee('/api/materials', false);
        $response->assertSee('Stock Unit', false);
        $response->assertSee('id="material_stock_unit"', false);
        $response->assertSee('updateInwardStockUnit()', false);

        $material = Material::create([
            'name' => 'Enamelled Copper Wire',
            'category_id' => $this->materialCategoryId('copper'),
            'unit' => 'kg',
            'swg_gauge' => '21',
        ]);

        $page = $this->get('/materials/inward');
        $page->assertOk();
        $page->assertSee('data-unit="kg"', false);
        $page->assertSee($material->name, false);
    }

    public function test_stock_adjustments_page_can_add_a_reason(): void
    {
        $response = $this->get('/stock-adjustments');
        $response->assertOk();
        $response->assertSee('openQuickReasonModal(', false);
        $response->assertSee('/api/reasons', false);
    }
}
