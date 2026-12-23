<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\Ordering;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartAndOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function storeProduct(array $attributes = []): Product
    {
        return Product::factory()->create([
            'is_published' => true,
            'is_active' => true,
            'stock' => 5,
            'sale_price' => 1000,
            'tax_rate' => 21,
            ...$attributes,
        ]);
    }

    /**
     * Pedido pendiente armado como lo hace la tienda.
     *
     * @param  array<int, array{0: Product, 1: int}>  $items  [producto, cantidad]
     */
    private function pendingOrder(array $items): Order
    {
        $lines = collect($items)->map(fn (array $item) => [
            'product' => $item[0],
            'quantity' => $item[1],
            'subtotal' => $item[0]->final_price * $item[1],
        ]);

        return app(Ordering::class)
            ->place($lines, ['customer_name' => 'Ana', 'customer_phone' => '3388 458046'])
            ->load('items.product');
    }

    public function test_adding_to_cart_returns_the_count_and_never_exceeds_stock(): void
    {
        $product = $this->storeProduct(['stock' => 3]);

        $this->postJson(route('shop.cart.store'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertOk()
            ->assertJson(['count' => 2]);

        // Pide 5 más pero quedan 3 en total.
        $this->postJson(route('shop.cart.store'), ['product_id' => $product->id, 'quantity' => 5])
            ->assertOk()
            ->assertJson(['count' => 3]);

        $this->postJson(route('shop.cart.store'), ['product_id' => $product->id])
            ->assertJson(['count' => 3, 'message' => "Ya tenés en el carrito todas las unidades que quedan de {$product->shop_name}."]);
    }

    public function test_products_not_available_in_store_cannot_be_added(): void
    {
        $hidden = $this->storeProduct(['is_published' => false]);
        $soldOut = $this->storeProduct(['stock' => 0]);

        $this->postJson(route('shop.cart.store'), ['product_id' => $hidden->id])->assertUnprocessable()->assertJson(['count' => 0]);
        $this->postJson(route('shop.cart.store'), ['product_id' => $soldOut->id])->assertUnprocessable();
    }

    public function test_cart_page_lists_lines_and_drops_what_sold_out_meanwhile(): void
    {
        $mug = $this->storeProduct(['name' => 'Taza nórdica']);
        $plate = $this->storeProduct(['name' => 'Plato playo']);

        $this->postJson(route('shop.cart.store'), ['product_id' => $mug->id, 'quantity' => 2]);
        $this->postJson(route('shop.cart.store'), ['product_id' => $plate->id]);
        $plate->update(['stock' => 0]);   // se vendió en el local mientras tanto

        $this->get(route('shop.cart.index'))
            ->assertOk()
            ->assertSee('Taza nórdica')
            ->assertDontSee('Plato playo')
            ->assertViewHas('total', 2420.0)   // 2 × 1210
            ->assertViewHas('adjusted', true);
    }

    public function test_cart_quantities_can_be_changed_and_removed(): void
    {
        $product = $this->storeProduct();
        $this->post(route('shop.cart.store'), ['product_id' => $product->id]);

        $this->patch(route('shop.cart.update', $product), ['quantity' => 4])->assertRedirect(route('shop.cart.index'));
        $this->assertSame([$product->id => 4], session('cart'));

        $this->delete(route('shop.cart.destroy', $product));
        $this->assertSame([], session('cart'));
    }

    public function test_checkout_creates_a_pending_order_with_current_prices_without_touching_stock(): void
    {
        $product = $this->storeProduct(['name' => 'Prensa francesa', 'stock' => 5]);
        $this->post(route('shop.cart.store'), ['product_id' => $product->id, 'quantity' => 2]);

        // El precio cambió después de agregarlo: el pedido toma el de ahora.
        $product->update(['sale_price' => 2000]);

        $response = $this->post(route('shop.orders.store'), [
            'customer_name' => 'Ana López',
            'customer_phone' => '+54 9 3388 45-8046',
            'notes' => 'Retiro en el local',
        ]);

        $order = Order::sole();
        $response->assertRedirect(route('shop.orders.show', $order));

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertEquals(4840, $order->total);   // 2 × 2420
        $this->assertSame('Prensa francesa', $order->items->sole()->product_name);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame([], session('cart', []));

        $this->get(route('shop.orders.show', $order))
            ->assertOk()
            ->assertSee('P-000001')
            ->assertSee('https://wa.me/5492302582846?text='.rawurlencode('¡Hola! Quiero hacer el pedido P-000001:'), false);
    }

    public function test_checkout_requires_name_and_a_valid_phone(): void
    {
        $product = $this->storeProduct();
        $this->post(route('shop.cart.store'), ['product_id' => $product->id]);

        $this->post(route('shop.orders.store'), ['customer_name' => '', 'customer_phone' => 'no tengo'])
            ->assertSessionHasErrors(['customer_name', 'customer_phone']);

        $this->assertSame(0, Order::count());
    }

    public function test_checkout_with_an_empty_cart_goes_back_to_the_cart(): void
    {
        $this->post(route('shop.orders.store'), ['customer_name' => 'Ana', 'customer_phone' => '3388458046'])
            ->assertRedirect(route('shop.cart.index'));

        $this->assertSame(0, Order::count());
    }

    public function test_confirming_an_order_discounts_stock_with_a_web_order_movement(): void
    {
        $product = $this->storeProduct(['stock' => 5]);
        $order = $this->pendingOrder([[$product, 2]]);

        $this->post(route('erp.orders.status', $order), ['status' => 'confirmed'])
            ->assertRedirect(route('erp.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->confirmed_at);
        $this->assertSame(3, $product->fresh()->stock);

        $movement = StockMovement::where('type', StockMovementType::WebOrder)->sole();
        $this->assertSame(-2, $movement->quantity);
        $this->assertTrue($movement->reference->is($order));
    }

    public function test_confirming_fails_without_touching_anything_if_one_product_is_short(): void
    {
        $enough = $this->storeProduct(['stock' => 5]);
        $short = $this->storeProduct(['name' => 'Mate', 'stock' => 3]);
        $order = $this->pendingOrder([[$enough, 2], [$short, 3]]);
        $short->update(['stock' => 1]);   // se vendieron en el local antes de confirmar

        $this->from(route('erp.orders.show', $order))
            ->post(route('erp.orders.status', $order), ['status' => 'confirmed'])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertSame(5, $enough->fresh()->stock);   // no quedó descontado a medias
        $this->assertSame(0, StockMovement::where('type', StockMovementType::WebOrder)->count());
    }

    public function test_cancelling_a_confirmed_order_returns_the_stock(): void
    {
        $product = $this->storeProduct(['stock' => 5]);
        $order = $this->pendingOrder([[$product, 2]]);
        app(Ordering::class)->confirm($order);

        $this->post(route('erp.orders.status', $order), ['status' => 'cancelled']);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame([-2, 2], StockMovement::where('type', StockMovementType::WebOrder)->orderBy('id')->pluck('quantity')->all());
    }

    public function test_cancelling_a_pending_order_does_not_move_stock(): void
    {
        $product = $this->storeProduct(['stock' => 5]);
        $order = $this->pendingOrder([[$product, 2]]);

        $this->post(route('erp.orders.status', $order), ['status' => 'cancelled']);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(0, StockMovement::where('type', StockMovementType::WebOrder)->count());
    }

    public function test_status_changes_follow_the_order(): void
    {
        $order = $this->pendingOrder([[$this->storeProduct(), 1]]);

        // No se entrega sin confirmar (el stock no se descontó).
        $this->post(route('erp.orders.status', $order), ['status' => 'delivered'])->assertSessionHasErrors('status');

        app(Ordering::class)->confirm($order);
        $this->post(route('erp.orders.status', $order), ['status' => 'delivered']);
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);

        // Entregado no se cancela: sería una devolución.
        $this->post(route('erp.orders.status', $order), ['status' => 'cancelled'])->assertSessionHasErrors('status');
    }

    public function test_erp_lists_orders_by_status_and_shows_the_detail(): void
    {
        $pending = $this->pendingOrder([[$this->storeProduct(), 1]]);
        $cancelled = $this->pendingOrder([[$this->storeProduct(), 1]]);
        app(Ordering::class)->cancel($cancelled);

        $this->get(route('erp.orders.index', ['estado' => 'pending']))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->pluck('id')->all() === [$pending->id]);

        $this->get(route('erp.orders.show', $pending))
            ->assertOk()
            ->assertSee('Confirmar y descontar stock')
            ->assertSee('https://wa.me/5493388458046', false);
    }

    public function test_buy_now_without_javascript_goes_straight_to_the_cart(): void
    {
        $product = Product::factory()->create(['is_published' => true, 'is_active' => true, 'stock' => 5, 'category_id' => null]);

        $this->post(route('shop.cart.store'), ['product_id' => $product->id, 'quantity' => 2, 'buy_now' => '1'])
            ->assertRedirect(route('shop.cart.index'));

        $this->get(route('shop.cart.index'))->assertViewHas('lines', fn ($lines) => $lines->sole()['quantity'] === 2);
    }
}
