<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransaction extends Model
{
    use HasFactory, BelongsToOrganization;

    protected $fillable = [
        'transaction_id',
        'type',
        'material_lot_id',
        'material_id',
        'motor_id',
        'job_card_id',
        'quantity',
        'balance_after',
        'reference_document',
        'reason_id',
        'remarks',
        'is_override',
        'approved_by',
        'performed_by',
        'transaction_date',
        'is_cancelled',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'balance_after' => 'decimal:3',
            'is_override' => 'boolean',
            'is_cancelled' => 'boolean',
            'transaction_date' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(MaterialLot::class, 'material_lot_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function motor(): BelongsTo
    {
        return $this->belongsTo(Motor::class);
    }

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function reason(): BelongsTo
    {
        return $this->belongsTo(Reason::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public static function nextTransactionId(): string
    {
        return \App\Services\CodeGenerator::next('stock_transactions', 'transaction_id', 'TXN');
    }

    public static function lotBalanceForMotor(int $motorId, int $lotId): array
    {
        $issued = (float) abs((float) static::where('motor_id', $motorId)
            ->where('material_lot_id', $lotId)
            ->where('type', 'issue')
            ->where('is_cancelled', false)
            ->sum('quantity'));

        $returned = (float) static::where('motor_id', $motorId)
            ->where('material_lot_id', $lotId)
            ->where('type', 'return')
            ->where('is_cancelled', false)
            ->sum('quantity');

        return [
            'issued' => $issued,
            'returned' => $returned,
            'consumed' => max(0, $issued - $returned),
            'returnable' => max(0, $issued - $returned),
        ];
    }
}
