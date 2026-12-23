<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Producción: la tienda en su dominio y el ERP en la dirección de Render.
 */
class ShopDomainTest extends TestCase
{
    use RefreshDatabase;

    private const SHOP = 'https://tienda.test';

    private const ERP = 'https://erp.test';

    protected bool $signedIn = false;

    protected function setUp(): void
    {
        // Antes de arrancar la app: las rutas leen el dominio al cargarse.
        $this->setShopDomain('tienda.test');

        parent::setUp();

        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        $this->setShopDomain('');

        parent::tearDown();
    }

    public function test_shop_domain_serves_only_the_store(): void
    {
        $this->get(self::SHOP)->assertOk()->assertSee(self::SHOP.'/productos');

        $this->get(self::SHOP.'/nosotros')->assertOk();
        $this->get(self::SHOP.'/blanqueria')->assertOk();
        $this->get(self::SHOP.'/preguntas-frecuentes')->assertOk();

        foreach (['/erp', '/erp/productos', '/pos', '/ingresar', '/api/v1/caja'] as $path) {
            $this->get(self::SHOP.$path)->assertNotFound();
        }
    }

    public function test_erp_address_opens_the_erp(): void
    {
        $this->get(self::ERP)->assertRedirect(self::ERP.'/erp');
        $this->get(self::ERP.'/erp')->assertRedirect(self::ERP.'/ingresar');
        $this->get(self::ERP.'/ingresar')->assertOk()->assertSee(self::SHOP);
        $this->get(self::ERP.'/pos')->assertRedirect(self::ERP.'/ingresar');
    }

    public function test_store_links_on_the_erp_address_move_to_the_shop_domain(): void
    {
        $this->get(self::ERP.'/tienda')->assertMovedPermanently()->assertRedirect(self::SHOP.'/');
        $this->get(self::ERP.'/tienda/productos?ofertas=1')->assertRedirect(self::SHOP.'/productos?ofertas=1');
        $this->get(self::ERP.'/blanqueria')->assertRedirect(self::SHOP.'/blanqueria');
        $this->get(self::ERP.'/nosotros')->assertRedirect(self::SHOP.'/nosotros');
        $this->get(self::ERP.'/pedido/abc123')->assertRedirect(self::SHOP.'/pedido/abc123');
        $this->get(self::SHOP.'/tienda/carrito')->assertRedirect(self::SHOP.'/carrito');
    }

    public function test_a_customer_can_order_on_the_shop_domain(): void
    {
        $product = Product::factory()->create(['is_published' => true, 'is_active' => true, 'stock' => 5, 'category_id' => null]);

        $this->post(self::SHOP.'/carrito', ['product_id' => $product->id, 'quantity' => 1]);
        $this->get(self::SHOP.'/carrito')->assertOk()->assertSee(self::SHOP.'/pedido');

        $response = $this->post(self::SHOP.'/pedido', ['customer_name' => 'Ana', 'customer_phone' => '3388 458046']);

        $response->assertRedirect(self::SHOP.'/pedido/'.Order::sole()->token);
        $this->get($response->headers->get('Location'))->assertOk();
    }

    private function setShopDomain(string $domain): void
    {
        $_ENV['SHOP_DOMAIN'] = $_SERVER['SHOP_DOMAIN'] = $domain;
        putenv("SHOP_DOMAIN={$domain}");
    }
}
