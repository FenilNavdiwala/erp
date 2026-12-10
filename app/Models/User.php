<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Support\PermissionMatrix;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role_id',
        'organization_id',
        'is_active',
        'can_login',
        'employee_code',
        'designation',
        'department',
        'joining_date',
        'salary_type',
        'basic_salary',
        'hra',
        'conveyance_allowance',
        'other_allowance',
        'overtime_hourly_rate',
        'pf_applicable',
        'esic_applicable',
        'pt_applicable',
        'tds_monthly',
        'bank_name',
        'account_number',
        'ifsc_code',
        'pan_number',
        'uan_number',
        'esic_number',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'can_login' => 'boolean',
            'joining_date' => 'date',
            'basic_salary' => 'decimal:2',
            'hra' => 'decimal:2',
            'conveyance_allowance' => 'decimal:2',
            'other_allowance' => 'decimal:2',
            'overtime_hourly_rate' => 'decimal:2',
            'pf_applicable' => 'boolean',
            'esic_applicable' => 'boolean',
            'pt_applicable' => 'boolean',
            'tds_monthly' => 'decimal:2',
        ];
    }

    public const CUSTOMER_PERMISSIONS = [
        'customers.add',
        'customers.edit',
        'customers.delete',
        'customers.view',
        'customers.print',
    ];

    public const REWINDING_SPECS_PERMISSION = 'rewinding_specs.view';

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('superadmin') || strtolower((string) $this->email) === 'superadmin@krantierp.com';
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permission');
    }

    public function syncCustomerPermissionsFromRole(): void
    {
        $this->loadMissing('role');
        $customerIds = Permission::whereIn('name', self::CUSTOMER_PERMISSIONS)->pluck('id');
        $this->permissions()->detach($customerIds);

        if (!$this->role) {
            return;
        }

        $grantIds = $this->role->permissions()
            ->whereIn('permissions.name', self::CUSTOMER_PERMISSIONS)
            ->pluck('permissions.id');

        if ($this->role->permissions()->where('permissions.name', 'customers.manage')->exists()) {
            $grantIds = $customerIds;
        }

        if ($grantIds->isNotEmpty()) {
            $this->permissions()->attach($grantIds->unique()->all());
        }
    }

    public function hasRole(string|array $roles): bool
    {
        if (!$this->role) {
            return false;
        }

        if (is_array($roles)) {
            return in_array($this->role->name, $roles);
        }

        return $this->role->name === $roles;
    }

    public function canAccessRewindingSpecs(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (!$this->hasRole('admin')) {
            return false;
        }

        $direct = $this->relationLoaded('permissions')
            ? $this->permissions->pluck('name')
            : $this->permissions()->pluck('permissions.name');

        return $direct->contains(self::REWINDING_SPECS_PERMISSION);
    }

    public function hasPermission(string $permissionCode): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($permissionCode === self::REWINDING_SPECS_PERMISSION) {
            return $this->canAccessRewindingSpecs();
        }

        if (!$this->role) {
            return false;
        }

        if (in_array($permissionCode, self::CUSTOMER_PERMISSIONS, true)) {
            $direct = $this->relationLoaded('permissions')
                ? $this->permissions->pluck('name')
                : $this->permissions()->pluck('permissions.name');

            return $direct->contains($permissionCode);
        }

        $permissions = $this->role->relationLoaded('permissions')
            ? $this->role->permissions->pluck('name')
            : $this->role->permissions()->pluck('permissions.name');

        return PermissionMatrix::grants($permissions, $permissionCode);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function advances()
    {
        return $this->hasMany(EmployeeAdvance::class);
    }

    public function payslips()
    {
        return $this->hasMany(Payslip::class);
    }

    public function getGrossPackageAttribute(): float
    {
        return (float) $this->basic_salary
            + (float) $this->hra
            + (float) $this->conveyance_allowance
            + (float) $this->other_allowance;
    }

    public function hasAnyPermission(array $permissionCodes): bool
    {
        foreach ($permissionCodes as $code) {
            if ($this->hasPermission($code)) {
                return true;
            }
        }

        return false;
    }
}
