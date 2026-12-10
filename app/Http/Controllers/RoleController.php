<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    private const CORE_ROLES = [
        'superadmin',
        'admin',
        'management',
        'supervisor',
        'storekeeper',
        'technician',
        'testing',
        'dispatch',
    ];

    public function index(Request $request): View|JsonResponse
    {
        $roles = Role::withCount('users')->with('permissions')->orderByDesc('id')->get();
        $permissions = $this->groupedPermissions();

        if ($request->wantsJson()) {
            return response()->json($roles);
        }

        return view('roles.index', compact('roles', 'permissions'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:100'],
            'name' => ['nullable', 'string', 'max:50', 'alpha_dash', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $code = !empty($data['name'])
            ? Str::lower($data['name'])
            : Str::slug($data['display_name'], '_');

        if ($code === '' || Role::where('name', $code)->exists()) {
            return response()->json([
                'message' => 'A role with this code already exists or the code is invalid.',
            ], 422);
        }

        $role = Role::create([
            'name' => $code,
            'display_name' => $data['display_name'],
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditService::log(
            action: 'create',
            module: 'roles',
            recordType: Role::class,
            recordId: $role->id,
            newValues: $role->toArray()
        );

        return response()->json([
            'message' => 'System role created successfully.',
            'role' => $role->loadCount('users')->load('permissions'),
        ], 201);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $actor = $request->user();
        if (in_array($role->name, ['admin', 'superadmin'], true) && (!$actor || !$actor->isSuperAdmin())) {
            return response()->json([
                'message' => 'Only a Super Administrator can edit this system role.',
            ], 403);
        }

        $isCore = in_array($role->name, self::CORE_ROLES, true);

        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:100'],
            'name' => [$isCore ? 'nullable' : 'required', 'string', 'max:50', 'alpha_dash', Rule::unique('roles', 'name')->ignore($role->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        if ($role->name === 'superadmin' && $request->has('is_active') && !$request->boolean('is_active')) {
            return response()->json([
                'message' => 'Super Administrator role cannot be deactivated.',
            ], 422);
        }

        $oldValues = $role->toArray();

        $updateData = [
            'display_name' => $data['display_name'],
            'description' => $data['description'] ?? null,
        ];

        if (!$isCore && !empty($data['name'])) {
            $updateData['name'] = Str::lower($data['name']);
        }

        if ($request->has('is_active') && $role->name !== 'superadmin') {
            $updateData['is_active'] = $request->boolean('is_active');
        }

        $role->update($updateData);

        AuditService::log(
            action: 'update',
            module: 'roles',
            recordType: Role::class,
            recordId: $role->id,
            oldValues: $oldValues,
            newValues: $role->toArray()
        );

        return response()->json([
            'message' => 'System role updated successfully.',
            'role' => $role->loadCount('users')->load('permissions'),
        ]);
    }

    public function toggleStatus(Request $request, Role $role): JsonResponse
    {
        $actor = $request->user();
        if (in_array($role->name, ['admin', 'superadmin'], true) && (!$actor || !$actor->isSuperAdmin())) {
            return response()->json([
                'message' => 'Only a Super Administrator can change this role status.',
            ], 403);
        }

        if ($role->name === 'superadmin') {
            return response()->json([
                'message' => 'Super Administrator role cannot be deactivated.',
            ], 422);
        }

        $oldStatus = $role->is_active;
        $role->is_active = !$role->is_active;
        $role->save();

        AuditService::log(
            action: 'toggle_status',
            module: 'roles',
            recordType: Role::class,
            recordId: $role->id,
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $role->is_active]
        );

        return response()->json([
            'message' => 'Role status updated successfully.',
            'is_active' => $role->is_active,
        ]);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        if (in_array($role->name, self::CORE_ROLES, true)) {
            return response()->json([
                'message' => 'Core system roles cannot be deleted.',
            ], 422);
        }

        if ($role->users()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a role that still has assigned users.',
            ], 422);
        }

        $oldValues = $role->toArray();
        $roleId = $role->id;
        $role->permissions()->detach();
        $role->delete();

        AuditService::log(
            action: 'delete',
            module: 'roles',
            recordType: Role::class,
            recordId: $roleId,
            oldValues: $oldValues
        );

        return response()->json([
            'message' => 'System role deleted successfully.',
        ]);
    }

    public function show(Role $role): JsonResponse
    {
        return response()->json($role->load('permissions', 'users'));
    }

    public function updatePermissions(Request $request, Role $role): JsonResponse
    {
        $actor = $request->user();
        if (in_array($role->name, ['admin', 'superadmin'], true) && (!$actor || !$actor->isSuperAdmin())) {
            return response()->json([
                'message' => 'Only a Super Administrator can modify Administrator role permissions.',
            ], 403);
        }

        if ($role->name === 'superadmin') {
            return response()->json([
                'message' => 'Super Administrator always has full system access.',
            ], 422);
        }

        $request->validate([
            'permission_ids' => ['present', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $oldPermissions = $role->permissions()->pluck('permissions.id')->toArray();
        $role->permissions()->sync($request->permission_ids);
        User::where('role_id', $role->id)->get()->each->syncCustomerPermissionsFromRole();

        AuditService::log(
            action: 'update_permissions',
            module: 'roles',
            recordType: Role::class,
            recordId: $role->id,
            oldValues: ['permissions' => $oldPermissions],
            newValues: ['permissions' => $request->permission_ids]
        );

        return response()->json([
            'message' => 'Permissions updated successfully.',
            'role' => $role->load('permissions'),
        ]);
    }

    public function getPermissions(): JsonResponse
    {
        return response()->json($this->groupedPermissions());
    }

    private function groupedPermissions()
    {
        $order = [
            'Dashboard',
            'Motors',
            'Job Cards',
            'Testing',
            'Dispatch',
            'Inventory',
            'Reconciliation',
            'Commercial',
            'Reports',
            'Audit',
            'Masters',
            'Customer Master',
        ];

        return Permission::orderBy('display_name')->get()
            ->groupBy('module')
            ->sortBy(function ($permissions, $module) use ($order) {
                $index = array_search($module, $order, true);

                return $index === false ? 100 : $index;
            });
    }
}
