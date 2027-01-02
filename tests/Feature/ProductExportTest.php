<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductImport;
use App\Services\SpreadsheetReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductExportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Descarga la planilla y la lee con el mismo lector de la importación.
     *
     * @return list<array{line: int, values: array<string, string>}>
     */
    private function export(array $query = []): array
    {
        $response = $this->get(route('erp.products.export', $query));
        $response->assertOk()->assertDownload('productos-'.now()->format('Y-m-d').'.xlsx');

        $path = $response->baseResponse->getFile()->getPathname();

        try {
            return (new SpreadsheetReader)->read($path, 'xlsx');
        } finally {
            unlink($path);
        }
    }

    public function test_exports_every_product_ignoring_the_list_filters(): void
    {
        // Más que los 15 de una página del listado, con los que suelen quedar afuera.
        Product::factory()->count(20)->create();
        Product::factory()->outOfStock()->create(['name' => 'Inactivo sin stock', 'is_active' => false, 'is_published' => false]);
        Product::factory()->create(['name' => 'Eliminado'])->delete();

        $names = array_column(array_column($this->export(['q' => 'nada', 'status' => 'active']), 'values'), 'nombre');

        $this->assertCount(21, $names);
        $this->assertContains('Inactivo sin stock', $names);
        $this->assertNotContains('Eliminado', $names);
    }

    public function test_row_has_the_product_data(): void
    {
        Product::factory()->for(Category::factory()->create(['name' => 'Baño & Cocina']))->create([
            'name' => "Vaso <térmico> \"x6\"\x0B", 'sku' => '00123', 'barcode' => '7790001234567', 'description' => null,
            'cost_price' => 1000, 'sale_price' => 1500, 'tax_rate' => 10.5, 'compare_price' => 2000,
            'stock' => 7, 'min_stock' => 2, 'is_active' => true, 'is_published' => false,
        ]);

        $values = $this->export()[0]['values'];

        $this->assertSame('Vaso <térmico> "x6"', $values['nombre'], 'Sin caracteres de control: dañan el archivo.');
        $this->assertSame('Baño & Cocina', $values['categoria']);
        $this->assertSame('00123', $values['sku'], 'Los códigos van como texto, con sus ceros.');
        $this->assertSame('7790001234567', $values['codigo_de_barras']);
        $this->assertEquals(1000, $values['costo']);
        $this->assertEquals(50, $values['margen']);
        $this->assertEquals(1500, $values['precio_sin_iva']);
        $this->assertEquals(10.5, $values['iva']);
        $this->assertEquals(1658, $values['precio_con_iva'], 'El precio final va en pesos enteros.');
        $this->assertEquals(2000, $values['precio_anterior']);
        $this->assertEquals(7, $values['stock']);
        $this->assertSame('Sí', $values['activo']);
        $this->assertSame('No', $values['tienda']);
    }

    public function test_exported_sheet_can_be_imported_again(): void
    {
        $product = Product::factory()->create(['cost_price' => 1234.56, 'sale_price' => 2345.67, 'tax_rate' => 21, 'unit' => 'kg']);
        $rows = $this->export();
        $product->forceDelete();

        $checked = app(ProductImport::class)->check($rows);

        $this->assertSame([], $checked[0]['errors']);
        // El precio sin IVA sale del final (entero): puede moverse unos centavos, pero el cliente paga lo mismo.
        $this->assertEquals($product->final_price, $checked[0]['data']['final_price']);
        $this->assertEqualsWithDelta(2345.67, $checked[0]['data']['net_price'], 0.5);
        $this->assertSame('kg', $checked[0]['data']['unit']);
        $this->assertSame($product->barcode, $checked[0]['data']['barcode']);
    }

    public function test_requires_login(): void
    {
        auth()->logout();

        $this->get(route('erp.products.export'))->assertRedirect(route('login'));
    }
}
