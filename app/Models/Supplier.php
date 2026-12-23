<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use HasFactory, BelongsToOrganization;

    protected $fillable = [
        'code',
        'name',
        'address',
        'country_id',
        'state_id',
        'city_id',
        'pincode',
        'contact_person',
        'phone',
        'email',
        'gst_number',
        'is_active',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::creating(function ($supplier) {
            if (empty($supplier->code)) {
                $latestId = static::withoutGlobalScope('organization')->max('id') ?? 0;
                $supplier->code = 'SUP-' . str_pad($latestId + 1, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    protected $appends = [
        'city_name',
        'state_name',
        'country_name',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function getCityNameAttribute(): ?string
    {
        return $this->cityRelation?->name;
    }

    public function getStateNameAttribute(): ?string
    {
        return $this->stateRelation?->name;
    }

    public function getCountryNameAttribute(): ?string
    {
        return $this->country?->name;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function stateRelation(): BelongsTo
    {
        return $this->belongsTo(State::class, 'state_id');
    }

    public function cityRelation(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function materialLots(): HasMany
    {
        return $this->hasMany(MaterialLot::class);
    }

    public function vendorWorkPrices(): HasMany
    {
        return $this->hasMany(VendorWorkPrice::class);
    }
}
