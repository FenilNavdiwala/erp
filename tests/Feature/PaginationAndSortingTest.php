<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Dispatch;
use App\Models\JobCard;
use App\Models\Location;
use App\Models\Material;
use App\Models\MaterialLot;
use App\Models\Motor;
use App\Models\Reason;
use App\Models\StockReconciliation;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\TestRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginationAndSortingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAdmin();
    }

    public function test_customers_page_paginates_25_and_orders_descending(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            Customer::create(['name' => "Customer {$i}"]);
        }

        $response = $this->getJson('/customers');
        $response->assertStatus(200);

        $json = $response->json();
        $this->assertEquals(25, $json['per_page']);
        $this->assertEquals(30, $json['total']);
        // Verify descending order: first item should have higher ID than the second
        $this->assertGreaterThan($json['data'][1]['id'], $json['data'][0]['id']);
    }

    public function test_suppliers_page_paginates_25_and_orders_descending(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            Supplier::create(['name' => "Supplier {$i}"]);
        }

        $response = $this->getJson('/suppliers');
        $response->assertStatus(200);

        $json = $response->json();
        $this->assertEquals(25, $json['per_page']);
        $this->assertGreaterThan($json['data'][1]['id'], $json['data'][0]['id']);
    }

    public function test_motors_page_paginates_25_and_orders_descending(): void
    {
        $customer = Customer::create(['name' => 'Test Customer']);
        for ($i = 1; $i <= 30; $i++) {
            Motor::create([
                'motor_id' => "MTR-2026-" . str_pad($i, 6, '0', STR_PAD_LEFT),
                'barcode' => "BC-MTR-2026-" . str_pad($i, 6, '0', STR_PAD_LEFT),
                'customer_id' => $customer->id,
                'make' => 'Siemens',
                'job_type' => 'repair',
                'complaint' => 'General inspection',
            ]);
        }

        $response = $this->getJson('/motors');
        $response->assertStatus(200);

        $json = $response->json();
        $this->assertEquals(25, $json['per_page']);
        $this->assertGreaterThan($json['data'][1]['id'], $json['data'][0]['id']);
    }

    public function test_materials_page_paginates_25_and_orders_descending(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            Material::create([
                'name' => "Material {$i}",
                'category_id' => $this->materialCategoryId('insulation'),
                'unit' => 'meter',
            ]);
        }

        $response = $this->getJson('/materials');
        $response->assertStatus(200);

        $json = $response->json();
        $this->assertEquals(25, $json['per_page']);
        $this->assertGreaterThan($json['data'][1]['id'], $json['data'][0]['id']);
    }

    public function test_users_page_paginates_25_and_orders_descending(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            User::create([
                'name' => "Staff {$i}",
                'email' => "staff{$i}@test.com",
                'password' => 'secret123',
            ]);
        }

        $response = $this->getJson('/users');
        $response->assertStatus(200);

        $json = $response->json();
        $this->assertEquals(25, $json['per_page']);
        $this->assertGreaterThan($json['data'][1]['id'], $json['data'][0]['id']);
    }

    public function test_locations_page_paginates_25_and_orders_descending(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            Location::create([
                'name' => "Bay {$i}",
                'code' => "BAY-{$i}",
            ]);
        }

        $response = $this->getJson('/locations');
        $response->assertStatus(200);

        $json = $response->json();
        $this->assertEquals(25, $json['per_page']);
        $this->assertGreaterThan($json['data'][1]['id'], $json['data'][0]['id']);
    }

    public function test_reasons_page_paginates_25_and_orders_descending(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            Reason::create([
                'type' => 'adjustment',
                'description' => "Reason description {$i}",
            ]);
        }

        $response = $this->getJson('/reasons');
        $response->assertStatus(200);

        $json = $response->json();
        $this->assertEquals(25, $json['per_page']);
        $this->assertGreaterThan($json['data'][1]['id'], $json['data'][0]['id']);
    }

    public function test_testing_page_paginates_25_and_orders_descending(): void
    {
        $customer = Customer::create(['name' => 'Cust']);
        $motor = Motor::create([
            'motor_id' => 'MTR-TEST',
            'barcode' => 'BC-MTR-TEST',
            'customer_id' => $customer->id,
            'make' => 'ABB',
            'job_type' => 'repair',
            'complaint' => 'Test',
        ]);

        $jobCard = JobCard::create(['motor_id' => $motor->id]);

        for ($i = 1; $i <= 30; $i++) {
            TestRecord::create([
                'motor_id' => $motor->id,
                'job_card_id' => $jobCard->id,
                'result' => 'pass',
                'tested_at' => now(),
            ]);
        }

        $response = $this->get('/testing');
        $response->assertStatus(200);

        $recentTests = $response->viewData('recentTests');
        $this->assertEquals(25, $recentTests->perPage());
        $this->assertGreaterThan($recentTests[1]->id, $recentTests[0]->id);
    }

    public function test_finished_stock_page_paginates_25_and_orders_descending(): void
    {
        $customer = Customer::create(['name' => 'Cust']);
        for ($i = 1; $i <= 30; $i++) {
            Motor::create([
                'motor_id' => "MTR-FIN-{$i}",
                'barcode' => "BC-MTR-FIN-{$i}",
                'customer_id' => $customer->id,
                'make' => 'Siemens',
                'status' => 'FINISHED',
                'job_type' => 'repair',
                'complaint' => 'Done',
            ]);
        }

        $response = $this->get('/finished-stock');
        $response->assertStatus(200);

        $finishedMotors = $response->viewData('finishedMotors');
        $this->assertEquals(25, $finishedMotors->perPage());
        $this->assertGreaterThan($finishedMotors[1]->id, $finishedMotors[0]->id);
    }

    public function test_dispatch_page_paginates_25_and_orders_descending(): void
    {
        $customer = Customer::create(['name' => 'Cust']);

        for ($i = 1; $i <= 30; $i++) {
            $motor = Motor::create([
                'motor_id' => "MTR-DISP-{$i}",
                'barcode' => "BC-MTR-DISP-{$i}",
                'customer_id' => $customer->id,
                'make' => 'Siemens',
                'job_type' => 'repair',
                'complaint' => 'Done',
            ]);
            $jobCard = JobCard::create(['motor_id' => $motor->id]);

            Dispatch::create([
                'dispatch_id' => "DIS-{$i}",
                'motor_id' => $motor->id,
                'job_card_id' => $jobCard->id,
                'customer_id' => $customer->id,
                'challan_number' => "CH-{$i}",
                'dispatched_at' => now(),
            ]);
        }

        $response = $this->get('/dispatch');
        $response->assertStatus(200);

        $recentDispatches = $response->viewData('recentDispatches');
        $this->assertEquals(25, $recentDispatches->perPage());
        $this->assertGreaterThan($recentDispatches[1]->id, $recentDispatches[0]->id);
    }

    public function test_reconciliation_page_paginates_25_and_orders_descending(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            StockReconciliation::create([
                'reconciliation_date' => now()->toDateString(),
                'status' => 'completed',
            ]);
        }

        $response = $this->get('/stock-reconciliation');
        $response->assertStatus(200);

        $reconciliations = $response->viewData('reconciliations');
        $this->assertEquals(25, $reconciliations->perPage());
        $this->assertGreaterThan($reconciliations[1]->id, $reconciliations[0]->id);
    }

    public function test_inventory_adjustments_page_paginates_25_and_orders_descending(): void
    {
        $material = Material::create(['name' => 'Wire', 'category_id' => $this->materialCategoryId('copper'), 'unit' => 'kg']);
        $lot = MaterialLot::create([
            'material_id' => $material->id,
            'lot_number' => 'LOT-ADJ',
            'barcode' => 'BC-ADJ',
            'opening_weight' => 100,
            'current_weight' => 100,
            'is_active' => true,
        ]);
        $reason = Reason::create(['type' => 'adjustment', 'description' => 'Stock adjustment']);

        for ($i = 1; $i <= 30; $i++) {
            StockTransaction::create([
                'transaction_id' => "TXN-ADJ-{$i}",
                'type' => 'adjustment',
                'material_lot_id' => $lot->id,
                'material_id' => $material->id,
                'quantity' => -1,
                'balance_after' => 100 - $i,
                'reason_id' => $reason->id,
                'transaction_date' => now(),
            ]);
        }

        $response = $this->get('/stock-adjustments');
        $response->assertStatus(200);

        $adjustments = $response->viewData('adjustments');
        $this->assertEquals(25, $adjustments->perPage());
        $this->assertGreaterThan($adjustments[1]->id, $adjustments[0]->id);
    }

    public function test_audit_logs_page_paginates_25_and_orders_descending(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            AuditLog::create([
                'action' => 'update',
                'module' => 'motors',
                'record_type' => 'App\Models\Motor',
                'record_id' => $i,
            ]);
        }

        $response = $this->get('/audit-logs');
        $response->assertStatus(200);

        $logs = $response->viewData('logs');
        $this->assertEquals(25, $logs->perPage());
        $this->assertGreaterThan($logs[1]->id, $logs[0]->id);
    }
}
