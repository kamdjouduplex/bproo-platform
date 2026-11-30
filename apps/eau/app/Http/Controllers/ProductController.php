<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ReferenceItem;
use App\Models\SaleItem;
use App\Services\ProductService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $products = Product::query()
            ->with('units')
            ->when(! $request->boolean('tous'), fn ($query) => $query->where('is_active', true))
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('sku', 'like', $term)
                        ->orWhere('packaging_format', 'like', $term)
                        ->orWhere('volume', 'like', $term);
                });
            })
            ->when($request->string('stock')->toString() === 'alerte', function ($query) {
                $query->where('is_active', true)->whereColumn('stock_quantity', '<=', 'min_stock');
            })
            ->orderBy('name')
            ->get();

        $products->each(function (Product $product) {
            $product->units->each(fn ($unit) => $unit->setRelation('product', $product));
        });

        $stockValue = Money::round('0');
        foreach ($products as $product) {
            $stockValue = Money::add($stockValue, $product->stockValue());
        }

        return view('products.index', [
            'products' => $products,
            'showAll' => $request->boolean('tous'),
            'search' => $search,
            'stockValue' => $stockValue,
            'alertCount' => $products->filter(fn (Product $product) => $product->isLowStock())->count(),
        ]);
    }

    public function show(Request $request, Product $product): View
    {
        $product->load('units');
        $product->units->each(fn ($unit) => $unit->setRelation('product', $product));

        $saleItems = $request->user()->canAccess('sales')
            ? SaleItem::query()->where('product_id', $product->id)->with('sale.customer')->latest('id')->limit(8)->get()
            : collect();

        return view('products.show', [
            'product' => $product,
            'movements' => $product->movements()->latest('occurred_at')->latest('id')->limit(8)->get(),
            'saleItems' => $saleItems,
        ]);
    }

    public function create(): View
    {
        return view('products.form', $this->formData(new Product(['is_active' => true, 'min_stock' => 0])));
    }

    public function store(Request $request, ProductService $products): RedirectResponse
    {
        $product = $products->create($this->validated($request), $request->user());

        return redirect()->route('products.index')->with('success', $product->wasRecentlyCreated
            ? 'Produit « '.$product->name.' » enregistré.'
            : 'Ce produit avait déjà été enregistré.');
    }

    public function edit(Product $product): View
    {
        $product->load('units');

        return view('products.form', $this->formData($product));
    }

    public function update(Request $request, Product $product, ProductService $products): RedirectResponse
    {
        $products->update($product, $this->validated($request, $product));

        return redirect()->route('products.index')->with('success', 'Produit mis à jour.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($product?->id)],
            'packaging_format' => ['required', 'string', 'max:80'],
            'volume' => ['nullable', 'string', 'max:40'],
            'unit' => ['required', 'string', 'max:40'],
            'selling_price' => ['required', 'string', 'max:20'],
            'production_cost' => ['nullable', 'string', 'max:20'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'opening_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'packagings' => ['nullable', 'array'],
            'packagings.*.selected' => ['nullable'],
            'packagings.*.price' => ['nullable', 'string', 'max:20'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function formData(Product $product): array
    {
        $product->loadMissing('units');
        $attached = $product->units->pluck('reference_item_id')->filter()->all();

        return [
            'product' => $product,
            'formats' => ReferenceItem::choices('packaging_format', $product->packaging_format),
            'stockUnits' => ReferenceItem::choices('unit', $product->unit),
            'salePackagings' => ReferenceItem::choices('sale_packaging', null, $attached),
        ];
    }
}
