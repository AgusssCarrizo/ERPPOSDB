<?php

namespace Tests\Feature;

use App\Enums\VisitSource;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\StoreVisit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitApiTest extends TestCase
{
    use RefreshDatabase;

    /** La API no usa sesión: se entra solo con el token. */
    protected bool $signedIn = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 12:00:00');
        config(['services.api.token' => 'secreto-de-prueba']);
    }

    public function test_returns_the_visits_of_the_period(): void
    {
        $order = Order::factory()->create(['status' => 'confirmed', 'confirmed_at' => '2026-12-22', 'total' => 1000]);
        $product = Product::factory()->create(['name' => 'Taza', 'image_path' => null, 'stock' => 4]);

        StoreVisit::create(['date' => '2026-12-22', 'source' => VisitSource::Instagram, 'added_to_cart' => true, 'order_id' => $order->id]);
        StoreVisit::create(['date' => '2026-12-23', 'source' => VisitSource::Instagram, 'asked_on_whatsapp' => true]);
        StoreVisit::create(['date' => '2026-12-01', 'source' => VisitSource::Google]);   // fuera del período
        ProductView::create(['date' => '2026-12-22', 'product_id' => $product->id, 'views' => 3]);

        $this->withToken('secreto-de-prueba')
            ->getJson('/api/v1/visitas?from=2026-12-20&to=2026-12-23')
            ->assertOk()
            ->assertJsonPath('period', ['from' => '2026-12-20', 'to' => '2026-12-23'])
            ->assertJsonPath('summary', ['visits' => 2, 'carts' => 1, 'carts_rate' => 50, 'inquiries' => 1, 'inquiries_rate' => 50, 'orders' => 1, 'orders_rate' => 50])
            ->assertJsonPath('by_source', [['label' => 'Instagram', 'visits' => 2, 'inquiries' => 1, 'orders' => 1, 'share' => 100]])
            ->assertJsonPath('by_day', [
                ['date' => '2026-12-22', 'visits' => 1, 'carts' => 1, 'inquiries' => 0, 'orders' => 1],
                ['date' => '2026-12-23', 'visits' => 1, 'carts' => 0, 'inquiries' => 1, 'orders' => 0],
            ])
            ->assertJsonPath('top_products.0.product', 'Taza')
            ->assertJsonPath('top_products.0.views', 3)
            ->assertJsonPath('top_products.0.has_photo', false)
            ->assertJsonPath('by_month.0.month', '2026-12')
            ->assertJsonPath('by_month.0.visits', 3)
            ->assertJsonPath('by_month.0.orders', 1);
    }

    public function test_rejects_requests_without_a_valid_token(): void
    {
        $this->getJson('/api/v1/visitas')->assertUnauthorized();
        $this->withToken('otro')->getJson('/api/v1/visitas')->assertUnauthorized();
    }
}
