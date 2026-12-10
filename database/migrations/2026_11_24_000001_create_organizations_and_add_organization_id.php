<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that belong to a specific organization / workshop branch.
     */
    private array $scopedTables = [
        'users',
        'customers',
        'suppliers',
        'locations',
        'processes',
        'reasons',
        'materials',
        'material_categories',
        'material_lots',
        'motors',
        'job_cards',
        'motor_movements',
        'stock_transactions',
        'process_activities',
        'test_records',
        'dispatches',
        'stock_reconciliations',
        'stock_reconciliation_items',
        'audit_logs',
        'test_configs',
        'quotations',
        'quotation_items',
        'invoices',
        'invoice_items',
        'payments',
        'purchase_orders',
        'purchase_order_items',
        'workshop_alerts',
        'job_types',
    ];

    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('gst_number', 30)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        foreach ($this->scopedTables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'organization_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignId('organization_id')
                        ->nullable()
                        ->constrained('organizations')
                        ->nullOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->scopedTables) as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'organization_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('organization_id');
                });
            }
        }

        Schema::dropIfExists('organizations');
    }
};
