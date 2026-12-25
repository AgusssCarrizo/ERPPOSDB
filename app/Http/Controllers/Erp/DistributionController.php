<?php

namespace App\Http\Controllers\Erp;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Erp\DistributionRequest;
use App\Models\Debt;
use App\Models\Distribution;
use App\Models\Partner;
use App\Services\CashReport;
use App\Services\ProfitSharing;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Repartir ganancias: primero las deudas, el resto en partes iguales.
 */
class DistributionController extends Controller
{
    public function create(): View
    {
        $month = today()->startOfMonth();
        $lastMonth = $month->copy()->subMonth();

        return view('erp.debts.distribute', [
            'debts' => Debt::query()->withSum('payments', 'amount')->orderBy('date')->orderBy('id')->get()
                ->filter(fn (Debt $debt) => $debt->balance > 0)->values(),
            'partners' => Partner::query()->orderBy('id')->get(),
            'methods' => PaymentMethod::cases(),
            // Ganancia final de la Caja, como referencia para saber cuánto repartir.
            'profits' => [
                'Mes pasado' => (new CashReport($lastMonth->toDateString(), $lastMonth->copy()->endOfMonth()->toDateString()))->netProfit(),
                'Este mes' => (new CashReport($month->toDateString(), today()->toDateString()))->netProfit(),
            ],
        ]);
    }

    public function store(DistributionRequest $request, ProfitSharing $sharing): RedirectResponse
    {
        $data = $request->validated();
        $distribution = $sharing->distribute(collect($data)->except('payments')->all(), $data['payments'] ?? []);

        return redirect()->route('erp.debts.index')->with('success', 'Reparto de '.money($distribution->amount).' registrado.');
    }

    /**
     * Borra también sus devoluciones (en cascada), así que las deudas vuelven a subir.
     */
    public function destroy(Distribution $distribution): RedirectResponse
    {
        $distribution->delete();

        return redirect()->route('erp.debts.index')->with('success', 'Reparto eliminado.');
    }
}
