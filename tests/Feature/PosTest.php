<?php

namespace Tests\Feature;

use App\Enums\SalePaymentMethod;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Sale;
use App\Services\Inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function sell(array $items, array $payments, array $extra = []): TestResponse
    {
        return $this->postJson(route('pos.sales.store'), [
            'items' => $items,
            'payments' => $payments,
            ...$extra,
        ]);
    }

    /**
     * Precio 1000 sin IVA + 21% = 1210 final.
     */
    private function product(array $attributes = []): Product
    {
        return Product::factory()->create([
            'cost_price' => 600, 'sale_price' => 1000, 'tax_rate' => 21, 'stock' => 10, 'is_active' => true,
            ...$attributes,
        ]);
    }

    public function test_cash_sale_takes_stock_out_and_records_the_change(): void
    {
        $product = $this->product();

        $this->sell(
            [['product_id' => $product->id, 'quantity' => 2]],
            [['method' => 'cash', 'amount' => 2420, 'tendered' => 3000]],
        )->assertCreated()->assertJson(['number' => 'V-000001', 'total' => 2420, 'change' => 580, 'stocks' => [$product->id => 8]]);

        $sale = Sale::sole();
        $this->assertEquals(2420, $sale->total);
        $this->assertEquals(1210, $sale->items->sole()->unit_price);
        $this->assertSame(SalePaymentMethod::Cash, $sale->payments->sole()->method);

        $this->assertSame(8, $product->fresh()->stock);
        $movement = $product->stockMovements()->latest('id')->first();
        $this->assertSame(StockMovementType::Sale, $movement->type);
        $this->assertSame(-2, $movement->quantity);
        $this->assertTrue($movement->reference->is($sale));
    }

    public function test_payment_can_be_split_between_methods(): void
    {
        $product = $this->product();

        $this->sell(
            [['product_id' => $product->id, 'quantity' => 1]],
            [['method' => 'credit', 'amount' => 1000], ['method' => 'mercado_pago', 'amount' => 210]],
        )->assertCreated();

        $this->assertEqualsCanonicalizing(['credit', 'mercado_pago'], Sale::sole()->payments->pluck('method.value')->all());
    }

    public function test_discount_lowers_the_total(): void
    {
        $product = $this->product();

        $this->sell(
            [['product_id' => $product->id, 'quantity' => 1]],
            [['method' => 'debit', 'amount' => 1100]],
            ['discount' => 110],
        )->assertCreated();

        $sale = Sale::sole();
        $this->assertEquals(1210, $sale->subtotal);
        $this->assertEquals(110, $sale->discount);
        $this->assertEquals(1100, $sale->total);
    }

    public function test_payments_must_match_the_total(): void
    {
        $product = $this->product();

        $this->sell(
            [['product_id' => $product->id, 'quantity' => 1]],
            [['method' => 'cash', 'amount' => 1000]],
        )->assertUnprocessable()->assertJsonValidationErrors('payments');

        $this->assertSame(0, Sale::count());
        $this->assertSame(10, $product->fresh()->stock, 'Si la venta falla, el stock no se toca.');
    }

    public function test_cannot_sell_more_than_the_stock(): void
    {
        $product = $this->product(['name' => 'Mate de cerámica', 'stock' => 1]);

        $this->sell(
            [['product_id' => $product->id, 'quantity' => 2]],
            [['method' => 'cash', 'amount' => 2420]],
        )->assertUnprocessable()->assertJsonValidationErrors(['items.0.quantity' => 'Mate de cerámica: queda 1 en stock.']);

        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_the_color_is_chosen_and_taken_out_of_its_stock(): void
    {
        $product = $this->product(['stock' => 5]);
        $camel = $product->colors()->create(['name' => 'Camel', 'hex' => '#c49e74', 'position' => 0]);
        $white = $product->colors()->create(['name' => 'Blanco', 'hex' => '#ffffff', 'position' => 1]);
        app(Inventory::class)->countColors($product, [$camel->id => 3, $white->id => 2]);
        $line = fn (?int $color, int $quantity) => ['product_id' => $product->id, 'color_id' => $color, 'quantity' => $quantity];
        $cash = fn (int $units) => [['method' => 'cash', 'amount' => 1210 * $units]];

        $this->sell([$line(null, 1)], $cash(1))->assertJsonValidationErrors(['items.0.product_id' => 'elegí el color']);
        $this->sell([$line($white->id, 3)], $cash(3))->assertJsonValidationErrors(['items.0.quantity' => '(Blanco): quedan 2 en stock.']);
        $this->sell([$line($white->id, 1), $line($white->id, 1)], $cash(2))->assertJsonValidationErrors(['items.1.product_id' => 'repetido']);

        $this->sell([$line($camel->id, 1), $line($white->id, 2)], $cash(3))
            ->assertCreated()->assertJson(['stocks' => [$product->id => 2], 'color_stocks' => [$camel->id => 2, $white->id => 0]]);

        $sale = Sale::sole();
        $this->assertSame(['Camel', 'Blanco'], $sale->items->pluck('color_name')->all());
        $this->get(route('pos.sales.show', $sale))->assertOk()->assertSee('(Blanco)');
        $this->get(route('pos.sales.ticket', $sale))->assertOk()->assertSee('(Camel)');
    }

    public function test_colors_not_counted_yet_share_what_is_left(): void
    {
        $product = $this->product(['stock' => 3]);
        $camel = $product->colors()->create(['name' => 'Camel', 'hex' => '#c49e74', 'position' => 0]);
        $white = $product->colors()->create(['name' => 'Blanco', 'hex' => '#ffffff', 'position' => 1]);
        $items = fn (int $whites) => [
            ['product_id' => $product->id, 'color_id' => $camel->id, 'quantity' => 2],
            ['product_id' => $product->id, 'color_id' => $white->id, 'quantity' => $whites],
        ];

        $this->sell($items(2), [['method' => 'cash', 'amount' => 4840]])->assertJsonValidationErrors(['items.1.quantity' => 'queda 1 en stock']);
        $this->sell($items(1), [['method' => 'cash', 'amount' => 3630]])->assertCreated();
        $this->assertSame([0, 0, 0], [$product->fresh()->stock, $camel->fresh()->stock, $white->fresh()->stock]);
    }

    public function test_inactive_products_cannot_be_sold(): void
    {
        $product = $this->product(['is_active' => false]);

        $this->sell(
            [['product_id' => $product->id, 'quantity' => 1]],
            [['method' => 'cash', 'amount' => 1210]],
        )->assertUnprocessable()->assertJsonValidationErrors('items.0.product_id');
    }

    public function test_cash_tendered_must_cover_the_amount(): void
    {
        $product = $this->product();

        $this->sell(
            [['product_id' => $product->id, 'quantity' => 1]],
            [['method' => 'cash', 'amount' => 1210, 'tendered' => 1000]],
        )->assertUnprocessable()->assertJsonValidationErrors('payments.0.tendered');
    }

    public function test_pos_sales_list_detail_and_ticket_render(): void
    {
        $product = $this->product(['name' => 'Taza de loza']);

        $this->get(route('pos.index'))->assertOk()->assertSee('Taza de loza');

        $this->sell(
            [['product_id' => $product->id, 'quantity' => 1]],
            [['method' => 'mercado_pago', 'amount' => 1210]],
        )->assertCreated();
        $sale = Sale::sole();

        $this->get(route('pos.sales.index'))->assertOk()->assertSee('V-000001')->assertSee('$ 1.210,00');
        $this->get(route('pos.sales.show', $sale))->assertOk()->assertSee('Taza de loza')->assertSee('Mercado Pago');
        $this->get(route('pos.sales.ticket', $sale))->assertOk()->assertSee('@decobazar.db')->assertSee('no válido como factura');
    }
}
