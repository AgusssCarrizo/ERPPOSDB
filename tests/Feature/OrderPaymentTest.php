<?php

namespace Tests\Feature;

use App\Enums\OrderPaymentMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Services\CashReport;
use App\Services\Ordering;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pedidos web en la Caja: suman cuando se registra el cobro.
 */
class OrderPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-23 12:00:00');
        $this->product = Product::factory()->create(['cost_price' => 600, 'sale_price' => 1000, 'tax_rate' => 21, 'stock' => 10]);
    }

    /**
     * Pedido de 2 unidades a 1210 (1000 + IVA, costo 600): total 2420, ganancia 1220.
     */
    private function order(bool $confirmed = true): Order
    {
        $ordering = app(Ordering::class);
        $order = $ordering->place(
            collect([['product' => $this->product, 'quantity' => 2, 'subtotal' => 2420.0]]),
            ['customer_name' => 'Ana', 'customer_phone' => '3388 458046'],
        )->load('items.product');

        if ($confirmed) {
            $ordering->confirm($order);
        }

        return $order;
    }

    public function test_a_paid_order_counts_in_the_cash_report_on_the_payment_date(): void
    {
        $order = $this->order();
        $this->product->update(['cost_price' => 900]);   // cambió después de confirmar: no toca este pedido

        $this->assertEquals(0, (new CashReport('2026-12-01', '2026-12-31'))->sold);   // confirmado, pero sin cobrar

        $this->post(route('erp.orders.payment.store', $order), ['payment_method' => 'transfer', 'paid_on' => '2026-12-22'])
            ->assertRedirect(route('erp.orders.show', $order))
            ->assertSessionHasNoErrors();

        $report = new CashReport('2026-12-22', '2026-12-22');
        $this->assertEquals(2420, $report->sold);
        $this->assertEquals(2420, $report->webSold());
        $this->assertEquals(1220, $report->grossProfit);
        $this->assertSame(0, $report->salesCount);
        $this->assertEquals(
            ['label' => 'Mercado Pago y transferencias', 'in' => 2420, 'out' => 0, 'balance' => 2420],
            collect($report->byMethod())->firstWhere('label', 'Mercado Pago y transferencias'),
        );
        $this->assertEquals(0, (new CashReport('2026-12-23', '2026-12-23'))->sold);

        $this->get(route('pos.cash.index'))->assertOk()->assertSee('Pedidos web cobrados')->assertSee($order->number);
        $this->get(route('erp.orders.show', $order))->assertOk()->assertSee('Quitar el cobro');
        $this->get(route('erp.orders.index'))->assertOk()->assertSee('Transferencia');
    }

    public function test_the_cash_api_lists_paid_orders(): void
    {
        config(['services.api.token' => 'secreto-de-prueba']);
        app(Ordering::class)->registerPayment($order = $this->order(), OrderPaymentMethod::Cash, '2026-12-23');

        $this->withToken('secreto-de-prueba')->getJson('/api/v1/caja')
            ->assertOk()
            ->assertJsonPath('summary.sales_count', 0)
            ->assertJsonPath('summary.web_orders_count', 1)
            ->assertJsonPath('summary.sold', 2420)
            ->assertJsonPath('web_orders.0.number', $order->number)
            ->assertJsonPath('web_orders.0.profit', 1220);
    }

    public function test_payment_needs_a_confirmed_order_a_method_and_a_past_date(): void
    {
        $pending = $this->order(confirmed: false);
        $this->post(route('erp.orders.payment.store', $pending), ['payment_method' => 'cash', 'paid_on' => '2026-12-23'])->assertSessionHasErrors('status');

        $order = $this->order();
        $this->post(route('erp.orders.payment.store', $order), ['payment_method' => 'check', 'paid_on' => '2026-12-24'])
            ->assertSessionHasErrors(['payment_method', 'paid_on']);

        $this->assertSame(0, Order::whereNotNull('paid_on')->count());
    }

    public function test_an_order_is_not_paid_twice(): void
    {
        app(Ordering::class)->registerPayment($order = $this->order(), OrderPaymentMethod::Cash, '2026-12-23');

        $this->post(route('erp.orders.payment.store', $order), ['payment_method' => 'transfer', 'paid_on' => '2026-12-23'])->assertSessionHasErrors('status');
        $this->assertSame(OrderPaymentMethod::Cash, $order->fresh()->payment_method);
    }

    public function test_a_paid_order_is_cancelled_only_after_removing_the_payment(): void
    {
        app(Ordering::class)->registerPayment($order = $this->order(), OrderPaymentMethod::Cash, '2026-12-23');

        $this->post(route('erp.orders.status', $order), ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);

        $this->delete(route('erp.orders.payment.destroy', $order))->assertSessionHasNoErrors();
        $this->assertEquals(0, (new CashReport('2026-12-23', '2026-12-23'))->sold);

        $this->post(route('erp.orders.status', $order), ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }
}
