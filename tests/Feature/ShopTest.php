<?php

namespace Tests\Feature;

use App\Enums\StoreSection;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Producto que se puede vender en la tienda: publicado, activo y con stock.
     */
    private function storeProduct(array $attributes = []): Product
    {
        return Product::factory()->create([
            'is_published' => true,
            'is_active' => true,
            'stock' => 5,
            ...$attributes,
        ]);
    }

    public function test_home_lists_only_featured_products_available_in_store(): void
    {
        $featured = $this->storeProduct(['name' => 'Taza Nórdica', 'is_featured' => true]);
        $this->storeProduct(['name' => 'Mate sin corazón']);
        $this->storeProduct(['name' => 'Taza no publicada', 'is_featured' => true, 'is_published' => false]);
        $this->storeProduct(['name' => 'Taza agotada', 'is_featured' => true, 'stock' => 0]);
        $this->storeProduct(['name' => 'Taza inactiva', 'is_featured' => true, 'is_active' => false]);

        $hiddenCategory = Category::factory()->create(['is_active' => false]);
        $this->storeProduct(['name' => 'Taza de categoría inactiva', 'is_featured' => true, 'category_id' => $hiddenCategory->id]);

        $this->get(route('shop.home'))
            ->assertOk()
            ->assertViewHas('featured', fn ($products) => $products->pluck('id')->all() === [$featured->id])
            ->assertSee('Taza Nórdica')
            ->assertDontSee('Taza no publicada')
            ->assertDontSee('Taza agotada');
    }

    public function test_home_shows_categories_with_products_and_the_promo(): void
    {
        $withProducts = Category::factory()->create(['name' => 'Vajilla']);
        Category::factory()->create(['name' => 'Categoría vacía']);
        $promo = $this->storeProduct(['name' => 'Bandeja de madera', 'category_id' => $withProducts->id, 'sale_price' => 1000, 'tax_rate' => 21, 'compare_price' => 1500]);
        StoreSetting::current()->update(['promo_product_id' => $promo->id, 'promo_highlight' => 'Gourmet.']);

        $this->get(route('shop.home'))
            ->assertOk()
            ->assertViewHas('categories', fn ($categories) => $categories->pluck('id')->all() === [$withProducts->id])
            ->assertSee('Gourmet.')
            // Qué producto cuesta ese precio queda escrito junto al precio.
            ->assertSee('Bandeja de madera')
            ->assertSee('Precio especial')
            ->assertSee('$1.210')
            ->assertSee('$1.500');
    }

    public function test_promo_is_hidden_when_its_product_has_no_stock(): void
    {
        $promo = $this->storeProduct(['stock' => 0]);
        StoreSetting::current()->update(['promo_product_id' => $promo->id]);

        $this->get(route('shop.home'))
            ->assertOk()
            ->assertViewHas('promoProduct', null);
    }

    public function test_category_page_lists_its_available_products(): void
    {
        $category = Category::factory()->create();
        $mine = $this->storeProduct(['category_id' => $category->id]);
        $this->storeProduct(['category_id' => $category->id, 'stock' => 0]);
        $this->storeProduct();

        $this->get(route('shop.categories.show', $category))
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === [$mine->id]);
    }

    public function test_inactive_category_page_is_not_found(): void
    {
        $category = Category::factory()->create(['is_active' => false]);

        $this->get(route('shop.categories.show', $category))->assertNotFound();
    }

    public function test_search_filters_by_name_and_sorts_by_final_price(): void
    {
        $cheap = $this->storeProduct(['name' => 'Taza chica', 'sale_price' => 1000, 'tax_rate' => 21]);
        $expensive = $this->storeProduct(['name' => 'Taza grande', 'sale_price' => 1100, 'tax_rate' => 0]);
        $this->storeProduct(['name' => 'Plato playo']);

        // 1000 + 21% = 1210 es más caro que 1100 sin IVA.
        $this->get(route('shop.products.index', ['q' => 'taza', 'orden' => 'price_asc']))
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === [$expensive->id, $cheap->id]);
    }

    public function test_catalog_filters_by_category_final_price_and_offers(): void
    {
        $kitchen = Category::factory()->create(['name' => 'Cocina', 'slug' => 'cocina']);
        $deco = Category::factory()->create(['name' => 'Deco', 'slug' => 'deco']);

        // Precios finales con IVA: 1210, 2420 y 5000.
        $cheapPan = $this->storeProduct(['category_id' => $kitchen->id, 'sale_price' => 1000, 'tax_rate' => 21]);
        $pricyPan = $this->storeProduct(['category_id' => $kitchen->id, 'sale_price' => 2000, 'tax_rate' => 21, 'compare_price' => 3000]);
        $this->storeProduct(['category_id' => $deco->id, 'sale_price' => 5000, 'tax_rate' => 0]);

        $this->get(route('shop.products.index', ['categoria' => 'cocina']))
            ->assertOk()
            ->assertViewHas('title', 'Cocina')
            ->assertViewHas('products', fn ($products) => $products->pluck('id')->sort()->values()->all() === [$cheapPan->id, $pricyPan->id]);

        // El precio se filtra sobre el final con IVA (1000 + 21% = 1210 queda afuera de "desde 1500").
        $this->get(route('shop.products.index', ['desde' => 1500, 'hasta' => 3000]))
            ->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === [$pricyPan->id])
            // Los contadores de categoría respetan el precio: Deco (5000) se oculta.
            ->assertViewHas('filterCategories', fn ($categories) => $categories->pluck('matching_count', 'name')->all() === ['Cocina' => 1]);

        $this->get(route('shop.products.index', ['ofertas' => 1]))
            ->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === [$pricyPan->id]);

        // Una categoría inexistente no rompe: muestra todo.
        $this->get(route('shop.products.index', ['categoria' => 'no-existe', 'desde' => 'abc']))
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->count() === 3);
    }

    public function test_category_page_applies_the_same_filters(): void
    {
        $category = Category::factory()->create();
        $cheap = $this->storeProduct(['category_id' => $category->id, 'sale_price' => 1000, 'tax_rate' => 0]);
        $this->storeProduct(['category_id' => $category->id, 'sale_price' => 9000, 'tax_rate' => 0]);

        $this->get(route('shop.categories.show', [$category, 'hasta' => 2000]))
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === [$cheap->id])
            ->assertSee('Hasta $2.000');
    }

    public function test_uppercase_imported_names_are_humanized_in_the_store(): void
    {
        $product = $this->storeProduct(['name' => 'ESCOBILLA C/VASO ACERO NEGRO T/BAMBU', 'is_featured' => true]);

        $this->assertSame('Escobilla con vaso acero negro t/bambu', $product->shop_name);
        $this->assertSame('Canasto con tapa teca 3.7 lt.', Product::factory()->make(['name' => 'CANASTO C/TAPA TECA 3.7 Lt.'])->shop_name);
        // Si tiene bastantes minúsculas lo escribió alguien a mano: se respeta.
        $this->assertSame('Mate de calabaza c/bombilla', Product::factory()->make(['name' => 'Mate de calabaza c/bombilla'])->shop_name);

        $this->get(route('shop.home'))
            ->assertSee('Escobilla con vaso acero negro t/bambu')
            ->assertDontSee('ESCOBILLA C/VASO');
    }

    public function test_product_page_shows_price_with_tax_cart_button_and_whatsapp_link(): void
    {
        $product = $this->storeProduct(['name' => 'Prensa francesa', 'sale_price' => 10000, 'tax_rate' => 21]);

        $this->get(route('shop.products.show', $product))
            ->assertOk()
            ->assertSee('<span class="italic">Prensa</span> <b>francesa</b>', false)
            ->assertSee('$12.100')
            ->assertSee('https://wa.me/5492302582846?text=', false)
            ->assertSee('Agregar al carrito')
            ->assertSee('Comprar ahora')
            ->assertSee('Consultar por WhatsApp');
    }

    public function test_out_of_stock_product_page_is_still_visible(): void
    {
        $product = $this->storeProduct(['stock' => 0]);

        $this->get(route('shop.products.show', $product))
            ->assertOk()
            ->assertSee('Sin stock por ahora')
            ->assertSee('Consultar por WhatsApp')
            ->assertDontSee('Agregar al carrito')
            ->assertDontSee('Comprar ahora');
    }

    public function test_unpublished_product_page_is_not_found(): void
    {
        $product = $this->storeProduct(['is_published' => false]);

        $this->get(route('shop.products.show', $product))->assertNotFound();
    }

    public function test_about_page_shows_the_original_story_until_another_is_written(): void
    {
        $this->get(route('shop.about'))
            ->assertOk()
            ->assertSee('Selah nació de un sueño simple');

        StoreSetting::current()->update(['about_story' => "Primer párrafo.\r\n\r\nSegundo párrafo."]);

        $this->get(route('shop.about'))
            ->assertDontSee('Selah nació de un sueño simple')
            ->assertSee('<p>Primer párrafo.</p>', false)
            ->assertSee('<p>Segundo párrafo.</p>', false);
    }

    public function test_faq_answers_repeat_the_policies_from_the_erp(): void
    {
        StoreSetting::current()->update(['shipping_policy' => 'Enviamos solo a La Pampa.', 'returns_policy' => 'Cambios en 7 días.']);

        $this->get(route('shop.faq'))
            ->assertOk()
            ->assertSee('id="envios"', false)
            ->assertSee('Enviamos solo a La Pampa.')
            ->assertSee('Cambios en 7 días.')
            ->assertSee(route('shop.policies'));
    }

    public function test_sections_list_only_their_own_categories(): void
    {
        $sheets = Category::factory()->create(['name' => 'Ropa de cama', 'slug' => 'ropa-de-cama', 'section' => StoreSection::Linens]);
        $mugs = Category::factory()->create(['name' => 'Mates', 'slug' => 'mates', 'section' => StoreSection::Bazaar]);
        $clothes = Category::factory()->create(['name' => 'Indumentaria', 'section' => null]);
        $sheet = $this->storeProduct(['category_id' => $sheets->id]);
        $mug = $this->storeProduct(['category_id' => $mugs->id]);
        $this->storeProduct(['category_id' => $clothes->id]);
        $this->storeProduct(['category_id' => null]);

        $this->get('/blanqueria')
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === [$sheet->id])
            ->assertViewHas('filterCategories', fn ($categories) => $categories->pluck('id')->all() === [$sheets->id]);

        $this->get('/bazar')->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === [$mug->id]);

        // Una categoría de la otra sección se ignora en vez de mezclar productos.
        $this->get('/blanqueria?categoria=mates')->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === [$sheet->id]);

        // En "Todos los productos" sigue estando todo.
        $this->get(route('shop.products.index'))->assertViewHas('products', fn ($products) => $products->total() === 4);
    }

    public function test_home_and_menu_show_only_sections_with_products(): void
    {
        $sheets = Category::factory()->create(['section' => StoreSection::Linens]);
        Category::factory()->create(['section' => StoreSection::Bazaar]);
        $this->storeProduct(['category_id' => $sheets->id]);

        $this->get(route('shop.home'))
            ->assertOk()
            ->assertViewHas('sections', [StoreSection::Linens])
            ->assertSee(route('shop.sections.show', StoreSection::Linens))
            ->assertDontSee(route('shop.sections.show', StoreSection::Bazaar));
    }

    public function test_new_arrivals_show_recently_published_products_newest_first(): void
    {
        $this->travelTo('2027-03-01 12:00');
        $old = $this->storeProduct(['name' => 'Taza de siempre', 'published_at' => now()->subDays(Product::NEW_ARRIVAL_DAYS + 1)]);
        $first = $this->storeProduct(['name' => 'Borla nueva', 'published_at' => now()->subDays(3)]);
        $last = $this->storeProduct(['name' => 'Burlete nuevo', 'published_at' => now()->subDay()]);
        $this->storeProduct(['name' => 'Gancho agotado', 'stock' => 0]);
        $this->storeProduct(['name' => 'Gancho sin publicar', 'is_published' => false]);

        $this->get(route('shop.home'))
            ->assertOk()
            ->assertViewHas('newArrivals', fn ($products) => $products->pluck('id')->all() === [$last->id, $first->id]);

        $this->get(route('shop.new-arrivals'))
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === [$last->id, $first->id])
            ->assertDontSee($old->name);
    }

    public function test_products_loaded_when_the_shop_opened_are_not_new_arrivals(): void
    {
        $this->travelTo('2026-12-29 12:00');
        $this->storeProduct(['published_at' => '2026-12-23 10:00']);

        // Sin novedades no hay sección ni link en el menú.
        $this->get(route('shop.home'))
            ->assertOk()
            ->assertViewHas('newArrivals', fn ($products) => $products->isEmpty())
            ->assertDontSee(route('shop.new-arrivals'));
    }

    public function test_publication_date_is_set_only_the_first_time(): void
    {
        $this->travelTo('2027-03-01 12:00');
        $product = $this->storeProduct(['is_published' => false]);
        $this->assertNull($product->published_at);

        $product->update(['is_published' => true]);
        $this->travel(2)->months();
        $product->update(['is_published' => false]);
        $product->update(['is_published' => true]);

        $this->assertSame('2027-03-01', $product->fresh()->published_at->toDateString());
    }
}
