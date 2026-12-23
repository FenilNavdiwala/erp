<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quotation extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'quotation_no', 'customer_id', 'motor_id', 'job_card_id', 'supplier_id', 'fir_ref_no',
        'customer_ref_no', 'subject', 'quotation_date', 'valid_until', 'status',
        'labour_amount', 'taxable_amount', 'gst_percent', 'gst_amount', 'total',
        'notes', 'work_coverage', 'exclusions', 'terms_conditions', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quotation_date' => 'date',
            'valid_until' => 'date',
            'labour_amount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'gst_percent' => 'decimal:2',
            'gst_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'work_coverage' => 'array',
            'exclusions' => 'array',
            'terms_conditions' => 'array',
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

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
