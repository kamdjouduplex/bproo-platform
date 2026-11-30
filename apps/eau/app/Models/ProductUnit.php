<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductUnit extends Model
{
    protected $fillable = [
        'product_id',
        'reference_item_id',
        'name',
        'factor',
        'selling_price',
        'is_base',
    ];

    protected function casts(): array
    {
        return [
            'factor' => 'integer',
            'selling_price' => 'decimal:2',
            'is_base' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function resolvedPrice(): string
    {
        if ($this->selling_price !== null && $this->selling_price !== '') {
            return Money::round($this->selling_price);
        }

        return Money::mul($this->product->selling_price, $this->factor);
    }
}
