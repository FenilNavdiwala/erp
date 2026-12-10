<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_records_critical_events(): void
    {
        $this->signInAdmin();

        $response = $this->postJson('/api/customers', [
            'name' => 'Audit Test Customer',
            'phone' => '9999988888',
        ]);
        $response->assertStatus(201);

        $customer = Customer::where('name', 'Audit Test Customer')->first();
        $this->assertNotNull($customer);

        $this->assertDatabaseHas('audit_logs', [
            'module' => 'customers',
            'action' => 'create',
            'record_id' => $customer->id,
        ]);
    }

    public function test_role_based_access_control_and_permissions(): void
    {
        // 1. Admin has full permissions
        $admin = $this->signInAdmin();
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue($admin->hasPermission('users.manage'));
        $this->assertTrue($admin->hasPermission('customers.manage'));

        // 2. Technician has role-specific permissions only
        $technician = $this->signInAsRole('technician');
        $this->assertTrue($technician->hasRole('technician'));
        $this->assertTrue($technician->hasPermission('motors.view'));
        $this->assertTrue($technician->hasPermission('job_cards.update_work'));
        $this->assertFalse($technician->hasPermission('users.manage'));
        $this->assertFalse($technician->hasPermission('customers.manage'));
    }

    public function test_customer_action_checkbox_updates_that_user(): void
    {
        $this->signInAdmin();
        $this->get('/users')->assertOk()->assertSee('Customer Master')->assertSee('>Print<', false);
        $storekeeper = User::where('email', 'storekeeper@krantierp.com')->firstOrFail();
        $this->assertTrue($storekeeper->hasPermission('customers.delete'));

        $this->patchJson('/api/users/'.$storekeeper->id.'/customer-permission', [
            'permission' => 'customers.delete',
            'granted' => false,
        ])->assertOk();

        $this->assertFalse($storekeeper->fresh()->hasPermission('customers.delete'));
        $this->assertTrue($storekeeper->fresh()->hasPermission('customers.view'));

        $customer = Customer::create(['name' => 'Permission Check Customer']);
        $this->actingAs($storekeeper->fresh());
        $this->deleteJson('/api/customers/'.$customer->id)->assertForbidden();
    }

    public function test_permission_matrix_lists_every_module(): void
    {
        $this->signInAdmin();
        $response = $this->get('/roles');
        $response->assertOk();
        foreach (['Dashboard', 'Motors', 'Job Cards', 'Testing', 'Finished Stock', 'Dispatch', 'Material Inventory', 'Stock Audit', 'Quotations', 'Invoices', 'Payments', 'Purchase Orders', 'Reports', 'Audit Trail', 'Materials', 'Categories', 'Copper Master', 'Customers', 'Suppliers', 'Workshop Bays', 'Process Stages', 'Reason Codes', 'Test Configuration', 'System Users', 'Roles & Permissions'] as $module) {
            $response->assertSee($module);
        }
        $response->assertSee('>Add<', false);
        $response->assertSee('>Print<', false);
    }

    public function test_user_can_logout_successfully_from_web_session(): void
    {
        $user = $this->signInAdmin();
        $this->assertAuthenticatedAs($user);

        $response = $this->post('/logout');
        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_user_can_logout_from_api_token(): void
    {
        $user = $this->signInAdmin();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/logout');

        $response->assertStatus(200);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
        ]);
    }

    public function test_superadmin_sees_all_dashboard_sections_and_tiles(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $superAdmin = User::where('email', 'superadmin@krantierp.com')->firstOrFail();
        $this->actingAs($superAdmin);

        $response = $this->get('/dashboard');
        $response->assertOk();
        foreach ([
            'MOTOR INWARD',
            'JOB CARDS',
            'ISSUE MATERIAL',
            'RETURN MATERIAL',
            'STAGE MOVE',
            'TESTING BAY',
            'OUTWARD DISPATCH',
            'Material Inward',
            'Active Motor Jobs by Age',
            'Copper Stock by SWG',
            'Low Stock Alerts',
        ] as $section) {
            $response->assertSee($section);
        }

        $this->getJson('/api/dashboard/low-stock')->assertOk();
        $this->getJson('/api/dashboard/pending-jobs')->assertOk();
    }

    public function test_superadmin_can_grant_and_revoke_admin_permissions_and_admin_is_restricted(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $superAdmin = User::where('email', 'superadmin@krantierp.com')->firstOrFail();
        $admin = User::where('email', 'admin@krantierp.com')->firstOrFail();
        $adminRole = Role::where('name', 'admin')->firstOrFail();

        // Regular admin cannot modify the admin role's own permissions
        $this->actingAs($admin);
        $motorsViewId = Permission::where('name', 'motors.view')->value('id');
        $this->putJson("/api/roles/{$adminRole->id}/permissions", [
            'permission_ids' => [$motorsViewId],
        ])->assertForbidden();

        // Superadmin restricts admin role to only motors.view
        $this->actingAs($superAdmin);
        $this->putJson("/api/roles/{$adminRole->id}/permissions", [
            'permission_ids' => [$motorsViewId],
        ])->assertOk();

        $customRole = Role::create([
            'name' => 'stores_clerk',
            'display_name' => 'Stores Clerk',
            'is_active' => true,
        ]);
        $customRole->permissions()->sync([$motorsViewId]);
        $this->putJson("/api/roles/{$customRole->id}/permissions", [
            'permission_ids' => [],
        ])->assertOk();
        $this->assertCount(0, $customRole->fresh()->permissions);

        // Superadmin can also toggle customer permissions for an admin user
        $this->patchJson("/api/users/{$admin->id}/customer-permission", [
            'permission' => 'customers.view',
            'granted' => false,
        ])->assertOk();

        // Admin now only sees motors.view features and data
        $admin = $admin->fresh();
        $this->actingAs($admin);

        $this->assertTrue($admin->hasPermission('motors.view'));
        $this->assertFalse($admin->hasPermission('motors.inward'));
        $this->assertFalse($admin->hasPermission('reports.view'));
        $this->assertFalse($admin->hasPermission('customers.view'));

        $dashboard = $this->get('/dashboard');
        $dashboard->assertOk()
            ->assertSee('Active Motor Jobs by Age')
            ->assertSee('Motors in Workshop')
            ->assertSee('Motor Registry')
            ->assertDontSee('MOTOR INWARD')
            ->assertDontSee('JOB CARDS')
            ->assertDontSee('Copper Stock by SWG')
            ->assertDontSee('All materials are above reorder thresholds')
            ->assertDontSee('Roles &amp; Permissions', false);

        $this->getJson('/api/dashboard/pending-jobs')->assertOk();
        $this->getJson('/api/dashboard/low-stock')->assertForbidden();

        $this->get('/motors')->assertOk();
        $this->get('/motors/inward')->assertForbidden();
        $this->get('/reports')->assertForbidden();
        $this->get('/roles')->assertForbidden();
        $this->get('/users')->assertForbidden();
    }

    public function test_superadmin_and_admin_can_manage_dynamic_system_roles(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $superAdmin = User::where('email', 'superadmin@krantierp.com')->firstOrFail();
        $admin = User::where('email', 'admin@krantierp.com')->firstOrFail();
        $superRole = Role::where('name', 'superadmin')->firstOrFail();

        // Superadmin creates a dynamic role
        $this->actingAs($superAdmin);
        $createRes = $this->postJson('/api/roles', [
            'display_name' => 'Billing Executive',
            'description' => 'Handles motor view and invoicing',
        ])->assertStatus(201);

        $roleId = $createRes->json('role.id');
        $this->assertDatabaseHas('roles', [
            'id' => $roleId,
            'name' => 'billing_executive',
            'display_name' => 'Billing Executive',
            'is_active' => true,
        ]);

        // Assign permissions to the dynamic role
        $permIds = Permission::whereIn('name', ['motors.view', 'invoices.view'])->pluck('id')->all();
        $this->putJson("/api/roles/{$roleId}/permissions", [
            'permission_ids' => $permIds,
        ])->assertOk();

        // Admin sees the dynamic role in /users dropdown (and not superadmin)
        $this->actingAs($admin);
        $this->get('/users')
            ->assertOk()
            ->assertSee('Billing Executive (billing_executive)')
            ->assertDontSee('Super Administrator (superadmin)');

        // Admin cannot assign superadmin role to a user
        $this->postJson('/api/users', [
            'name' => 'Blocked Super',
            'email' => 'blocked.super@krantierp.com',
            'password' => 'password123',
            'role_id' => $superRole->id,
        ])->assertForbidden();

        // Admin creates a user with the dynamic role
        $this->postJson('/api/users', [
            'name' => 'Billing Staff',
            'email' => 'billing@krantierp.com',
            'password' => 'password123',
            'role_id' => $roleId,
        ])->assertStatus(201);

        $billingUser = User::where('email', 'billing@krantierp.com')->firstOrFail();
        $this->actingAs($billingUser);
        $this->get('/motors')->assertOk();
        $this->get('/invoices')->assertOk();
        $this->get('/motors/inward')->assertForbidden();
        $this->get('/users')->assertForbidden();

        // Admin can edit custom role, toggle status, and delete unused custom role
        $this->actingAs($admin);
        $this->putJson("/api/roles/{$roleId}", [
            'display_name' => 'Senior Billing Executive',
            'name' => 'senior_billing',
            'is_active' => true,
        ])->assertOk();

        // Cannot delete role while user is assigned
        $this->deleteJson("/api/roles/{$roleId}")->assertStatus(422);

        // Toggle inactive removes from /users role dropdown
        $this->patchJson("/api/roles/{$roleId}/toggle-status")
            ->assertOk()
            ->assertJsonPath('is_active', false);

        $this->get('/users')
            ->assertOk()
            ->assertDontSee('Senior Billing Executive (senior_billing)');

        // Reassign user and delete custom role
        $billingUser->update(['role_id' => Role::where('name', 'dispatch')->value('id')]);
        $this->deleteJson("/api/roles/{$roleId}")->assertOk();
        $this->assertDatabaseMissing('roles', ['id' => $roleId]);
    }
}

