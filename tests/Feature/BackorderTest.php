<?php

namespace Tests\Feature;

use App\Enums\AdjustmentReason;
use App\Enums\BackorderStatus;
use App\Models\Backorder;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\Inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackorderTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->customer = Customer::factory()->create(['name' => 'Marta']);
        // Precio final: 1210.
        $this->product = Product::factory()->create(['name' => 'Copas verdes', 'sale_price' => 1000, 'tax_rate' => 21, 'stock' => 0, 'is_active' => true]);
    }

    private function order(array $data = []): Backorder
    {
        $this->post(route('erp.backorders.store'), [
            'customer_id' => $this->customer->id, 'product_id' => $this->product->id, 'quantity' => 2, ...$data,
        ])->assertSessionHasNoErrors()->assertRedirect(route('erp.customers.show', $this->customer));

        return Backorder::latest('id')->first();
    }

    private function receive(int $quantity): void
    {
        app(Inventory::class)->adjust($this->product, $quantity, AdjustmentReason::cases()[0]);
    }

    public function test_waits_until_there_is_enough_stock(): void
    {
        $this->get(route('erp.backorders.create', ['cliente' => $this->customer->id]))->assertOk()->assertSee('Copas verdes');
        $backorder = $this->order();

        $this->assertFalse($backorder->is_ready);
        $this->get(route('erp.backorders.index'))->assertOk()->assertSee('Marta')->assertSee('Esperando stock');
        $this->get(route('erp.customers.index', ['ver' => 'encargos']))->assertSee('1 esperando');

        $this->receive(1);   // no alcanza: pidió 2
        $this->get(route('erp.backorders.index', ['estado' => 'listos']))->assertDontSee('Marta');

        $this->receive(1);
        $this->assertTrue($backorder->fresh()->is_ready);
        $this->get(route('erp.backorders.index', ['estado' => 'listos']))->assertSee('Marta')->assertSee(route('pos.index', ['encargo' => $backorder->id]));
    }

    public function test_deposit_stays_in_favor_and_is_used_when_selling(): void
    {
        $backorder = $this->order(['deposit' => 1000, 'deposit_method' => 'transfer']);
        $this->assertEquals(-1000, $this->customer->balance);
        $this->receive(2);

        $this->get(route('pos.index', ['encargo' => $backorder->id]))
            ->assertOk()
            ->assertViewHas('customerId', $this->customer->id)
            ->assertViewHas('backorder', ['id' => $backorder->id, 'customer_id' => $this->customer->id, 'product_id' => $this->product->id, 'quantity' => 2]);

        // Total 2420: paga 1420 y el resto sale de la seña.
        $this->postJson(route('pos.sales.store'), [
            'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
            'payments' => [['method' => 'cash', 'amount' => 1420]],
            'customer_id' => $this->customer->id, 'on_account' => 1000, 'backorder_id' => $backorder->id,
        ])->assertCreated();

        $this->assertEquals(0, $this->customer->balance);
        $this->assertSame(BackorderStatus::Delivered, $backorder->fresh()->status);
        $this->assertTrue($backorder->fresh()->sale->is(Sale::sole()));
        $this->assertSame(0, $this->product->fresh()->stock);
    }

    public function test_sale_cannot_deliver_someone_elses_backorder(): void
    {
        $backorder = $this->order();
        $this->receive(2);

        $this->postJson(route('pos.sales.store'), [
            'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
            'payments' => [['method' => 'cash', 'amount' => 2420]],
            'customer_id' => Customer::factory()->create()->id, 'backorder_id' => $backorder->id,
        ])->assertJsonValidationErrors('backorder_id');

        $this->assertSame(0, Sale::count());
        $this->assertSame(BackorderStatus::Waiting, $backorder->fresh()->status);
    }

    public function test_product_that_is_not_loaded_can_be_described(): void
    {
        $this->post(route('erp.backorders.store'), ['customer_id' => $this->customer->id, 'quantity' => 1])->assertSessionHasErrors('description');

        $backorder = $this->order(['product_id' => '', 'description' => 'Lámpara de mimbre']);

        $this->assertSame('Lámpara de mimbre', $backorder->product_name);
        $this->get(route('erp.backorders.index'))->assertOk()->assertSee('Lámpara de mimbre');
        $this->get(route('erp.customers.show', $this->customer))->assertOk()->assertSee('Lámpara de mimbre');
    }

    public function test_cancelling_keeps_the_deposit_in_favor_and_closes_it_once(): void
    {
        $backorder = $this->order(['deposit' => 500, 'deposit_method' => 'cash']);

        $this->patch(route('erp.backorders.update', $backorder), ['status' => 'cancelled'])->assertSessionHas('success');
        $this->assertSame(BackorderStatus::Cancelled, $backorder->fresh()->status);
        $this->assertEquals(-500, $this->customer->balance);

        $this->patch(route('erp.backorders.update', $backorder), ['status' => 'delivered'])->assertSessionHas('error');
        $this->assertSame(BackorderStatus::Cancelled, $backorder->fresh()->status);
    }
}
