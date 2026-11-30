<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use App\Models\ReferenceItem;
use App\Services\ExpenseService;
use App\Services\ReferenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReferenceController extends Controller
{
    public function index(Request $request): View
    {
        $group = $request->string('groupe')->toString() ?: 'packaging_format';
        if ($group !== 'expense_category' && ! array_key_exists($group, ReferenceItem::GROUPS)) {
            $group = 'packaging_format';
        }

        return view('references.index', [
            'group' => $group,
            'groups' => ReferenceItem::GROUPS,
            'items' => $group === 'expense_category'
                ? collect()
                : ReferenceItem::query()->where('group', $group)->orderBy('name')->get(),
            'categories' => $group === 'expense_category'
                ? ExpenseCategory::query()->orderBy('name')->get()
                : collect(),
        ]);
    }

    public function store(Request $request, ReferenceService $references): RedirectResponse
    {
        $data = $request->validate([
            'groupe' => ['required', Rule::in(array_keys(ReferenceItem::GROUPS))],
            'name' => ['required', 'string', 'max:80'],
            'factor' => ['nullable', 'integer', 'min:2', 'max:10000'],
        ]);

        $references->create($data['groupe'], $data['name'], isset($data['factor']) ? (int) $data['factor'] : null);

        return redirect()->route('references.index', ['groupe' => $data['groupe']])->with('success', 'Paramètre enregistré.');
    }

    public function update(Request $request, ReferenceItem $referenceItem, ReferenceService $references): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'factor' => ['nullable', 'integer', 'min:2', 'max:10000'],
        ]);

        $references->update(
            $referenceItem,
            $data['name'],
            $request->boolean('is_active'),
            isset($data['factor']) ? (int) $data['factor'] : null,
        );

        return redirect()->route('references.index', ['groupe' => $referenceItem->group])->with('success', 'Paramètre mis à jour.');
    }

    public function destroy(ReferenceItem $referenceItem, ReferenceService $references): RedirectResponse
    {
        $group = $referenceItem->group;
        $references->delete($referenceItem);

        return redirect()->route('references.index', ['groupe' => $group])->with('success', 'Paramètre supprimé.');
    }

    public function storeExpenseCategory(Request $request, ExpenseService $expenses): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);
        $expenses->addCategory($data['name']);

        return redirect()->route('references.index', ['groupe' => 'expense_category'])->with('success', 'Catégorie enregistrée.');
    }

    public function updateExpenseCategory(Request $request, ExpenseCategory $category, ExpenseService $expenses): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);
        $expenses->updateCategory($category, $data['name'], $request->boolean('is_active'));

        return redirect()->route('references.index', ['groupe' => 'expense_category'])->with('success', 'Catégorie mise à jour.');
    }

    public function destroyExpenseCategory(ExpenseCategory $category, ExpenseService $expenses): RedirectResponse
    {
        $expenses->deleteCategory($category);

        return redirect()->route('references.index', ['groupe' => 'expense_category'])->with('success', 'Catégorie supprimée.');
    }
}
