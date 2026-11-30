<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\User;
use App\Support\Money;
use App\Support\ReferenceNumber;
use Carbon\Carbon;
use Illuminate\Database\QueryException;

class ProductionService extends Service
{
    public function __construct(
        private readonly StockService $stock,
        private readonly ReferenceNumber $numbers,
    ) {}

    public function record(array $data, User $user): ProductionBatch
    {
        try {
            return $this->tx(function () use ($data, $user) {
                $key = $data['idempotency_key'] ?? null;
                if ($key) {
                    $existing = ProductionBatch::query()->where('idempotency_key', $key)->first();
                    if ($existing) {
                        return $existing;
                    }
                }

                $product = Product::query()->whereKey($data['product_id'])->lockForUpdate()->first();
                if (! $product || ! $product->is_active) {
                    throw new BusinessException('Choisissez un produit actif.');
                }

                $gross = (int) $data['gross_quantity'];
                $rejected = (int) ($data['rejected_quantity'] ?? 0);
                if ($gross < 1) {
                    throw new BusinessException('La quantité produite doit être supérieure à zéro.');
                }
                if ($rejected < 0 || $rejected > $gross) {
                    throw new BusinessException('La quantité rejetée ne peut pas dépasser la quantité produite.');
                }

                $reference = trim((string) ($data['reference'] ?? ''));
                if ($reference === '') {
                    $reference = $this->numbers->next('PROD');
                } elseif (ProductionBatch::query()->where('reference', $reference)->exists()) {
                    throw new BusinessException('Cette référence de production existe déjà.');
                }

                $cost = Money::optional($data['material_cost'] ?? null);
                if ($cost !== null && Money::lt($cost, '0')) {
                    throw new BusinessException('Le coût des intrants ne peut pas être négatif.');
                }

                $net = $gross - $rejected;
                $batch = ProductionBatch::query()->create([
                    'production_date' => Carbon::parse($data['production_date'])->toDateString(),
                    'product_id' => $product->id,
                    'reference' => $reference,
                    'gross_quantity' => $gross,
                    'rejected_quantity' => $rejected,
                    'net_quantity' => $net,
                    'material_cost' => $cost,
                    'notes' => $this->nullable($data['notes'] ?? null),
                    'status' => 'confirmed',
                    'recorded_by' => $user->id,
                    'confirmed_at' => now(),
                    'idempotency_key' => $key,
                ]);

                if ($net > 0) {
                    $this->stock->apply(
                        $product,
                        $net,
                        'production',
                        ProductionBatch::class,
                        $batch->id,
                        'Production '.$batch->reference,
                        $user->id,
                        Carbon::parse($batch->production_date)->startOfDay(),
                    );
                }

                return $batch->load('product', 'recorder');
            });
        } catch (QueryException $exception) {
            if (! empty($data['idempotency_key']) && $this->isUniqueViolation($exception)) {
                $existing = ProductionBatch::query()->where('idempotency_key', $data['idempotency_key'])->first();
                if ($existing) {
                    return $existing;
                }
            }

            throw $exception;
        }
    }

    public function reverse(ProductionBatch $batch, User $user, string $reason): ProductionBatch
    {
        return $this->tx(function () use ($batch, $user, $reason) {
            $batch = ProductionBatch::query()->whereKey($batch->id)->lockForUpdate()->firstOrFail();
            if ($batch->status !== 'confirmed') {
                throw new BusinessException('Cette production est déjà annulée.');
            }
            if (trim($reason) === '') {
                throw new BusinessException('Indiquez le motif d\'annulation.');
            }

            if ($batch->net_quantity > 0) {
                $product = Product::query()->whereKey($batch->product_id)->lockForUpdate()->firstOrFail();
                $this->stock->apply(
                    $product,
                    -1 * (int) $batch->net_quantity,
                    'production_reversal',
                    ProductionBatch::class,
                    $batch->id,
                    trim($reason),
                    $user->id,
                    now(),
                );
            }

            $batch->forceFill([
                'status' => 'reversed',
                'reversed_at' => now(),
                'reversed_by' => $user->id,
                'reversal_reason' => trim($reason),
            ])->save();

            return $batch;
        });
    }

    private function nullable(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
