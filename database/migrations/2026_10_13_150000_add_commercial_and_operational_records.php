<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('motors', function (Blueprint $table) {
            $table->string('phase', 10)->nullable();
            $table->unsignedSmallInteger('poles')->nullable();
            $table->string('frequency', 20)->nullable();
            $table->string('mounting', 30)->nullable();
            $table->date('promised_date')->nullable();
            $table->json('accessories')->nullable();
            $table->unsignedSmallInteger('warranty_days')->nullable();
            $table->date('warranty_until')->nullable();
            $table->dateTime('ready_notified_at')->nullable();
        });

        Schema::table('job_cards', function (Blueprint $table) {
            $table->foreignId('assigned_technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('warranty_days')->nullable();
            $table->date('warranty_until')->nullable();
        });

        Schema::table('materials', function (Blueprint $table) {
            $table->decimal('unit_rate', 12, 2)->default(0);
        });

        Schema::table('material_lots', function (Blueprint $table) {
            $table->decimal('unit_rate', 12, 2)->nullable();
        });

        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->string('quotation_no', 30)->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('motor_id')->nullable()->constrained('motors')->nullOnDelete();
            $table->foreignId('job_card_id')->nullable()->constrained('job_cards')->nullOnDelete();
            $table->date('quotation_date');
            $table->date('valid_until')->nullable();
            $table->enum('status', ['draft', 'sent', 'approved', 'rejected'])->default('draft');
            $table->decimal('labour_amount', 12, 2)->default(0);
            $table->decimal('taxable_amount', 12, 2)->default(0);
            $table->decimal('gst_percent', 5, 2)->default(18);
            $table->decimal('gst_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('materials')->nullOnDelete();
            $table->string('description');
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 20)->default('nos');
            $table->decimal('rate', 12, 2)->default(0);
            $table->decimal('amount', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 30)->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('motor_id')->nullable()->constrained('motors')->nullOnDelete();
            $table->foreignId('job_card_id')->nullable()->constrained('job_cards')->nullOnDelete();
            $table->foreignId('quotation_id')->nullable()->constrained('quotations')->nullOnDelete();
            $table->date('invoice_date');
            $table->enum('status', ['issued', 'partial', 'paid', 'cancelled'])->default('issued');
            $table->decimal('labour_amount', 12, 2)->default(0);
            $table->decimal('material_amount', 12, 2)->default(0);
            $table->decimal('taxable_amount', 12, 2)->default(0);
            $table->decimal('gst_percent', 5, 2)->default(18);
            $table->decimal('gst_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('materials')->nullOnDelete();
            $table->enum('line_type', ['material', 'labour', 'other'])->default('material');
            $table->string('description');
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 20)->default('nos');
            $table->decimal('rate', 12, 2)->default(0);
            $table->decimal('amount', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_no', 30)->unique();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('payment_date');
            $table->enum('mode', ['cash', 'upi', 'bank', 'cheque'])->default('cash');
            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_number', 30)->unique();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->date('po_date');
            $table->enum('status', ['draft', 'ordered', 'partial', 'received', 'cancelled'])->default('draft');
            $table->string('bill_number', 50)->nullable();
            $table->date('bill_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materials')->cascadeOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->decimal('received_quantity', 12, 3)->default(0);
            $table->string('unit', 20)->default('kg');
            $table->decimal('rate', 12, 2)->default(0);
            $table->decimal('amount', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::table('material_lots', function (Blueprint $table) {
            $table->foreignId('purchase_order_item_id')->nullable()->constrained('purchase_order_items')->nullOnDelete();
        });

        Schema::create('workshop_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('dedupe_key', 120);
            $table->string('title');
            $table->text('body');
            $table->string('link')->nullable();
            $table->dateTime('read_at')->nullable();
            $table->dateTime('emailed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'dedupe_key']);
        });

        $this->grantNewPermissions();
    }

    private function grantNewPermissions(): void
    {
        $definitions = [
            'quotations.view' => ['View Quotations', 'Commercial'],
            'quotations.manage' => ['Create Quotations', 'Commercial'],
            'invoices.view' => ['View Invoices', 'Commercial'],
            'invoices.manage' => ['Issue Invoices', 'Commercial'],
            'payments.record' => ['Record Payments', 'Commercial'],
            'purchase_orders.manage' => ['Purchase Orders', 'Inventory'],
            'motors.edit' => ['Correct Motor Details', 'Motors'],
        ];

        $ids = [];
        foreach ($definitions as $name => [$display, $module]) {
            $existing = \Illuminate\Support\Facades\DB::table('permissions')->where('name', $name)->value('id');
            if (!$existing) {
                $existing = \Illuminate\Support\Facades\DB::table('permissions')->insertGetId([
                    'name' => $name,
                    'display_name' => $display,
                    'module' => $module,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $ids[$name] = $existing;
        }

        $grants = [
            'admin' => array_keys($definitions),
            'management' => ['quotations.view', 'invoices.view'],
            'supervisor' => array_keys($definitions),
            'storekeeper' => ['purchase_orders.manage', 'motors.edit'],
            'dispatch' => ['invoices.view'],
        ];

        foreach ($grants as $roleName => $names) {
            $roleId = \Illuminate\Support\Facades\DB::table('roles')->where('name', $roleName)->value('id');
            if (!$roleId) {
                continue;
            }
            foreach ($names as $name) {
                $exists = \Illuminate\Support\Facades\DB::table('role_permission')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $ids[$name])
                    ->exists();
                if (!$exists) {
                    \Illuminate\Support\Facades\DB::table('role_permission')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $ids[$name],
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('workshop_alerts');
        Schema::table('material_lots', function (Blueprint $table) {
            $table->dropConstrainedForeignId('purchase_order_item_id');
        });
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('quotation_items');
        Schema::dropIfExists('quotations');

        Schema::table('material_lots', function (Blueprint $table) {
            $table->dropColumn('unit_rate');
        });
        Schema::table('materials', function (Blueprint $table) {
            $table->dropColumn('unit_rate');
        });
        Schema::table('job_cards', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_technician_id');
            $table->dropColumn(['warranty_days', 'warranty_until']);
        });
        Schema::table('motors', function (Blueprint $table) {
            $table->dropColumn([
                'phase', 'poles', 'frequency', 'mounting', 'promised_date',
                'accessories', 'warranty_days', 'warranty_until', 'ready_notified_at',
            ]);
        });
    }
};
