<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Dispatch;
use App\Models\JobCard;
use App\Models\Material;
use App\Models\MaterialLot;
use App\Models\Motor;
use App\Models\Quotation;
use App\Models\StockTransaction;
use App\Models\Supplier;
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
        $response->assertJsonPath('data.total_in_workshop', 2)
            ->assertJsonPath('data.under_rewinding', 1)
            ->assertJsonPath('data.in_testing', 1)
            ->assertJsonPath('data.today_inward', 2);
    }

    public function test_reports_render_all_required_management_views(): void
    {
        $types = [
            'motor_stock',
            'copper_stock',
            'daily_inward',
            'daily_dispatch',
            'motor_pending',
            'material_stock',
            'motor_consumption',
            'material_consumption',
            'technician_work',
            'rework_report',
            'low_stock',
            'stock_adjustment',
            'completed_not_dispatched',
        ];

        foreach ($types as $type) {
            $response = $this->get("/reports?type={$type}");
            $response->assertStatus(200);
            $response->assertViewIs('reports.index');
            $response->assertViewHas('reportType', $type);
        }
    }

    public function test_fir_and_report_pdf_downloads_return_pdf_files(): void
    {
        $customer = Customer::create(['name' => 'PDF Customer']);
        $motor = Motor::create([
            'motor_id' => 'MTR-PDF-1',
            'barcode' => 'BC-PDF-1',
            'customer_id' => $customer->id,
            'make' => 'ABB',
            'job_type' => 'repair',
            'complaint' => 'Noise',
            'status' => 'RECEIVED',
        ]);
        $jobCard = JobCard::create([
            'job_id' => 'JOB-PDF-1',
            'motor_id' => $motor->id,
            'status' => 'open',
        ]);

        $firPdf = $this->get("/job-cards/{$jobCard->id}/pdf");
        $firPdf->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $firPdf->getContent());
        $this->assertStringContainsString('fir_JOB-PDF-1.pdf', (string) $firPdf->headers->get('content-disposition'));

        foreach (['motor_stock', 'motor_consumption', 'rework_report', 'technician_work', 'completed_not_dispatched'] as $type) {
            $reportPdf = $this->get("/reports/pdf?type={$type}");
            $reportPdf->assertOk()
                ->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $reportPdf->getContent());
        }
    }

    public function test_quotation_and_vendor_prelist_routes_are_admin_only(): void
    {
        $customer = Customer::create(['name' => 'Admin Only Customer']);
        $quotation = Quotation::create([
            'quotation_no' => 'QT-ADMIN-1',
            'customer_id' => $customer->id,
            'quotation_date' => now()->toDateString(),
            'status' => 'draft',
            'labour_amount' => 0,
            'taxable_amount' => 0,
            'gst_percent' => 18,
            'gst_amount' => 0,
            'total' => 0,
        ]);

        $this->get('/quotations')->assertOk();
        $this->get('/vendor-work-prices')->assertOk();
        $this->get("/quotations/{$quotation->id}/pdf")->assertOk();

        $this->signInAsRole('supervisor');
        $this->get('/quotations')->assertForbidden();
        $this->get('/vendor-work-prices')->assertForbidden();
        $this->get('/quotations/create')->assertForbidden();
        $this->get("/quotations/{$quotation->id}/pdf")->assertForbidden();
    }

    public function test_admin_can_add_a_vendor_specific_work_prelist_item(): void
    {
        $supplier = Supplier::create(['name' => 'Approved Vendor']);

        $this->post('/vendor-work-prices', [
            'supplier_id' => $supplier->id,
            'category' => 'Machining',
            'description' => 'Shaft Machining',
            'work_type' => 'Machining',
            'quantity' => 2.5,
            'unit' => 'Job',
            'rate' => 1250,
        ])->assertRedirect(route('vendor-work-prices.index'));

        $this->assertDatabaseHas('vendor_work_prices', [
            'supplier_id' => $supplier->id,
            'category' => 'Machining',
            'description' => 'Shaft Machining',
            'quantity' => 2.5,
            'unit' => 'Job',
            'rate' => 1250,
            'is_active' => true,
        ]);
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
