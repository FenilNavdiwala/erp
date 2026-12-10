<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_permission', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->primary(['user_id', 'permission_id']);
        });

        $definitions = [
            'customers.add' => 'Add',
            'customers.edit' => 'Edit',
            'customers.delete' => 'Delete',
            'customers.view' => 'View',
            'customers.print' => 'Print',
        ];

        $now = now();
        $ids = [];
        foreach ($definitions as $name => $display) {
            $existing = DB::table('permissions')->where('name', $name)->value('id');
            if (!$existing) {
                $existing = DB::table('permissions')->insertGetId([
                    'name' => $name,
                    'display_name' => $display,
                    'module' => 'Customer Master',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $ids[$name] = $existing;
        }

        $roleIds = DB::table('role_permission')
            ->join('permissions', 'permissions.id', '=', 'role_permission.permission_id')
            ->where('permissions.name', 'customers.manage')
            ->pluck('role_permission.role_id');

        foreach ($roleIds as $roleId) {
            foreach ($ids as $permissionId) {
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

        $users = DB::table('users')->select('id', 'role_id')->get();
        foreach ($users as $user) {
            $permissionIds = DB::table('role_permission')
                ->where('role_id', $user->role_id)
                ->whereIn('permission_id', array_values($ids))
                ->pluck('permission_id');

            if ($permissionIds->isEmpty() && $roleIds->contains($user->role_id)) {
                $permissionIds = collect(array_values($ids));
            }

            foreach ($permissionIds as $permissionId) {
                DB::table('user_permission')->insert([
                    'user_id' => $user->id,
                    'permission_id' => $permissionId,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_permission');
        $ids = DB::table('permissions')->whereIn('name', [
            'customers.add', 'customers.edit', 'customers.delete', 'customers.view', 'customers.print',
        ])->pluck('id');
        DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
