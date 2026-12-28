<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\CashTransferRequest;
use App\Models\CashTransfer;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pases de efectivo a Mercado Pago (se ven en la Caja).
 */
class CashTransferController extends Controller
{
    public function create(): View
    {
        return view('pos.cash.transfer');
    }

    public function store(CashTransferRequest $request): RedirectResponse
    {
        $transfer = CashTransfer::create($request->validated());

        return redirect()->route('pos.cash.index')
            ->with('success', 'Pasaste '.money($transfer->amount).' de efectivo a Mercado Pago.');
    }

    public function destroy(CashTransfer $transfer): RedirectResponse
    {
        $transfer->delete();

        return redirect()->route('pos.cash.index')->with('success', 'Pase a Mercado Pago eliminado.');
    }
}
