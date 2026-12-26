<?php

namespace Tests\Feature;

use App\Enums\VisitSource;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\StoreVisit;
use App\Services\VisitReport;
use App\Services\VisitTracker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreVisitsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-23 12:00:00');
    }

    public function test_pages_of_the_same_visitor_are_one_visit(): void
    {
        $product = Product::factory()->create(['is_published' => true, 'is_active' => true]);

        $response = $this->postJson(route('shop.visits.store'), ['path' => '/', 'tag' => 'instagram'])->assertNoContent();
        $visitId = $response->getCookie(VisitTracker::COOKIE)->getValue();

        $this->withCredentials()->withCookie(VisitTracker::COOKIE, $visitId)
            ->postJson(route('shop.visits.store'), ['path' => "/producto/{$product->slug}"])->assertNoContent();

        $visit = StoreVisit::sole();
        $this->assertSame(2, $visit->pages);
        $this->assertSame(VisitSource::Instagram, $visit->source);
        $this->assertSame(1, ProductView::sole()->views);
    }

    public function test_source_is_detected_from_tag_referrer_or_app(): void
    {
        $detect = fn (?string $tag, ?string $referrer, string $agent = 'Mozilla') => VisitSource::detect($tag, $referrer, $agent, 'tienda.test');

        $this->assertSame(VisitSource::WhatsApp, $detect('whatsapp', 'https://www.google.com/'));
        $this->assertSame(VisitSource::Google, $detect(null, 'https://www.google.com.ar/'));
        $this->assertSame(VisitSource::Facebook, $detect(null, 'https://l.facebook.com/'));
        $this->assertSame(VisitSource::Instagram, $detect(null, null, 'Mozilla Instagram 300.0'));
        $this->assertSame(VisitSource::Other, $detect(null, 'https://otra.com/'));
        $this->assertSame(VisitSource::Direct, $detect(null, 'https://tienda.test/productos'));
        $this->assertSame(VisitSource::Direct, $detect(null, null));
    }

    public function test_bots_are_not_counted(): void
    {
        $this->withHeader('User-Agent', 'Googlebot/2.1')->postJson(route('shop.visits.store'), ['path' => '/'])->assertNoContent();

        $this->assertSame(0, StoreVisit::count());
    }

    public function test_a_visit_that_buys_shows_up_in_the_report(): void
    {
        $product = Product::factory()->create(['is_published' => true, 'is_active' => true, 'stock' => 5]);
        $visit = StoreVisit::create(['date' => today(), 'source' => VisitSource::Instagram]);
        StoreVisit::create(['date' => today(), 'source' => VisitSource::Direct]);

        $this->withCookie(VisitTracker::COOKIE, (string) $visit->id);
        $this->post(route('shop.cart.store'), ['product_id' => $product->id]);
        $this->assertTrue($visit->fresh()->added_to_cart);
        $this->post(route('shop.orders.store'), ['customer_name' => 'Ana', 'customer_phone' => '3388458046']);
        $this->assertSame(Order::sole()->id, $visit->fresh()->order_id);

        $report = new VisitReport('2026-12-23', '2026-12-23');
        $this->assertSame([2, 1, 1], [$report->visits(), $report->carts(), $report->orders()]);
        $this->assertSame(50.0, $report->rate($report->orders()));

        $this->get(route('erp.visits.index'))->assertOk()->assertSee('Instagram')->assertSee('Diciembre 2026');
    }

    public function test_a_whatsapp_inquiry_is_counted_apart_from_orders(): void
    {
        $product = Product::factory()->create(['name' => 'Frasco Luminarc', 'is_published' => true, 'is_active' => true]);
        $hidden = Product::factory()->create(['is_published' => false]);
        $visit = StoreVisit::create(['date' => today(), 'source' => VisitSource::Instagram]);

        $this->withCredentials()->withCookie(VisitTracker::COOKIE, (string) $visit->id);
        // Varios toques de la misma persona son una sola consulta; el botón del pie no dice producto.
        foreach ([$product->id, $product->id, $hidden->id, null] as $productId) {
            $this->postJson(route('shop.visits.whatsapp'), ['product_id' => $productId])->assertNoContent();
        }

        $report = new VisitReport('2026-12-23', '2026-12-23');
        $this->assertSame([1, 0, 1, 0], [$report->visits(), $report->carts(), $report->inquiries(), $report->orders()]);
        $this->assertSame([[$product->id, 1]], $report->topInquiries()->map(fn ($row) => [$row->product_id, (int) $row->inquiries])->all());
        $this->get(route('erp.visits.index'))->assertSee('Consultas WhatsApp')->assertSee('Frasco Luminarc')->assertSee('1 · 100,0%');

        // Si después se borra el producto, la pantalla sigue andando.
        $product->delete();
        $this->get(route('erp.visits.index'))->assertOk()->assertSee('Frasco Luminarc');
    }

    public function test_browsing_a_lot_does_not_use_up_the_order_limit(): void
    {
        $product = Product::factory()->create(['is_published' => true, 'is_active' => true, 'stock' => 5]);

        for ($i = 0; $i < 12; $i++) {   // más que los 10 pedidos por minuto que se permiten
            $this->postJson(route('shop.visits.store'), ['path' => '/'])->assertNoContent();
        }

        $this->post(route('shop.cart.store'), ['product_id' => $product->id]);
        $this->post(route('shop.orders.store'), ['customer_name' => 'Ana', 'customer_phone' => '3388458046'])->assertRedirect();
        $this->assertSame(1, Order::count());
    }

    public function test_monthly_growth_compares_confirmed_orders_with_the_previous_month(): void
    {
        foreach (['2026-10-05' => 2, '2026-11-05' => 3, '2026-12-05' => 1] as $date => $count) {
            Order::factory()->count($count)->create(['status' => 'confirmed', 'confirmed_at' => $date, 'total' => 1000]);
        }
        Order::factory()->create(['status' => 'cancelled', 'confirmed_at' => '2026-11-06', 'total' => 1000]);

        [$december, $november, $october] = VisitReport::monthly();

        $this->assertSame(1, $december['orders']);
        $this->assertSame([3, 3000.0, 50.0], [$november['orders'], $november['sold'], $november['growth']]);
        $this->assertNull($october['growth']);   // septiembre no tuvo pedidos

        $this->get(route('erp.visits.index'))->assertSee('hay que llegar a <b>4</b>', false);
    }
}
