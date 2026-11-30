<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $fillable = [
        'number',
        'sold_at',
        'customer_id',
        'subtotal',
        'discount_amount',
        'total',
        'amount_paid',
        'balance',
        'payment_status',
        'status',
        'notes',
        'recorded_by',
        'reversed_at',
        'reversed_by',
        'reversal_reason',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'sold_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'balance' => 'decimal:2',
            'reversed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function remaining(): string
    {
        $paid = Money::fromDatabase($this->payments()->where('status', 'confirmed')->sum('amount'));
        $remaining = Money::sub($this->total, $paid);

        return Money::lt($remaining, '0') ? Money::round('0') : $remaining;
    }

    public function syncPaymentStatus(): void
    {
        $paid = Money::fromDatabase($this->payments()->where('status', 'confirmed')->sum('amount'));
        $balance = Money::sub($this->total, $paid);
        if (Money::lt($balance, '0')) {
            $balance = Money::round('0');
        }

        $status = Money::eq($balance, '0') ? 'paid' : (Money::eq($paid, '0') ? 'unpaid' : 'partial');

        $this->forceFill([
            'amount_paid' => $paid,
            'balance' => $balance,
            'payment_status' => $status,
        ])->save();
    }

    public function paymentStatusLabel(): string
    {
        if ($this->status === 'reversed') {
            return 'Annulée';
        }

        return (string) config('eau.payment_statuses.'.$this->payment_status, $this->payment_status);
    }
}
