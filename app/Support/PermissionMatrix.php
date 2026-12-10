<?php

namespace App\Support;

use Illuminate\Support\Collection;

class PermissionMatrix
{
    public const ACTIONS = [
        'add' => 'Add',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'view' => 'View',
        'print' => 'Print',
    ];

    public static function modules(): array
    {
        return [
            'dashboard' => 'Dashboard',
            'motors' => 'Motors',
            'job_cards' => 'Job Cards',
            'testing' => 'Testing',
            'finished_stock' => 'Finished Stock',
            'dispatch' => 'Dispatch',
            'inventory' => 'Material Inventory',
            'reconciliation' => 'Stock Audit',
            'quotations' => 'Quotations',
            'invoices' => 'Invoices',
            'payments' => 'Payments',
            'purchase_orders' => 'Purchase Orders',
            'attendance' => 'Attendance',
            'payroll' => 'Payroll',
            'work_assignments' => 'Staff Work & Updates',
            'reports' => 'Reports',
            'audit_logs' => 'Audit Trail',
            'materials' => 'Materials',
            'categories' => 'Categories',
            'copper' => 'Copper Master',
            'customers' => 'Customers',
            'suppliers' => 'Suppliers',
            'locations' => 'Workshop Bays',
            'processes' => 'Process Stages',
            'reasons' => 'Reason Codes',
            'test_configs' => 'Test Configuration',
            'users' => 'System Users',
            'roles' => 'Roles & Permissions',
        ];
    }

    public static function definitions(): array
    {
        $definitions = [];
        foreach (self::modules() as $module => $label) {
            foreach (self::ACTIONS as $action => $actionLabel) {
                $definitions[$module.'.'.$action] = [$actionLabel, $label];
            }
        }

        return $definitions;
    }

    /**
     * Older permission names that should tick these action checkboxes,
     * and that these checkboxes still satisfy after they are saved.
     */
    public static function legacyToActions(): array
    {
        $crud = fn (string $module) => [
            $module.'.add',
            $module.'.edit',
            $module.'.delete',
            $module.'.view',
            $module.'.print',
        ];

        return [
            'dashboard.full' => ['dashboard.view'],
            'dashboard.limited' => ['dashboard.view'],
            'users.manage' => $crud('users'),
            'roles.manage' => $crud('roles'),
            'customers.manage' => $crud('customers'),
            'suppliers.manage' => $crud('suppliers'),
            'locations.manage' => $crud('locations'),
            'processes.manage' => $crud('processes'),
            'reasons.manage' => $crud('reasons'),
            'materials.manage' => array_merge($crud('materials'), $crud('copper')),
            'categories.manage' => $crud('categories'),
            'motors.inward' => ['motors.add'],
            'motors.view' => ['motors.view'],
            'motors.move' => ['motors.edit'],
            'motors.reprint_barcode' => ['motors.print'],
            'motors.edit' => ['motors.edit'],
            'materials.inward' => ['inventory.add'],
            'materials.issue' => ['inventory.edit'],
            'materials.return' => ['inventory.edit'],
            'materials.adjust' => ['inventory.delete'],
            'materials.override_limit' => ['inventory.edit'],
            'job_cards.create' => ['job_cards.add'],
            'job_cards.view' => ['job_cards.view'],
            'job_cards.update_work' => ['job_cards.edit'],
            'job_cards.final_inspection' => ['job_cards.edit'],
            'job_cards.cancel' => ['job_cards.delete'],
            'testing.record' => ['testing.add', 'testing.edit', 'testing.view'],
            'testing.configure' => ['test_configs.view', 'test_configs.edit'],
            'finished_stock.scan' => ['finished_stock.add', 'finished_stock.view'],
            'dispatch.record' => ['dispatch.add', 'dispatch.edit', 'dispatch.view', 'dispatch.print'],
            'stock_reconciliation.manage' => ['reconciliation.add', 'reconciliation.edit', 'reconciliation.view'],
            'stock_reconciliation.approve' => ['reconciliation.edit'],
            'reports.view' => ['reports.view', 'reports.print'],
            'audit_logs.view' => ['audit_logs.view'],
            'quotations.view' => ['quotations.view'],
            'quotations.manage' => $crud('quotations'),
            'invoices.view' => ['invoices.view'],
            'invoices.manage' => $crud('invoices'),
            'payments.record' => ['payments.add', 'payments.edit', 'payments.view'],
            'purchase_orders.manage' => $crud('purchase_orders'),
        ];
    }

    public static function actionsFor(array $permissionNames): array
    {
        $map = self::legacyToActions();
        $actions = [];
        foreach ($permissionNames as $name) {
            foreach ($map[$name] ?? [] as $action) {
                $actions[] = $action;
            }
            if (isset(self::definitions()[$name])) {
                $actions[] = $name;
            }
        }

        return array_values(array_unique($actions));
    }

    public static function grants(Collection $held, string $permissionCode): bool
    {
        if ($held->contains($permissionCode)) {
            return true;
        }

        foreach (self::legacyToActions()[$permissionCode] ?? [] as $action) {
            if ($held->contains($action)) {
                return true;
            }
        }

        foreach (self::legacyToActions() as $legacy => $actions) {
            if (in_array($permissionCode, $actions, true) && $held->contains($legacy)) {
                return true;
            }
        }

        return false;
    }
}
