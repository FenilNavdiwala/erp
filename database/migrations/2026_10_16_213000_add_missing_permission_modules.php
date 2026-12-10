<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $definitions = [
            'dashboard.full' => ['Full Dashboard View', 'Dashboard'],
            'dashboard.limited' => ['Limited Dashboard View', 'Dashboard'],
            'users.manage' => ['User Management', 'Masters'],
            'roles.manage' => ['Role & Permission Management', 'Masters'],
            'customers.manage' => ['Customer Master CRUD', 'Masters'],
            'suppliers.manage' => ['Supplier Master CRUD', 'Masters'],
            'locations.manage' => ['Location Master CRUD', 'Masters'],
            'processes.manage' => ['Process Master CRUD', 'Masters'],
            'reasons.manage' => ['Reason Master CRUD', 'Masters'],
            'materials.manage' => ['Material Master CRUD', 'Masters'],
            'categories.manage' => ['Material Categories', 'Masters'],
            'motors.inward' => ['Motor Inward', 'Motors'],
            'motors.view' => ['Motor View & History', 'Motors'],
            'motors.move' => ['Motor Status & Location Move', 'Motors'],
            'motors.reprint_barcode' => ['Reprint Motor Barcode', 'Motors'],
            'motors.edit' => ['Correct Motor Details', 'Motors'],
            'materials.inward' => ['Material Inward', 'Inventory'],
            'materials.issue' => ['Material Issue', 'Inventory'],
            'materials.return' => ['Material Return', 'Inventory'],
            'materials.adjust' => ['Stock Adjustment', 'Inventory'],
            'materials.override_limit' => ['Override Stock Limit', 'Inventory'],
            'purchase_orders.manage' => ['Purchase Orders', 'Inventory'],
            'job_cards.create' => ['Job Card Create', 'Job Cards'],
            'job_cards.view' => ['Job Card View', 'Job Cards'],
            'job_cards.update_work' => ['Job Card Update Work Progress', 'Job Cards'],
            'job_cards.final_inspection' => ['Job Card Final Inspection', 'Job Cards'],
            'job_cards.cancel' => ['Job Card Cancel', 'Job Cards'],
            'testing.record' => ['Enter Testing Results', 'Testing'],
            'testing.configure' => ['Mandatory Test Configuration', 'Testing'],
            'finished_stock.scan' => ['Finished Stock Scan In', 'Dispatch'],
            'dispatch.record' => ['Record Motor Dispatch', 'Dispatch'],
            'stock_reconciliation.manage' => ['Manage Stock Reconciliation', 'Reconciliation'],
            'stock_reconciliation.approve' => ['Approve Stock Reconciliation', 'Reconciliation'],
            'reports.view' => ['View Reports', 'Reports'],
            'audit_logs.view' => ['View Audit Trail', 'Audit'],
            'quotations.view' => ['View Quotations', 'Commercial'],
            'quotations.manage' => ['Create Quotations', 'Commercial'],
            'invoices.view' => ['View Invoices', 'Commercial'],
            'invoices.manage' => ['Issue Invoices', 'Commercial'],
            'payments.record' => ['Record Payments', 'Commercial'],
        ];

        $now = now();
        $ids = [];
        foreach ($definitions as $name => [$display, $module]) {
            $existing = DB::table('permissions')->where('name', $name)->first();
            if ($existing) {
                DB::table('permissions')->where('id', $existing->id)->update([
                    'display_name' => $display,
                    'module' => $module,
                    'updated_at' => $now,
                ]);
                $ids[$name] = $existing->id;
                continue;
            }

            $ids[$name] = DB::table('permissions')->insertGetId([
                'name' => $name,
                'display_name' => $display,
                'module' => $module,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $grants = [
            'admin' => array_keys($definitions),
            'management' => ['dashboard.full', 'motors.view', 'job_cards.view', 'reports.view', 'audit_logs.view', 'quotations.view', 'invoices.view'],
            'supervisor' => [
                'dashboard.full', 'customers.manage', 'suppliers.manage', 'locations.manage',
                'processes.manage', 'reasons.manage', 'materials.manage', 'categories.manage',
                'motors.inward', 'motors.view', 'motors.move', 'motors.reprint_barcode', 'motors.edit',
                'materials.inward', 'materials.issue', 'materials.return', 'materials.adjust', 'materials.override_limit',
                'purchase_orders.manage', 'job_cards.create', 'job_cards.view', 'job_cards.update_work',
                'job_cards.final_inspection', 'job_cards.cancel', 'testing.record', 'testing.configure',
                'finished_stock.scan', 'dispatch.record', 'stock_reconciliation.manage', 'stock_reconciliation.approve',
                'reports.view', 'audit_logs.view', 'quotations.view', 'quotations.manage', 'invoices.view',
                'invoices.manage', 'payments.record',
            ],
            'storekeeper' => [
                'dashboard.limited', 'customers.manage', 'suppliers.manage', 'materials.manage', 'categories.manage',
                'motors.inward', 'motors.view', 'motors.move', 'motors.reprint_barcode', 'motors.edit',
                'materials.inward', 'materials.issue', 'materials.return', 'job_cards.create', 'job_cards.view',
                'finished_stock.scan', 'stock_reconciliation.manage', 'reports.view', 'purchase_orders.manage',
            ],
            'technician' => [
                'dashboard.limited', 'motors.view', 'motors.move', 'materials.return',
                'job_cards.view', 'job_cards.update_work',
            ],
            'testing' => [
                'dashboard.limited', 'motors.view', 'motors.move', 'job_cards.view',
                'testing.record', 'finished_stock.scan',
            ],
            'dispatch' => [
                'dashboard.limited', 'motors.view', 'job_cards.view', 'dispatch.record', 'invoices.view',
            ],
        ];

        foreach ($grants as $roleName => $names) {
            $roleId = DB::table('roles')->where('name', $roleName)->value('id');
            if (!$roleId) {
                continue;
            }
            foreach ($names as $name) {
                $exists = DB::table('role_permission')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $ids[$name])
                    ->exists();
                if (!$exists) {
                    DB::table('role_permission')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $ids[$name],
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('name', ['categories.manage', 'testing.configure'])->pluck('id');
        DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
