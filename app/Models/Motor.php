<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Motor extends Model
{
    use HasFactory, BelongsToOrganization;

    protected $fillable = [
        'motor_id',
        'barcode',
        'customer_id',
        'customer_serial_no',
        'vendor_number',
        'gate_pass_number',
        'plant_area',
        'vendor_code',
        'work_order_number',
        'work_order_date',
        'gate_pass_date',
        'extra_details',
        'make',
        'model',
        'rating_kw',
        'rating_hp',
        'rpm',
        'voltage',
        'current_rating',
        'frame_size',
        'phase',
        'poles',
        'frequency',
        'mounting',
        'job_type',
        'motor_serial_no',
        'party_item_code',
        'bearing_number',
        'bearing_number_nde',
        'bearing_type',
        'technical_specifications',
        'insulation_class',
        'complaint',
        'status',
        'location_id',
        'received_date',
        'received_by',
        'photos',
        'accessories',
        'promised_date',
        'warranty_days',
        'warranty_until',
        'ready_notified_at',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::creating(function ($motor) {
            if (empty($motor->received_date)) {
                $motor->received_date = now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'rating_kw' => 'decimal:2',
            'rating_hp' => 'decimal:2',
            'rpm' => 'integer',
            'poles' => 'integer',
            'received_date' => 'datetime',
            'promised_date' => 'date',
            'work_order_date' => 'date',
            'gate_pass_date' => 'date',
            'warranty_until' => 'date',
            'ready_notified_at' => 'datetime',
            'photos' => 'array',
            'accessories' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function jobType(): BelongsTo
    {
        return $this->belongsTo(JobType::class, 'job_type', 'code');
    }

    public function jobTypeLabel(): string
    {
        return $this->jobType?->name
            ?? ucwords(str_replace('_', ' ', (string) $this->job_type));
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function jobCard(): HasOne
    {
        return $this->hasOne(JobCard::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(MotorMovement::class);
    }

    public function changeHistories(): HasMany
    {
        return $this->hasMany(MotorChangeHistory::class)->orderByDesc('changed_at')->orderByDesc('id');
    }

    public function stockTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function testRecords(): HasMany
    {
        return $this->hasMany(TestRecord::class);
    }

    public function dispatch(): HasOne
    {
        return $this->hasOne(Dispatch::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function warrantyPredecessor(): ?self
    {
        if (!$this->customer_serial_no || !$this->received_date) {
            return null;
        }

        return static::query()
            ->where('customer_id', $this->customer_id)
            ->where('customer_serial_no', $this->customer_serial_no)
            ->where('id', '!=', $this->id)
            ->whereNotNull('warranty_until')
            ->whereDate('warranty_until', '>=', $this->received_date)
            ->where('received_date', '<', $this->received_date)
            ->orderByDesc('warranty_until')
            ->first();
    }

    public function hasPassedTest(): bool
    {
        return $this->testRecords()->where('result', 'pass')->exists();
    }

    public function consumptionRows(): array
    {
        $txns = $this->stockTransactions()
            ->whereIn('type', ['issue', 'return'])
            ->where('is_cancelled', false)
            ->with(['material', 'lot'])
            ->get();

        $rows = [];
        foreach ($txns as $txn) {
            $key = $txn->material_lot_id;
            if (!isset($rows[$key])) {
                $rows[$key] = [
                    'material_lot_id' => $txn->material_lot_id,
                    'material' => $txn->material?->name,
                    'swg' => $txn->material?->swg_gauge,
                    'material_id' => $txn->material_id,
                    'unit' => $txn->material?->unit,
                    'lot' => $txn->lot?->lot_number,
                    'rate' => (float) ($txn->lot?->unit_rate ?? $txn->material?->unit_rate ?? 0),
                    'issued' => 0.0,
                    'returned' => 0.0,
                    'consumed' => 0.0,
                    'cost' => 0.0,
                ];
            }
            if ($txn->type === 'issue') {
                $rows[$key]['issued'] += abs((float) $txn->quantity);
            } else {
                $rows[$key]['returned'] += (float) $txn->quantity;
            }
        }

        foreach ($rows as &$row) {
            $row['consumed'] = max(0, $row['issued'] - $row['returned']);
            $row['cost'] = round($row['consumed'] * $row['rate'], 2);
        }

        return array_values($rows);
    }
}
