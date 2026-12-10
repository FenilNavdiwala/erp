<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Material;
use App\Models\Motor;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommercialAndOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAdmin();
    }

    public function test_quotation_invoice_payment_and_customer_history(): void
    {
        $customer = Customer::create(['name' => 'Jindal Steel', 'email' => 'accounts@jindal.test']);
        $motor = Motor::create([
            'motor_id' => 'MTR-2026-000010',
            'barcode' => 'BC-MTR-2026-000010',
            'customer_id' => $customer->id,
            'make' => 'ABB',
            'job_type' => 'rewinding',
            'complaint' => 'Burnt winding',
            'status' => 'FINISHED',
            'received_date' => now(),
            'phase' => '3',
            'poles' => 4,
            'promised_date' => now()->addDays(7)->toDateString(),
        ]);

        $this->post('/quotations', [
            'customer_id' => $customer->id,
            'motor_id' => $motor->id,
            'quotation_date' => now()->toDateString(),
            'labour_amount' => 5000,
            'gst_percent' => 18,
            'lines' => [
                ['description' => 'Copper SWG 21', 'quantity' => 2, 'unit' => 'kg', 'rate' => 800],
            ],
        ])->assertRedirect();

        $quotation = $motor->quotations()->first();
        $this->assertNotNull($quotation);
        $this->assertEquals(7788, (float) $quotation->total);

        $this->post(route('quotations.status', $quotation), ['status' => 'approved'])->assertRedirect();

        $this->post('/invoices', [
            'customer_id' => $customer->id,
            'motor_id' => $motor->id,
            'invoice_date' => now()->toDateString(),
            'labour_amount' => 5000,
            'gst_percent' => 18,
            'lines' => [
                ['description' => 'Copper SWG 21', 'quantity' => 2, 'unit' => 'kg', 'rate' => 800, 'line_type' => 'material'],
            ],
        ])->assertRedirect();

        $invoice = $motor->invoices()->first();
        $this->post(route('invoices.payments.store', $invoice), [
            'amount' => 1000,
            'payment_date' => now()->toDateString(),
            'mode' => 'upi',
            'reference' => 'UPI1',
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertEquals('partial', $invoice->status);
        $this->get(route('customers.history', $customer))->assertOk()->assertSee('Jindal Steel');
        $this->get(route('invoices.print', $invoice))->assertOk()->assertSee('TAX INVOICE');
        $this->get(route('quotations.print', $quotation))->assertOk()->assertSee('QUOTATION');
    }

    public function test_purchase_order_receipt_sets_lot_rate(): void
    {
        $supplier = Supplier::create(['name' => 'Hindalco']);
        $material = Material::create(['name' => '21 SWG', 'category_id' => $this->materialCategoryId('copper'), 'unit' => 'kg', 'swg_gauge' => '21']);

        $this->get(route('purchase-orders.create'))
            ->assertOk()
            ->assertSee('openPoSupplierModal()', false)
            ->assertSee('/api/suppliers', false)
            ->assertSee('openQuickMaterialModal(', false)
            ->assertSee('/api/materials', false);

        $this->get(route('quotations.create'))
            ->assertOk()
            ->assertSee('openQuickCustomerModal(', false)
            ->assertSee('/api/customers', false);

        $this->get(route('invoices.create'))
            ->assertOk()
            ->assertSee('openQuickCustomerModal(', false)
            ->assertSee('/api/customers', false);

        $this->post('/purchase-orders', [
            'supplier_id' => $supplier->id,
            'po_date' => now()->toDateString(),
            'bill_number' => 'BILL-1',
            'lines' => [
                ['material_id' => $material->id, 'quantity' => 10, 'rate' => 900],
            ],
        ])->assertRedirect();

        $order = \App\Models\PurchaseOrder::first();
        $item = $order->items()->first();
        $this->get(route('purchase-orders.show', $order))
            ->assertOk()
            ->assertSee('openQuickLocationModal(', false)
            ->assertSee('/api/locations', false);

        $this->post(route('purchase-orders.receive', $order), [
            'receive' => [$item->id => 4],
            'bill_number' => 'BILL-1',
        ])->assertRedirect();

        $item->refresh();
        $order->refresh();
        $this->assertEquals(4, (float) $item->received_quantity);
        $this->assertEquals('partial', $order->status);
        $this->assertDatabaseHas('material_lots', [
            'material_id' => $material->id,
            'purchase_order_item_id' => $item->id,
        ]);
    }

    public function test_motor_correction_and_technician_cannot_open_quotations(): void
    {
        $customer = Customer::create(['name' => 'SAIL']);
        $motor = Motor::create([
            'motor_id' => 'MTR-2026-000011',
            'barcode' => 'BC-MTR-2026-000011',
            'customer_id' => $customer->id,
            'make' => 'Siemens',
            'rating_hp' => 10,
            'job_type' => 'repair',
            'complaint' => 'Noise',
            'status' => 'RECEIVED',
            'received_date' => now(),
        ]);

        $this->put(route('motors.update', $motor), [
            'customer_id' => $customer->id,
            'make' => 'Siemens',
            'rating_hp' => 15,
            'job_type' => 'repair',
            'complaint' => 'Bearing noise',
            'phase' => '3',
            'poles' => 4,
            'mounting' => 'B3',
            'promised_date' => now()->addDays(5)->toDateString(),
            'accessories' => [
                ['name' => 'Pulley', 'quantity' => '1'],
            ],
        ])->assertRedirect(route('motors.show', $motor));

        $motor->refresh();
        $this->assertEquals(15, (float) $motor->rating_hp);
        $this->assertSame('Pulley', $motor->accessories[0]['name']);
        $this->get(route('motors.show', $motor))->assertOk()->assertSee('Pulley')->assertSee('3 ph');

        $technician = User::where('email', 'technician@krantierp.com')->first();
        $this->actingAs($technician);
        $this->get('/quotations')->assertForbidden();
        $this->get('/my-jobs')->assertOk();
    }
}
