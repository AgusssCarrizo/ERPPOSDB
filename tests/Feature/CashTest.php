<?php

namespace Tests\Feature;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\SalePaymentMethod;
use App\Models\CashTransfer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\CashReport;
use App\Services\Selling;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-17 12:00:00');
    }

    /**
     * Vende 2 unidades a 1210 (1000 + IVA, costo 600): total 2420, ganancia 1220.
     */
    private function sell(array $payments): Sale
    {
        $product = Product::factory()->create(['cost_price' => 600, 'sale_price' => 1000, 'tax_rate' => 21, 'stock' => 10]);

        return app(Selling::class)->register([['product_id' => $product->id, 'quantity' => 2]], $payments);
    }

    private function today(): CashReport
    {
        return new CashReport('2026-12-17', '2026-12-17');
    }

    /**
     * @return array{label: string, in: float, out: float, balance: float}
     */
    private function row(CashReport $report, string $label): array
    {
        return collect($report->byMethod())->firstWhere('label', $label);
    }

    public function test_reads_sales_by_payment_method_and_subtracts_expenses(): void
    {
        $this->sell([
            ['method' => SalePaymentMethod::Cash, 'amount' => 1420, 'tendered' => 2000],   // el vuelto no cuenta
            ['method' => SalePaymentMethod::MercadoPago, 'amount' => 1000],
        ]);
        Expense::factory()->create(['amount' => 300, 'method' => PaymentMethod::Cash]);
        Expense::factory()->create(['amount' => 100, 'method' => PaymentMethod::MercadoPago]);
        Expense::factory()->create(['amount' => 50, 'method' => PaymentMethod::Transfer]);

        $report = $this->today();

        $this->assertEquals(2420, $report->sold);
        $this->assertEquals(1220, $report->grossProfit);
        $this->assertEquals(450, $report->expensesTotal());
        $this->assertEquals(770, $report->netProfit());

        $this->assertEquals(['label' => 'Efectivo', 'in' => 1420, 'out' => 300, 'balance' => 1120], $this->row($report, 'Efectivo'));
        // Es la misma cuenta: la transferencia se resta de lo que entró por Mercado Pago, sin renglón propio.
        $this->assertEquals(['label' => 'Mercado Pago y transferencias', 'in' => 1000, 'out' => 150, 'balance' => 850], $this->row($report, 'Mercado Pago y transferencias'));
        $this->assertNotContains('Transferencia', array_column($report->byMethod(), 'label'));
    }

    public function test_only_counts_what_happened_in_the_period(): void
    {
        $this->travelTo('2026-11-30 12:00:00');
        $this->sell([['method' => SalePaymentMethod::Cash, 'amount' => 2420]]);
        Expense::factory()->create(['amount' => 999]);
        $this->travelTo('2026-12-17 12:00:00');

        $this->assertEquals(0, $this->today()->sold);
        $this->assertEquals(0, $this->today()->expensesTotal());

        $lastMonth = new CashReport('2026-11-01', '2026-11-30');
        $this->assertEquals(2420, $lastMonth->sold);
        $this->assertEquals(999, $lastMonth->expensesTotal());
    }

    public function test_supplier_payment_from_the_register_takes_money_but_not_profit(): void
    {
        $supplier = Supplier::factory()->create();

        $this->post(route('erp.suppliers.payments.store', $supplier), [
            'amount' => 500, 'method' => 'cash', 'date' => '2026-12-17', 'from_register' => '1',
        ])->assertSessionHasNoErrors();
        // Sin marcar la casilla, no toca la caja.
        $this->post(route('erp.suppliers.payments.store', $supplier), [
            'amount' => 700, 'method' => 'cash', 'date' => '2026-12-17',
        ])->assertSessionHasNoErrors();
        // Una transferencia también se resta, de Mercado Pago.
        $this->post(route('erp.suppliers.payments.store', $supplier), [
            'amount' => 900, 'method' => 'transfer', 'date' => '2026-12-17', 'from_register' => '1',
        ])->assertSessionHasNoErrors();

        $report = $this->today();

        $this->assertEquals(500, $this->row($report, 'Efectivo')['out']);
        $this->assertEquals(900, $this->row($report, 'Mercado Pago y transferencias')['out']);
        $this->assertEquals(1400, $report->purchasesPaid());
        $this->assertEquals(-1400, $report->moneyLeft());
        $this->assertEquals(0, $report->netProfit());
        $this->get(route('pos.cash.index'))->assertOk()->assertSee($supplier->name);
    }

    public function test_payment_made_with_a_purchase_can_leave_the_register(): void
    {
        $product = Product::factory()->create(['cost_price' => 100]);

        $this->post(route('erp.purchases.store'), [
            'supplier_id' => Supplier::factory()->create()->id,
            'date' => '2026-12-17',
            'items' => [['product_id' => $product->id, 'quantity' => 10, 'unit_cost' => '100']],
            'paid_now' => '400',
            'payment_method' => 'cash',
            'from_register' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(SupplierPayment::sole()->from_register);
    }

    public function test_expenses_can_be_added_edited_and_deleted(): void
    {
        $data = ['description' => 'Boleta de luz', 'amount' => '15000.50', 'category' => 'utilities', 'method' => 'mercado_pago', 'date' => '2026-12-10'];

        $this->get(route('pos.expenses.create'))->assertOk();
        $this->post(route('pos.expenses.store'), $data)->assertRedirect(route('pos.cash.index'));

        $expense = Expense::sole();
        $this->assertSame(ExpenseCategory::Utilities, $expense->category);
        $this->assertSame(PaymentMethod::MercadoPago, $expense->method);
        $this->get(route('pos.cash.index'))->assertOk()->assertSee('Boleta de luz')->assertSee('$ 15.000,50');

        $this->get(route('pos.expenses.edit', $expense))->assertOk()->assertSee('Boleta de luz');
        $this->put(route('pos.expenses.update', $expense), [...$data, 'amount' => '16000'])->assertSessionHasNoErrors();
        $this->assertEquals(16000, $expense->fresh()->amount);

        $this->delete(route('pos.expenses.destroy', $expense))->assertRedirect(route('pos.cash.index'));
        $this->assertModelMissing($expense);
    }

    public function test_rejects_invalid_expenses(): void
    {
        $this->post(route('pos.expenses.store'), [
            'description' => '', 'amount' => '0', 'category' => 'mercaderia', 'method' => 'cash', 'date' => '2026-12-18',
        ])->assertSessionHasErrors(['description', 'amount', 'category', 'date']);

        $this->assertSame(0, Expense::count());
    }

    public function test_cash_moved_to_mercado_pago_changes_place_but_not_profit(): void
    {
        config(['services.api.token' => 'secreto-de-prueba']);
        $this->sell([['method' => SalePaymentMethod::Cash, 'amount' => 2420]]);
        CashTransfer::factory()->create(['date' => '2026-12-16', 'amount' => 999]);   // otro día: no cuenta

        $this->get(route('pos.transfers.create'))->assertOk();
        $this->post(route('pos.transfers.store'), ['amount' => '1500.50', 'date' => '2026-12-17', 'note' => 'Rapipago'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('pos.cash.index'));

        $report = $this->today();
        $this->assertEquals(['label' => 'Efectivo', 'in' => 2420, 'out' => 1500.5, 'balance' => 919.5], $this->row($report, 'Efectivo'));
        $this->assertEquals(['label' => 'Mercado Pago y transferencias', 'in' => 1500.5, 'out' => 0, 'balance' => 1500.5], $this->row($report, 'Mercado Pago y transferencias'));
        $this->assertEquals(2420, $report->sold);
        $this->assertEquals(0, $report->expensesTotal());
        $this->assertEquals(1220, $report->netProfit());
        $this->assertEquals(2420, $report->moneyLeft());

        $this->get(route('pos.cash.index'))->assertOk()->assertSee('Rapipago')->assertSee('$ 1.500,50');
        $this->withToken('secreto-de-prueba')->getJson('/api/v1/caja?from=2026-12-17&to=2026-12-17')
            ->assertOk()
            ->assertJsonCount(1, 'cash_transfers')
            ->assertJsonPath('cash_transfers.0.amount', 1500.5);

        // Eliminarlo devuelve la plata al efectivo.
        $this->delete(route('pos.transfers.destroy', $report->transfers->sole()))->assertRedirect(route('pos.cash.index'));
        $this->assertEquals(2420, $this->row($this->today(), 'Efectivo')['balance']);
    }

    public function test_rejects_invalid_transfers_to_mercado_pago(): void
    {
        $this->post(route('pos.transfers.store'), ['amount' => '0', 'date' => '2026-12-18'])
            ->assertSessionHasErrors(['amount', 'date']);

        $this->assertSame(0, CashTransfer::count());
    }

    public function test_cash_requires_login(): void
    {
        auth()->logout();

        $this->get(route('pos.cash.index'))->assertRedirect(route('login'));
    }
}
