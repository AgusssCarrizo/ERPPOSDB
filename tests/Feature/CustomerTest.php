<?php

namespace Tests\Feature;

use App\Enums\CustomerMovementType;
use App\Enums\CustomerOrigin;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\CustomerMovement;
use App\Models\Product;
use App\Models\Sale;
use App\Services\CashReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-24 12:00:00');
    }

    /**
     * Vende por el POS una unidad de 1210 (1000 + IVA, costo 600: ganancia 400).
     */
    private function sell(array $payments, array $extra = []): TestResponse
    {
        $product = Product::factory()->create(['cost_price' => 600, 'sale_price' => 1000, 'tax_rate' => 21, 'stock' => 10, 'is_active' => true]);

        return $this->postJson(route('pos.sales.store'), [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payments' => $payments,
            ...$extra,
        ]);
    }

    private function move(Customer $customer, array $data): TestResponse
    {
        return $this->post(route('erp.customers.movements.store', $customer), ['date' => '2026-12-24', ...$data]);
    }

    public function test_customer_can_be_created_from_social_networks(): void
    {
        $this->get(route('erp.customers.create'))->assertOk();
        $this->post(route('erp.customers.store'), [
            'name' => 'Lucía Gómez', 'origin' => 'social', 'instagram' => 'https://www.instagram.com/lu.gomez/?hl=es', 'phone' => '3388 458046',
        ])->assertSessionHasNoErrors()->assertRedirect(route('erp.customers.show', 1));

        $customer = Customer::sole();
        $this->assertSame(CustomerOrigin::Social, $customer->origin);
        $this->assertSame('lu.gomez', $customer->instagram);

        $this->get(route('erp.customers.show', $customer))->assertOk()->assertSee('@lu.gomez')->assertSee('https://wa.me/5493388458046');
        $this->get(route('erp.customers.edit', $customer))->assertOk()->assertSee('Lucía Gómez');
        $this->put(route('erp.customers.update', $customer), ['name' => 'Lucía G.', 'origin' => 'store'])->assertSessionHasNoErrors();
        $this->assertSame(CustomerOrigin::Store, $customer->fresh()->origin);
    }

    public function test_customer_needs_a_name_and_a_valid_origin(): void
    {
        $this->post(route('erp.customers.store'), ['name' => '', 'origin' => 'radio', 'instagram' => 'dos palabras'])
            ->assertSessionHasErrors(['name', 'origin', 'instagram']);
    }

    public function test_list_separates_social_from_store_and_filters_debtors(): void
    {
        $social = Customer::factory()->social()->create(['name' => 'Clienta de redes']);
        Customer::factory()->create(['name' => 'Vecino del local']);
        $this->move($social, ['type' => 'charge', 'amount' => 5000, 'note' => 'Saldo anterior'])->assertSessionHasNoErrors();

        $this->get(route('erp.customers.index'))->assertOk()
            ->assertSee('Clienta de redes')->assertSee('Vecino del local')->assertSee('$ 5.000,00');
        $this->get(route('erp.customers.index', ['origen' => 'store']))->assertDontSee('Clienta de redes')->assertSee('Vecino del local');
        $this->get(route('erp.customers.index', ['origen' => 'social']))->assertSee('Clienta de redes')->assertDontSee('Vecino del local');
        $this->get(route('erp.customers.index', ['ver' => 'deuda']))->assertSee('Clienta de redes')->assertDontSee('Vecino del local');
        $this->get(route('erp.customers.index', ['q' => 'vecino']))->assertDontSee('Clienta de redes')->assertSee('Vecino del local');
    }

    public function test_partially_paid_sale_leaves_the_rest_on_the_account(): void
    {
        $customer = Customer::factory()->create();

        $this->sell([['method' => 'cash', 'amount' => 1000]], ['customer_id' => $customer->id, 'on_account' => 210])
            ->assertCreated()->assertJson(['on_account' => 210, 'customer' => ['id' => $customer->id, 'balance' => 210]]);

        $sale = Sale::sole();
        $this->assertEquals(1210, $sale->total);
        $this->assertTrue($sale->customer->is($customer));

        $this->get(route('erp.customers.show', $customer))->assertOk()->assertSee('Venta V-000001')->assertSee('$ 210,00');
        $this->get(route('pos.sales.show', $sale))->assertOk()->assertSee($customer->name)->assertSee('A cuenta corriente');
        $this->get(route('pos.sales.ticket', $sale))->assertOk()->assertSee('A cuenta corriente');
        $this->get(route('pos.sales.index'))->assertOk()->assertSee('A cuenta');
    }

    public function test_whole_sale_can_go_on_the_account_and_be_paid_later(): void
    {
        $customer = Customer::factory()->create();
        $this->sell([], ['customer_id' => $customer->id, 'on_account' => 1210])->assertCreated();
        $this->assertEquals(1210, $customer->balance);

        $this->get(route('erp.customers.movements.create', $customer))->assertOk();
        $this->move($customer, ['type' => 'payment', 'amount' => 1210, 'method' => 'transfer'])
            ->assertSessionHasNoErrors()->assertRedirect(route('erp.customers.show', $customer));

        $this->assertEquals(0, $customer->balance);
        $this->get(route('erp.customers.index', ['ver' => 'deuda']))->assertDontSee($customer->name);
    }

    public function test_nothing_goes_on_an_account_without_a_customer_or_with_the_wrong_total(): void
    {
        $customer = Customer::factory()->create();

        $this->sell([['method' => 'cash', 'amount' => 1000]], ['on_account' => 210])->assertJsonValidationErrors('customer_id');
        $this->sell([['method' => 'cash', 'amount' => 1000]], ['customer_id' => $customer->id, 'on_account' => 100])->assertJsonValidationErrors('payments');
        // Con cliente pero sin nada a cuenta, hay que pagar igual que siempre.
        $this->sell([], ['customer_id' => $customer->id])->assertJsonValidationErrors('payments');

        $this->assertSame(0, Sale::count());
    }

    public function test_cash_counts_profit_when_selling_and_money_when_collecting(): void
    {
        $customer = Customer::factory()->create();
        $this->sell([['method' => 'cash', 'amount' => 1000]], ['customer_id' => $customer->id, 'on_account' => 210])->assertCreated();

        $this->travelTo('2026-12-26 12:00:00');
        $this->move($customer, ['type' => 'payment', 'amount' => 300, 'method' => 'transfer', 'date' => '2026-12-26']);
        $this->move($customer, ['type' => 'refund', 'amount' => 90, 'method' => 'cash', 'date' => '2026-12-26']);
        $this->move($customer, ['type' => 'charge', 'amount' => 9999, 'note' => 'No mueve plata', 'date' => '2026-12-26']);

        $saleDay = new CashReport('2026-12-24', '2026-12-24');
        $this->assertEquals(1210, $saleDay->sold);
        $this->assertEquals(210, $saleDay->onAccount);
        $this->assertEquals(400, $saleDay->netProfit());
        $this->assertEquals(1000, collect($saleDay->byMethod())->firstWhere('label', 'Efectivo')['in']);

        $paymentDay = new CashReport('2026-12-26', '2026-12-26');
        $this->assertEquals(0, $paymentDay->netProfit());
        $this->assertEquals(300, collect($paymentDay->byMethod())->firstWhere('label', 'Mercado Pago y transferencias')['in']);
        $this->assertEquals(90, collect($paymentDay->byMethod())->firstWhere('label', 'Efectivo')['out']);

        $this->get(route('pos.cash.index'))->assertOk()->assertSee('Cuentas corrientes de clientes')->assertSee($customer->name);
    }

    public function test_charge_needs_a_reason_and_payment_needs_a_method(): void
    {
        $customer = Customer::factory()->create();

        $this->move($customer, ['type' => 'charge', 'amount' => 100])->assertSessionHasErrors('note');
        $this->move($customer, ['type' => 'payment', 'amount' => 100])->assertSessionHasErrors('method');
        $this->move($customer, ['type' => 'payment', 'amount' => 0, 'method' => 'cash'])->assertSessionHasErrors('amount');

        // El medio de pago que queda en el formulario no se guarda en una deuda.
        $this->move($customer, ['type' => 'charge', 'amount' => 100, 'note' => 'Vajilla', 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->assertNull(CustomerMovement::sole()->method);
    }

    public function test_pos_can_create_a_customer_and_open_with_one_selected(): void
    {
        $this->postJson(route('erp.customers.store'), ['name' => 'Rosa', 'phone' => '3388 458046', 'origin' => 'social'])
            ->assertCreated()->assertJson(['name' => 'Rosa', 'origin' => 'Redes sociales', 'detail' => '3388 458046', 'balance' => 0]);
        // Sin WhatsApp también se puede: es opcional.
        $this->postJson(route('erp.customers.store'), ['name' => 'Nora', 'phone' => '', 'origin' => 'store'])->assertCreated();

        $customer = Customer::firstWhere('name', 'Rosa');
        $this->get(route('pos.index', ['cliente' => $customer->id]))
            ->assertOk()->assertViewHas('customerId', $customer->id);
    }

    public function test_customer_with_history_cannot_be_deleted(): void
    {
        $customer = Customer::factory()->create();
        $customer->movements()->create(['type' => CustomerMovementType::Payment, 'date' => today(), 'amount' => 100, 'method' => PaymentMethod::Cash]);
        $unused = Customer::factory()->create();

        $this->delete(route('erp.customers.destroy', $customer))->assertSessionHas('error');
        $this->assertModelExists($customer);

        $this->delete(route('erp.customers.destroy', $unused))->assertRedirect(route('erp.customers.index'));
        $this->assertModelMissing($unused);
    }

    public function test_customers_require_login(): void
    {
        auth()->logout();

        $this->get(route('erp.customers.index'))->assertRedirect(route('login'));
        $this->get(route('erp.backorders.index'))->assertRedirect(route('login'));
    }
}
