<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'name',
        'sku',
        'packaging_format',
        'volume',
        'unit',
        'selling_price',
        'production_cost',
        'stock_quantity',
        'min_stock',
        'is_active',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'selling_price' => 'decimal:2',
            'production_cost' => 'decimal:2',
            'stock_quantity' => 'integer',
            'min_stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function units(): HasMany
    {
        return $this->hasMany(ProductUnit::class)->orderByDesc('is_base')->orderBy('factor');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function baseUnit(): ?ProductUnit
    {
        return $this->units->firstWhere('is_base', true) ?? $this->units()->where('is_base', true)->first();
    }

    public function isLowStock(): bool
    {
        return $this->is_active && $this->stock_quantity <= $this->min_stock;
    }

    public function stockValue(): string
    {
        return Money::mul($this->selling_price, $this->stock_quantity);
    }

    public function unitMargin(): ?string
    {
        if ($this->production_cost === null || $this->production_cost === '') {
            return null;
        }

        return Money::sub($this->selling_price, $this->production_cost);
    }

    public function reconciledQuantity(): int
    {
        return (int) $this->movements()->sum('quantity');
    }
}
