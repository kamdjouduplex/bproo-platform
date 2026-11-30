<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionBatch extends Model
{
    protected $fillable = [
        'production_date',
        'product_id',
        'reference',
        'gross_quantity',
        'rejected_quantity',
        'net_quantity',
        'material_cost',
        'notes',
        'status',
        'recorded_by',
        'confirmed_at',
        'reversed_at',
        'reversed_by',
        'reversal_reason',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'production_date' => 'date',
            'gross_quantity' => 'integer',
            'rejected_quantity' => 'integer',
            'net_quantity' => 'integer',
            'material_cost' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'reversed_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }
}
