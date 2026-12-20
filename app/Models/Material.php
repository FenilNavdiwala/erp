<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Material extends Model
{
    use HasFactory, BelongsToOrganization;

    protected $fillable = [
        'code',
        'name',
        'category_id',
        'subcategory_id',
        'unit',
        'swg_gauge',
        'diameter',
        'min_stock_level',
        'max_stock_level',
        'reorder_level',
        'unit_rate',
        'description',
        'is_active',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::creating(function ($material) {
            if (empty($material->code)) {
                $latestId = static::withoutGlobalScope('organization')->max('id') ?? 0;
                $material->code = 'MAT-' . str_pad($latestId + 1, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'diameter' => 'decimal:3',
            'min_stock_level' => 'decimal:3',
            'max_stock_level' => 'decimal:3',
            'reorder_level' => 'decimal:3',
            'unit_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MaterialCategory::class, 'category_id');
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(MaterialCategory::class, 'subcategory_id');
    }

    public function scopeCopper($query)
    {
        return $query->whereHas('category', function ($q) {
            $q->where('slug', 'copper')->orWhere('code', 'RW');
        });
    }

    public function isCopper(): bool
    {
        return (bool) $this->category?->isCopper();
    }

    public function categoryLabel(): string
    {
        $main = $this->category?->name;
        $sub = $this->subcategory?->name;

        if ($main && $sub) {
            return $main.' / '.$sub;
        }

        return (string) ($main ?: $sub ?: '');
    }

    public function lots(): HasMany
    {
        return $this->hasMany(MaterialLot::class);
    }

    public function stockTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function getTotalStockAttribute(): float
    {
        return (float) $this->lots()->where('is_active', true)->sum('current_weight');
    }
}
