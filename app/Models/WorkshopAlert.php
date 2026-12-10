<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkshopAlert extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'user_id', 'type', 'dedupe_key', 'title', 'body', 'link', 'read_at', 'emailed_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'emailed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
