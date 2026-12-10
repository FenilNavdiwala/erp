<?php

use App\Support\PermissionMatrix;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $ids = [];
        foreach (PermissionMatrix::definitions() as $name => [$display, $module]) {
            $existing = DB::table('permissions')->where('name', $name)->value('id');
            if (!$existing) {
                $existing = DB::table('permissions')->insertGetId([
                    'name' => $name,
                    'display_name' => $display,
                    'module' => $module,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('permissions')->where('id', $existing)->update([
                    'display_name' => $display,
                    'module' => $module,
                    'updated_at' => $now,
                ]);
            }
            $ids[$name] = $existing;
        }

        $roles = DB::table('roles')->pluck('id');
        foreach ($roles as $roleId) {
            $names = DB::table('role_permission')
                ->join('permissions', 'permissions.id', '=', 'role_permission.permission_id')
                ->where('role_permission.role_id', $roleId)
                ->pluck('permissions.name')
                ->all();

            foreach (PermissionMatrix::actionsFor($names) as $action) {
                $permissionId = $ids[$action] ?? null;
                if (!$permissionId) {
                    continue;
                }
                $exists = DB::table('role_permission')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permissionId)
                    ->exists();
                if (!$exists) {
                    DB::table('role_permission')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $names = array_keys(PermissionMatrix::definitions());
        $names = array_values(array_diff($names, [
            'customers.add', 'customers.edit', 'customers.delete', 'customers.view', 'customers.print',
        ]));
        $ids = DB::table('permissions')->whereIn('name', $names)->pluck('id');
        DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
        DB::table('user_permission')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
