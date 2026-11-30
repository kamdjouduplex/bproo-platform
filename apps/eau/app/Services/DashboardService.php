<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Support\Money;
use App\Support\Period;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function summarize(Period $period): array
    {
        $start = $period->start;
        $end = $period->end;
        $from = $start->toDateString();
        $to = $end->toDateString();

        $production = ProductionBatch::query()
            ->confirmed()
            ->whereDate('production_date', '>=', $from)
            ->whereDate('production_date', '<=', $to)
            ->selectRaw('COALESCE(SUM(gross_quantity), 0) as gross, COALESCE(SUM(rejected_quantity), 0) as rejected, COALESCE(SUM(net_quantity), 0) as net')
            ->first();

        $salesAmount = Money::fromDatabase(
            Sale::query()->confirmed()->whereBetween('sold_at', [$this->stamp($start), $this->stamp($end)])->sum('total')
        );

        $unitsSold = (int) SaleItem::query()
            ->whereHas('sale', fn ($query) => $query->confirmed()->whereBetween('sold_at', [$this->stamp($start), $this->stamp($end)]))
            ->sum('stock_quantity');

        $payments = Money::fromDatabase(
            Payment::query()->confirmed()->whereBetween('paid_at', [$this->stamp($start), $this->stamp($end)])->sum('amount')
        );

        $expenses = Expense::query()->confirmed()
            ->whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to);
        $expensesAmount = Money::fromDatabase((clone $expenses)->sum('amount'));
        $expensesPaid = Money::fromDatabase((clone $expenses)->where('is_paid', true)->sum('amount'));

        $stock = Product::query()->orderBy('name')->get();

        return [
            'production_gross' => (int) $production->gross,
            'production_rejected' => (int) $production->rejected,
            'production_net' => (int) $production->net,
            'sales_amount' => $salesAmount,
            'units_sold' => $unitsSold,
            'payments_amount' => $payments,
            'expenses_amount' => $expensesAmount,
            'expenses_paid' => $expensesPaid,
            'outstanding' => $this->outstanding(),
            'stock' => $stock,
            'low_stock' => $stock->filter(fn (Product $product) => $product->isLowStock())->values(),
            'series' => $this->series($period),
        ];
    }

    public function outstanding(): string
    {
        $row = DB::table('customers as c')
            ->where('c.is_walk_in', false)
            ->selectRaw(<<<'SQL'
                COALESCE(SUM(
                c.opening_balance
                + COALESCE((SELECT SUM(a.amount) FROM customer_adjustments a WHERE a.customer_id = c.id), 0)
                + COALESCE((SELECT SUM(s.total) FROM sales s WHERE s.customer_id = c.id AND s.status = 'confirmed'), 0)
                - COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.customer_id = c.id AND p.status = 'confirmed'), 0)
                ), 0) AS total
            SQL)
            ->first();

        return Money::fromDatabase($row->total ?? 0);
    }

    private function series(Period $period): array
    {
        $sales = Sale::query()->confirmed()
            ->whereBetween('sold_at', [$this->stamp($period->start), $this->stamp($period->end)])
            ->selectRaw('date(sold_at) as day, SUM(total) as total')
            ->groupByRaw('date(sold_at)')
            ->pluck('total', 'day');

        $payments = Payment::query()->confirmed()
            ->whereBetween('paid_at', [$this->stamp($period->start), $this->stamp($period->end)])
            ->selectRaw('date(paid_at) as day, SUM(amount) as total')
            ->groupByRaw('date(paid_at)')
            ->pluck('total', 'day');

        $production = ProductionBatch::query()->confirmed()
            ->whereDate('production_date', '>=', $period->start->toDateString())
            ->whereDate('production_date', '<=', $period->end->toDateString())
            ->selectRaw('date(production_date) as day, SUM(net_quantity) as total')
            ->groupByRaw('date(production_date)')
            ->pluck('total', 'day');

        $points = [];
        $max = 0.0;
        $cursor = $period->start->copy()->startOfDay();
        $last = $period->end->copy()->startOfDay();

        while ($cursor->lte($last)) {
            $key = $cursor->toDateString();
            $saleValue = (float) Money::fromDatabase($sales[$key] ?? 0);
            $paymentValue = (float) Money::fromDatabase($payments[$key] ?? 0);
            $max = max($max, $saleValue, $paymentValue);
            $points[] = [
                'label' => $cursor->translatedFormat('d M'),
                'sales' => Money::fromDatabase($sales[$key] ?? 0),
                'payments' => Money::fromDatabase($payments[$key] ?? 0),
                'production' => (int) ($production[$key] ?? 0),
            ];
            $cursor->addDay();
        }

        foreach ($points as &$point) {
            $point['sales_height'] = $max > 0 ? (int) round(((float) $point['sales'] / $max) * 100) : 0;
            $point['payments_height'] = $max > 0 ? (int) round(((float) $point['payments'] / $max) * 100) : 0;
        }
        unset($point);

        return $points;
    }

    private function stamp(Carbon $moment): string
    {
        return $moment->format('Y-m-d H:i:s');
    }
}
