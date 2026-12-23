<?php

namespace App\Http\Controllers\Erp;

use App\Enums\OrderPaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Ordering;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Cobro de un pedido web: al registrarlo entra a la Caja, en la fecha en que se cobró.
 */
class OrderPaymentController extends Controller
{
    public function store(Request $request, Order $order, Ordering $ordering): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', Rule::enum(OrderPaymentMethod::class)],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], [
            'payment_method.required' => 'Elegí cómo te pagaron.',
            'paid_on.required' => 'Poné la fecha del cobro.',
            'paid_on.before_or_equal' => 'La fecha del cobro no puede ser futura.',
        ], ['payment_method' => 'medio de pago', 'paid_on' => 'fecha del cobro']);

        $ordering->registerPayment($order, OrderPaymentMethod::from($validated['payment_method']), $validated['paid_on']);

        return to_route('erp.orders.show', $order)->with('success', "Cobro del pedido {$order->number} registrado: ya suma en la Caja.");
    }

    public function destroy(Order $order, Ordering $ordering): RedirectResponse
    {
        $ordering->removePayment($order);

        return to_route('erp.orders.show', $order)->with('success', "Se quitó el cobro del pedido {$order->number}: ya no suma en la Caja.");
    }
}
