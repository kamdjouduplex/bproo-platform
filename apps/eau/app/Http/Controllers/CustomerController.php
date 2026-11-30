<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\ReferenceItem;
use App\Services\CustomerService;
use App\Services\StatementService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $customers = Customer::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('phone', 'like', $term));
            })
            ->when(! $request->boolean('tous'), fn ($query) => $query->where('is_active', true))
            ->orderByDesc('is_walk_in')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('customers.index', ['customers' => $customers]);
    }

    public function create(): View
    {
        return view('customers.form', ['customer' => new Customer(['is_active' => true, 'opened_on' => now()->toDateString()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $opening = $this->openingBalance($data['opening_balance'] ?? null);

        $customer = Customer::query()->create([
            'name' => trim($data['name']),
            'phone' => $this->nullable($data['phone'] ?? null),
            'address' => $this->nullable($data['address'] ?? null),
            'category' => $this->category($data['category'] ?? null),
            'opening_balance' => $opening,
            'opened_on' => $data['opened_on'],
            'notes' => $this->nullable($data['notes'] ?? null),
            'is_active' => $request->boolean('is_active'),
            'is_walk_in' => false,
        ]);

        return redirect()->route('customers.show', $customer)->with('success', 'Client enregistré.');
    }

    public function show(Customer $customer, StatementService $statements): View
    {
        $customer->load(['sales' => fn ($query) => $query->orderByDesc('sold_at'), 'payments' => fn ($query) => $query->orderByDesc('paid_at')]);

        return view('customers.show', [
            'customer' => $customer,
            'statement' => $statements->build($customer),
            'balance' => $customer->balance(),
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('customers.form', ['customer' => $customer]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        if ($customer->is_walk_in && ! $request->boolean('is_active')) {
            throw new BusinessException('Le client comptant doit rester actif.');
        }

        $data = $this->validated($request);
        $opening = $this->openingBalance($data['opening_balance'] ?? null);

        $hasActivity = $customer->sales()->exists() || $customer->payments()->exists() || $customer->adjustments()->exists();
        if ($hasActivity && ! Money::eq($customer->opening_balance, $opening)) {
            throw new BusinessException('Le solde d\'ouverture ne peut plus être modifié. Enregistrez un ajustement.');
        }

        $customer->fill([
            'name' => trim($data['name']),
            'phone' => $this->nullable($data['phone'] ?? null),
            'address' => $this->nullable($data['address'] ?? null),
            'category' => $this->category($data['category'] ?? null, $customer->category),
            'opening_balance' => $customer->is_walk_in ? '0' : $opening,
            'opened_on' => $data['opened_on'],
            'notes' => $this->nullable($data['notes'] ?? null),
            'is_active' => $request->boolean('is_active'),
        ])->save();

        return redirect()->route('customers.show', $customer)->with('success', 'Client mis à jour.');
    }

    public function adjust(Request $request, Customer $customer, CustomerService $customers): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'string', 'max:20'],
            'reason' => ['required', 'string', 'max:255'],
            'occurred_on' => ['required', 'date'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ]);

        $customers->adjust($customer, $data, $request->user());

        return redirect()->route('customers.show', $customer)->with('success', 'Ajustement de solde enregistré.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:40'],
            'opening_balance' => ['nullable', 'string', 'max:20'],
            'opened_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function openingBalance(mixed $value): string
    {
        $opening = Money::optional($value) ?? Money::round('0');
        if (Money::lt($opening, '0')) {
            throw new BusinessException('Le solde d\'ouverture ne peut pas être négatif.');
        }

        return $opening;
    }

    private function category(mixed $value, ?string $current = null): ?string
    {
        $name = $this->nullable($value);
        if ($name === null) {
            return null;
        }

        $item = ReferenceItem::query()->where('group', 'customer_category')->where('name', $name)->first();
        if (! $item || (! $item->is_active && $name !== $current)) {
            throw new BusinessException('Cette catégorie n\'existe pas. Ajoutez-la dans Référentiels.');
        }

        return $name;
    }

    private function nullable(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
