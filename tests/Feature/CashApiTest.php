<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\SalePaymentMethod;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\Selling;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashApiTest extends TestCase
{
    use RefreshDatabase;

    /** La API no usa sesión: se entra solo con el token. */
    protected bool $signedIn = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-17 12:00:00');
        config(['services.api.token' => 'secreto-de-prueba']);
    }

    public function test_returns_the_cash_report_of_the_period(): void
    {
        // 2 × 1210 (1000 + IVA, costo 600): total 2420, ganancia 1220.
        $product = Product::factory()->create(['name' => 'Taza', 'cost_price' => 600, 'sale_price' => 1000, 'tax_rate' => 21, 'stock' => 10]);
        app(Selling::class)->register([['product_id' => $product->id, 'quantity' => 2]], [
            ['method' => SalePaymentMethod::Cash, 'amount' => 1420, 'tendered' => 2000],
            ['method' => SalePaymentMethod::MercadoPago, 'amount' => 1000],
        ]);
        Expense::factory()->create(['date' => '2026-12-17', 'amount' => 300, 'method' => PaymentMethod::Cash]);
        SupplierPayment::create([
            'supplier_id' => Supplier::factory()->create(['name' => 'Hudson SA'])->id,
            'date' => '2026-12-17', 'amount' => 500, 'method' => PaymentMethod::Cash, 'from_register' => true,
        ]);

        $response = $this->withToken('secreto-de-prueba')
            ->getJson('/api/v1/caja?from=2026-12-17&to=2026-12-17')
            ->assertOk()
            ->assertJsonPath('period', ['from' => '2026-12-17', 'to' => '2026-12-17'])
            ->assertJsonPath('summary.sales_count', 1)
            ->assertJsonPath('summary.sold', 2420)
            ->assertJsonPath('summary.gross_profit', 1220)
            ->assertJsonPath('summary.expenses', 300)
            ->assertJsonPath('summary.net_profit', 920)
            ->assertJsonPath('summary.on_account', 0)
            ->assertJsonPath('customer_movements', [])
            ->assertJsonPath('debt_payments', [])
            ->assertJsonPath('profit_shares', [])
            ->assertJsonCount(1, 'expenses')
            ->assertJsonPath('supplier_payments.0.supplier', 'Hudson SA')
            ->assertJsonPath('sales.0.number', 'V-000001')
            ->assertJsonPath('sales.0.change', 580)
            ->assertJsonCount(2, 'sales.0.payments')
            ->assertJsonPath('sales.0.items.0.product', 'Taza');

        // Efectivo: entró 1420, salió 300 de gasto + 500 al proveedor.
        $cash = collect($response->json('by_method'))->firstWhere('label', 'Efectivo');
        $this->assertEquals(['label' => 'Efectivo', 'in' => 1420, 'out' => 800, 'balance' => 620], $cash);
    }

    public function test_rejects_requests_without_a_valid_token(): void
    {
        $this->getJson('/api/v1/caja')->assertUnauthorized();
        $this->withToken('otro')->getJson('/api/v1/caja')->assertUnauthorized();
    }

    public function test_is_closed_when_no_token_is_configured(): void
    {
        config(['services.api.token' => null]);

        $this->withToken('')->getJson('/api/v1/caja')->assertServiceUnavailable();
    }

    public function test_validates_dates(): void
    {
        $this->withToken('secreto-de-prueba')
            ->getJson('/api/v1/caja?from=17/12/2026')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('from');
    }
}
