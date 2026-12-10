<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Location;
use App\Models\Motor;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiOrganizationTest extends TestCase
{
    use RefreshDatabase;

    private function signInSuperAdmin(): User
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $user = User::where('email', 'superadmin@krantierp.com')->first();
        if (!$user) {
            $role = Role::where('name', 'superadmin')->firstOrFail();
            $user = User::create([
                'name' => 'Super Admin',
                'email' => 'superadmin@krantierp.com',
                'password' => Hash::make('password'),
                'role_id' => $role->id,
                'is_active' => true,
            ]);
        }
        $this->actingAs($user);
        return $user;
    }

    public function test_superadmin_can_manage_organizations_and_regular_admin_is_forbidden(): void
    {
        $this->signInAdmin();
        $this->get('/organizations')->assertStatus(403);
        $this->postJson('/api/organizations', [
            'code' => 'ORG-A',
            'name' => 'Kranti Pune',
        ])->assertStatus(403);

        $this->signInSuperAdmin();

        $this->postJson('/api/organizations', [
            'code' => 'org-pune',
            'name' => 'Kranti Pune Unit',
            'phone' => '9822000001',
        ])->assertStatus(201);

        $org = Organization::where('code', 'ORG-PUNE')->firstOrFail();
        $this->assertEquals('Kranti Pune Unit', $org->name);

        $this->putJson("/api/organizations/{$org->id}", [
            'code' => 'ORG-PUNE',
            'name' => 'Kranti Pune Main',
        ])->assertOk();

        $this->assertEquals('Kranti Pune Main', $org->fresh()->name);

        $this->patchJson("/api/organizations/{$org->id}/toggle-status")
            ->assertOk()
            ->assertJsonPath('is_active', false);
    }

    public function test_organization_data_isolation_and_superadmin_header_switcher(): void
    {
        $super = $this->signInSuperAdmin();

        $orgA = Organization::create(['code' => 'ORG-A', 'name' => 'Pune Workshop', 'is_active' => true]);
        $orgB = Organization::create(['code' => 'ORG-B', 'name' => 'Mumbai Workshop', 'is_active' => true]);

        $adminRole = Role::where('name', 'admin')->firstOrFail();

        $userA = User::create([
            'name' => 'Pune Admin',
            'email' => 'pune@krantierp.com',
            'password' => Hash::make('password'),
            'role_id' => $adminRole->id,
            'organization_id' => $orgA->id,
            'is_active' => true,
        ]);

        $userB = User::create([
            'name' => 'Mumbai Admin',
            'email' => 'mumbai@krantierp.com',
            'password' => Hash::make('password'),
            'role_id' => $adminRole->id,
            'organization_id' => $orgB->id,
            'is_active' => true,
        ]);

        // Seed data as User A (auto-assigned to Org A)
        $this->actingAs($userA);
        $custA = Customer::create(['name' => 'Pune Customer']);
        $locA = Location::create(['code' => 'PUNE-BAY-1', 'name' => 'Pune Bay 1']);
        Motor::create([
            'motor_id' => 'MTR-PUNE-001',
            'barcode' => 'BC-PUNE-001',
            'customer_id' => $custA->id,
            'location_id' => $locA->id,
            'make' => 'ABB',
            'job_type' => 'rewinding',
            'complaint' => 'Pune motor',
            'status' => 'RECEIVED',
        ]);

        // Seed data as User B (auto-assigned to Org B)
        $this->actingAs($userB);
        $custB = Customer::create(['name' => 'Mumbai Customer']);
        $locB = Location::create(['code' => 'MUM-BAY-1', 'name' => 'Mumbai Bay 1']);
        Motor::create([
            'motor_id' => 'MTR-MUM-001',
            'barcode' => 'BC-MUM-001',
            'customer_id' => $custB->id,
            'location_id' => $locB->id,
            'make' => 'Siemens',
            'job_type' => 'rewinding',
            'complaint' => 'Mumbai motor',
            'status' => 'RECEIVED',
        ]);

        // User A only sees Org A data
        $this->actingAs($userA);
        $this->assertEquals(1, Motor::count());
        $this->assertEquals('MTR-PUNE-001', Motor::first()->motor_id);
        $this->assertEquals(1, Location::count());
        $this->assertEquals('PUNE-BAY-1', Location::first()->code);

        // User B only sees Org B data
        $this->actingAs($userB);
        $this->assertEquals(1, Motor::count());
        $this->assertEquals('MTR-MUM-001', Motor::first()->motor_id);

        // Superadmin sees header switcher and sidebar Organizations link
        $this->actingAs($super);
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('header-org-switcher', false)
            ->assertSee('/organizations', false)
            ->assertSee('Organizations', false)
            ->assertSee('Pune Workshop (ORG-A)', false)
            ->assertSee('Mumbai Workshop (ORG-B)', false);

        // Switch to Org A
        $this->post('/organizations/switch', ['organization_id' => $orgA->id])->assertRedirect();
        $this->assertEquals(1, Motor::count());
        $this->assertEquals('MTR-PUNE-001', Motor::first()->motor_id);

        // Switch to Org B
        $this->post('/organizations/switch', ['organization_id' => $orgB->id])->assertRedirect();
        $this->assertEquals(1, Motor::count());
        $this->assertEquals('MTR-MUM-001', Motor::first()->motor_id);

        // Switch back to All Organizations
        $this->post('/organizations/switch', ['organization_id' => ''])->assertRedirect();
        $this->assertEquals(2, Motor::count());
    }

    public function test_superadmin_can_assign_organization_when_creating_user(): void
    {
        $this->signInSuperAdmin();
        $org = Organization::create(['code' => 'ORG-NASHIK', 'name' => 'Nashik Unit', 'is_active' => true]);
        $storeRole = Role::where('name', 'storekeeper')->firstOrFail();

        $this->postJson('/api/users', [
            'name' => 'Nashik Storekeeper',
            'email' => 'nashik.store@krantierp.com',
            'password' => 'password123',
            'role_id' => $storeRole->id,
            'organization_id' => $org->id,
        ])->assertStatus(201);

        $this->assertDatabaseHas('users', [
            'email' => 'nashik.store@krantierp.com',
            'organization_id' => $org->id,
        ]);
    }

    public function test_non_superadmin_user_requires_organization_when_organizations_exist(): void
    {
        $this->signInSuperAdmin();
        Organization::create(['code' => 'ORG-TEST', 'name' => 'Test Org', 'is_active' => true]);
        $storeRole = Role::where('name', 'storekeeper')->firstOrFail();

        $this->postJson('/api/users', [
            'name' => 'Unassigned Storekeeper',
            'email' => 'unassigned.store@krantierp.com',
            'password' => 'password123',
            'role_id' => $storeRole->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['organization_id']);
    }
}
