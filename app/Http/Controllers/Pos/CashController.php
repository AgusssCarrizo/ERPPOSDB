<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Services\CashReport;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Caja: ventas por medio de pago, gastos y ganancia del período.
 */
class CashController extends Controller
{
    public function __invoke(Request $request): View
    {
        $dates = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $today = today()->toDateString();
        $periods = [
            'Hoy' => [$today, $today],
            'Esta semana' => [today()->startOfWeek(CarbonInterface::MONDAY)->toDateString(), $today],
            'Este mes' => [today()->startOfMonth()->toDateString(), $today],
            'Mes pasado' => [
                today()->startOfMonth()->subMonth()->toDateString(),
                today()->startOfMonth()->subDay()->toDateString(),
            ],
        ];

        // Sin fechas, muestra el mes en curso.
        $range = [$dates['from'] ?? $periods['Este mes'][0], $dates['to'] ?? $today];
        sort($range);   // si las pusieron al revés, se acomodan

        return view('pos.cash.index', [
            'report' => new CashReport(...$range),
            'periods' => $periods,
        ]);
    }
}
