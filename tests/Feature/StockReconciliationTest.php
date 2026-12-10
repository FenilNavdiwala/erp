<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\MaterialLot;
use App\Models\StockReconciliation;
use App\Models\StockReconciliationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockReconciliationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAdmin();
    }

    public function test_can_perform_stock_reconciliation_and_compute_differences(): void
    {
        $material = Material::create(['name' => '22 SWG Copper Wire', 'category_id' => $this->materialCategoryId('copper'), 'unit' => 'kg']);
        $lot = MaterialLot::create([
            'material_id' => $material->id,
            'lot_number' => 'LOT-2026-000009',
            'barcode' => 'BC-LOT-2026-000009',
            'opening_weight' => 25.0,
            'current_weight' => 25.0,
            'is_active' => true,
        ]);

        $recData = [
            'reconciliation_date' => now()->toDateString(),
            'remarks' => 'Daily closing shift A physical count',
            'items' => [
                [
                    'material_lot_id' => $lot->id,
                    'physical_quantity' => 24.200,
                ],
            ],
        ];

        $response = $this->postJson('/stock-reconciliation', $recData);
        $response->assertStatus(201);

        $this->assertDatabaseHas('stock_reconciliations', [
            'remarks' => 'Daily closing shift A physical count',
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('stock_reconciliation_items', [
            'material_lot_id' => $lot->id,
            'system_quantity' => 25.0,
            'physical_quantity' => 24.200,
            'difference' => -0.800,
        ]);
    }
}
