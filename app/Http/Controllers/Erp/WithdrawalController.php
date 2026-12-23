<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WithdrawalController extends Controller
{
    /**
     * Solicitudes del botón de arrepentimiento: primero las que faltan resolver.
     */
    public function index(): View
    {
        return view('erp.withdrawals.index', [
            'withdrawals' => Withdrawal::query()
                ->orderByRaw('case when resolved_at is null then 0 else 1 end')
                ->latest()
                ->latest('id')
                ->paginate(25),
        ]);
    }

    /**
     * Marca la solicitud como resuelta. No toca el pedido ni el stock: eso se hace desde cada módulo.
     */
    public function update(Withdrawal $withdrawal): RedirectResponse
    {
        $withdrawal->update(['resolved_at' => $withdrawal->resolved_at ?? now()]);

        return to_route('erp.withdrawals.index')->with('success', "Solicitud {$withdrawal->code} resuelta.");
    }
}
