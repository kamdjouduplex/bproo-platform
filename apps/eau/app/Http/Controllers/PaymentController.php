<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $payments = Payment::query()
            ->with('customer', 'sale', 'recorder')
            ->when($request->filled('du'), fn ($query) => $query->whereDate('paid_at', '>=', $request->date('du')))
            ->when($request->filled('au'), fn ($query) => $query->whereDate('paid_at', '<=', $request->date('au')))
            ->when($request->integer('client'), fn ($query, $id) => $query->where('customer_id', $id))
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('payments.index', [
            'payments' => $payments,
            'customers' => Customer::query()->where('is_walk_in', false)->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $customerId = $request->integer('client');
        $sales = $customerId
            ? Sale::query()->where('customer_id', $customerId)->where('status', 'confirmed')->orderBy('sold_at')->get()
            : collect();

        return view('payments.form', [
            'customers' => Customer::query()->where('is_active', true)->where('is_walk_in', false)->orderBy('name')->get(),
            'sales' => $sales,
            'selectedCustomer' => $customerId,
            'selectedSale' => $request->integer('vente'),
        ]);
    }

    public function store(Request $request, PaymentService $payments): RedirectResponse
    {
        $data = $request->validate([
            'paid_at' => ['required', 'date'],
            'customer_id' => ['required', 'exists:customers,id'],
            'sale_id' => ['nullable', 'exists:sales,id'],
            'amount' => ['required', 'string', 'max:20'],
            'method' => ['required', 'string'],
            'transaction_reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ]);

        $created = $payments->record($data, $request->user());
        $first = $created->first();

        return redirect()->route('payments.index')->with('success', $first && ! $first->wasRecentlyCreated
            ? 'Ce paiement avait déjà été enregistré.'
            : 'Paiement enregistré.');
    }
}
