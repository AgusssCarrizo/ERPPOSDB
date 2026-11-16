<?php

namespace App\Http\Controllers\Erp;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Ordering;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderStatusController extends Controller
{
    /**
     * Botones del pedido: Confirmar (descuenta stock), Entregado y Cancelar (devuelve el stock si ya se había descontado).
     */
    public function __invoke(Request $request, Order $order, Ordering $ordering): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)->only([OrderStatus::Confirmed, OrderStatus::Delivered, OrderStatus::Cancelled])],
        ]);

        $order->load('items.product');
        $hadStock = $order->status->holdsStock();

        match (OrderStatus::from($validated['status'])) {
            OrderStatus::Confirmed => $ordering->confirm($order),
            OrderStatus::Delivered => $ordering->deliver($order),
            OrderStatus::Cancelled => $ordering->cancel($order),
        };

        $message = match ($order->status) {
            OrderStatus::Confirmed => "Pedido {$order->number} confirmado: se descontó el stock.",
            OrderStatus::Delivered => "Pedido {$order->number} marcado como entregado.",
            default => "Pedido {$order->number} cancelado.".($hadStock ? ' El stock volvió al inventario.' : ''),
        };

        return to_route('erp.orders.show', $order)->with('success', $message);
    }
}
