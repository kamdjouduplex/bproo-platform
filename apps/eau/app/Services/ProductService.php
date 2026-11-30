<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\ReferenceItem;
use App\Models\SaleItem;
use App\Models\User;
use App\Support\Money;

class ProductService extends Service
{
    public function __construct(private readonly StockService $stock) {}

    public function create(array $data, User $user): Product
    {
        return $this->tx(function () use ($data, $user) {
            if (! empty($data['idempotency_key'])) {
                $existing = Product::query()->where('idempotency_key', $data['idempotency_key'])->first();
                if ($existing) {
                    return $existing->load('units');
                }
            }

            $price = $this->nonNegativePrice($data['selling_price'], 'Le prix de vente');
            $cost = Money::optional($data['production_cost'] ?? null);
            if ($cost !== null && Money::lt($cost, '0')) {
                throw new BusinessException('Le coût de production ne peut pas être négatif.');
            }

            $product = Product::query()->create([
                'name' => trim($data['name']),
                'sku' => trim($data['sku']),
                'packaging_format' => $this->catalogName('packaging_format', 'Le format', $data['packaging_format']),
                'volume' => $this->nullableText($data['volume'] ?? null),
                'unit' => $this->catalogName('unit', 'L\'unité de stock', $data['unit']),
                'selling_price' => $price,
                'production_cost' => $cost,
                'stock_quantity' => 0,
                'min_stock' => (int) $data['min_stock'],
                'is_active' => (bool) ($data['is_active'] ?? true),
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);

            ProductUnit::query()->create([
                'product_id' => $product->id,
                'name' => $product->unit,
                'factor' => 1,
                'selling_price' => $price,
                'is_base' => true,
            ]);

            $this->syncSalePackagings($product, $data['packagings'] ?? []);

            $opening = (int) ($data['opening_stock'] ?? 0);
            if ($opening > 0) {
                $this->stock->opening(
                    $product,
                    $opening,
                    $data['opening_reason'] ?? 'Stock initial',
                    $user,
                    null,
                    now(),
                );
            }

            return $product->load('units');
        });
    }

    public function update(Product $product, array $data): Product
    {
        return $this->tx(function () use ($product, $data) {
            $price = $this->nonNegativePrice($data['selling_price'], 'Le prix de vente');
            $cost = Money::optional($data['production_cost'] ?? null);
            if ($cost !== null && Money::lt($cost, '0')) {
                throw new BusinessException('Le coût de production ne peut pas être négatif.');
            }

            $product->fill([
                'name' => trim($data['name']),
                'sku' => trim($data['sku']),
                'packaging_format' => $this->catalogName('packaging_format', 'Le format', $data['packaging_format'], $product->packaging_format),
                'volume' => $this->nullableText($data['volume'] ?? null),
                'unit' => $this->catalogName('unit', 'L\'unité de stock', $data['unit'], $product->unit),
                'selling_price' => $price,
                'production_cost' => $cost,
                'min_stock' => (int) $data['min_stock'],
                'is_active' => (bool) ($data['is_active'] ?? false),
            ])->save();

            $base = $product->units()->where('is_base', true)->firstOrFail();
            $base->fill([
                'name' => $product->unit,
                'selling_price' => $price,
                'factor' => 1,
            ])->save();

            $this->syncSalePackagings($product, $data['packagings'] ?? []);

            return $product->load('units');
        });
    }

    private function syncSalePackagings(Product $product, array $packagings): void
    {
        $selected = [];
        foreach ($packagings as $id => $row) {
            if (empty($row['selected'])) {
                continue;
            }
            $selected[(int) $id] = $row;
        }

        $existing = $product->units()->where('is_base', false)->get()->keyBy('reference_item_id');

        foreach ($selected as $id => $row) {
            $reference = ReferenceItem::query()->where('group', 'sale_packaging')->whereKey($id)->first();
            if (! $reference || (! $reference->is_active && ! $existing->has($id))) {
                throw new BusinessException('Choisissez un conditionnement de vente défini dans Référentiels.');
            }

            $price = $this->optionalUnitPrice($row['price'] ?? null);
            $current = $existing->get($id);
            if ($current) {
                $used = SaleItem::query()->where('product_unit_id', $current->id)->exists();
                $current->fill([
                    'name' => $reference->name,
                    'factor' => $used ? $current->factor : $reference->factor,
                    'selling_price' => $price,
                ])->save();
                $existing->forget($id);
                continue;
            }

            ProductUnit::query()->create([
                'product_id' => $product->id,
                'reference_item_id' => $reference->id,
                'name' => $reference->name,
                'factor' => $reference->factor,
                'selling_price' => $price,
                'is_base' => false,
            ]);
        }

        foreach ($existing as $unit) {
            if (SaleItem::query()->where('product_unit_id', $unit->id)->exists()) {
                throw new BusinessException('Le conditionnement « '.$unit->name.' » a déjà servi dans une vente. Il reste attaché au produit.');
            }
            $unit->delete();
        }
    }

    private function catalogName(string $group, string $label, mixed $value, ?string $current = null): string
    {
        $name = trim((string) $value);
        $item = ReferenceItem::query()->where('group', $group)->where('name', $name)->first();
        if (! $item || (! $item->is_active && $name !== $current)) {
            throw new BusinessException($label.' « '.$name.' » n\'est pas disponible. Ajoutez-le dans Référentiels.');
        }

        return $name;
    }

    private function optionalUnitPrice(mixed $price): ?string
    {
        $rounded = Money::optional($price);
        if ($rounded !== null && Money::lt($rounded, '0')) {
            throw new BusinessException('Le prix du conditionnement ne peut pas être négatif.');
        }

        return $rounded;
    }

    private function nonNegativePrice(mixed $price, string $label): string
    {
        $rounded = Money::round($price);
        if (Money::lt($rounded, '0')) {
            throw new BusinessException($label.' ne peut pas être négatif.');
        }

        return $rounded;
    }

    private function nullableText(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
