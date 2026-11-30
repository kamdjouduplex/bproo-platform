<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Support\Money;
use App\Support\ReferenceNumber;
use Carbon\Carbon;
use Illuminate\Database\QueryException;

class SaleService extends Service
{
    public function __construct(
        private readonly StockService $stock,
        private readonly PaymentService $payments,
        private readonly ReferenceNumber $numbers,
    ) {}

    public function confirm(array $data, User $user): Sale
    {
        try {
            return $this->tx(function () use ($data, $user) {
                $key = $data['idempotency_key'] ?? null;
                if ($key) {
                    $existing = Sale::query()->where('idempotency_key', $key)->first();
                    if ($existing) {
                        return $existing->load('items', 'customer', 'payments');
                    }
                }

                $customer = Customer::query()->whereKey($data['customer_id'])->lockForUpdate()->first();
                if (! $customer || ! $customer->is_active) {
                    throw new BusinessException('Choisissez un client actif.');
                }

                $lines = array_values($data['lines'] ?? []);
                if ($lines === []) {
                    throw new BusinessException('Ajoutez au moins un produit.');
                }

                $productIds = collect($lines)->pluck('product_id')->map(fn ($id) => (int) $id)->unique()->sort()->values();
                $products = Product::query()
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $prepared = [];
                $subtotal = Money::of('0');
                $needed = [];

                foreach ($lines as $line) {
                    $product = $products->get((int) $line['product_id']);
                    if (! $product || ! $product->is_active) {
                        throw new BusinessException('Un des produits choisis est inactif ou introuvable.');
                    }

                    $unit = ProductUnit::query()
                        ->where('product_id', $product->id)
                        ->whereKey($line['product_unit_id'])
                        ->first();
                    if (! $unit) {
                        throw new BusinessException('Le conditionnement choisi ne correspond pas au produit.');
                    }

                    $quantity = (int) $line['quantity'];
                    if ($quantity < 1) {
                        throw new BusinessException('La quantité vendue doit être supérieure à zéro.');
                    }

                    $price = Money::round($line['unit_price']);
                    if (Money::lt($price, '0')) {
                        throw new BusinessException('Le prix unitaire ne peut pas être négatif.');
                    }

                    $factor = (int) $unit->factor;
                    $stockQuantity = $quantity * $factor;
                    $lineTotal = Money::mul($price, $quantity);
                    $subtotal = Money::of(Money::add($subtotal, $lineTotal));
                    $needed[$product->id] = ($needed[$product->id] ?? 0) + $stockQuantity;

                    $prepared[] = [
                        'product' => $product,
                        'unit' => $unit,
                        'quantity' => $quantity,
                        'factor' => $factor,
                        'stock_quantity' => $stockQuantity,
                        'unit_price' => $price,
                        'line_total' => $lineTotal,
                    ];
                }

                foreach ($needed as $productId => $quantity) {
                    $available = (int) $products[$productId]->stock_quantity;
                    if ($available < $quantity) {
                        throw new BusinessException('Stock insuffisant pour « '.$products[$productId]->name.' ». Disponible : '.$available.' '.$products[$productId]->unit.'.');
                    }
                }

                $discount = Money::optional($data['discount'] ?? null) ?? Money::round('0');
                if (Money::lt($discount, '0')) {
                    throw new BusinessException('La remise ne peut pas être négative.');
                }
                if (Money::gt($discount, $subtotal)) {
                    throw new BusinessException('La remise ne peut pas dépasser le total des lignes.');
                }
                if (Money::gt($discount, '0') && ! $user->canDiscount()) {
                    throw new BusinessException('Vous n\'êtes pas autorisé à accorder une remise.');
                }

                $total = Money::sub($subtotal, $discount);
                $paid = Money::optional($data['amount_paid'] ?? null) ?? Money::round('0');
                if (Money::lt($paid, '0')) {
                    throw new BusinessException('Le montant encaissé ne peut pas être négatif.');
                }
                if (Money::gt($paid, $total)) {
                    throw new BusinessException('Le montant encaissé ne peut pas dépasser le total de la vente.');
                }
                if ($customer->is_walk_in && ! Money::eq($paid, $total)) {
                    throw new BusinessException('Une vente au comptoir doit être payée intégralement.');
                }

                $soldAt = Carbon::parse($data['sold_at'] ?? now());
                $sale = Sale::query()->create([
                    'number' => $this->numbers->next('VTE'),
                    'sold_at' => $soldAt,
                    'customer_id' => $customer->id,
                    'subtotal' => Money::round((string) $subtotal),
                    'discount_amount' => $discount,
                    'total' => $total,
                    'amount_paid' => '0',
                    'balance' => $total,
                    'payment_status' => Money::eq($total, '0') ? 'paid' : 'unpaid',
                    'status' => 'confirmed',
                    'notes' => $this->nullable($data['notes'] ?? null),
                    'recorded_by' => $user->id,
                    'idempotency_key' => $key,
                ]);

                foreach ($prepared as $line) {
                    $item = SaleItem::query()->create([
                        'sale_id' => $sale->id,
                        'product_id' => $line['product']->id,
                        'product_unit_id' => $line['unit']->id,
                        'product_name' => $line['product']->name,
                        'unit_name' => $line['unit']->name,
                        'quantity' => $line['quantity'],
                        'factor' => $line['factor'],
                        'stock_quantity' => $line['stock_quantity'],
                        'unit_price' => $line['unit_price'],
                        'unit_cost' => $line['product']->production_cost,
                        'line_total' => $line['line_total'],
                    ]);

                    $this->stock->apply(
                        $line['product'],
                        -1 * $line['stock_quantity'],
                        'sale',
                        SaleItem::class,
                        $item->id,
                        'Vente '.$sale->number,
                        $user->id,
                        $soldAt,
                    );
                }

                if (Money::gt($paid, '0')) {
                    $method = (string) ($data['payment_method'] ?? '');
                    $this->payments->record([
                        'customer_id' => $customer->id,
                        'sale_id' => $sale->id,
                        'amount' => $paid,
                        'method' => $method,
                        'paid_at' => $soldAt,
                        'transaction_reference' => $data['transaction_reference'] ?? null,
                        'notes' => null,
                        'idempotency_key' => $key ? $key.'-pay' : null,
                    ], $user);
                } else {
                    $sale->syncPaymentStatus();
                }

                return $sale->load(['items', 'customer', 'payments']);
            });
        } catch (QueryException $exception) {
            if (! empty($data['idempotency_key']) && $this->isUniqueViolation($exception)) {
                $existing = Sale::query()->where('idempotency_key', $data['idempotency_key'])->first();
                if ($existing) {
                    return $existing->load('items', 'customer', 'payments');
                }
            }

            throw $exception;
        }
    }

    public function reverse(Sale $sale, User $user, string $reason): Sale
    {
        return $this->tx(function () use ($sale, $user, $reason) {
            $sale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if ($sale->status !== 'confirmed') {
                throw new BusinessException('Cette vente est déjà annulée.');
            }
            if (trim($reason) === '') {
                throw new BusinessException('Indiquez le motif d\'annulation.');
            }

            $items = $sale->items()->get();
            $productIds = $items->pluck('product_id')->unique()->sort()->values();
            $products = Product::query()->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($items as $item) {
                $this->stock->apply(
                    $products[$item->product_id],
                    (int) $item->stock_quantity,
                    'sale_reversal',
                    SaleItem::class,
                    $item->id,
                    trim($reason),
                    $user->id,
                    now(),
                );
            }

            $payments = $sale->payments()->where('status', 'confirmed')->lockForUpdate()->get();
            foreach ($payments as $payment) {
                $payment->forceFill([
                    'status' => 'reversed',
                    'reversed_at' => now(),
                    'reversal_reason' => 'Annulation de la vente '.$sale->number,
                ])->save();
            }

            $sale->forceFill([
                'status' => 'reversed',
                'reversed_at' => now(),
                'reversed_by' => $user->id,
                'reversal_reason' => trim($reason),
            ])->save();
            $sale->syncPaymentStatus();

            return $sale->fresh(['items', 'customer', 'payments']);
        });
    }

    private function nullable(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
