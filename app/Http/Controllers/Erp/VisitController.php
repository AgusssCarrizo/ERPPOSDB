<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Services\VisitReport;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VisitController extends Controller
{
    /**
     * Visitas de la tienda online: de dónde llegan, qué miran y cuántas terminan en pedido.
     */
    public function __invoke(Request $request): View
    {
        $today = today()->toDateString();
        $periods = [
            'hoy' => ['Hoy', $today, $today],
            '7-dias' => ['Últimos 7 días', today()->subDays(6)->toDateString(), $today],
            '30-dias' => ['Últimos 30 días', today()->subDays(29)->toDateString(), $today],
        ];
        $period = array_key_exists((string) $request->query('periodo'), $periods) ? $request->query('periodo') : '30-dias';
        [, $from, $to] = $periods[$period];

        return view('erp.visits.index', [
            'report' => new VisitReport($from, $to),
            'months' => VisitReport::monthly(),
            'periods' => $periods,
            'period' => $period,
        ]);
    }
}
