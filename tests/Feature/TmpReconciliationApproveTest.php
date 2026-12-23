<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\MaterialLot;
use App\Models\StockReconciliation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TmpReconciliationApproveTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_approve_stock_reconciliation(): void
    {
        $this->signInAdmin();

        $material = Material::create([
            'name' => '22 SWG Copper Wire',
            'category_id' => $this->materialCategoryId('copper'),
            'unit' => 'kg',
        ]);
        $lot = MaterialLot::create([
            'material_id' => $material->id,
            'lot_number' => 'LOT-2026-000099',
            'barcode' => 'BC-LOT-2026-000099',
            'opening_weight' => 25.0,
            'current_weight' => 25.0,
            'is_active' => true,
        ]);

        $this->postJson('/stock-reconciliation', [
            'reconciliation_date' => now()->toDateString(),
            'remarks' => 'Approve path check',
            'items' => [
                [
                    'material_lot_id' => $lot->id,
                    'physical_quantity' => 24.200,
                ],
            ],
        ])->assertCreated();

        $reconciliation = StockReconciliation::firstOrFail();

        $this->postJson('/stock-reconciliation/' . $reconciliation->id . '/approve')
            ->assertOk()
            ->assertJsonPath('reconciliation.status', 'approved');

        $this->assertEquals('approved', $reconciliation->fresh()->status);
        $this->assertEquals(24.2, (float) $lot->fresh()->current_weight);
    }
}
