<?php

namespace Tests\Feature;

use App\Enums\StoreSection;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductStoryImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductStoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_story_is_a_1080x1920_png(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create([
            'image_path' => UploadedFile::fake()->image('foto.jpg', 400, 600)->store('products', 'public'),
        ]);

        $response = $this->get(route('erp.products.story', $product))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        [$width, $height] = getimagesizefromstring($response->getContent());
        $this->assertSame([1080, 1920], [$width, $height]);
    }

    public function test_story_can_be_downloaded(): void
    {
        $product = Product::factory()->create(['slug' => 'vela-aromatica']);

        $this->get(route('erp.products.story', ['product' => $product, 'descargar' => 1]))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="historia-vela-aromatica.png"');
    }

    public function test_story_renders_without_photo_and_with_very_long_names(): void
    {
        $product = Product::factory()->create([
            'name' => str_repeat('Juego de ollas de acero inoxidable ', 6),
            'image_path' => null,
        ]);

        $this->get(route('erp.products.story', $product))->assertOk();
    }

    public function test_story_uses_the_chosen_photo(): void
    {
        $this->withoutVite();
        Storage::fake('public');
        $product = Product::factory()->create(['image_path' => $this->storeSolidPhoto('portada.png', [255, 0, 0])]);
        $color = $product->colors()->create(['name' => 'Verde', 'hex' => '#00ff00']);
        $green = $product->photos()->create(['product_color_id' => $color->id, 'path' => $this->storeSolidPhoto('verde.png', [0, 255, 0])]);
        $blue = $product->photos()->create(['path' => $this->storeSolidPhoto('azul.png', [0, 0, 255])]);

        $this->assertSame([255, 0, 0], $this->photoColor(['product' => $product]));
        $this->assertSame([255, 0, 0], $this->photoColor(['product' => $product, 'foto' => 'portada']));
        $this->assertSame([0, 255, 0], $this->photoColor(['product' => $product, 'foto' => $green->id]));
        $this->assertSame([0, 0, 255], $this->photoColor(['product' => $product, 'foto' => $blue->id]));

        $this->get(route('erp.products.show', $product))
            ->assertOk()
            ->assertSee('Elegí la foto')
            ->assertSeeInOrder(['Portada', 'Verde', 'General']);
    }

    public function test_story_without_cover_uses_the_first_photo(): void
    {
        $this->withoutVite();
        Storage::fake('public');
        $product = Product::factory()->create(['image_path' => null]);
        $product->photos()->create(['path' => $this->storeSolidPhoto('azul.png', [0, 0, 255])]);

        $this->assertSame([0, 0, 255], $this->photoColor(['product' => $product]));
        $this->get(route('erp.products.show', $product))->assertOk()->assertDontSee('Elegí la foto');
    }

    public function test_story_rejects_a_photo_of_another_product(): void
    {
        $product = Product::factory()->create();
        $photo = Product::factory()->create()->photos()->create(['path' => 'products/otra.jpg']);

        $this->get(route('erp.products.story', ['product' => $product, 'foto' => $photo->id]))->assertNotFound();
    }

    public function test_product_list_sends_to_choose_the_photo_only_when_there_are_several(): void
    {
        $this->withoutVite();
        $single = Product::factory()->create();
        $several = Product::factory()->create();
        $several->photos()->create(['path' => 'products/otra.jpg']);

        $this->get(route('erp.products.index'))
            ->assertOk()
            ->assertSee(route('erp.products.story', ['product' => $single, 'descargar' => 1]))
            ->assertSee(route('erp.products.show', $several).'#historia');
    }

    public function test_background_depends_on_the_store_section(): void
    {
        $story = new ProductStoryImage;
        $bazaar = Category::factory()->create(['section' => StoreSection::Bazaar]);
        $linens = Category::factory()->create(['section' => StoreSection::Linens]);

        $this->assertSame('story/fondo-bazar.jpg', $story->backgroundFor(Product::factory()->for($bazaar)->create()));
        $this->assertSame('story/fondo-blanqueria.jpg', $story->backgroundFor(Product::factory()->for($linens)->create()));
        $this->assertSame('story/fondo-blanqueria.jpg', $story->backgroundFor(Product::factory()->create(['category_id' => null])));
    }

    public function test_price_uses_the_design_format(): void
    {
        $story = new ProductStoryImage;

        $this->assertSame('$45.000', $story->formatPrice(45000));
        $this->assertSame('$1.250.000', $story->formatPrice('1249999.60'));
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    private function storeSolidPhoto(string $name, array $rgb): string
    {
        $image = imagecreatetruecolor(400, 500);
        imagefill($image, 0, 0, imagecolorallocate($image, ...$rgb));
        ob_start();
        imagepng($image);
        Storage::disk('public')->put("products/{$name}", ob_get_clean());

        return "products/{$name}";
    }

    /**
     * Color de la historia en un punto que siempre cae dentro de la foto.
     *
     * @return array{int, int, int}
     */
    private function photoColor(array $parameters): array
    {
        $response = $this->get(route('erp.products.story', $parameters))->assertOk();
        $image = imagecreatefromstring($response->getContent());
        $color = imagecolorsforindex($image, imagecolorat($image, 400, 600));

        return [$color['red'], $color['green'], $color['blue']];
    }
}
