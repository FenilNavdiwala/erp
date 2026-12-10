<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use App\Support\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $activeOrgId = OrganizationContext::activeId();
        $query = User::with(['role', 'organization'])->orderByDesc('id');

        if ($activeOrgId !== null) {
            $query->where('organization_id', $activeOrgId);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->role_id);
        }

        if ($request->has('is_active') && $request->is_active !== '') {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        $users = $query->with('permissions')->paginate(25);
        $rolesQuery = Role::where('is_active', true)->orderBy('display_name');
        if (!auth()->user()?->isSuperAdmin()) {
            $rolesQuery->where('name', '!=', 'superadmin');
        }
        $roles = $rolesQuery->get();
        $organizations = Organization::where('is_active', true)->orderBy('name')->get();
        $customerUsersQuery = User::with(['role', 'permissions'])->orderBy('name');
        if ($activeOrgId !== null) {
            $customerUsersQuery->where('organization_id', $activeOrgId);
        }
        $customerUsers = $customerUsersQuery->get();
        $customerActions = [
            'customers.add' => 'Add',
            'customers.edit' => 'Edit',
            'customers.delete' => 'Delete',
            'customers.view' => 'View',
            'customers.print' => 'Print',
        ];

        if ($request->wantsJson()) {
            if ($request->boolean('all')) {
                return response()->json(
                    $query->reorder('name')->get(['id', 'name', 'email', 'role_id'])
                );
            }
            return response()->json($users);
        }

        return view('users.index', compact('users', 'roles', 'organizations', 'customerUsers', 'customerActions'));
    }

    public function store(Request $request): JsonResponse
    {
        $canLogin = $request->boolean('can_login', true);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'can_login' => ['boolean'],
            'email' => [$canLogin ? 'required' : 'nullable', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => [$canLogin ? 'required' : 'nullable', 'string', 'min:8'],
            'role_id' => [$canLogin ? 'required' : 'nullable', 'exists:roles,id'],
            'organization_id' => ['nullable', 'exists:organizations,id'],
            'is_active' => ['boolean'],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'joining_date' => ['nullable', 'date'],
            'salary_type' => ['nullable', 'in:monthly,daily'],
            'basic_salary' => ['nullable', 'numeric', 'min:0'],
            'hra' => ['nullable', 'numeric', 'min:0'],
            'conveyance_allowance' => ['nullable', 'numeric', 'min:0'],
            'other_allowance' => ['nullable', 'numeric', 'min:0'],
            'overtime_hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'tds_monthly' => ['nullable', 'numeric', 'min:0'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'account_number' => ['nullable', 'string', 'max:50'],
            'ifsc_code' => ['nullable', 'string', 'max:20'],
            'pan_number' => ['nullable', 'string', 'max:20'],
            'uan_number' => ['nullable', 'string', 'max:30'],
            'esic_number' => ['nullable', 'string', 'max:30'],
        ]);

        $selectedRole = !empty($data['role_id']) ? Role::findOrFail($data['role_id']) : null;
        if ($selectedRole && $selectedRole->name === 'superadmin' && !auth()->user()?->isSuperAdmin()) {
            return response()->json([
                'message' => 'Only a Super Administrator can assign the Super Administrator role.',
            ], 403);
        }

        if (!auth()->user()?->isSuperAdmin()) {
            $data['organization_id'] = auth()->user()?->organization_id;
        } elseif (empty($data['organization_id'])) {
            $data['organization_id'] = OrganizationContext::activeId();
        }

        if ((!$selectedRole || $selectedRole->name !== 'superadmin') && empty($data['organization_id']) && Organization::exists()) {
            return response()->json([
                'message' => 'Please select an organization for non-superadmin users.',
                'errors' => ['organization_id' => ['Organization is required for non-superadmin users.']],
            ], 422);
        }

        $data['can_login'] = $canLogin;
        $data['password'] = !empty($data['password']) ? Hash::make($data['password']) : null;
        $data['is_active'] = $request->boolean('is_active', true);
        $data['pf_applicable'] = $request->boolean('pf_applicable', true);
        $data['esic_applicable'] = $request->boolean('esic_applicable', true);
        $data['pt_applicable'] = $request->boolean('pt_applicable', true);
        $data['salary_type'] = $data['salary_type'] ?? 'monthly';
        $data['basic_salary'] = $data['basic_salary'] ?? 0;
        $data['hra'] = $data['hra'] ?? 0;
        $data['conveyance_allowance'] = $data['conveyance_allowance'] ?? 0;
        $data['other_allowance'] = $data['other_allowance'] ?? 0;
        $data['overtime_hourly_rate'] = $data['overtime_hourly_rate'] ?? 0;
        $data['tds_monthly'] = $data['tds_monthly'] ?? 0;

        $latestId = User::max('id') ?? 0;
        $data['employee_code'] = 'EMP-' . str_pad($latestId + 1, 4, '0', STR_PAD_LEFT);

        $user = User::create($data);
        if ($user->role_id) {
            $user->syncCustomerPermissionsFromRole();
        }

        AuditService::log(
            action: 'create',
            module: 'users',
            recordType: User::class,
            recordId: $user->id,
            newValues: $user->toArray()
        );

        return response()->json([
            'message' => 'Staff / User created successfully.',
            'user' => $user->load(['role', 'organization']),
        ], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $canLogin = $request->boolean('can_login', $user->can_login ?? true);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'can_login' => ['boolean'],
            'email' => [$canLogin ? 'required' : 'nullable', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:8'],
            'role_id' => [$canLogin ? 'required' : 'nullable', 'exists:roles,id'],
            'organization_id' => ['nullable', 'exists:organizations,id'],
            'is_active' => ['boolean'],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'joining_date' => ['nullable', 'date'],
            'salary_type' => ['nullable', 'in:monthly,daily'],
            'basic_salary' => ['nullable', 'numeric', 'min:0'],
            'hra' => ['nullable', 'numeric', 'min:0'],
            'conveyance_allowance' => ['nullable', 'numeric', 'min:0'],
            'other_allowance' => ['nullable', 'numeric', 'min:0'],
            'overtime_hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'tds_monthly' => ['nullable', 'numeric', 'min:0'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'account_number' => ['nullable', 'string', 'max:50'],
            'ifsc_code' => ['nullable', 'string', 'max:20'],
            'pan_number' => ['nullable', 'string', 'max:20'],
            'uan_number' => ['nullable', 'string', 'max:30'],
            'esic_number' => ['nullable', 'string', 'max:30'],
        ]);

        if ($user->isSuperAdmin() && !auth()->user()?->isSuperAdmin()) {
            return response()->json([
                'message' => 'Only a Super Administrator can modify a Super Administrator account.',
            ], 403);
        }

        $selectedRole = !empty($data['role_id']) ? Role::findOrFail($data['role_id']) : null;
        if ($selectedRole && $selectedRole->name === 'superadmin' && !auth()->user()?->isSuperAdmin()) {
            return response()->json([
                'message' => 'Only a Super Administrator can assign the Super Administrator role.',
            ], 403);
        }

        if (!auth()->user()?->isSuperAdmin()) {
            unset($data['organization_id']);
        } elseif ((!$selectedRole || $selectedRole->name !== 'superadmin') && empty($data['organization_id'] ?? $user->organization_id) && Organization::exists()) {
            return response()->json([
                'message' => 'Please select an organization for non-superadmin users.',
                'errors' => ['organization_id' => ['Organization is required for non-superadmin users.']],
            ], 422);
        }

        $oldValues = $user->toArray();

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $data['can_login'] = $canLogin;
        $data['pf_applicable'] = $request->boolean('pf_applicable', $user->pf_applicable ?? true);
        $data['esic_applicable'] = $request->boolean('esic_applicable', $user->esic_applicable ?? true);
        $data['pt_applicable'] = $request->boolean('pt_applicable', $user->pt_applicable ?? true);
        if (empty($user->employee_code)) {
            $data['employee_code'] = 'EMP-' . str_pad($user->id, 4, '0', STR_PAD_LEFT);
        }

        $roleChanged = (int) ($user->role_id ?? 0) !== (int) ($data['role_id'] ?? 0);
        $user->update($data);
        if ($roleChanged && $user->role_id) {
            $user->syncCustomerPermissionsFromRole();
        }

        AuditService::log(
            action: 'update',
            module: 'users',
            recordType: User::class,
            recordId: $user->id,
            oldValues: $oldValues,
            newValues: $user->toArray()
        );

        return response()->json([
            'message' => 'User updated successfully.',
            'user' => $user->load('role'),
        ]);
    }

    public function toggleStatus(User $user): JsonResponse
    {
        $oldStatus = $user->is_active;
        $user->is_active = !$user->is_active;
        $user->save();

        AuditService::log(
            action: 'toggle_status',
            module: 'users',
            recordType: User::class,
            recordId: $user->id,
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $user->is_active]
        );

        return response()->json([
            'message' => 'User status updated successfully.',
            'is_active' => $user->is_active,
        ]);
    }

    public function updateCustomerPermission(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'permission' => ['required', 'in:'.implode(',', User::CUSTOMER_PERMISSIONS)],
            'granted' => ['required', 'boolean'],
        ]);

        if ($user->isSuperAdmin()) {
            return response()->json([
                'message' => 'The Super Administrator already has every Customer Master action.',
            ], 422);
        }

        $permission = Permission::where('name', $data['permission'])->firstOrFail();
        if ($request->boolean('granted')) {
            $user->permissions()->syncWithoutDetaching([$permission->id]);
        } else {
            $user->permissions()->detach($permission->id);
        }

        AuditService::log(
            action: 'customer_permission',
            module: 'users',
            recordType: User::class,
            recordId: $user->id,
            newValues: [
                'permission' => $data['permission'],
                'granted' => $request->boolean('granted'),
            ]
        );

        return response()->json([
            'message' => $request->boolean('granted')
                ? 'Permission granted to '.$user->name.'.'
                : 'Permission removed from '.$user->name.'.',
        ]);
    }

    public function updateRewindingPermission(Request $request, User $user): JsonResponse
    {
        if (!$request->user()?->isSuperAdmin()) {
            return response()->json([
                'message' => 'Only the Super Administrator can manage Rewinding Specifications access.',
            ], 403);
        }

        $request->validate([
            'granted' => ['required', 'boolean'],
        ]);

        if ($user->isSuperAdmin()) {
            return response()->json([
                'message' => 'The Super Administrator already has full access to Rewinding Specifications.',
            ], 422);
        }

        if (!$user->hasRole('admin')) {
            return response()->json([
                'message' => 'Rewinding Specifications access can only be granted to Admin users.',
            ], 422);
        }

        $permission = Permission::where('name', User::REWINDING_SPECS_PERMISSION)->firstOrFail();
        if ($request->boolean('granted')) {
            $user->permissions()->syncWithoutDetaching([$permission->id]);
        } else {
            $user->permissions()->detach($permission->id);
        }

        AuditService::log(
            action: 'rewinding_specs_permission',
            module: 'users',
            recordType: User::class,
            recordId: $user->id,
            newValues: [
                'permission' => User::REWINDING_SPECS_PERMISSION,
                'granted' => $request->boolean('granted'),
            ]
        );

        return response()->json([
            'message' => $request->boolean('granted')
                ? 'Rewinding Specifications access granted to '.$user->name.'.'
                : 'Rewinding Specifications access revoked from '.$user->name.'.',
        ]);
    }
}
