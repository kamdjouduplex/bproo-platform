<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\SaleService;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $sales = $this->filteredSales($request);
        $confirmed = (clone $sales)->where('status', 'confirmed');

        return view('sales.index', [
            'sales' => $sales->orderByDesc('sold_at')->orderByDesc('id')->paginate(20)->withQueryString(),
            'summary' => [
                'confirmed' => (clone $confirmed)->count(),
                'reversed' => (clone $sales)->where('status', 'reversed')->count(),
                'total' => Money::fromDatabase((clone $confirmed)->sum('total')),
                'paid' => Money::fromDatabase((clone $confirmed)->sum('amount_paid')),
                'balance' => Money::fromDatabase((clone $confirmed)->sum('balance')),
            ],
            'customers' => Customer::query()->orderBy('name')->get(),
            'products' => Product::query()->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $products = Product::query()->where('is_active', true)->with('units')->orderBy('name')->get();
        $catalog = $products->map(function (Product $product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'stock' => $product->stock_quantity,
                'unit' => $product->unit,
                'units' => $product->units->map(function (ProductUnit $unit) use ($product) {
                    $unit->setRelation('product', $product);

                    return [
                        'id' => $unit->id,
                        'name' => $unit->name,
                        'factor' => $unit->factor,
                        'price' => $unit->resolvedPrice(),
                    ];
                })->values(),
            ];
        })->values();

        return view('sales.form', [
            'customers' => Customer::query()->where('is_active', true)->orderByDesc('is_walk_in')->orderBy('name')->get(),
            'catalog' => $catalog,
            'canDiscount' => auth()->user()->canDiscount(),
            'selectedProduct' => $request->integer('produit'),
        ]);
    }

    private function filteredSales(Request $request): Builder
    {
        $document = $request->string('etat')->toString();
        $payment = $request->string('statut')->toString();

        return Sale::query()
            ->with('customer')
            ->when($request->filled('du'), fn ($query) => $query->whereDate('sold_at', '>=', $request->date('du')))
            ->when($request->filled('au'), fn ($query) => $query->whereDate('sold_at', '<=', $request->date('au')))
            ->when($request->integer('client'), fn ($query, $id) => $query->where('customer_id', $id))
            ->when(in_array($document, ['confirmed', 'reversed'], true), fn ($query) => $query->where('status', $document))
            ->when(array_key_exists($payment, config('eau.payment_statuses')), function ($query) use ($payment) {
                $query->where('payment_status', $payment)->where('status', 'confirmed');
            })
            ->when($request->filled('numero'), function ($query) use ($request) {
                $term = '%'.addcslashes(trim($request->string('numero')->toString()), '%_\\').'%';
                $query->where('number', 'like', $term);
            })
            ->when($request->integer('produit'), function ($query, $id) {
                $query->whereHas('items', fn ($items) => $items->where('product_id', $id));
            });
    }

    public function store(Request $request, SaleService $sales): RedirectResponse
    {
        $data = $request->validate([
            'sold_at' => ['required', 'date'],
            'customer_id' => ['required', 'exists:customers,id'],
            'discount' => ['nullable', 'string', 'max:20'],
            'amount_paid' => ['nullable', 'string', 'max:20'],
            'payment_method' => ['nullable', 'string'],
            'transaction_reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['required', 'string', 'max:64'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer'],
            'lines.*.product_unit_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'lines.*.unit_price' => ['required', 'string', 'max:20'],
        ]);

        $sale = $sales->confirm($data, $request->user());

        return redirect()->route('sales.show', $sale)->with('success', $sale->wasRecentlyCreated
            ? 'Vente '.$sale->number.' enregistrée.'
            : 'Cette vente avait déjà été enregistrée.');
    }

    public function show(Sale $sale): View
    {
        $sale->load('items', 'customer', 'payments.recorder', 'recorder');

        return view('sales.show', ['sale' => $sale]);
    }

    public function reverse(Request $request, Sale $sale, SaleService $sales): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $sales->reverse($sale, $request->user(), $data['reason']);

        return redirect()->route('sales.show', $sale)->with('success', 'Vente annulée. Le stock et les encaissements liés ont été rétablis.');
    }

    public function receipt(Sale $sale): View
    {
        $sale->load('items', 'customer', 'payments', 'recorder');

        return view('sales.receipt', [
            'sale' => $sale,
            'company' => Setting::get('company_name', config('app.name')),
            'phone' => Setting::get('phone'),
            'address' => Setting::get('address'),
            'footer' => Setting::get('receipt_footer'),
        ]);
    }
}
