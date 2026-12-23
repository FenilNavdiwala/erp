<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Services\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorWorkPrice extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'supplier_id',
        'category',
        'description',
        'work_type',
        'quantity',
        'unit',
        'rate',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function quotationItems(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function syncDraftQuotationRates(): void
    {
        $items = QuotationItem::withoutGlobalScope('organization')
            ->where('vendor_work_price_id', $this->id)
            ->whereHas('quotation', function ($query) {
                $query->withoutGlobalScope('organization')->where('status', 'draft');
            })
            ->get();

        $quotationIds = [];
        foreach ($items as $item) {
            $quantity = (float) $this->quantity;
            $rate = (float) $this->rate;
            $item->update([
                'category' => $this->category,
                'description' => $this->description,
                'work_type' => $this->work_type ?: $item->work_type,
                'quantity' => $quantity,
                'unit' => $this->unit,
                'rate' => $rate,
                'amount' => round($quantity * $rate, 2),
            ]);
            $quotationIds[] = $item->quotation_id;
        }

        foreach (array_unique($quotationIds) as $quotationId) {
            $quotation = Quotation::withoutGlobalScope('organization')->with('items')->find($quotationId);
            if (!$quotation) {
                continue;
            }
            $itemsTotal = (float) $quotation->items->sum('amount');
            $totals = Money::totals($itemsTotal + (float) $quotation->labour_amount, (float) $quotation->gst_percent);
            $quotation->update([
                'taxable_amount' => $totals['taxable_amount'],
                'gst_amount' => $totals['gst_amount'],
                'total' => $totals['total'],
            ]);
        }
    }
}
