<?php

namespace Tests;

use App\Models\Role;
use App\Models\User;
use App\Services\JwtService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;

abstract class TestCase extends BaseTestCase
{
    protected function signInAdmin(): User
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $user = User::where('email', 'admin@krantierp.com')->first();
        if (!$user) {
            $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin', 'is_active' => true]);
            $user = User::create([
                'name' => 'Kranti Admin',
                'email' => 'admin@krantierp.com',
                'password' => Hash::make('password'),
                'role_id' => $adminRole->id,
                'is_active' => true,
            ]);
        }
        $this->actingAs($user);
        $this->withToken(JwtService::issue($user)['token']);
        return $user;
    }

    protected function signInAsRole(string $roleName): User
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $role = Role::where('name', $roleName)->firstOrFail();
        $user = User::create([
            'name' => ucfirst($roleName) . ' User',
            'email' => "{$roleName}@test.com",
            'password' => Hash::make('password'),
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $this->actingAs($user);
        $this->withToken(JwtService::issue($user)['token']);
        return $user;
    }

    protected function materialCategoryId(string $slug): int
    {
        return (int) \App\Models\MaterialCategory::where('slug', $slug)->value('id');
    }
}
