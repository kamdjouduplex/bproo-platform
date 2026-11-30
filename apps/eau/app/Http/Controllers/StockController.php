<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{
    public function index(Request $request): View
    {
        $movements = StockMovement::query()
            ->with('product', 'recorder')
            ->when($request->integer('produit'), fn ($query, $id) => $query->where('product_id', $id))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->string('type')))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('stock.index', [
            'products' => Product::query()->orderBy('name')->get(),
            'movements' => $movements,
        ]);
    }

    public function openingForm(): View
    {
        return view('stock.opening', [
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function opening(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reason' => ['nullable', 'string', 'max:255'],
            'occurred_on' => ['required', 'date'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ]);

        $product = Product::query()->findOrFail($data['product_id']);
        $stock->opening(
            $product,
            (int) $data['quantity'],
            $data['reason'] ?? null,
            $request->user(),
            $data['idempotency_key'],
            Carbon::parse($data['occurred_on'])->startOfDay(),
        );

        return redirect()->route('stock.index')->with('success', 'Stock initial enregistré pour '.$product->name.'.');
    }

    public function adjustForm(): View
    {
        return view('stock.adjust', [
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function adjust(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'direction' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reason' => ['required', 'string', 'max:255'],
            'occurred_on' => ['required', 'date'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ]);

        $signed = $data['direction'] === 'out' ? -1 * (int) $data['quantity'] : (int) $data['quantity'];
        $product = Product::query()->findOrFail($data['product_id']);
        $stock->adjust(
            $product,
            $signed,
            $data['reason'],
            $request->user(),
            $data['idempotency_key'],
            Carbon::parse($data['occurred_on'])->startOfDay(),
        );

        return redirect()->route('stock.index')->with('success', 'Ajustement de stock enregistré.');
    }
}
