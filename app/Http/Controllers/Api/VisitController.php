<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProductInquiry;
use App\Models\ProductView;
use App\Services\VisitReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Visitas de la tienda en JSON, para armar reportes: los mismos números de ERP → Visitas
 * (salen de VisitReport) más el detalle por día. Solo lee, y no incluye datos de clientes.
 *
 * GET /api/v1/visitas?from=2026-12-01&to=2026-12-21  (sin fechas: los últimos 30 días)
 */
class VisitController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $dates = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        // Igual que la pantalla: sin fechas, los últimos 30 días; si vienen al revés, se acomodan.
        $range = [$dates['from'] ?? today()->subDays(29)->toDateString(), $dates['to'] ?? today()->toDateString()];
        sort($range);

        $report = new VisitReport(...$range);

        return response()->json([
            'period' => ['from' => $report->from, 'to' => $report->to],
            'summary' => [
                'visits' => $report->visits(),
                'carts' => $report->carts(),
                'carts_rate' => $report->rate($report->carts()),
                'inquiries' => $report->inquiries(),
                'inquiries_rate' => $report->rate($report->inquiries()),
                'orders' => $report->orders(),
                'orders_rate' => $report->rate($report->orders()),
            ],
            'by_source' => $report->bySource(),
            'by_day' => $report->daily(),
            // Con foto, stock y publicado se ve por qué un producto muy mirado no se vende.
            'top_products' => $report->topProducts()->map(fn (ProductView $row) => [
                'product_id' => $row->product_id,
                'product' => $row->product->shop_name,
                'views' => (int) $row->views,
                'has_photo' => $row->product->image_path !== null,
                'is_published' => $row->product->is_published,
                'stock' => $row->product->stock,
            ]),
            'top_inquiries' => $report->topInquiries()->map(fn (ProductInquiry $row) => [
                'product_id' => $row->product_id,
                'product' => $row->product->shop_name,
                'inquiries' => (int) $row->inquiries,
                'stock' => $row->product->stock,
            ]),
            'by_month' => array_map(
                fn (array $row) => [...$row, 'month' => $row['month']->format('Y-m')],
                VisitReport::monthly(),
            ),
        ]);
    }
}
