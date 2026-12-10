<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionMatrix;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Define Roles
        $roles = [
            'superadmin' => [
                'display_name' => 'Super Administrator',
                'description' => 'Multi-organization access: manage organizations and switch active workshop',
            ],
            'admin' => [
                'display_name' => 'System Administrator',
                'description' => 'Full access: master data, users, permissions, system settings',
            ],
            'management' => [
                'display_name' => 'Management',
                'description' => 'View dashboards, reports; limited/no transaction editing',
            ],
            'supervisor' => [
                'display_name' => 'Supervisor',
                'description' => 'Approve job stages, stock adjustments, rework, final inspection',
            ],
            'storekeeper' => [
                'display_name' => 'Storekeeper',
                'description' => 'Motor/material inward, issue, return, stock view, barcode operations',
            ],
            'technician' => [
                'display_name' => 'Technician',
                'description' => 'View assigned jobs, update work progress, record consumption',
            ],
            'testing' => [
                'display_name' => 'Testing User',
                'description' => 'Enter test results and pass/fail decisions',
            ],
            'dispatch' => [
                'display_name' => 'Dispatch User',
                'description' => 'View ready motors and record dispatch',
            ],
        ];

        $roleModels = [];
        foreach ($roles as $name => $data) {
            $roleModels[$name] = Role::firstOrCreate(
                ['name' => $name],
                [
                    'display_name' => $data['display_name'],
                    'description' => $data['description'],
                    'is_active' => true,
                ]
            );
        }

        // 2. Define Permissions
        $permissions = [
            // Dashboard
            ['name' => 'dashboard.full', 'display_name' => 'Full Dashboard View', 'module' => 'Dashboard'],
            ['name' => 'dashboard.limited', 'display_name' => 'Limited Dashboard View', 'module' => 'Dashboard'],

            // Masters & Admin
            ['name' => 'users.manage', 'display_name' => 'User Management', 'module' => 'Masters'],
            ['name' => 'organizations.manage', 'display_name' => 'Organization Management', 'module' => 'Masters'],
            ['name' => 'roles.manage', 'display_name' => 'Role & Permission Management', 'module' => 'Masters'],
            ['name' => 'customers.manage', 'display_name' => 'Customer Master CRUD', 'module' => 'Masters'],
            ['name' => 'customers.add', 'display_name' => 'Add', 'module' => 'Customer Master'],
            ['name' => 'customers.edit', 'display_name' => 'Edit', 'module' => 'Customer Master'],
            ['name' => 'customers.delete', 'display_name' => 'Delete', 'module' => 'Customer Master'],
            ['name' => 'customers.view', 'display_name' => 'View', 'module' => 'Customer Master'],
            ['name' => 'customers.print', 'display_name' => 'Print', 'module' => 'Customer Master'],
            ['name' => 'suppliers.manage', 'display_name' => 'Supplier Master CRUD', 'module' => 'Masters'],
            ['name' => 'locations.manage', 'display_name' => 'Location Master CRUD', 'module' => 'Masters'],
            ['name' => 'processes.manage', 'display_name' => 'Process Master CRUD', 'module' => 'Masters'],
            ['name' => 'reasons.manage', 'display_name' => 'Reason Master CRUD', 'module' => 'Masters'],
            ['name' => 'materials.manage', 'display_name' => 'Material Master CRUD', 'module' => 'Masters'],
            ['name' => 'categories.manage', 'display_name' => 'Material Categories', 'module' => 'Masters'],

            // Motors
            ['name' => 'motors.inward', 'display_name' => 'Motor Inward', 'module' => 'Motors'],
            ['name' => 'motors.view', 'display_name' => 'Motor View & History', 'module' => 'Motors'],
            ['name' => 'motors.move', 'display_name' => 'Motor Status & Location Move', 'module' => 'Motors'],
            ['name' => 'motors.reprint_barcode', 'display_name' => 'Reprint Motor Barcode', 'module' => 'Motors'],

            // Materials & Inventory
            ['name' => 'materials.inward', 'display_name' => 'Material Inward', 'module' => 'Inventory'],
            ['name' => 'materials.issue', 'display_name' => 'Material Issue', 'module' => 'Inventory'],
            ['name' => 'materials.return', 'display_name' => 'Material Return', 'module' => 'Inventory'],
            ['name' => 'materials.adjust', 'display_name' => 'Stock Adjustment', 'module' => 'Inventory'],
            ['name' => 'materials.override_limit', 'display_name' => 'Override Stock Limit', 'module' => 'Inventory'],

            // Job Cards
            ['name' => 'job_cards.create', 'display_name' => 'Job Card Create', 'module' => 'Job Cards'],
            ['name' => 'job_cards.view', 'display_name' => 'Job Card View', 'module' => 'Job Cards'],
            ['name' => 'job_cards.update_work', 'display_name' => 'Job Card Update Work Progress', 'module' => 'Job Cards'],
            ['name' => 'job_cards.final_inspection', 'display_name' => 'Job Card Final Inspection', 'module' => 'Job Cards'],
            ['name' => 'job_cards.cancel', 'display_name' => 'Job Card Cancel', 'module' => 'Job Cards'],

            // Quality / Testing
            ['name' => 'testing.record', 'display_name' => 'Enter Testing Results', 'module' => 'Testing'],
            ['name' => 'testing.configure', 'display_name' => 'Mandatory Test Configuration', 'module' => 'Testing'],

            // Dispatch & Finished Stock
            ['name' => 'finished_stock.scan', 'display_name' => 'Finished Stock Scan In', 'module' => 'Dispatch'],
            ['name' => 'dispatch.record', 'display_name' => 'Record Motor Dispatch', 'module' => 'Dispatch'],

            // Reconciliation & Audit & Reports
            ['name' => 'stock_reconciliation.manage', 'display_name' => 'Manage Stock Reconciliation', 'module' => 'Reconciliation'],
            ['name' => 'stock_reconciliation.approve', 'display_name' => 'Approve Stock Reconciliation', 'module' => 'Reconciliation'],
            ['name' => 'reports.view', 'display_name' => 'View Reports', 'module' => 'Reports'],
            ['name' => 'audit_logs.view', 'display_name' => 'View Audit Trail', 'module' => 'Audit'],
            ['name' => 'quotations.view', 'display_name' => 'View Quotations', 'module' => 'Commercial'],
            ['name' => 'quotations.manage', 'display_name' => 'Create Quotations', 'module' => 'Commercial'],
            ['name' => 'invoices.view', 'display_name' => 'View Invoices', 'module' => 'Commercial'],
            ['name' => 'invoices.manage', 'display_name' => 'Issue Invoices', 'module' => 'Commercial'],
            ['name' => 'payments.record', 'display_name' => 'Record Payments', 'module' => 'Commercial'],
            ['name' => 'purchase_orders.manage', 'display_name' => 'Purchase Orders', 'module' => 'Inventory'],
            ['name' => 'motors.edit', 'display_name' => 'Correct Motor Details', 'module' => 'Motors'],
        ];

        $permModels = [];
        foreach ($permissions as $p) {
            $permModels[$p['name']] = Permission::firstOrCreate(
                ['name' => $p['name']],
                [
                    'display_name' => $p['display_name'],
                    'module' => $p['module'],
                ]
            );
        }

        foreach (PermissionMatrix::definitions() as $name => [$display, $module]) {
            $permModels[$name] = Permission::firstOrCreate(
                ['name' => $name],
                [
                    'display_name' => $display,
                    'module' => $module,
                ]
            );
        }

        $getIds = function (array $names) use ($permModels): array {
            $names = array_values(array_unique(array_merge($names, PermissionMatrix::actionsFor($names))));
            $ids = [];
            foreach ($names as $name) {
                if (isset($permModels[$name])) {
                    $ids[] = $permModels[$name]->id;
                }
            }
            return $ids;
        };

        // 3. Assign Permissions
        // Superadmin & Admin get all permissions by default
        $allPermissionIds = array_values(array_map(fn($p) => $p->id, $permModels));
        $roleModels['superadmin']->permissions()->sync($allPermissionIds);
        $roleModels['admin']->permissions()->sync($allPermissionIds);

        // Management
        $roleModels['management']->permissions()->sync(
            $getIds(['dashboard.full', 'motors.view', 'job_cards.view', 'reports.view', 'audit_logs.view', 'quotations.view', 'invoices.view'])
        );

        // Supervisor
        $roleModels['supervisor']->permissions()->sync(
            $getIds([
                'dashboard.full', 'customers.manage', 'customers.add', 'customers.edit', 'customers.delete', 'customers.view', 'customers.print', 'suppliers.manage', 'locations.manage',
                'processes.manage', 'reasons.manage', 'materials.manage', 'motors.inward',
                'motors.view', 'motors.move', 'motors.reprint_barcode', 'materials.inward',
                'materials.issue', 'materials.return', 'materials.adjust', 'materials.override_limit',
                'job_cards.create', 'job_cards.view', 'job_cards.update_work', 'job_cards.final_inspection',
                'job_cards.cancel', 'testing.record', 'finished_stock.scan', 'dispatch.record',
                'stock_reconciliation.manage', 'stock_reconciliation.approve', 'reports.view', 'audit_logs.view',
                'quotations.view', 'quotations.manage', 'invoices.view', 'invoices.manage', 'payments.record',
                'purchase_orders.manage', 'motors.edit', 'categories.manage', 'testing.configure',
            ])
        );

        // Storekeeper
        $roleModels['storekeeper']->permissions()->sync(
            $getIds([
                'dashboard.limited', 'customers.manage', 'customers.add', 'customers.edit', 'customers.delete', 'customers.view', 'customers.print', 'suppliers.manage', 'materials.manage',
                'motors.inward', 'motors.view', 'motors.move', 'motors.reprint_barcode',
                'materials.inward', 'materials.issue', 'materials.return', 'job_cards.create',
                'job_cards.view', 'finished_stock.scan', 'stock_reconciliation.manage', 'reports.view',
                'purchase_orders.manage', 'motors.edit', 'categories.manage',
            ])
        );

        // Technician
        $roleModels['technician']->permissions()->sync(
            $getIds([
                'dashboard.limited', 'motors.view', 'motors.move', 'materials.return',
                'job_cards.view', 'job_cards.update_work'
            ])
        );

        // Testing
        $roleModels['testing']->permissions()->sync(
            $getIds([
                'dashboard.limited', 'motors.view', 'motors.move', 'job_cards.view',
                'testing.record', 'finished_stock.scan'
            ])
        );

        // Dispatch
        $roleModels['dispatch']->permissions()->sync(
            $getIds([
                'dashboard.limited', 'motors.view', 'job_cards.view', 'dispatch.record', 'invoices.view',
            ])
        );

        // 4. Create Default Users for all Roles
        $defaultUsers = [
            [
                'email' => 'superadmin@krantierp.com',
                'name' => 'Super Administrator',
                'phone' => '9876543200',
                'role' => 'superadmin',
            ],
            [
                'email' => 'admin@krantierp.com',
                'name' => 'System Administrator',
                'phone' => '9876543210',
                'role' => 'admin',
            ],
            [
                'email' => 'management@krantierp.com',
                'name' => 'Management User',
                'phone' => '9876543211',
                'role' => 'management',
            ],
            [
                'email' => 'supervisor@krantierp.com',
                'name' => 'Workshop Supervisor',
                'phone' => '9876543212',
                'role' => 'supervisor',
            ],
            [
                'email' => 'storekeeper@krantierp.com',
                'name' => 'Storekeeper',
                'phone' => '9876543213',
                'role' => 'storekeeper',
            ],
            [
                'email' => 'technician@krantierp.com',
                'name' => 'Lead Technician',
                'phone' => '9876543214',
                'role' => 'technician',
            ],
            [
                'email' => 'testing@krantierp.com',
                'name' => 'Quality Testing Bay',
                'phone' => '9876543215',
                'role' => 'testing',
            ],
            [
                'email' => 'dispatch@krantierp.com',
                'name' => 'Dispatch Officer',
                'phone' => '9876543216',
                'role' => 'dispatch',
            ],
        ];

        foreach ($defaultUsers as $u) {
            User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name' => $u['name'],
                    'phone' => $u['phone'],
                    'password' => Hash::make('admin123'),
                    'role_id' => $roleModels[$u['role']]->id,
                    'is_active' => true,
                ]
            );
        }

        User::with('role')->get()->each->syncCustomerPermissionsFromRole();
    }
}
