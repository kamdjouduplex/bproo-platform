<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class StockService extends Service
{
    public function acquire(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA busy_timeout = 5000');
        }

        $updated = DB::table('stock_locks')->where('id', 1)->update([
            'token' => (string) Str::uuid(),
            'updated_at' => now(),
        ]);

        if ($updated !== 1) {
            throw new BusinessException('Le verrou de stock est absent. Relancez les migrations.');
        }
    }

    public function apply(
        Product $product,
        int $quantity,
        string $type,
        ?string $referenceType,
        ?int $referenceId,
        ?string $reason,
        int $userId,
        ?DateTimeInterface $occurredAt = null,
        ?string $idempotencyKey = null,
    ): StockMovement {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Le stock doit être modifié dans une transaction.');
        }

        if ($idempotencyKey) {
            $existing = StockMovement::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        if ($referenceType !== null && $referenceId !== null) {
            $existing = StockMovement::query()
                ->where('type', $type)
                ->where('reference_type', $referenceType)
                ->where('reference_id', $referenceId)
                ->first();

            if ($existing) {
                if ((int) $existing->quantity !== $quantity) {
                    throw new BusinessException('Un mouvement de stock existe déjà pour cette opération.');
                }

                return $existing;
            }
        }

        if ($type === 'adjustment' && trim((string) $reason) === '') {
            throw new BusinessException('Un ajustement de stock exige un motif.');
        }

        $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
        $before = (int) $locked->stock_quantity;
        $after = $before + $quantity;

        if ($after < 0) {
            throw new BusinessException('Stock insuffisant pour « '.$locked->name.' ». Disponible : '.$before.' '.$locked->unit.'.');
        }

        $movement = StockMovement::query()->create([
            'occurred_at' => $occurredAt ?? now(),
            'product_id' => $locked->id,
            'quantity' => $quantity,
            'type' => $type,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
            'recorded_by' => $userId,
            'quantity_before' => $before,
            'quantity_after' => $after,
            'idempotency_key' => $idempotencyKey,
        ]);

        $locked->stock_quantity = $after;
        $locked->save();
        $product->stock_quantity = $after;

        return $movement;
    }

    public function opening(Product $product, int $quantity, ?string $reason, User $user, ?string $key, DateTimeInterface $occurredAt): StockMovement
    {
        return $this->tx(function () use ($product, $quantity, $reason, $user, $key, $occurredAt) {
            if ($key) {
                $existing = StockMovement::query()->where('idempotency_key', $key)->first();
                if ($existing) {
                    return $existing;
                }
            }

            if ($quantity <= 0) {
                throw new BusinessException('Le stock initial doit être supérieur à zéro.');
            }

            if (StockMovement::query()->where('product_id', $product->id)->where('type', 'opening')->exists()) {
                throw new BusinessException('Un stock initial existe déjà pour ce produit. Passez par un ajustement.');
            }

            return $this->apply(
                $product,
                $quantity,
                'opening',
                Product::class,
                $product->id,
                $reason ?: 'Stock initial',
                $user->id,
                $occurredAt,
                $key,
            );
        });
    }

    public function adjust(Product $product, int $quantity, string $reason, User $user, ?string $key, DateTimeInterface $occurredAt): StockMovement
    {
        return $this->tx(function () use ($product, $quantity, $reason, $user, $key, $occurredAt) {
            if ($quantity === 0) {
                throw new BusinessException('La quantité d\'ajustement ne peut pas être nulle.');
            }

            if (trim($reason) === '') {
                throw new BusinessException('Un ajustement de stock exige un motif.');
            }

            return $this->apply(
                $product,
                $quantity,
                'adjustment',
                null,
                null,
                $reason,
                $user->id,
                $occurredAt,
                $key,
            );
        });
    }
}
