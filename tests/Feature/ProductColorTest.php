<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Services\Inventory;
use App\Services\Ordering;
use App\Services\ProductPhotoLoader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductColorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
    }

    private function sheets(int $stock = 6): Product
    {
        $product = Product::factory()->create(['name' => 'Sábana King 1200 hilos', 'stock' => $stock, 'is_active' => true, 'is_published' => true]);
        $product->colors()->create(['name' => 'Camel', 'hex' => '#c49e74', 'position' => 0]);
        $product->colors()->create(['name' => 'Blanco', 'hex' => '#ffffff', 'position' => 1]);

        return $product;
    }

    public function test_colors_and_photos_are_managed_from_the_erp(): void
    {
        $product = Product::factory()->create(['name' => 'Sábana King']);

        $this->post(route('erp.products.colors.store', $product), ['name' => 'Camel', 'hex' => '#c49e74'])->assertSessionHasNoErrors();
        $this->post(route('erp.products.colors.store', $product), ['name' => 'Camel', 'hex' => '#c49e74'])->assertSessionHasErrorsIn('colors', 'name');
        $color = $product->colors()->sole();

        $this->post(route('erp.products.photos.store', $product), [
            'product_color_id' => $color->id,
            'photos' => [UploadedFile::fake()->create('Gemini_Generated_Image.jpg', 100, 'image/jpeg')],
        ])->assertSessionHasNoErrors();

        $photo = $product->photos()->sole();
        $this->assertStringStartsWith('products/sabana-king-camel-', $photo->path);
        Storage::disk('public')->assertExists($photo->path);
        $this->get(route('erp.products.show', $product))->assertOk()->assertSee($photo->url);

        // Una foto de otro producto no se puede borrar desde este.
        $this->delete(route('erp.products.photos.destroy', [Product::factory()->create(), $photo]))->assertNotFound();

        $this->delete(route('erp.products.colors.destroy', [$product, $color]))->assertRedirect();
        $this->assertSame(0, $product->photos()->count());
        Storage::disk('public')->assertMissing($photo->path);
    }

    public function test_gallery_shows_photos_by_color_and_the_cover_only_without_them(): void
    {
        $product = $this->sheets();
        $product->update(['image_path' => 'products/portada.jpg']);
        $product->photos()->create(['path' => 'products/todos.jpg']);
        $this->assertSame([null, null], array_column($product->fresh()->gallery(), 'color'));

        $camel = $product->colors->first();
        $product->photos()->create(['path' => 'products/camel.jpg', 'product_color_id' => $camel->id]);
        $this->assertSame([$camel->id, null], array_column($product->fresh()->gallery(), 'color'));

        $this->get(route('shop.products.show', $product))->assertOk()->assertSee('Camel')->assertSee('Blanco');
    }

    public function test_the_chosen_color_travels_to_the_order(): void
    {
        $product = $this->sheets();
        [$camel, $white] = $product->colors;

        $this->postJson(route('shop.cart.store'), ['product_id' => $product->id])->assertUnprocessable();
        $this->postJson(route('shop.cart.store'), ['product_id' => $product->id, 'color_id' => $camel->id, 'quantity' => 2])
            ->assertOk()->assertJson(['message' => 'Agregaste Sábana King 1200 hilos (Camel) al carrito.']);
        $this->postJson(route('shop.cart.store'), ['product_id' => $product->id, 'color_id' => $white->id])->assertJson(['count' => 3]);
        $this->get(route('shop.cart.index'))->assertOk()->assertSee('Camel')->assertSee('Blanco');

        $this->post(route('shop.orders.store'), ['customer_name' => 'Ana', 'customer_phone' => '2302 123456']);

        $order = Order::sole();
        $this->assertSame(['Sábana King 1200 hilos (Camel)', 'Sábana King 1200 hilos (Blanco)'], $order->items->pluck('product_name')->all());
        $this->assertStringContainsString('2 × Sábana King 1200 hilos (Camel)', $order->whatsappMessage());
    }

    public function test_colors_share_the_stock_until_it_is_counted_by_color(): void
    {
        $product = $this->sheets(stock: 3);
        [$camel, $white] = $product->colors;

        $this->post(route('shop.cart.store'), ['product_id' => $product->id, 'color_id' => $camel->id, 'quantity' => 2]);
        $this->post(route('shop.cart.store'), ['product_id' => $product->id, 'color_id' => $white->id, 'quantity' => 5]);
        $this->assertSame(["{$product->id}-{$camel->id}" => 2, "{$product->id}-{$white->id}" => 1], session('cart'));

        // Se vendieron 2 en el local y se quitó el blanco: queda 1 camel.
        $product->update(['stock' => 1]);
        $white->delete();
        $this->get(route('shop.cart.index'))->assertOk();
        $this->assertSame(["{$product->id}-{$camel->id}" => 1], session('cart'));

        $this->delete(route('shop.cart.destroy', $product), ['color_id' => $camel->id]);
        $this->assertSame([], session('cart'));
    }

    public function test_counting_by_color_splits_the_stock_and_corrects_the_total(): void
    {
        $product = $this->sheets(stock: 6);
        [$camel, $white] = $product->colors;

        $this->put(route('erp.products.colors.stock', $product), ['stock' => [$camel->id => 4]])->assertSessionHasErrorsIn('colorStock', "stock.{$white->id}");
        $this->put(route('erp.products.colors.stock', $product), ['stock' => [$camel->id => 4, $white->id => 1]])->assertSessionHasNoErrors();

        $this->assertSame([5, 4, 1], [$product->fresh()->stock, $camel->fresh()->stock, $white->fresh()->stock]);
        $movement = $product->stockMovements()->latest('id')->first();
        $this->assertSame([-1, 'Por color: Camel 4, Blanco 1'], [$movement->quantity, $movement->note]);
        $this->get(route('erp.products.show', $product))->assertOk()->assertSee('4 en stock');
    }

    public function test_the_store_sells_each_color_up_to_its_stock(): void
    {
        $product = $this->sheets(stock: 3);
        [$camel, $white] = $product->colors;
        app(Inventory::class)->countColors($product, [$camel->id => 0, $white->id => 3]);

        $this->get(route('shop.products.show', $product))->assertOk()->assertSee('<s>Camel</s>', false)->assertDontSee('<s>Blanco</s>', false);
        $this->postJson(route('shop.cart.store'), ['product_id' => $product->id, 'color_id' => $camel->id])
            ->assertUnprocessable()->assertJson(['message' => 'No quedan unidades de Sábana King 1200 hilos (Camel).']);
        $this->postJson(route('shop.cart.store'), ['product_id' => $product->id, 'color_id' => $white->id, 'quantity' => 5])->assertJson(['count' => 3]);
    }

    public function test_confirming_an_order_takes_the_color_out_and_cancelling_returns_it(): void
    {
        $product = $this->sheets(stock: 5);
        [$camel, $white] = $product->colors;
        app(Inventory::class)->countColors($product, [$camel->id => 3, $white->id => 2]);

        $this->post(route('shop.cart.store'), ['product_id' => $product->id, 'color_id' => $camel->id, 'quantity' => 2]);
        $this->post(route('shop.orders.store'), ['customer_name' => 'Ana', 'customer_phone' => '2302 123456']);
        $order = Order::sole();
        $this->get(route('erp.orders.show', $order))->assertOk();

        app(Ordering::class)->confirm($order);
        $this->assertSame([3, 1, 2], [$product->fresh()->stock, $camel->fresh()->stock, $white->fresh()->stock]);

        app(Ordering::class)->cancel($order->fresh());
        $this->assertSame([5, 3, 2], [$product->fresh()->stock, $camel->fresh()->stock, $white->fresh()->stock]);
    }

    public function test_an_order_is_not_confirmed_without_stock_of_its_color(): void
    {
        $product = $this->sheets(stock: 5);
        [$camel, $white] = $product->colors;

        $this->post(route('shop.cart.store'), ['product_id' => $product->id, 'color_id' => $camel->id, 'quantity' => 2]);
        $this->post(route('shop.orders.store'), ['customer_name' => 'Ana', 'customer_phone' => '2302 123456']);
        app(Inventory::class)->countColors($product, [$camel->id => 1, $white->id => 4]);

        $this->assertThrows(fn () => app(Ordering::class)->confirm(Order::sole()), ValidationException::class);
        $this->assertSame([5, 1, 4], [$product->fresh()->stock, $camel->fresh()->stock, $white->fresh()->stock]);
    }

    public function test_deleting_a_color_leaves_its_units_unassigned(): void
    {
        $product = $this->sheets(stock: 5);
        [$camel, $white] = $product->colors;
        app(Inventory::class)->countColors($product, [$camel->id => 3, $white->id => 2]);

        $this->delete(route('erp.products.colors.destroy', [$product, $camel]));

        $product = $product->fresh();
        $this->assertSame([5, 3, 5], [$product->stock, $product->unassignedStock(), $product->availableStock($white)]);
    }

    public function test_adjustments_are_made_on_one_color(): void
    {
        $product = $this->sheets(stock: 5);
        [$camel, $white] = $product->colors;
        $adjust = fn (array $data) => $this->post(route('erp.inventory.store'), [
            'product_id' => $product->id, 'mode' => 'remove', 'quantity' => 2, 'reason' => 'breakage', ...$data,
        ]);

        // Sin contar por color no se sabe cuántas hay de cada uno.
        $adjust(['color_id' => $camel->id])->assertSessionHasErrors('color_id');
        app(Inventory::class)->countColors($product, [$camel->id => 3, $white->id => 2]);

        $adjust([])->assertSessionHasErrors('color_id');
        $adjust(['color_id' => $camel->id, 'quantity' => 4])->assertSessionHasErrors('quantity');
        $adjust(['color_id' => $camel->id])->assertSessionHasNoErrors();
        $adjust(['color_id' => $white->id, 'mode' => 'count', 'quantity' => 6])->assertSessionHasNoErrors();

        $this->assertSame([7, 1, 6], [$product->fresh()->stock, $camel->fresh()->stock, $white->fresh()->stock]);
        $this->assertSame('Blanco', $product->stockMovements()->latest('id')->first()->color_name);
        $this->get(route('erp.inventory.create', ['product' => $product->id]))->assertOk();
        $this->get(route('erp.inventory.index'))->assertOk()->assertSee('Blanco');
    }

    public function test_the_king_sheets_are_loaded_once(): void
    {
        $product = Product::factory()->create(['name' => 'Sábana King 1200 hilos', 'description' => null, 'image_path' => null]);
        $migration = require database_path('migrations/2026_12_26_120001_load_sabana_king_1200_photos.php');

        $migration->up();
        $migration->up();

        $product->refresh();
        $this->assertSame(['Camel', 'Gris oscuro', 'Blanco'], $product->colors->pluck('name')->all());
        $this->assertCount(7, $product->photos);
        $this->assertStringContainsString('2 fundas', $product->description);
        $product->photos->pluck('path')->push($product->image_path)->each(fn (string $path) => Storage::disk('public')->assertExists($path));
    }

    public function test_cacharel_sheets_are_created_once_with_photos_and_initial_stock(): void
    {
        Category::factory()->create(['name' => 'Ropa de cama', 'slug' => 'ropa-de-cama', 'is_active' => true]);
        Product::factory()->create(['sku' => 'DB-00001']);
        $migration = require database_path('migrations/2026_12_26_130000_load_cacharel_hotel_photos.php');

        $migration->up();
        $migration->up();

        $product = Product::where('name', 'like', 'Sábanas Cacharel%')->sole();
        $this->assertSame('DB-00002', $product->sku);
        $this->assertEquals(92000.0, $product->final_price);
        $this->assertSame(1, $product->stockMovements()->sole()->stock_after);
        $this->assertSame('products/sabanas-cacharel-hotel-paquete.jpg', $product->image_path);
        $this->get(route('shop.products.show', $product))->assertOk()->assertSee('100% algodón')->assertSee('sabanas-cacharel-hotel-cama.jpg');
        $this->assertCount(3, $product->gallery());
    }

    public function test_photo_loader_keeps_what_was_loaded_by_hand(): void
    {
        $product = Product::factory()->create(['description' => 'Escrita a mano', 'image_path' => 'products/mia.jpg']);

        app(ProductPhotoLoader::class)->load($product->sku, 'sabanas-cacharel-hotel', ['paquete', 'cama'], 'Otra');

        $product->refresh();
        $this->assertSame('Escrita a mano', $product->description);
        $this->assertSame('products/mia.jpg', $product->image_path);
        $this->assertCount(3, $product->gallery());
    }
}
