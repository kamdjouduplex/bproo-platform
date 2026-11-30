<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function __construct(private readonly DashboardService $dashboard) {}

    public function sales(Carbon $from, Carbon $to): array
    {
        [$start, $end] = $this->bounds($from, $to);
        $sales = Sale::query()->confirmed()->whereBetween('sold_at', [$start, $end]);

        $byStatus = (clone $sales)
            ->select('payment_status', DB::raw('COUNT(*) as count'), DB::raw('SUM(total) as total'))
            ->groupBy('payment_status')
            ->get()
            ->map(fn ($row) => [
                'status' => (string) config('eau.payment_statuses.'.$row->payment_status, $row->payment_status),
                'count' => (int) $row->count,
                'total' => Money::fromDatabase($row->total),
            ]);

        $byProduct = SaleItem::query()
            ->select('product_name', DB::raw('SUM(stock_quantity) as units'), DB::raw('SUM(line_total) as total'))
            ->whereHas('sale', fn ($query) => $query->confirmed()->whereBetween('sold_at', [$start, $end]))
            ->groupBy('product_name')
            ->orderBy('product_name')
            ->get()
            ->map(fn ($row) => [
                'product' => $row->product_name,
                'units' => (int) $row->units,
                'total' => Money::fromDatabase($row->total),
            ]);

        $byCustomer = Sale::query()->confirmed()
            ->join('customers', 'customers.id', '=', 'sales.customer_id')
            ->whereBetween('sold_at', [$start, $end])
            ->select('customers.name', DB::raw('COUNT(sales.id) as count'), DB::raw('SUM(sales.total) as total'))
            ->groupBy('customers.name')
            ->orderBy('customers.name')
            ->get()
            ->map(fn ($row) => [
                'customer' => $row->name,
                'count' => (int) $row->count,
                'total' => Money::fromDatabase($row->total),
            ]);

        return [
            'total' => Money::fromDatabase((clone $sales)->sum('total')),
            'count' => (clone $sales)->count(),
            'by_status' => $byStatus,
            'by_product' => $byProduct,
            'by_customer' => $byCustomer,
            'rows' => Sale::query()->confirmed()->with('customer')->whereBetween('sold_at', [$start, $end])->orderBy('sold_at')->get(),
        ];
    }

    public function production(Carbon $from, Carbon $to): array
    {
        $query = ProductionBatch::query()->confirmed()
            ->whereDate('production_date', '>=', $from->toDateString())
            ->whereDate('production_date', '<=', $to->toDateString());

        $byProduct = (clone $query)
            ->join('products', 'products.id', '=', 'production_batches.product_id')
            ->select(
                'products.name',
                DB::raw('SUM(gross_quantity) as gross'),
                DB::raw('SUM(rejected_quantity) as rejected'),
                DB::raw('SUM(net_quantity) as net'),
            )
            ->groupBy('products.name')
            ->orderBy('products.name')
            ->get();

        return [
            'gross' => (int) (clone $query)->sum('gross_quantity'),
            'rejected' => (int) (clone $query)->sum('rejected_quantity'),
            'net' => (int) (clone $query)->sum('net_quantity'),
            'by_product' => $byProduct,
            'rows' => (clone $query)->with('product')->orderBy('production_date')->get(),
        ];
    }

    public function stock(Carbon $from, Carbon $to): array
    {
        [$start, $end] = $this->bounds($from, $to);

        return [
            'products' => Product::query()->orderBy('name')->get(),
            'low' => Product::query()->where('is_active', true)->whereColumn('stock_quantity', '<=', 'min_stock')->orderBy('name')->get(),
            'adjustments' => StockMovement::query()
                ->with('product', 'recorder')
                ->where('type', 'adjustment')
                ->whereBetween('occurred_at', [$start, $end])
                ->orderBy('occurred_at')
                ->get(),
            'movements' => StockMovement::query()
                ->with('product', 'recorder')
                ->whereBetween('occurred_at', [$start, $end])
                ->orderByDesc('occurred_at')
                ->limit(500)
                ->get(),
        ];
    }

    public function finance(Carbon $from, Carbon $to): array
    {
        [$start, $end] = $this->bounds($from, $to);
        $sales = Money::fromDatabase(
            Sale::query()->confirmed()->whereBetween('sold_at', [$start, $end])->sum('total')
        );
        $payments = Money::fromDatabase(
            Payment::query()->confirmed()->whereBetween('paid_at', [$start, $end])->sum('amount')
        );
        $expenses = Expense::query()->confirmed()
            ->whereDate('expense_date', '>=', $from->toDateString())
            ->whereDate('expense_date', '<=', $to->toDateString());
        $recorded = Money::fromDatabase((clone $expenses)->sum('amount'));
        $paid = Money::fromDatabase((clone $expenses)->where('is_paid', true)->sum('amount'));

        $items = SaleItem::query()
            ->whereHas('sale', fn ($query) => $query->confirmed()->whereBetween('sold_at', [$start, $end]))
            ->get();

        $missingCost = $items->contains(fn (SaleItem $item) => $item->unit_cost === null);
        $cogs = Money::round('0');
        if (! $missingCost) {
            foreach ($items as $item) {
                $cogs = Money::add($cogs, Money::mul($item->unit_cost, $item->stock_quantity));
            }
        }

        return [
            'sales' => $sales,
            'payments' => $payments,
            'outstanding' => $this->dashboard->outstanding(),
            'expenses' => $recorded,
            'expenses_paid' => $paid,
            'margin' => $missingCost ? null : Money::sub($sales, $cogs),
            'cogs' => $missingCost ? null : $cogs,
        ];
    }

    private function bounds(Carbon $from, Carbon $to): array
    {
        return [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')];
    }
}
