<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'invoice_no', 'customer_id', 'motor_id', 'job_card_id', 'quotation_id',
        'invoice_date', 'status', 'labour_amount', 'material_amount', 'taxable_amount',
        'gst_percent', 'gst_amount', 'total', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'labour_amount' => 'decimal:2',
            'material_amount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'gst_percent' => 'decimal:2',
            'gst_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function motor(): BelongsTo
    {
        return $this->belongsTo(Motor::class);
    }

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function paidAmount(): float
    {
        return round((float) $this->payments()->sum('amount'), 2);
    }

    public function balance(): float
    {
        return round(max(0, (float) $this->total - $this->paidAmount()), 2);
    }

    public function refreshPaymentStatus(): void
    {
        if ($this->status === 'cancelled') {
            return;
        }
        $balance = $this->balance();
        if ($balance <= 0.009) {
            $this->status = 'paid';
        } elseif ($this->paidAmount() > 0) {
            $this->status = 'partial';
        } else {
            $this->status = 'issued';
        }
        $this->save();
    }
}
