<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Material;
use App\Models\Process;
use App\Models\Reason;
use App\Models\State;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAdmin();
    }

    public function test_can_create_and_update_customer_with_geo_ids(): void
    {
        $country = Country::create(['name' => 'India', 'code' => 'IN']);
        $state = State::create(['country_id' => $country->id, 'name' => 'Maharashtra']);
        $city = City::create(['state_id' => $state->id, 'name' => 'Pune']);

        $customerData = [
            'name' => 'Reliance Power Ltd',
            'contact_person' => 'Rajesh Sharma',
            'phone' => '9822012345',
            'email' => 'rajesh@reliancepower.com',
            'gst_number' => '27AAACR1234A1Z5',
            'address' => 'MIDC Industrial Area, Bhosari',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'city_id' => $city->id,
            'pincode' => '411026',
        ];

        $response = $this->postJson('/api/customers', $customerData);
        $response->assertStatus(201);
        $this->assertDatabaseHas('customers', [
            'name' => 'Reliance Power Ltd',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'city_id' => $city->id,
        ]);

        $customer = Customer::where('name', 'Reliance Power Ltd')->first();
        $updateData = array_merge($customerData, [
            'contact_person' => 'Vikram Malhotra',
            'phone' => '9822099999',
        ]);

        $updateResponse = $this->putJson("/api/customers/{$customer->id}", $updateData);
        $updateResponse->assertStatus(200);
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'contact_person' => 'Vikram Malhotra',
        ]);
    }

    public function test_can_create_and_update_supplier_with_geo_ids(): void
    {
        $country = Country::create(['name' => 'India', 'code' => 'IN']);
        $state = State::create(['country_id' => $country->id, 'name' => 'Gujarat']);
        $city = City::create(['state_id' => $state->id, 'name' => 'Vadodara']);

        $supplierData = [
            'name' => 'Precision Copper Wires Ltd',
            'contact_person' => 'Amit Patel',
            'phone' => '9876500000',
            'email' => 'sales@precisioncopper.com',
            'gst_number' => '24AAACP5555B1Z9',
            'address' => 'GIDC Waghodia',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'city_id' => $city->id,
            'pincode' => '391760',
        ];

        $response = $this->postJson('/api/suppliers', $supplierData);
        $response->assertStatus(201);
        $this->assertDatabaseHas('suppliers', [
            'name' => 'Precision Copper Wires Ltd',
            'city_id' => $city->id,
        ]);

        $supplier = Supplier::where('name', 'Precision Copper Wires Ltd')->first();
        $updateResponse = $this->putJson("/api/suppliers/{$supplier->id}", array_merge($supplierData, [
            'contact_person' => 'Bhavin Patel',
        ]));
        $updateResponse->assertStatus(200);
        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'contact_person' => 'Bhavin Patel',
        ]);
    }

    public function test_can_create_material_master_with_copper_gauge_and_reorder_level(): void
    {
        $materialData = [
            'name' => '19 SWG Dual Coat Copper Wire',
            'category_id' => $this->materialCategoryId('copper'),
            'unit' => 'kg',
            'swg_gauge' => '19',
            'reorder_level' => 50.00,
            'description' => 'Grade 2 dual coat super enameled copper winding wire',
        ];

        $response = $this->postJson('/api/materials', $materialData);
        $response->assertStatus(201);
        $this->assertDatabaseHas('materials', [
            'category_id' => $this->materialCategoryId('copper'),
            'swg_gauge' => '19',
            'unit' => 'kg',
            'reorder_level' => 50.00,
        ]);
    }

    public function test_material_categories_api_returns_names_and_ids(): void
    {
        $response = $this->getJson('/api/material-categories');
        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $this->materialCategoryId('copper'),
            'name' => 'Copper Wire',
            'slug' => 'copper',
        ]);
    }

    public function test_can_add_a_material_category_from_the_master_page(): void
    {
        $materials = $this->get('/materials');
        $materials->assertOk();
        $materials->assertSee('openQuickCategoryModal', false);
        $materials->assertSee('/api/material-categories', false);

        $page = $this->get('/material-categories');
        $page->assertOk();
        $page->assertSee('Add Category');
        $page->assertSee('Categories');

        $response = $this->postJson('/api/material-categories', ['name' => 'Insulation Tape']);
        $response->assertCreated();
        $this->assertDatabaseHas('material_categories', [
            'name' => 'Insulation Tape',
            'slug' => 'insulation-tape',
            'is_active' => true,
        ]);

        $this->patchJson('/api/material-categories/'.$this->materialCategoryId('copper').'/toggle-status')
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }

    public function test_can_create_and_assign_a_material_subcategory(): void
    {
        $parentId = $this->materialCategoryId('insulation');

        $create = $this->postJson('/api/material-categories', [
            'name' => 'Nomex Paper',
            'parent_id' => $parentId,
        ]);
        $create->assertCreated();
        $this->assertDatabaseHas('material_categories', [
            'name' => 'Nomex Paper',
            'parent_id' => $parentId,
            'is_active' => true,
        ]);

        $subcategoryId = $create->json('data.category.id');

        $page = $this->get('/material-categories');
        $page->assertOk();
        $page->assertSee('Add Subcategory');
        $page->assertSee('Nomex Paper');

        $api = $this->getJson('/api/material-categories');
        $api->assertOk();
        $api->assertJsonFragment([
            'id' => $subcategoryId,
            'name' => 'Nomex Paper',
            'parent_id' => $parentId,
        ]);

        $material = $this->postJson('/api/materials', [
            'name' => 'Nomex Sheet 0.25mm',
            'category_id' => $parentId,
            'subcategory_id' => $subcategoryId,
            'unit' => 'pcs',
        ]);
        $material->assertCreated();
        $this->assertDatabaseHas('materials', [
            'name' => 'Nomex Sheet 0.25mm',
            'category_id' => $parentId,
            'subcategory_id' => $subcategoryId,
        ]);

        $this->get('/materials')
            ->assertOk()
            ->assertSee('Subcategory')
            ->assertSee('Nomex Sheet 0.25mm');
    }

    public function test_material_rejects_a_subcategory_from_another_category(): void
    {
        $insulationId = $this->materialCategoryId('insulation');
        $copperId = $this->materialCategoryId('copper');

        $subcategoryId = $this->postJson('/api/material-categories', [
            'name' => 'Class H',
            'parent_id' => $copperId,
        ])->json('data.category.id');

        $this->postJson('/api/materials', [
            'name' => 'Wrong Subcategory Material',
            'category_id' => $insulationId,
            'subcategory_id' => $subcategoryId,
            'unit' => 'pcs',
        ])->assertStatus(422);
    }

    public function test_can_create_and_manage_workshop_locations(): void
    {
        $locationData = [
            'code' => 'TEST-BAY-1',
            'name' => 'Testing Bay 1',
            'description' => 'Motor electrical test bench',
        ];

        $response = $this->postJson('/api/locations', $locationData);
        $response->assertStatus(201);
        $this->assertDatabaseHas('locations', [
            'code' => 'TEST-BAY-1',
            'name' => 'Testing Bay 1',
        ]);

        $loc = Location::where('code', 'TEST-BAY-1')->first();
        $customer = Customer::create(['name' => 'Bay Test Customer']);

        \App\Models\Motor::create([
            'motor_id' => 'MTR-2026-000901',
            'barcode' => 'BC-MTR-2026-000901',
            'customer_id' => $customer->id,
            'location_id' => $loc->id,
            'make' => 'ABB',
            'job_type' => 'rewinding',
            'complaint' => 'Active motor in bay',
            'status' => 'TESTING',
        ]);
        \App\Models\Motor::create([
            'motor_id' => 'MTR-2026-000902',
            'barcode' => 'BC-MTR-2026-000902',
            'customer_id' => $customer->id,
            'location_id' => $loc->id,
            'make' => 'ABB',
            'job_type' => 'rewinding',
            'complaint' => 'Dispatched motor',
            'status' => 'DISPATCHED',
        ]);

        $material = Material::create([
            'name' => '22 SWG Copper Wire',
            'category_id' => $this->materialCategoryId('copper'),
            'unit' => 'kg',
            'swg_gauge' => '22',
        ]);
        $supplier = Supplier::create(['name' => 'Bay Test Supplier']);
        \App\Models\MaterialLot::create([
            'material_id' => $material->id,
            'supplier_id' => $supplier->id,
            'location_id' => $loc->id,
            'lot_number' => 'LOT-BAY-1',
            'barcode' => 'BC-LOT-BAY-1',
            'opening_weight' => 10,
            'current_weight' => 5,
            'is_active' => true,
        ]);
        \App\Models\MaterialLot::create([
            'material_id' => $material->id,
            'supplier_id' => $supplier->id,
            'location_id' => $loc->id,
            'lot_number' => 'LOT-BAY-0',
            'barcode' => 'BC-LOT-BAY-0',
            'opening_weight' => 10,
            'current_weight' => 0,
            'is_active' => true,
        ]);

        $this->getJson('/locations?search=TEST-BAY-1')
            ->assertOk()
            ->assertJsonPath('data.0.motors_count', 1)
            ->assertJsonPath('data.0.material_lots_count', 1);

        $this->get('/locations?search=TEST-BAY-1')
            ->assertOk()
            ->assertSee('name="search"', false)
            ->assertSee('/motors?location_id=' . $loc->id, false);
    }

    public function test_can_create_reason_master_for_exceptions(): void
    {
        $reasonData = [
            'type' => 'scrap',
            'description' => 'Burnt Copper Scrap from Dismantling',
        ];

        $response = $this->postJson('/api/reasons', $reasonData);
        $response->assertStatus(201);
        $this->assertDatabaseHas('reasons', [
            'type' => 'scrap',
            'description' => 'Burnt Copper Scrap from Dismantling',
        ]);
    }

    public function test_can_create_and_reorder_process_stages(): void
    {
        $p1 = Process::create(['name' => 'Inspection', 'sequence_order' => 1]);
        $p2 = Process::create(['name' => 'Dismantling', 'sequence_order' => 2]);
        $p3 = Process::create(['name' => 'Rewinding', 'sequence_order' => 3]);

        $response = $this->postJson('/api/processes/reorder', [
            'order' => [
                ['id' => $p3->id, 'sequence_order' => 1],
                ['id' => $p2->id, 'sequence_order' => 2],
                ['id' => $p1->id, 'sequence_order' => 3],
            ],
        ]);

        $response->assertStatus(200);
        $this->assertEquals(1, $p3->fresh()->sequence_order);
        $this->assertEquals(3, $p1->fresh()->sequence_order);
    }
}
