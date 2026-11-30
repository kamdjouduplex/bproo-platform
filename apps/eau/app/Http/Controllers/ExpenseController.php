<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $expenses = Expense::query()
            ->with('category', 'recorder')
            ->when($request->filled('du'), fn ($query) => $query->whereDate('expense_date', '>=', $request->date('du')))
            ->when($request->filled('au'), fn ($query) => $query->whereDate('expense_date', '<=', $request->date('au')))
            ->when($request->integer('categorie'), fn ($query, $id) => $query->where('category_id', $id))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('expenses.index', [
            'expenses' => $expenses,
            'categories' => ExpenseCategory::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('expenses.form', [
            'categories' => ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, ExpenseService $expenses): RedirectResponse
    {
        $data = $request->validate([
            'expense_date' => ['required', 'date'],
            'category_id' => ['required', 'exists:expense_categories,id'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'string', 'max:20'],
            'payment_method' => ['nullable', 'string'],
            'payee' => ['nullable', 'string', 'max:150'],
            'reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ]);
        $data['is_paid'] = $request->boolean('is_paid');

        $expense = $expenses->record($data, $request->user());

        return redirect()->route('expenses.index')->with('success', $expense->wasRecentlyCreated
            ? 'Dépense enregistrée.'
            : 'Cette dépense avait déjà été enregistrée.');
    }

    public function reverse(Request $request, Expense $expense, ExpenseService $expenses): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $expenses->reverse($expense, $request->user(), $data['reason']);

        return redirect()->route('expenses.index')->with('success', 'Dépense annulée. Elle reste visible dans l\'historique.');
    }

}
