<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductionBatch;
use App\Services\ProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductionController extends Controller
{
    public function index(Request $request): View
    {
        $batches = ProductionBatch::query()
            ->with('product', 'recorder')
            ->when($request->filled('du'), fn ($query) => $query->whereDate('production_date', '>=', $request->date('du')))
            ->when($request->filled('au'), fn ($query) => $query->whereDate('production_date', '<=', $request->date('au')))
            ->when($request->integer('produit'), fn ($query, $id) => $query->where('product_id', $id))
            ->orderByDesc('production_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('production.index', [
            'batches' => $batches,
            'products' => Product::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('production.form', [
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, ProductionService $production): RedirectResponse
    {
        $data = $request->validate([
            'production_date' => ['required', 'date'],
            'product_id' => ['required', 'exists:products,id'],
            'reference' => ['nullable', 'string', 'max:40'],
            'gross_quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'rejected_quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'material_cost' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ]);

        $batch = $production->record($data, $request->user());

        return redirect()->route('production.show', $batch)->with('success', $batch->wasRecentlyCreated
            ? 'Production '.$batch->reference.' enregistrée. Stock augmenté de '.$batch->net_quantity.'.'
            : 'Cette production avait déjà été enregistrée.');
    }

    public function show(ProductionBatch $batch): View
    {
        $batch->load('product', 'recorder');

        return view('production.show', ['batch' => $batch]);
    }

    public function reverse(Request $request, ProductionBatch $batch, ProductionService $production): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $production->reverse($batch, $request->user(), $data['reason']);

        return redirect()->route('production.show', $batch)->with('success', 'Production annulée. Le stock a été rétabli.');
    }
}
