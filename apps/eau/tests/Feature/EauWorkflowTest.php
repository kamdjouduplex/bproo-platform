<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\ReferenceItem;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\DashboardService;
use App\Support\Money;
use App\Support\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EauWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_money_parses_french_amounts_with_half_up_rounding(): void
    {
        $this->assertSame('1500', Money::round('1 500'));
        $this->assertSame('1500', Money::round('1.500'));
        $this->assertSame('10', Money::round('10,4'));
        $this->assertSame('11', Money::round('10,5'));
    }

    public function test_admin_can_create_a_product_with_a_pack_conversion(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct($admin, [
            'opening_stock' => 20,
            'units' => [['name' => 'Pack', 'factor' => 20, 'price' => '1800']],
        ]);

        $this->assertSame(20, $product->stock_quantity);
        $this->assertSame(20, $product->reconciledQuantity());
        $pack = $product->units()->where('name', 'Pack')->first();
        $this->assertSame(20, $pack->factor);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'type' => 'opening', 'quantity' => 20]);
    }

    public function test_production_increases_stock_once_and_duplicate_submit_does_not(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct($admin);
        $key = (string) Str::uuid();
        $payload = $this->productionPayload($product, $key, 10, 2);

        $this->actingAs($admin)->post(route('production.store'), $payload)->assertRedirect();
        $this->actingAs($admin)->post(route('production.store'), $payload)->assertRedirect();

        $product->refresh();
        $this->assertSame(8, $product->stock_quantity);
        $this->assertSame(1, StockMovement::query()->where('type', 'production')->count());
        $this->assertSame(8, $product->reconciledQuantity());
    }

    public function test_sale_decreases_stock_and_rejects_oversell_and_duplicate_submit(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct($admin);
        $this->produce($admin, $product, 5, 0);
        $walkIn = Customer::query()->where('is_walk_in', true)->firstOrFail();
        $key = (string) Str::uuid();

        $this->actingAs($admin)->post(route('sales.store'), $this->salePayload($product, $walkIn, 2, '100', '200', $key))->assertRedirect();
        $this->actingAs($admin)->post(route('sales.store'), $this->salePayload($product, $walkIn, 2, '100', '200', $key))->assertRedirect();

        $product->refresh();
        $this->assertSame(3, $product->stock_quantity);
        $this->assertSame(1, Sale::query()->count());

        $this->from(route('sales.create'))
            ->actingAs($admin)
            ->post(route('sales.store'), $this->salePayload($product, $walkIn, 4, '100', '400'))
            ->assertSessionHas('error');

        $product->refresh();
        $this->assertSame(3, $product->stock_quantity);
        $this->assertSame($product->stock_quantity, $product->reconciledQuantity());
    }

    public function test_second_sale_cannot_take_stock_already_sold(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct($admin);
        $this->produce($admin, $product, 5, 0);
        $walkIn = Customer::query()->where('is_walk_in', true)->firstOrFail();

        $this->actingAs($admin)->post(route('sales.store'), $this->salePayload($product, $walkIn, 5, '100', '500'))->assertRedirect();
        $this->from(route('sales.create'))
            ->actingAs($admin)
            ->post(route('sales.store'), $this->salePayload($product, $walkIn, 1, '100', '100'))
            ->assertSessionHas('error');

        $product->refresh();
        $this->assertSame(0, $product->stock_quantity);
    }

    public function test_pack_sale_reduces_base_stock_and_calculates_discount(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct($admin, [
            'selling_price' => '100',
            'units' => [['name' => 'Pack', 'factor' => 20, 'price' => '900']],
        ]);
        $this->produce($admin, $product, 100, 0);
        $pack = ProductUnit::query()->where('product_id', $product->id)->where('name', 'Pack')->firstOrFail();
        $customer = $this->createCustomer($admin, 'Grossiste K', '0');

        $this->actingAs($admin)->post(route('sales.store'), [
            'sold_at' => now()->format('Y-m-d\TH:i'),
            'customer_id' => $customer->id,
            'discount' => '100',
            'amount_paid' => '1700',
            'payment_method' => 'cash',
            'idempotency_key' => (string) Str::uuid(),
            'lines' => [[
                'product_id' => $product->id,
                'product_unit_id' => $pack->id,
                'quantity' => 2,
                'unit_price' => '900',
            ]],
        ])->assertRedirect();

        $sale = Sale::query()->firstOrFail();
        $product->refresh();
        $this->assertTrue(Money::eq($sale->subtotal, '1800'));
        $this->assertTrue(Money::eq($sale->discount_amount, '100'));
        $this->assertTrue(Money::eq($sale->total, '1700'));
        $this->assertSame('paid', $sale->payment_status);
        $this->assertSame(40, $sale->items()->first()->stock_quantity);
        $this->assertSame(60, $product->stock_quantity);
    }

    public function test_sales_operator_cannot_discount_unless_authorized(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct($admin);
        $this->produce($admin, $product, 10, 0);
        $sales = User::factory()->create(['role' => 'sales']);
        $customer = $this->createCustomer($admin, 'Boutique A', '0');

        $this->from(route('sales.create'))
            ->actingAs($sales)
            ->post(route('sales.store'), $this->salePayload($product, $customer, 2, '100', '100', null, '100'))
            ->assertSessionHas('error');

        $this->assertSame(0, Sale::query()->count());
    }

    public function test_full_and_partial_payments_and_customer_balance(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct($admin, ['selling_price' => '500']);
        $this->produce($admin, $product, 10, 0);
        $customer = $this->createCustomer($admin, 'Revendeur B', '5000');

        $this->actingAs($admin)->post(route('sales.store'), $this->salePayload($product, $customer, 2, '500', '400'))->assertRedirect();
        $sale = Sale::query()->firstOrFail();
        $this->assertSame('partial', $sale->payment_status);
        $this->assertTrue(Money::eq($sale->balance, '600'));
        $this->assertTrue(Money::eq($customer->fresh()->balance(), '5600'));

        $key = (string) Str::uuid();
        $payment = [
            'paid_at' => now()->format('Y-m-d\TH:i'),
            'customer_id' => $customer->id,
            'sale_id' => $sale->id,
            'amount' => '600',
            'method' => 'mobile_money',
            'transaction_reference' => 'MM-1',
            'idempotency_key' => $key,
        ];
        $this->actingAs($admin)->post(route('payments.store'), $payment)->assertRedirect();
        $this->actingAs($admin)->post(route('payments.store'), $payment)->assertRedirect();

        $sale->refresh();
        $customer->refresh();
        $this->assertSame('paid', $sale->payment_status);
        $this->assertTrue(Money::eq($sale->balance, '0'));
        $this->assertTrue(Money::eq($customer->balance(), '5000'));
        $this->assertSame(1, Payment::query()->where('status', 'confirmed')->where('amount', '>', 500)->count());

        $this->from(route('payments.create'))
            ->actingAs($admin)
            ->post(route('payments.store'), array_merge($payment, ['amount' => '100', 'idempotency_key' => (string) Str::uuid()]))
            ->assertSessionHas('error');
    }

    public function test_opening_balance_can_be_paid_and_statement_matches_balance(): void
    {
        $admin = $this->admin();
        $customer = $this->createCustomer($admin, 'Ancien client', '5000');

        $this->actingAs($admin)->post(route('payments.store'), [
            'paid_at' => now()->format('Y-m-d\TH:i'),
            'customer_id' => $customer->id,
            'amount' => '2000',
            'method' => 'bank',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $customer->refresh();
        $this->assertTrue(Money::eq($customer->balance(), '3000'));

        $statement = app(\App\Services\StatementService::class)->build($customer);
        $this->assertTrue(Money::eq($statement['closing'], $customer->balance()));
    }

    public function test_walk_in_sale_must_be_fully_paid(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct($admin);
        $this->produce($admin, $product, 5, 0);
        $walkIn = Customer::query()->where('is_walk_in', true)->firstOrFail();

        $this->from(route('sales.create'))
            ->actingAs($admin)
            ->post(route('sales.store'), $this->salePayload($product, $walkIn, 1, '100', '0'))
            ->assertSessionHas('error');

        $this->assertSame(0, Sale::query()->count());
    }

    public function test_sale_can_be_recorded_for_a_passerby_without_a_named_customer(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct($admin, ['opening_stock' => 5]);
        $passerby = Customer::query()->where('is_walk_in', true)->firstOrFail();

        $form = $this->actingAs($admin)->get(route('sales.create'));
        $form
            ->assertOk()
            ->assertSee('Passant — vente au comptant')
            ->assertSee('<option value="cash" selected>Espèces</option>', false)
            ->assertSee('id="walkin-note" class="sale-context-note" role="status" hidden', false)
            ->assertSee('id="sale-composer"', false)
            ->assertSee('type="hidden" name="lines[0][product_id]" data-product', false)
            ->assertSee('id="add-line" type="button"', false)
            ->assertSee('data-edit', false);
        $this->assertMatchesRegularExpression('/id="fill-paid"[^>]*\shidden(?:\s|>)/', $form->getContent());

        $this->actingAs($admin)->post(route('sales.store'), $this->salePayload($product, $passerby, 2, '100', '200'))
            ->assertRedirect();

        $sale = Sale::query()->firstOrFail();
        $this->assertSame($passerby->id, $sale->customer_id);
        $this->assertSame('paid', $sale->payment_status);
        $this->assertDatabaseHas('payments', [
            'sale_id' => $sale->id,
            'customer_id' => $passerby->id,
            'amount' => '200.00',
        ]);
        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_reversing_a_sale_restores_stock_and_financial_records(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct($admin);
        $this->produce($admin, $product, 10, 0);
        $customer = $this->createCustomer($admin, 'Client crédit', '0');
        $this->actingAs($admin)->post(route('sales.store'), $this->salePayload($product, $customer, 4, '100', '0'))->assertRedirect();
        $sale = Sale::query()->firstOrFail();

        $this->actingAs($admin)->post(route('sales.reverse', $sale), ['reason' => 'Erreur de saisie'])->assertRedirect();
        $this->from(route('sales.show', $sale))
            ->actingAs($admin)
            ->post(route('sales.reverse', $sale), ['reason' => 'Deuxième fois'])
            ->assertSessionHas('error');

        $product->refresh();
        $sale->refresh();
        $this->assertSame('reversed', $sale->status);
        $this->assertSame(10, $product->stock_quantity);
        $this->assertSame($product->stock_quantity, $product->reconciledQuantity());
        $this->assertTrue(Money::eq($customer->fresh()->balance(), '0'));
        $this->assertDatabaseHas('sales', ['id' => $sale->id]);
    }

    public function test_expense_is_kept_when_reversed_and_adjustment_requires_a_reason(): void
    {
        $admin = $this->admin();
        $category = \App\Models\ExpenseCategory::query()->firstOrFail();

        $this->actingAs($admin)->post(route('expenses.store'), [
            'expense_date' => now()->toDateString(),
            'category_id' => $category->id,
            'description' => 'Électricité du mois',
            'amount' => '25000',
            'payment_method' => 'cash',
            'is_paid' => 1,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $expense = Expense::query()->firstOrFail();
        $this->assertTrue(Money::eq($expense->amount, '25000'));
        $this->actingAs($admin)->post(route('expenses.reverse', $expense), ['reason' => 'Doublon'])->assertRedirect();
        $this->assertSame('reversed', $expense->fresh()->status);
        $this->assertSame(1, Expense::query()->count());

        $product = $this->createProduct($admin);
        $this->from(route('stock.adjust'))
            ->actingAs($admin)
            ->post(route('stock.adjust.store'), [
                'product_id' => $product->id,
                'direction' => 'out',
                'quantity' => 1,
                'occurred_on' => now()->toDateString(),
                'idempotency_key' => (string) Str::uuid(),
            ])->assertSessionHasErrors('reason');
    }

    public function test_permissions_are_enforced_on_the_server(): void
    {
        $this->admin();
        $sales = User::factory()->create(['role' => 'sales']);
        $production = User::factory()->create(['role' => 'production']);

        $this->get('/')->assertRedirect(route('login'));
        $this->actingAs($production)->get(route('sales.index'))->assertForbidden();
        $this->actingAs($sales)->get(route('production.index'))->assertForbidden();
        $this->actingAs($sales)->get(route('expenses.index'))->assertForbidden();
        $this->actingAs($production)->get(route('reports.index', ['type' => 'finances']))->assertForbidden();
        $this->actingAs($sales)->get(route('stock.index'))->assertOk();
        $this->actingAs($production)->get(route('products.index'))->assertOk();
        $this->actingAs($sales)->get(route('references.index'))->assertForbidden();
        $this->actingAs($production)->get(route('references.index'))->assertForbidden();
    }

    public function test_reference_lists_are_managed_and_products_use_them(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('references.store'), [
            'groupe' => 'packaging_format',
            'name' => 'Bonbonne',
        ])->assertRedirect(route('references.index', ['groupe' => 'packaging_format']));

        $this->actingAs($admin)->post(route('references.store'), [
            'groupe' => 'sale_packaging',
            'name' => 'Fardeau',
            'factor' => 24,
        ])->assertRedirect();

        $product = $this->createProduct($admin, [
            'packaging_format' => 'Bonbonne',
            'units' => [['name' => 'Fardeau', 'factor' => 24, 'price' => '2000']],
        ]);
        $this->assertSame('Bonbonne', $product->packaging_format);
        $this->assertSame(24, $product->units()->where('name', 'Fardeau')->value('factor'));

        $format = ReferenceItem::query()->where('group', 'packaging_format')->where('name', 'Bonbonne')->firstOrFail();
        $this->actingAs($admin)->put(route('references.update', $format), [
            'name' => 'Bonbonne 19 L',
            'is_active' => 1,
        ])->assertRedirect();
        $this->assertSame('Bonbonne 19 L', $product->fresh()->packaging_format);

        $format->refresh();
        $this->from(route('references.index', ['groupe' => 'packaging_format']))
            ->actingAs($admin)
            ->delete(route('references.destroy', $format))
            ->assertSessionHas('error');
        $this->assertNotNull($format->fresh());
    }

    public function test_dashboard_totals_match_the_underlying_records(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct($admin, ['min_stock' => 10, 'selling_price' => '500', 'production_cost' => '40']);
        $this->produce($admin, $product, 10, 2);
        $customer = $this->createCustomer($admin, 'Client tableau', '0');
        $this->actingAs($admin)->post(route('sales.store'), $this->salePayload($product, $customer, 3, '500', '400'))->assertRedirect();
        $category = \App\Models\ExpenseCategory::query()->firstOrFail();
        $this->actingAs($admin)->post(route('expenses.store'), [
            'expense_date' => now()->toDateString(),
            'category_id' => $category->id,
            'description' => 'Carburant',
            'amount' => '200',
            'is_paid' => 0,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $summary = app(DashboardService::class)->summarize(Period::resolve('jour', now()->toDateString()));

        $this->assertSame(8, $summary['production_net']);
        $this->assertSame(10, $summary['production_gross']);
        $this->assertSame(2, $summary['production_rejected']);
        $this->assertSame(3, $summary['units_sold']);
        $this->assertTrue(Money::eq($summary['sales_amount'], '1500'));
        $this->assertTrue(Money::eq($summary['payments_amount'], '400'));
        $this->assertTrue(Money::eq($summary['outstanding'], '1100'));
        $this->assertTrue(Money::eq($summary['expenses_amount'], '200'));
        $this->assertTrue(Money::eq($summary['expenses_paid'], '0'));
        $this->assertTrue($summary['low_stock']->contains(fn (Product $item) => $item->is($product)));

        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('1 500 XOF', false);
        $this->actingAs($admin)->get(route('reports.export', ['type' => 'ventes']))->assertOk();
        $finance = app(\App\Services\ReportService::class)->finance(now()->startOfDay(), now()->endOfDay());
        $this->assertTrue(Money::eq($finance['margin'], '1380'));
    }

    public function test_login_and_receipt_are_available_to_the_operator(): void
    {
        $this->seed();
        $this->post(route('login'), [
            'email' => 'admin@eau.local',
            'password' => 'Admin#2026',
        ])->assertRedirect(route('dashboard'));

        $admin = User::query()->where('email', 'admin@eau.local')->firstOrFail();
        $product = $this->createProduct($admin);
        $this->produce($admin, $product, 2, 0);
        $walkIn = Customer::query()->where('is_walk_in', true)->firstOrFail();
        $this->actingAs($admin)->post(route('sales.store'), $this->salePayload($product, $walkIn, 1, '100', '100'))->assertRedirect();
        $sale = Sale::query()->firstOrFail();

        $this->actingAs($admin)->get(route('sales.receipt', $sale))->assertOk()->assertSee($sale->number);
    }

    public function test_the_user_guide_is_linked_for_guests_and_every_role(): void
    {
        $this->get(route('guide'))->assertOk()->assertSee('Guide d\'utilisation', false)->assertSee('Vendre à crédit');
        $this->get(route('login'))->assertOk()->assertSee('Guide d\'utilisation', false);

        $this->admin();
        $sales = User::factory()->create(['role' => 'sales']);
        $production = User::factory()->create(['role' => 'production']);

        $this->actingAs($sales)->get(route('guide'))->assertOk()->assertSee('href="'.route('guide').'"', false);
        $this->actingAs($production)->get(route('dashboard'))->assertOk()->assertSee('Guide', false);
    }

    public function test_product_sheet_search_and_low_stock_filter(): void
    {
        $admin = $this->admin();
        $alpha = $this->createProduct($admin, [
            'name' => 'Alpha Sachet',
            'sku' => 'ALPHA-1',
            'opening_stock' => 0,
            'min_stock' => 5,
        ]);
        $this->createProduct($admin, [
            'name' => 'Beta Bidon',
            'sku' => 'BETA-9',
            'opening_stock' => 30,
            'min_stock' => 5,
        ]);
        $sales = User::factory()->create(['role' => 'sales']);
        $production = User::factory()->create(['role' => 'production']);

        $this->actingAs($admin)->get(route('products.index', ['q' => 'BETA-9']))
            ->assertOk()
            ->assertSee('Beta Bidon')
            ->assertDontSee('Alpha Sachet');

        $this->actingAs($admin)->get(route('products.index', ['stock' => 'alerte']))
            ->assertOk()
            ->assertSee('Alpha Sachet')
            ->assertDontSee('Beta Bidon');

        $this->actingAs($sales)->get(route('products.show', $alpha))
            ->assertOk()
            ->assertSee('Alpha Sachet')
            ->assertSee('Vendre');
        $this->actingAs($sales)->get(route('products.edit', $alpha))->assertForbidden();
        $this->actingAs($production)->get(route('products.show', $alpha))
            ->assertOk()
            ->assertDontSee('Dernières ventes')
            ->assertDontSee(route('sales.create', ['produit' => $alpha->id]), false);

        $this->actingAs($admin)->put(route('products.update', $alpha), [
            'name' => 'Alpha Sachet',
            'sku' => 'ALPHA-1',
            'packaging_format' => 'Sachet',
            'volume' => '50 cl',
            'unit' => 'sachet',
            'selling_price' => '100',
            'production_cost' => '40',
            'min_stock' => 5,
            'is_active' => '0',
        ])->assertRedirect();

        $this->assertFalse($alpha->fresh()->is_active);
    }

    public function test_sale_lines_share_stock_and_confirmed_totals_skip_reversed_sales(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct($admin, ['opening_stock' => 5]);
        $unit = $product->units()->where('is_base', true)->firstOrFail();
        $walkIn = Customer::query()->where('is_walk_in', true)->firstOrFail();

        $this->from(route('sales.create'))
            ->actingAs($admin)
            ->post(route('sales.store'), [
                'sold_at' => now()->format('Y-m-d\TH:i'),
                'customer_id' => $walkIn->id,
                'amount_paid' => '600',
                'payment_method' => 'cash',
                'idempotency_key' => (string) Str::uuid(),
                'lines' => [
                    ['product_id' => $product->id, 'product_unit_id' => $unit->id, 'quantity' => 3, 'unit_price' => '100'],
                    ['product_id' => $product->id, 'product_unit_id' => $unit->id, 'quantity' => 3, 'unit_price' => '100'],
                ],
            ])->assertSessionHas('error');

        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame(0, Sale::query()->count());

        $this->actingAs($admin)->post(route('sales.store'), $this->salePayload($product, $walkIn, 2, '100', '200'))->assertRedirect();
        $this->actingAs($admin)->get(route('sales.index'))
            ->assertOk()
            ->assertSee('data-summary="confirmed-total">200 XOF', false);

        $sale = Sale::query()->firstOrFail();
        $this->actingAs($admin)->post(route('sales.reverse', $sale), ['reason' => 'Erreur de saisie'])->assertRedirect();
        $this->actingAs($admin)->get(route('sales.index'))
            ->assertOk()
            ->assertSee('data-summary="confirmed-total">0 XOF', false);
        $this->actingAs($admin)->get(route('sales.receipt', $sale))->assertOk()->assertSee('ce reçu n\'est plus valable', false);
    }

    private function admin(): User
    {
        $this->seed();

        return User::query()->where('role', 'admin')->firstOrFail();
    }

    private function createProduct(User $admin, array $overrides = []): Product
    {
        $sku = $overrides['sku'] ?? 'SKU-'.Str::upper(Str::random(6));
        $payload = array_merge([
            'name' => 'Sachet',
            'sku' => $sku,
            'packaging_format' => 'Sachet',
            'volume' => '50 cl',
            'unit' => 'sachet',
            'selling_price' => '100',
            'production_cost' => '40',
            'min_stock' => 5,
            'is_active' => 1,
            'idempotency_key' => (string) Str::uuid(),
        ], $overrides);

        if (! empty($payload['units'])) {
            $packagings = [];
            foreach ($payload['units'] as $unit) {
                $reference = ReferenceItem::query()->firstOrCreate(
                    ['group' => 'sale_packaging', 'name' => $unit['name']],
                    ['factor' => (int) $unit['factor'], 'is_active' => true],
                );
                if ((int) $reference->factor !== (int) $unit['factor']) {
                    $reference->forceFill(['factor' => (int) $unit['factor']])->save();
                }
                $packagings[$reference->id] = [
                    'selected' => 1,
                    'price' => $unit['price'] ?? '',
                ];
            }
            $payload['packagings'] = $packagings;
        }
        unset($payload['units']);

        $this->actingAs($admin)->post(route('products.store'), $payload)->assertRedirect(route('products.index'));

        return Product::query()->where('sku', $sku)->firstOrFail();
    }

    private function createCustomer(User $admin, string $name, string $opening): Customer
    {
        $this->actingAs($admin)->post(route('customers.store'), [
            'name' => $name,
            'category' => 'Grossiste',
            'opening_balance' => $opening,
            'opened_on' => now()->toDateString(),
            'is_active' => 1,
        ])->assertRedirect();

        return Customer::query()->where('name', $name)->firstOrFail();
    }

    private function produce(User $admin, Product $product, int $gross, int $rejected): void
    {
        $this->actingAs($admin)->post(route('production.store'), $this->productionPayload($product, (string) Str::uuid(), $gross, $rejected))->assertRedirect();
    }

    private function productionPayload(Product $product, string $key, int $gross, int $rejected): array
    {
        return [
            'production_date' => now()->toDateString(),
            'product_id' => $product->id,
            'gross_quantity' => $gross,
            'rejected_quantity' => $rejected,
            'idempotency_key' => $key,
        ];
    }

    private function salePayload(Product $product, Customer $customer, int $quantity, string $price, string $paid, ?string $key = null, string $discount = '0'): array
    {
        $unit = $product->units()->where('is_base', true)->firstOrFail();

        return [
            'sold_at' => now()->format('Y-m-d\TH:i'),
            'customer_id' => $customer->id,
            'discount' => $discount,
            'amount_paid' => $paid,
            'payment_method' => 'cash',
            'idempotency_key' => $key ?: (string) Str::uuid(),
            'lines' => [[
                'product_id' => $product->id,
                'product_unit_id' => $unit->id,
                'quantity' => $quantity,
                'unit_price' => $price,
            ]],
        ];
    }
}
