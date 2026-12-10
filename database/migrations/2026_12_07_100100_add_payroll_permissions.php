<?php

use App\Support\PermissionMatrix;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $modules = [
            'employees' => 'Employees',
            'attendance' => 'Attendance',
            'payroll' => 'Payroll',
        ];

        $now = now();
        $insertedIds = [];

        foreach ($modules as $module => $moduleLabel) {
            foreach (PermissionMatrix::ACTIONS as $action => $actionLabel) {
                $name = $module . '.' . $action;
                $existing = DB::table('permissions')->where('name', $name)->first();
                if ($existing) {
                    $insertedIds[] = $existing->id;
                } else {
                    $insertedIds[] = DB::table('permissions')->insertGetId([
                        'name' => $name,
                        'display_name' => $actionLabel . ' ' . $moduleLabel,
                        'module' => $moduleLabel,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // Grant all new HR & Payroll permissions to superadmin & admin roles
        $adminRoleIds = DB::table('roles')->whereIn('name', ['superadmin', 'admin'])->pluck('id');
        foreach ($adminRoleIds as $roleId) {
            foreach ($insertedIds as $permId) {
                $exists = DB::table('role_permission')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permId)
                    ->exists();
                if (!$exists) {
                    DB::table('role_permission')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $names = [];
        foreach (['employees', 'attendance', 'payroll'] as $module) {
            foreach (array_keys(PermissionMatrix::ACTIONS) as $action) {
                $names[] = $module . '.' . $action;
            }
        }

        $ids = DB::table('permissions')->whereIn('name', $names)->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
            DB::table('user_permission')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
