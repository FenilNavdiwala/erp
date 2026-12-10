<?php

use App\Support\PermissionMatrix;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_work_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('job_card_id')->nullable()->constrained('job_cards')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('work_type', 30)->default('regular'); // regular, daily, job_card, maintenance
            $table->string('priority', 20)->default('normal'); // low, normal, high, urgent
            $table->date('assigned_date');
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('pending'); // pending, in_progress, completed, on_hold
            $table->timestamps();

            $table->index(['organization_id', 'user_id', 'status']);
            $table->index(['organization_id', 'assigned_date']);
        });

        Schema::create('staff_work_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignId('staff_work_assignment_id')->constrained('staff_work_assignments')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('update_date');
            $table->string('status', 20)->default('in_progress');
            $table->decimal('hours_worked', 5, 2)->default(0);
            $table->text('progress_note');
            $table->timestamps();

            $table->index(['staff_work_assignment_id', 'update_date']);
        });

        // Seed work_assignments.* permissions
        $now = now();
        $permIds = [];
        foreach (PermissionMatrix::ACTIONS as $action => $actionLabel) {
            $name = 'work_assignments.' . $action;
            $existing = DB::table('permissions')->where('name', $name)->first();
            if ($existing) {
                $permIds[$action] = $existing->id;
            } else {
                $permIds[$action] = DB::table('permissions')->insertGetId([
                    'name' => $name,
                    'display_name' => $actionLabel . ' Staff Work & Updates',
                    'module' => 'Staff Work & Updates',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Grant all to superadmin, admin, supervisor; grant view & edit to workshop staff roles
        $fullRoles = DB::table('roles')->whereIn('name', ['superadmin', 'admin', 'supervisor'])->pluck('id');
        foreach ($fullRoles as $roleId) {
            foreach ($permIds as $permId) {
                if (!DB::table('role_permission')->where('role_id', $roleId)->where('permission_id', $permId)->exists()) {
                    DB::table('role_permission')->insert(['role_id' => $roleId, 'permission_id' => $permId]);
                }
            }
        }

        $staffRoles = DB::table('roles')->whereIn('name', ['technician', 'testing', 'dispatch', 'storekeeper'])->pluck('id');
        foreach ($staffRoles as $roleId) {
            foreach (['view', 'edit'] as $act) {
                $permId = $permIds[$act] ?? null;
                if ($permId && !DB::table('role_permission')->where('role_id', $roleId)->where('permission_id', $permId)->exists()) {
                    DB::table('role_permission')->insert(['role_id' => $roleId, 'permission_id' => $permId]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_work_updates');
        Schema::dropIfExists('staff_work_assignments');

        $names = array_map(fn ($a) => 'work_assignments.' . $a, array_keys(PermissionMatrix::ACTIONS));
        $ids = DB::table('permissions')->whereIn('name', $names)->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $ids)->delete();
            DB::table('user_permission')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
