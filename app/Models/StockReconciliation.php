<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockReconciliation extends Model
{
    use HasFactory, BelongsToOrganization;

    protected $fillable = [
        'reconciliation_date',
        'status',
        'remarks',
        'performed_by',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'reconciliation_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockReconciliationItem::class, 'reconciliation_id');
    }
}
