<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\ReferenceItem;
use App\Models\Sale;
use App\Models\User;
use App\Support\Money;
use App\Support\ReferenceNumber;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PaymentService extends Service
{
    public function __construct(private readonly ReferenceNumber $numbers) {}

    public function record(array $data, User $user): Collection
    {
        try {
            return $this->tx(function () use ($data, $user) {
                $key = $data['idempotency_key'] ?? null;
                if ($key) {
                    $existing = Payment::query()->where('idempotency_key', $key)->first();
                    if ($existing) {
                        return Payment::query()->where('batch_key', $existing->batch_key)->orderBy('id')->get();
                    }
                }

                $customer = Customer::query()->whereKey($data['customer_id'])->lockForUpdate()->first();
                if (! $customer || ! $customer->is_active) {
                    throw new BusinessException('Choisissez un client actif.');
                }
                if ($customer->is_walk_in && empty($data['sale_id'])) {
                    throw new BusinessException('Le client comptant ne porte pas de solde. Encaissez la vente au moment de la saisie.');
                }

                $amount = Money::round($data['amount']);
                if (! Money::gt($amount, '0')) {
                    throw new BusinessException('Le montant du paiement doit être supérieur à zéro.');
                }

                $method = (string) ($data['method'] ?? '');
                if (! array_key_exists($method, ReferenceItem::paymentMethods())) {
                    throw new BusinessException('Choisissez un mode de paiement.');
                }

                if (Money::gt($amount, $customer->balance())) {
                    throw new BusinessException('Le montant dépasse le solde dû par le client.');
                }

                $paidAt = Carbon::parse($data['paid_at'] ?? now());
                $batch = (string) Str::uuid();
                $created = collect();

                if (! empty($data['sale_id'])) {
                    $sale = Sale::query()->whereKey($data['sale_id'])->lockForUpdate()->first();
                    if (! $sale || $sale->customer_id !== $customer->id) {
                        throw new BusinessException('Cette vente n\'appartient pas au client choisi.');
                    }
                    if ($sale->status !== 'confirmed') {
                        throw new BusinessException('Impossible d\'encaisser une vente annulée.');
                    }
                    if (Money::gt($amount, $sale->remaining())) {
                        throw new BusinessException('Le montant dépasse le reste à payer de cette vente.');
                    }

                    $created->push($this->store($customer, $sale, $amount, '0', $method, $paidAt, $data, $user, $batch, $key));
                    $sale->syncPaymentStatus();

                    return $created;
                }

                $left = Money::of($amount);
                $sales = Sale::query()
                    ->where('customer_id', $customer->id)
                    ->where('status', 'confirmed')
                    ->orderBy('sold_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $first = true;
                foreach ($sales as $sale) {
                    if (! Money::gt($left, '0')) {
                        break;
                    }
                    $remaining = Money::of($sale->remaining());
                    if (! Money::gt($remaining, '0')) {
                        continue;
                    }
                    $slice = Money::gt($left, $remaining) ? (string) $remaining : (string) $left;
                    $slice = Money::round($slice);
                    $created->push($this->store(
                        $customer,
                        $sale,
                        $slice,
                        '0',
                        $method,
                        $paidAt,
                        $data,
                        $user,
                        $batch,
                        $first ? $key : null,
                    ));
                    $sale->syncPaymentStatus();
                    $left = Money::of(Money::sub($left, $slice));
                    $first = false;
                }

                if (Money::gt($left, '0')) {
                    $opening = Money::of($customer->openingRemainder());
                    if (Money::gt($left, $opening)) {
                        throw new BusinessException('Le montant dépasse le solde dû par le client.');
                    }
                    $created->push($this->store(
                        $customer,
                        null,
                        Money::round((string) $left),
                        Money::round((string) $left),
                        $method,
                        $paidAt,
                        $data,
                        $user,
                        $batch,
                        $first ? $key : null,
                    ));
                }

                if ($created->isEmpty()) {
                    throw new BusinessException('Aucun solde à encaisser pour ce client.');
                }

                return $created;
            });
        } catch (QueryException $exception) {
            if (! empty($data['idempotency_key']) && $this->isUniqueViolation($exception)) {
                $existing = Payment::query()->where('idempotency_key', $data['idempotency_key'])->first();
                if ($existing) {
                    return Payment::query()->where('batch_key', $existing->batch_key)->orderBy('id')->get();
                }
            }

            throw $exception;
        }
    }

    private function store(
        Customer $customer,
        ?Sale $sale,
        string $amount,
        string $appliedToOpening,
        string $method,
        Carbon $paidAt,
        array $data,
        User $user,
        string $batch,
        ?string $key,
    ): Payment {
        return Payment::query()->create([
            'reference' => $this->numbers->next('PAY'),
            'batch_key' => $batch,
            'paid_at' => $paidAt,
            'customer_id' => $customer->id,
            'sale_id' => $sale?->id,
            'amount' => $amount,
            'applied_to_opening' => $appliedToOpening,
            'method' => $method,
            'transaction_reference' => $this->nullable($data['transaction_reference'] ?? null),
            'notes' => $this->nullable($data['notes'] ?? null),
            'status' => 'confirmed',
            'recorded_by' => $user->id,
            'idempotency_key' => $key,
        ]);
    }

    private function nullable(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
