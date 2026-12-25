<?php

namespace App\Http\Controllers\Erp;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Erp\DebtPaymentRequest;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Services\ProfitSharing;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Devoluciones sueltas de una deuda. Las que salen de un reparto se eliminan desde el reparto.
 */
class DebtPaymentController extends Controller
{
    public function create(Debt $debt): View
    {
        return view('erp.debts.payment', ['debt' => $debt, 'methods' => PaymentMethod::cases()]);
    }

    public function store(DebtPaymentRequest $request, Debt $debt, ProfitSharing $sharing): RedirectResponse
    {
        $payment = $sharing->pay($debt, $request->validated());

        return redirect()->route('erp.debts.show', $debt)->with('success', 'Devolución de '.money($payment->amount).' registrada.');
    }

    public function destroy(Debt $debt, DebtPayment $payment): RedirectResponse
    {
        abort_if($payment->distribution_id !== null, 404);

        $payment->delete();

        return redirect()->route('erp.debts.show', $debt)->with('success', 'Devolución eliminada: la deuda volvió a subir.');
    }
}
