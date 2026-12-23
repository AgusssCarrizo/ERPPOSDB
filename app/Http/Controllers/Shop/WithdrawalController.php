<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\WithdrawalRequest;
use App\Models\StoreSetting;
use App\Models\Withdrawal;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Botón de arrepentimiento (Resolución 424/2020): sin registro ni otros trámites,
 * y el código de la solicitud se le da al cliente en el momento.
 */
class WithdrawalController extends Controller
{
    public function create(): View
    {
        $code = session('withdrawal_code');

        return view('shop.withdrawal', [
            'code' => $code,
            'whatsappUrl' => $code ? StoreSetting::current()->whatsappUrl("¡Hola! Pedí la devolución de una compra. Mi código es {$code}.") : null,
        ]);
    }

    public function store(WithdrawalRequest $request): RedirectResponse
    {
        $withdrawal = Withdrawal::create($request->validated());

        return to_route('shop.withdrawals.create')->with('withdrawal_code', $withdrawal->code);
    }
}
