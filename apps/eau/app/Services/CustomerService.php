<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\CustomerAdjustment;
use App\Models\User;
use App\Support\Money;
use Carbon\Carbon;

class CustomerService extends Service
{
    public function adjust(Customer $customer, array $data, User $user): CustomerAdjustment
    {
        return $this->tx(function () use ($customer, $data, $user) {
            $customer = Customer::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();
            if ($customer->is_walk_in) {
                throw new BusinessException('Le client comptant ne porte pas de solde.');
            }

            $key = $data['idempotency_key'] ?? null;
            if ($key) {
                $existing = CustomerAdjustment::query()->where('idempotency_key', $key)->first();
                if ($existing) {
                    return $existing;
                }
            }

            $amount = Money::round($data['amount']);
            if (Money::eq($amount, '0')) {
                throw new BusinessException('Le montant de l\'ajustement ne peut pas être nul.');
            }
            if (trim((string) ($data['reason'] ?? '')) === '') {
                throw new BusinessException('Un ajustement de solde exige un motif.');
            }

            $next = Money::add($customer->balance(), $amount);
            if (Money::lt($next, '0')) {
                throw new BusinessException('Cet ajustement rendrait le solde négatif. Les avoirs clients ne sont pas gérés.');
            }

            return CustomerAdjustment::query()->create([
                'customer_id' => $customer->id,
                'occurred_on' => Carbon::parse($data['occurred_on'] ?? now())->toDateString(),
                'amount' => $amount,
                'reason' => trim($data['reason']),
                'recorded_by' => $user->id,
                'idempotency_key' => $key,
            ]);
        });
    }
}
