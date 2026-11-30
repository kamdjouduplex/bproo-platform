<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\ReferenceItem;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\QueryException;

class ExpenseService extends Service
{
    public function record(array $data, User $user): Expense
    {
        try {
            return $this->tx(function () use ($data, $user) {
                $key = $data['idempotency_key'] ?? null;
                if ($key) {
                    $existing = Expense::query()->where('idempotency_key', $key)->first();
                    if ($existing) {
                        return $existing;
                    }
                }

                $amount = Money::round($data['amount']);
                if (! Money::gt($amount, '0')) {
                    throw new BusinessException('Le montant de la dépense doit être supérieur à zéro.');
                }

                $category = ExpenseCategory::query()->where('is_active', true)->find($data['category_id']);
                if (! $category) {
                    throw new BusinessException('Choisissez une catégorie de dépense.');
                }

                $method = $data['payment_method'] ?? null;
                if ($method && ! array_key_exists($method, ReferenceItem::paymentMethods())) {
                    throw new BusinessException('Mode de paiement invalide.');
                }

                return Expense::query()->create([
                    'expense_date' => $data['expense_date'],
                    'category_id' => $category->id,
                    'description' => trim($data['description']),
                    'amount' => $amount,
                    'payment_method' => $method ?: null,
                    'payee' => $this->nullable($data['payee'] ?? null),
                    'reference' => $this->nullable($data['reference'] ?? null),
                    'is_paid' => (bool) ($data['is_paid'] ?? false),
                    'notes' => $this->nullable($data['notes'] ?? null),
                    'status' => 'confirmed',
                    'recorded_by' => $user->id,
                    'idempotency_key' => $key,
                ]);
            });
        } catch (QueryException $exception) {
            if (! empty($data['idempotency_key']) && $this->isUniqueViolation($exception)) {
                $existing = Expense::query()->where('idempotency_key', $data['idempotency_key'])->first();
                if ($existing) {
                    return $existing;
                }
            }

            throw $exception;
        }
    }

    public function reverse(Expense $expense, User $user, string $reason): Expense
    {
        return $this->tx(function () use ($expense, $user, $reason) {
            $expense = Expense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();
            if ($expense->status !== 'confirmed') {
                throw new BusinessException('Cette dépense est déjà annulée.');
            }
            if (trim($reason) === '') {
                throw new BusinessException('Indiquez le motif d\'annulation.');
            }

            $expense->forceFill([
                'status' => 'reversed',
                'reversed_at' => now(),
                'reversed_by' => $user->id,
                'reversal_reason' => trim($reason),
            ])->save();

            return $expense;
        });
    }

    public function addCategory(string $name): ExpenseCategory
    {
        $name = trim($name);
        if ($name === '') {
            throw new BusinessException('Le nom de la catégorie est obligatoire.');
        }

        $existing = ExpenseCategory::query()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first();
        if ($existing) {
            if (! $existing->is_active) {
                $existing->update(['is_active' => true]);
            }

            return $existing;
        }

        return ExpenseCategory::query()->create(['name' => $name, 'is_active' => true]);
    }

    public function updateCategory(ExpenseCategory $category, string $name, bool $active): ExpenseCategory
    {
        $name = trim($name);
        if ($name === '') {
            throw new BusinessException('Le nom de la catégorie est obligatoire.');
        }

        $taken = ExpenseCategory::query()
            ->where('id', '!=', $category->id)
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->exists();
        if ($taken) {
            throw new BusinessException('« '.$name.' » existe déjà.');
        }

        $category->fill(['name' => $name, 'is_active' => $active])->save();

        return $category;
    }

    public function deleteCategory(ExpenseCategory $category): void
    {
        if ($category->expenses()->exists()) {
            throw new BusinessException('« '.$category->name.' » est déjà utilisée. Désactivez-la pour qu\'elle ne soit plus proposée.');
        }

        $category->delete();
    }

    private function nullable(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
