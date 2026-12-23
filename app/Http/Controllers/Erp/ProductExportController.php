<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\SpreadsheetWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Descarga todos los productos en Excel, sin importar los filtros del listado:
 * también los inactivos, los que no tienen stock y los que no están publicados.
 */
class ProductExportController extends Controller
{
    /**
     * Los encabezados son nombres que ProductImport reconoce, para que la planilla se pueda volver a importar.
     */
    private const COLUMNS = [
        ['label' => 'Nombre', 'width' => 45, 'format' => SpreadsheetWriter::TEXT],
        ['label' => 'Categoría', 'width' => 20, 'format' => SpreadsheetWriter::TEXT],
        ['label' => 'Marca', 'width' => 16, 'format' => SpreadsheetWriter::TEXT],
        ['label' => 'SKU', 'width' => 14, 'format' => SpreadsheetWriter::TEXT],
        ['label' => 'Código de barras', 'width' => 19, 'format' => SpreadsheetWriter::TEXT],
        ['label' => 'Costo', 'width' => 14, 'format' => SpreadsheetWriter::MONEY],
        ['label' => 'Margen %', 'width' => 12, 'format' => SpreadsheetWriter::NUMBER],
        ['label' => 'Precio sin IVA', 'width' => 16, 'format' => SpreadsheetWriter::MONEY],
        ['label' => 'IVA %', 'width' => 9, 'format' => SpreadsheetWriter::NUMBER],
        ['label' => 'Precio con IVA', 'width' => 16, 'format' => SpreadsheetWriter::MONEY],
        ['label' => 'Precio anterior', 'width' => 17, 'format' => SpreadsheetWriter::MONEY],
        ['label' => 'Stock', 'width' => 9, 'format' => SpreadsheetWriter::NUMBER],
        ['label' => 'Stock mínimo', 'width' => 15, 'format' => SpreadsheetWriter::NUMBER],
        ['label' => 'Unidad', 'width' => 12, 'format' => SpreadsheetWriter::TEXT],
        ['label' => 'Activo', 'width' => 10, 'format' => SpreadsheetWriter::TEXT],
        ['label' => 'Tienda', 'width' => 10, 'format' => SpreadsheetWriter::TEXT],
        ['label' => 'Destacado', 'width' => 13, 'format' => SpreadsheetWriter::TEXT],
        ['label' => 'Descripción', 'width' => 60, 'format' => SpreadsheetWriter::TEXT],
    ];

    public function __invoke(SpreadsheetWriter $writer): BinaryFileResponse
    {
        $rows = Product::query()
            ->with(['category', 'brand'])
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map($this->row(...));

        return response()
            ->download($writer->write('Productos', self::COLUMNS, $rows), 'productos-'.now()->format('Y-m-d').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }

    /**
     * Los importes van como números (no como "$ 1.234,56") para poder sumar y hacer cuentas en Excel.
     *
     * @return list<string|int|float|null>
     */
    private function row(Product $product): array
    {
        return [
            $product->name,
            $product->category?->name,
            $product->brand?->name,
            $product->sku,
            $product->barcode,
            (float) $product->cost_price,
            $product->margin,
            (float) $product->sale_price,
            (float) $product->tax_rate,
            $product->final_price,
            $product->compare_price === null ? null : (float) $product->compare_price,
            $product->stock,
            $product->min_stock,
            Product::UNITS[$product->unit] ?? $product->unit,
            $product->is_active ? 'Sí' : 'No',
            $product->is_published ? 'Sí' : 'No',
            $product->is_featured ? 'Sí' : 'No',
            $product->description,
        ];
    }
}
