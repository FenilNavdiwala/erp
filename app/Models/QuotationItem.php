<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'quotation_id', 'material_id', 'vendor_work_price_id', 'category', 'description', 'fir_observation',
        'work_type', 'quantity', 'unit', 'rate', 'amount', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'rate' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function vendorWorkPrice(): BelongsTo
    {
        return $this->belongsTo(VendorWorkPrice::class);
    }
}
