<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\JobCard;
use App\Models\Location;
use App\Models\Material;
use App\Models\MaterialLot;
use App\Models\Motor;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarcodeScannerFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAdmin();
    }

    public function test_universal_barcode_lookup_resolves_motor_and_material_lot(): void
    {
        $customer = Customer::create(['name' => 'Kirloskar Motors']);
        $motor = Motor::create([
            'motor_id' => 'MTR-2026-000101',
            'barcode' => 'BC-MTR-2026-000101',
            'customer_serial_no' => 'SN-998877',
            'customer_id' => $customer->id,
            'make' => 'ABB',
            'rating_kw' => 45.0,
            'job_type' => 'rewinding',
            'complaint' => 'Stator winding burnt',
            'status' => 'TESTING',
        ]);
        JobCard::create(['motor_id' => $motor->id, 'customer_id' => $customer->id]);

        $material = Material::create([
            'name' => '18 SWG Copper Wire',
            'category_id' => $this->materialCategoryId('copper'),
            'unit' => 'kg',
            'swg_gauge' => '18',
        ]);
        $supplier = Supplier::create(['name' => 'Precision Copper']);
        $location = Location::create(['name' => 'Store Rack B2', 'code' => 'STR-B2']);
        $lot = MaterialLot::create([
            'material_id' => $material->id,
            'supplier_id' => $supplier->id,
            'location_id' => $location->id,
            'lot_number' => 'LOT-2026-00055',
            'barcode' => 'BC-LOT-2026-00055',
            'opening_weight' => 25.000,
            'current_weight' => 25.000,
            'is_active' => true,
        ]);

        // 1. Lookup motor by barcode, motor_id, and customer_serial_no
        foreach (['BC-MTR-2026-000101', 'MTR-2026-000101', 'SN-998877'] as $code) {
            $this->getJson("/api/barcode/lookup/{$code}")
                ->assertOk()
                ->assertJsonPath('found', true)
                ->assertJsonPath('type', 'motor')
                ->assertJsonPath('data.id', $motor->id);
        }

        // 2. Lookup material lot by barcode and lot_number
        foreach (['BC-LOT-2026-00055', 'LOT-2026-00055'] as $code) {
            $this->getJson("/api/barcode/lookup/{$code}")
                ->assertOk()
                ->assertJsonPath('found', true)
                ->assertJsonPath('type', 'material_lot')
                ->assertJsonPath('data.id', $lot->id);
        }

        // 3. Unknown barcode returns 404
        $this->getJson('/api/barcode/lookup/UNKNOWN-TAG-999')
            ->assertStatus(404)
            ->assertJsonPath('found', false);
    }

    public function test_operation_barcode_endpoints_resolve_motor_and_lot(): void
    {
        $customer = Customer::create(['name' => 'Siemens Client']);
        $motor = Motor::create([
            'motor_id' => 'MTR-2026-000102',
            'barcode' => 'BC-MTR-2026-000102',
            'customer_id' => $customer->id,
            'make' => 'Siemens',
            'rating_kw' => 75.0,
            'job_type' => 'rewinding',
            'complaint' => 'Bearing & winding check',
            'status' => 'REWINDING',
        ]);

        $material = Material::create([
            'name' => '19 SWG Copper Wire',
            'category_id' => $this->materialCategoryId('copper'),
            'unit' => 'kg',
            'swg_gauge' => '19',
        ]);
        $supplier = Supplier::create(['name' => 'Sterlite']);
        $lot = MaterialLot::create([
            'material_id' => $material->id,
            'supplier_id' => $supplier->id,
            'lot_number' => 'LOT-2026-00056',
            'barcode' => 'BC-LOT-2026-00056',
            'opening_weight' => 15.000,
            'current_weight' => 15.000,
            'is_active' => true,
        ]);

        $this->getJson('/api/motors/by-barcode/BC-MTR-2026-000102')
            ->assertOk()
            ->assertJsonPath('id', $motor->id);

        $this->getJson('/api/motors/by-barcode/MTR-2026-000102')
            ->assertOk()
            ->assertJsonPath('id', $motor->id);

        $this->getJson('/api/material-lots/by-barcode/BC-LOT-2026-00056')
            ->assertOk()
            ->assertJsonPath('id', $lot->id);

        $this->getJson('/api/material-lots/by-barcode/LOT-2026-00056')
            ->assertOk()
            ->assertJsonPath('id', $lot->id);
    }

    public function test_scanner_views_render_callback_and_keydown_handlers(): void
    {
        $material = Material::create([
            'name' => '20 SWG Copper Wire',
            'category_id' => $this->materialCategoryId('copper'),
            'unit' => 'kg',
            'swg_gauge' => '20',
        ]);
        $supplier = Supplier::create(['name' => 'Hindalco']);
        $lot = MaterialLot::create([
            'material_id' => $material->id,
            'supplier_id' => $supplier->id,
            'lot_number' => 'LOT-2026-00057',
            'barcode' => 'BC-LOT-2026-00057',
            'opening_weight' => 10.000,
            'current_weight' => 10.000,
            'is_active' => true,
        ]);

        // Issue Material page: camera callback support, keydown listeners, and lot_id pre-selection
        $issueResponse = $this->get("/materials/issue?lot_id={$lot->id}");
        $issueResponse->assertOk();
        $issueResponse->assertSee('window.openCameraScanner = function(targetInputIdOrCallback, optionalCallback)', false);
        $issueResponse->assertSee("targetInput.dispatchEvent(new KeyboardEvent('keydown', enterInit));", false);
        $issueResponse->assertSee("motorInput.addEventListener('keydown'", false);
        $issueResponse->assertSee("lotInput.addEventListener('keydown'", false);
        $issueResponse->assertSee("searchInput.addEventListener('keydown'", false);
        $issueResponse->assertSee("value=\"{$lot->id}\"", false);
        $issueResponse->assertSee('selected>', false);

        // Testing page: updateMandatoryFields called on scan + keydown listener
        $testingResponse = $this->get('/testing');
        $testingResponse->assertOk();
        $testingResponse->assertSee('updateMandatoryFields(select);', false);
        $testingResponse->assertSee("scanInput.addEventListener('keydown'", false);

        // Dispatch & Movement pages: keydown listeners
        $this->get('/dispatch')
            ->assertOk()
            ->assertSee("scanInput.addEventListener('keydown'", false);

        $this->get('/motors/movement')
            ->assertOk()
            ->assertSee("document.getElementById('scan-input').addEventListener('keydown'", false);
    }
}
