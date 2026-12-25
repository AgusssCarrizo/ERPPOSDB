<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Http\Requests\Erp\DebtRequest;
use App\Models\Debt;
use App\Models\Distribution;
use App\Models\Partner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Deudas del negocio y reparto de ganancias (pantalla principal) + alta y corrección de deudas.
 */
class DebtController extends Controller
{
    public function index(): View
    {
        $debts = Debt::query()->with('partner')->withSum('payments', 'amount')->orderBy('date')->orderBy('id')->get();

        return view('erp.debts.index', [
            // Las saldadas quedan al final.
            'debts' => $debts->sortBy(fn (Debt $debt) => $debt->balance > 0 ? 0 : 1)->values(),
            'owed' => round((float) $debts->sum('balance'), 2),
            'partners' => Partner::query()->withSum('shares', 'amount')->withSum('repayments', 'amount')->orderBy('id')->get(),
            'distributions' => Distribution::query()->with(['shares.partner', 'debtPayments.debt'])->latest('date')->latest('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Debt);
    }

    public function store(DebtRequest $request): RedirectResponse
    {
        $debt = Debt::create($request->validated());

        return redirect()->route('erp.debts.index')->with('success', "Deuda {$debt->name} de ".money($debt->amount).' cargada.');
    }

    public function show(Debt $debt): View
    {
        return view('erp.debts.show', [
            'debt' => $debt->load('partner'),
            'payments' => $debt->payments()->latest('date')->latest('id')->get(),
        ]);
    }

    public function edit(Debt $debt): View
    {
        return $this->form($debt);
    }

    public function update(DebtRequest $request, Debt $debt): RedirectResponse
    {
        if ((float) $request->validated('amount') < $debt->paid) {
            throw ValidationException::withMessages(['amount' => 'Ya se devolvieron '.money($debt->paid).': la deuda no puede ser menor.']);
        }

        $debt->update($request->validated());

        return redirect()->route('erp.debts.show', $debt)->with('success', 'Deuda actualizada.');
    }

    public function destroy(Debt $debt): RedirectResponse
    {
        if ($debt->payments()->exists()) {
            return back()->with('error', 'Esta deuda ya tiene devoluciones: no se puede eliminar.');
        }

        $debt->delete();

        return redirect()->route('erp.debts.index')->with('success', 'Deuda eliminada.');
    }

    private function form(Debt $debt): View
    {
        return view('erp.debts.form', ['debt' => $debt, 'partners' => Partner::query()->orderBy('id')->get()]);
    }
}
