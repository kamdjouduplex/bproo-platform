<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'address',
        'category',
        'opening_balance',
        'opened_on',
        'notes',
        'is_active',
        'is_walk_in',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'opened_on' => 'date',
            'is_active' => 'boolean',
            'is_walk_in' => 'boolean',
        ];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(CustomerAdjustment::class);
    }

    public function balance(): string
    {
        $sales = Money::fromDatabase($this->sales()->where('status', 'confirmed')->sum('total'));
        $payments = Money::fromDatabase($this->payments()->where('status', 'confirmed')->sum('amount'));
        $adjustments = Money::fromDatabase($this->adjustments()->sum('amount'));

        return Money::sub(Money::add(Money::add($this->opening_balance, $adjustments), $sales), $payments);
    }

    public function openingRemainder(): string
    {
        $applied = Money::fromDatabase($this->payments()->where('status', 'confirmed')->sum('applied_to_opening'));
        $adjustments = Money::fromDatabase($this->adjustments()->sum('amount'));
        $raw = Money::sub(Money::add($this->opening_balance, $adjustments), $applied);

        return Money::lt($raw, '0') ? Money::round('0') : $raw;
    }
}
