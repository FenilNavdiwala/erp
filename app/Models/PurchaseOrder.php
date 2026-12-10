<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'po_number', 'supplier_id', 'po_date', 'status', 'bill_number',
        'bill_date', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'po_date' => 'date',
            'bill_date' => 'date',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function refreshReceiptStatus(): void
    {
        if ($this->status === 'cancelled' || $this->status === 'draft') {
            return;
        }

        $ordered = (float) $this->items()->sum('quantity');
        $received = (float) $this->items()->sum('received_quantity');

        if ($received <= 0) {
            $this->status = 'ordered';
        } elseif ($received + 0.0001 >= $ordered) {
            $this->status = 'received';
        } else {
            $this->status = 'partial';
        }
        $this->save();
    }
}
