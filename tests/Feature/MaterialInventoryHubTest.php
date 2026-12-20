<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\MaterialLot;
use App\Models\Reason;
use App\Models\StockTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaterialInventoryHubTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAdmin();
    }

    public function test_inventory_hub_page_and_category_overview_are_available(): void
    {
        $this->get('/inventory')
            ->assertOk()
            ->assertSee('Material Inventory & Stock Management')
            ->assertSee('Stock Management')
            ->assertSee('Back to Categories');

        $overview = $this->getJson('/inventory/overview')->assertOk()->json();
        $this->assertNotEmpty($overview['categories']);
        $this->assertArrayHasKey('summary', $overview);
        $this->assertArrayHasKey('low_stock', $overview);
    }

    public function test_subcategory_stock_table_returns_required_columns(): void
    {
        $copperId = $this->materialCategoryId('copper');
        $subcategory = MaterialCategory::create([
            'parent_id' => $copperId,
            'name' => 'Class N Hub',
            'slug' => 'class-n-hub',
            'is_active' => true,
        ]);
        $material = Material::create([
            'name' => '21 SWG Hub Copper',
            'category_id' => $copperId,
            'subcategory_id' => $subcategory->id,
            'unit' => 'kg',
            'swg_gauge' => '21',
            'min_stock_level' => 5,
            'reorder_level' => 8,
            'unit_rate' => 750,
        ]);
        MaterialLot::create([
            'material_id' => $material->id,
            'lot_number' => 'LOT-HUB-0001',
            'barcode' => 'BC-LOT-HUB-0001',
            'opening_weight' => 20,
            'current_weight' => 12.5,
            'is_active' => true,
        ]);
        StockTransaction::create([
            'transaction_id' => 'TXN-HUB-0001',
            'type' => 'inward',
            'material_lot_id' => MaterialLot::where('lot_number', 'LOT-HUB-0001')->value('id'),
            'material_id' => $material->id,
            'quantity' => 20,
            'balance_after' => 20,
            'performed_by' => auth()->id(),
            'transaction_date' => now(),
        ]);
        StockTransaction::create([
            'transaction_id' => 'TXN-HUB-0002',
            'type' => 'issue',
            'material_lot_id' => MaterialLot::where('lot_number', 'LOT-HUB-0001')->value('id'),
            'material_id' => $material->id,
            'quantity' => -7.5,
            'balance_after' => 12.5,
            'performed_by' => auth()->id(),
            'transaction_date' => now(),
        ]);

        $row = collect($this->getJson('/inventory/stock?category_id='.$copperId.'&subcategory_id='.$subcategory->id)->assertOk()->json('rows'))
            ->firstWhere('id', $material->id);

        $this->assertNotNull($row);
        $this->assertSame($material->code, $row['code']);
        $this->assertSame('21 SWG Hub Copper', $row['name']);
        $this->assertEquals(20, $row['opening_stock']);
        $this->assertEquals(20, $row['received_quantity']);
        $this->assertEquals(7.5, $row['issued_quantity']);
        $this->assertEquals(12.5, $row['available_stock']);
        $this->assertEquals(5, $row['minimum_stock']);
        $this->assertSame('OK', $row['stock_status']);
        $this->assertArrayHasKey('unit_price', $row);
        $this->assertArrayHasKey('total_stock_value', $row);
    }

    public function test_stock_in_out_transfer_and_adjustment_update_balances(): void
    {
        $material = Material::create([
            'name' => 'Hub Varnish',
            'category_id' => $this->materialCategoryId('varnish'),
            'unit' => 'ltr',
            'min_stock_level' => 2,
        ]);
        $from = Location::create(['name' => 'Store A', 'code' => 'ST-A']);
        $to = Location::create(['name' => 'Bay B', 'code' => 'BY-B']);
        $reason = Reason::create(['type' => 'adjustment', 'description' => 'Physical count', 'is_active' => true]);

        $in = $this->postJson('/inventory/stock-in', [
            'material_id' => $material->id,
            'quantity' => 10,
            'location_id' => $from->id,
            'remarks' => 'Hub inward',
        ])->assertCreated()->json();

        $lot = MaterialLot::where('material_id', $material->id)->first();
        $this->assertNotNull($lot);
        $this->assertEquals(10, (float) $lot->current_weight);

        $this->postJson('/inventory/stock-out', [
            'material_lot_id' => $lot->id,
            'quantity' => 3,
            'remarks' => 'Hub issue',
        ])->assertCreated();
        $this->assertEquals(7, (float) $lot->fresh()->current_weight);

        $this->postJson('/inventory/transfer', [
            'material_lot_id' => $lot->id,
            'to_location_id' => $to->id,
            'quantity' => 2,
            'remarks' => 'Move to bay',
        ])->assertCreated();

        $this->assertEquals(5, (float) $lot->fresh()->current_weight);
        $destination = MaterialLot::where('material_id', $material->id)->where('location_id', $to->id)->first();
        $this->assertNotNull($destination);
        $this->assertEquals(2, (float) $destination->current_weight);
        $this->assertDatabaseHas('stock_transactions', ['type' => 'transfer', 'material_lot_id' => $lot->id]);

        $this->postJson('/inventory/adjust', [
            'material_lot_id' => $lot->id,
            'type' => 'adjustment',
            'quantity' => -1,
            'reason_id' => $reason->id,
            'remarks' => 'Count correction',
        ])->assertCreated();
        $this->assertEquals(4, (float) $lot->fresh()->current_weight);

        $this->getJson('/inventory/barcode/'.$lot->barcode)
            ->assertOk()
            ->assertJsonPath('type', 'lot');

        $this->get('/inventory/export/excel')->assertOk();
        $this->get('/inventory/export/pdf')->assertOk();
        $this->getJson('/inventory/history')->assertOk()->assertJsonStructure(['transactions']);
        $this->assertNotEmpty($in['lot']['lot_number'] ?? $lot->lot_number);
    }

    public function test_testing_role_cannot_open_inventory_hub_or_post_stock_in(): void
    {
        $this->signInAsRole('testing');

        $this->get('/inventory')->assertForbidden();
        $this->postJson('/inventory/stock-in', [
            'material_id' => 1,
            'quantity' => 1,
        ])->assertForbidden();
    }
}
