<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = [
        'expense_date',
        'category_id',
        'description',
        'amount',
        'payment_method',
        'payee',
        'reference',
        'is_paid',
        'notes',
        'status',
        'recorded_by',
        'reversed_at',
        'reversed_by',
        'reversal_reason',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'decimal:2',
            'is_paid' => 'boolean',
            'reversed_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function methodLabel(): string
    {
        if (! $this->payment_method) {
            return '—';
        }

        return ReferenceItem::paymentLabel($this->payment_method);
    }
}
