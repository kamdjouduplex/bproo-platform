<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\ReferenceItem;
use App\Models\SaleItem;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class ReferenceService extends Service
{
    public function create(string $group, string $name, ?int $factor = null): ReferenceItem
    {
        return $this->tx(function () use ($group, $name, $factor) {
            $this->assertGroup($group);
            $name = $this->cleanName($name);
            $this->assertUniqueName($group, $name);

            $attributes = [
                'group' => $group,
                'name' => $name,
                'is_active' => true,
            ];

            if ($group === 'sale_packaging') {
                $attributes['factor'] = $this->factor($factor);
            }

            if ($group === 'payment_method') {
                $attributes['code'] = $this->uniqueCode($name);
            }

            return ReferenceItem::query()->create($attributes);
        });
    }

    public function update(ReferenceItem $item, string $name, bool $active, ?int $factor = null): ReferenceItem
    {
        return $this->tx(function () use ($item, $name, $active, $factor) {
            $item = ReferenceItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $name = $this->cleanName($name);
            $this->assertUniqueName($item->group, $name, $item->id);

            $previousName = $item->name;
            $previousFactor = (int) $item->factor;
            $item->name = $name;
            $item->is_active = $active;

            if ($item->group === 'sale_packaging') {
                $item->factor = $this->factor($factor);
            }

            $item->save();
            $this->propagate($item, $previousName, $previousFactor);

            return $item;
        });
    }

    public function delete(ReferenceItem $item): void
    {
        $this->tx(function () use ($item) {
            $item = ReferenceItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            if ($this->usageCount($item) > 0) {
                throw new BusinessException('« '.$item->name.' » est déjà utilisé. Désactivez-le pour qu\'il ne soit plus proposé.');
            }

            $item->delete();
        });
    }

    private function propagate(ReferenceItem $item, string $previousName, int $previousFactor): void
    {
        if ($previousName === $item->name && ($item->group !== 'sale_packaging' || $previousFactor === (int) $item->factor)) {
            return;
        }

        try {
            match ($item->group) {
                'packaging_format' => Product::query()->where('packaging_format', $previousName)->update(['packaging_format' => $item->name]),
                'unit' => $this->renameUnit($previousName, $item->name),
                'customer_category' => Customer::query()->where('category', $previousName)->update(['category' => $item->name]),
                'sale_packaging' => $this->renameSalePackaging($item),
                default => null,
            };
        } catch (QueryException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw new BusinessException('Ce nom entre en conflit avec un conditionnement déjà présent sur un produit.');
            }

            throw $exception;
        }
    }

    private function renameUnit(string $previous, string $name): void
    {
        Product::query()->where('unit', $previous)->update(['unit' => $name]);
        ProductUnit::query()->where('is_base', true)->where('name', $previous)->update(['name' => $name]);
    }

    private function renameSalePackaging(ReferenceItem $item): void
    {
        $units = ProductUnit::query()->where('reference_item_id', $item->id)->get();
        foreach ($units as $unit) {
            $used = SaleItem::query()->where('product_unit_id', $unit->id)->exists();
            $unit->name = $item->name;
            if (! $used) {
                $unit->factor = $item->factor;
            }
            $unit->save();
        }
    }

    private function usageCount(ReferenceItem $item): int
    {
        return match ($item->group) {
            'packaging_format' => Product::query()->where('packaging_format', $item->name)->count(),
            'unit' => Product::query()->where('unit', $item->name)->count(),
            'sale_packaging' => ProductUnit::query()->where('reference_item_id', $item->id)->count(),
            'customer_category' => Customer::query()->where('category', $item->name)->count(),
            'payment_method' => Payment::query()->where('method', $item->code)->count()
                + Expense::query()->where('payment_method', $item->code)->count(),
            default => 0,
        };
    }

    private function assertGroup(string $group): void
    {
        if (! array_key_exists($group, ReferenceItem::GROUPS)) {
            throw new BusinessException('Liste inconnue.');
        }
    }

    private function cleanName(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            throw new BusinessException('Le nom est obligatoire.');
        }

        return $name;
    }

    private function assertUniqueName(string $group, string $name, ?int $ignore = null): void
    {
        $exists = ReferenceItem::query()
            ->where('group', $group)
            ->when($ignore, fn ($query) => $query->where('id', '!=', $ignore))
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($exists) {
            throw new BusinessException('« '.$name.' » existe déjà dans cette liste.');
        }
    }

    private function factor(?int $factor): int
    {
        $factor = (int) $factor;
        if ($factor < 2 || $factor > 10000) {
            throw new BusinessException('Le facteur doit être un entier entre 2 et 10 000.');
        }

        return $factor;
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::of($name)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->toString();
        if ($base === '') {
            $base = 'mode';
        }
        $base = substr($base, 0, 36);
        $code = $base;
        $suffix = 2;

        while (ReferenceItem::query()->where('group', 'payment_method')->where('code', $code)->exists()) {
            $code = $base.'_'.$suffix;
            $suffix++;
        }

        return $code;
    }
}
