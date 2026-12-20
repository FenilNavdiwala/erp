<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialCategory extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'parent_id',
        'code',
        'name',
        'slug',
        'is_active',
        'organization_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class, 'category_id');
    }

    public function subcategoryMaterials(): HasMany
    {
        return $this->hasMany(Material::class, 'subcategory_id');
    }

    public function scopeMains(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopeSubcategories(Builder $query): Builder
    {
        return $query->whereNotNull('parent_id');
    }

    public function isMain(): bool
    {
        return $this->parent_id === null;
    }

    public function isCopper(): bool
    {
        if ($this->slug === 'copper' || strtoupper((string) $this->code) === 'RW') {
            return true;
        }

        return (bool) $this->parent?->isCopper();
    }

    public function displayName(): string
    {
        if ($this->parent) {
            return $this->parent->name.' / '.$this->name;
        }

        return (string) $this->name;
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }
};
