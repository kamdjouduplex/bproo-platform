<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Customer;
use App\Support\Money;
use Carbon\Carbon;

class StatementService
{
    public function build(Customer $customer): array
    {
        $customer->load(['sales', 'payments.sale', 'adjustments']);

        $lines = [[
            'at' => $customer->opened_on?->copy()->startOfDay() ?? $customer->created_at,
            'sort' => 0,
            'label' => 'Solde d\'ouverture',
            'debit' => Money::round($customer->opening_balance),
            'credit' => Money::round('0'),
        ]];

        foreach ($customer->adjustments as $adjustment) {
            $amount = Money::round($adjustment->amount);
            $lines[] = [
                'at' => $adjustment->occurred_on->copy()->startOfDay(),
                'sort' => 1,
                'label' => 'Ajustement — '.$adjustment->reason,
                'debit' => Money::gt($amount, '0') ? $amount : Money::round('0'),
                'credit' => Money::lt($amount, '0') ? Money::mul($amount, '-1') : Money::round('0'),
            ];
        }

        foreach ($customer->sales as $sale) {
            $lines[] = [
                'at' => $sale->sold_at,
                'sort' => 2,
                'label' => $sale->status === 'confirmed' ? 'Vente '.$sale->number : 'Vente annulée '.$sale->number,
                'debit' => $sale->status === 'confirmed' ? Money::round($sale->total) : Money::round('0'),
                'credit' => Money::round('0'),
            ];
        }

        foreach ($customer->payments as $payment) {
            $target = $payment->sale ? ' ('.$payment->sale->number.')' : ' (solde d\'ouverture)';
            $lines[] = [
                'at' => $payment->paid_at,
                'sort' => 3,
                'label' => ($payment->status === 'confirmed' ? 'Encaissement ' : 'Encaissement annulé ').$payment->reference.$target,
                'debit' => Money::round('0'),
                'credit' => $payment->status === 'confirmed' ? Money::round($payment->amount) : Money::round('0'),
            ];
        }

        usort($lines, function (array $a, array $b): int {
            $left = $a['at'] instanceof Carbon ? $a['at'] : Carbon::parse($a['at']);
            $right = $b['at'] instanceof Carbon ? $b['at'] : Carbon::parse($b['at']);
            $byDate = $left->getTimestamp() <=> $right->getTimestamp();

            return $byDate !== 0 ? $byDate : ($a['sort'] <=> $b['sort']);
        });

        $running = Money::round('0');
        foreach ($lines as &$line) {
            $running = Money::sub(Money::add($running, $line['debit']), $line['credit']);
            $line['balance'] = $running;
            $line['date'] = ($line['at'] instanceof Carbon ? $line['at'] : Carbon::parse($line['at']))->format('d/m/Y H:i');
        }
        unset($line);

        return [
            'lines' => $lines,
            'closing' => $running,
        ];
    }
}
