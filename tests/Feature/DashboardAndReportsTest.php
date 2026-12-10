<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Dispatch;
use App\Models\Material;
use App\Models\MaterialLot;
use App\Models\Motor;
use App\Models\StockTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAdmin();
    }

    public function test_dashboard_stats_and_apis_return_accurate_metrics(): void
    {
        $customer = Customer::create(['name' => 'Kirloskar Ferrous']);

        Motor::create([
            'motor_id' => 'MTR-2026-000010',
            'barcode' => 'BC-MTR-2026-000010',
            'customer_id' => $customer->id,
            'make' => 'Siemens',
            'job_type' => 'rewinding',
            'complaint' => 'Stator burnt',
            'status' => 'REWINDING',
            'received_date' => today(),
        ]);

        Motor::create([
            'motor_id' => 'MTR-2026-000011',
            'barcode' => 'BC-MTR-2026-000011',
            'customer_id' => $customer->id,
            'make' => 'ABB',
            'job_type' => 'repair',
            'complaint' => 'Overhaul & testing',
            'status' => 'TESTING',
            'received_date' => today(),
        ]);

        $response = $this->getJson('/api/dashboard/stats');
        $response->assertStatus(200);
        $response->assertJson([
            'total_in_workshop' => 2,
            'under_rewinding' => 1,
            'in_testing' => 1,
            'today_inward' => 2,
        ]);
    }

    public function test_reports_render_all_required_management_views(): void
    {
        $types = ['motor_stock', 'copper_stock', 'daily_inward', 'daily_dispatch', 'material_consumption'];

        foreach ($types as $type) {
            $response = $this->get("/reports?type={$type}");
            $response->assertStatus(200);
            $response->assertViewIs('reports.index');
            $response->assertViewHas('reportType', $type);
        }
    }

    public function test_dashboard_copper_stock_progress_bar_handles_min_max_and_zero_stock(): void
    {
        $lowCopper = Material::create([
            'name' => '18 SWG Copper Wire',
            'category_id' => $this->materialCategoryId('copper'),
            'unit' => 'kg',
            'swg_gauge' => '18',
            'min_stock_level' => 10,
            'reorder_level' => 0,
        ]);

        MaterialLot::create([
            'material_id' => $lowCopper->id,
            'lot_number' => 'LOT-CU-18',
            'barcode' => 'BC-LOT-CU-18',
            'opening_weight' => 0.45,
            'current_weight' => 0.45,
            'is_active' => true,
        ]);

        Material::create([
            'name' => '20 SWG Copper Wire',
            'category_id' => $this->materialCategoryId('copper'),
            'unit' => 'kg',
            'swg_gauge' => '20',
            'min_stock_level' => 10,
            'reorder_level' => 5,
        ]);

        $healthyCopper = Material::create([
            'name' => '22 SWG Copper Wire',
            'category_id' => $this->materialCategoryId('copper'),
            'unit' => 'kg',
            'swg_gauge' => '22',
            'max_stock_level' => 50,
            'reorder_level' => 10,
        ]);

        MaterialLot::create([
            'material_id' => $healthyCopper->id,
            'lot_number' => 'LOT-CU-22',
            'barcode' => 'BC-LOT-CU-22',
            'opening_weight' => 25,
            'current_weight' => 25,
            'is_active' => true,
        ]);

        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        // SWG 18: 0.45 / (10 * 2) = 2.25%, danger because 0.45 <= 10
        $response->assertSee('background: var(--danger); width: 2.25%;', false);
        // SWG 20: 0 stock -> 0%, danger
        $response->assertSee('background: var(--danger); width: 0%;', false);
        // SWG 22: 25 / 50 = 50%, primary because 25 > 10
        $response->assertSee('background: var(--primary); width: 50%;', false);
    }
}
