<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialLot extends Model
{
    use HasFactory, BelongsToOrganization;

    protected $fillable = [
        'material_id',
        'lot_number',
        'barcode',
        'supplier_id',
        'purchase_reference',
        'purchase_order_item_id',
        'unit_rate',
        'opening_weight',
        'current_weight',
        'location_id',
        'inward_date',
        'is_active',
        'received_by',
    ];

    protected static function booted(): void
    {
        static::creating(function ($lot) {
            if (empty($lot->inward_date)) {
                $lot->inward_date = now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'unit_rate' => 'decimal:2',
            'opening_weight' => 'decimal:3',
            'current_weight' => 'decimal:3',
            'inward_date' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function stockTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }
}
