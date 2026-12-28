<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashTransfer;
use App\Models\CustomerMovement;
use App\Models\DebtPayment;
use App\Models\DistributionShare;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\SupplierPayment;
use App\Services\CashReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Caja en JSON para otros sistemas: los mismos números de /pos/caja (salen de CashReport)
 * más el detalle de las ventas y de los pedidos web cobrados en el período.
 * "sold" y las ganancias incluyen las dos cosas; "sales_count" son solo las ventas del mostrador.
 *
 * GET /api/v1/caja?from=2026-12-01&to=2026-12-21  (sin fechas: el mes en curso)
 */
class CashController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $dates = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        // Igual que la pantalla: sin fechas, el mes en curso; si vienen al revés, se acomodan.
        $range = [$dates['from'] ?? today()->startOfMonth()->toDateString(), $dates['to'] ?? today()->toDateString()];
        sort($range);

        $report = new CashReport(...$range);

        $sales = Sale::query()
            ->with(['items.product', 'payments'])
            ->filter(['from' => $report->from, 'to' => $report->to])
            ->oldest()
            ->get();

        return response()->json([
            'period' => ['from' => $report->from, 'to' => $report->to],
            'summary' => [
                'sales_count' => $report->salesCount,
                'web_orders_count' => $report->webOrders->count(),
                'sold' => $report->sold,
                'web_sold' => $report->webSold(),
                'on_account' => $report->onAccount,
                'gross_profit' => $report->grossProfit,
                'expenses' => $report->expensesTotal(),
                'net_profit' => $report->netProfit(),
                'purchases_paid' => $report->purchasesPaid(),
                'money_left' => $report->moneyLeft(),
            ],
            'by_method' => $report->byMethod(),
            'expenses_by_category' => $report->byCategory(),
            'expenses' => $report->expenses->map(fn (Expense $expense) => [
                'id' => $expense->id,
                'date' => $expense->date->toDateString(),
                'category' => $expense->category->value,
                'category_label' => $expense->category->label(),
                'description' => $expense->description,
                'method' => $expense->method->value,
                'method_label' => $expense->method->label(),
                'amount' => (float) $expense->amount,
            ]),
            'supplier_payments' => $report->supplierPayments->map(fn (SupplierPayment $payment) => [
                'id' => $payment->id,
                'date' => $payment->date->toDateString(),
                'supplier' => $payment->supplier->name,
                'method' => $payment->method->value,
                'method_label' => $payment->method->label(),
                'amount' => (float) $payment->amount,
                'note' => $payment->note,
            ]),
            // Pagos y devoluciones de cuentas corrientes: van con el id del cliente, sin datos personales.
            'customer_movements' => $report->customerMovements->map(fn (CustomerMovement $movement) => [
                'id' => $movement->id,
                'date' => $movement->date->toDateString(),
                'customer_id' => $movement->customer_id,
                'type' => $movement->type->value,
                'method' => $movement->method->value,
                'method_label' => $movement->method->label(),
                'amount' => (float) $movement->amount,
            ]),
            // Bajan la plata, no la ganancia.
            'debt_payments' => $report->debtPayments->map(fn (DebtPayment $payment) => [
                'id' => $payment->id,
                'date' => $payment->date->toDateString(),
                'debt' => $payment->debt->name,
                'method' => $payment->method->value,
                'method_label' => $payment->method->label(),
                'amount' => (float) $payment->amount,
            ]),
            'profit_shares' => $report->distributionShares->map(fn (DistributionShare $share) => [
                'id' => $share->id,
                'date' => $share->distribution->date->toDateString(),
                'partner' => $share->partner->name,
                'method' => $share->distribution->method->value,
                'method_label' => $share->distribution->method->label(),
                'amount' => (float) $share->amount,
            ]),
            // Efectivo pasado a Mercado Pago: ya está sumado en by_method (sale de uno, entra en el otro).
            'cash_transfers' => $report->transfers->map(fn (CashTransfer $transfer) => [
                'id' => $transfer->id,
                'date' => $transfer->date->toDateString(),
                'amount' => (float) $transfer->amount,
                'note' => $transfer->note,
            ]),
            'sales' => $sales->map(fn (Sale $sale) => [
                'id' => $sale->id,
                'number' => $sale->number,
                'created_at' => $sale->created_at->toIso8601String(),
                'subtotal' => (float) $sale->subtotal,
                'discount' => (float) $sale->discount,
                'total' => (float) $sale->total,
                'on_account' => (float) $sale->on_account,
                'customer_id' => $sale->customer_id,
                'profit' => $sale->profit,
                'change' => $sale->change,
                'notes' => $sale->notes,
                'payments' => $sale->payments->map(fn (SalePayment $payment) => [
                    'method' => $payment->method->value,
                    'method_label' => $payment->method->label(),
                    'amount' => (float) $payment->amount,
                    'tendered' => $payment->tendered === null ? null : (float) $payment->tendered,
                    'change' => $payment->change,
                ]),
                'items' => $sale->items->map(fn (SaleItem $item) => [
                    'product_id' => $item->product_id,
                    'product' => $item->product?->name,
                    'color' => $item->color_name,
                    'quantity' => $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'tax_rate' => (float) $item->tax_rate,
                    'unit_cost' => (float) $item->unit_cost,
                    'subtotal' => (float) $item->subtotal,
                ]),
            ]),
            'web_orders' => $report->webOrders->load('items.product')->map(fn (Order $order) => [
                'id' => $order->id,
                'number' => $order->number,
                'created_at' => $order->created_at->toIso8601String(),
                'paid_on' => $order->paid_on->toDateString(),
                'total' => (float) $order->total,
                'profit' => $order->profit,
                'method' => $order->payment_method->value,
                'method_label' => $order->payment_method->label(),
                'items' => $order->items->map(fn (OrderItem $item) => [
                    'product_id' => $item->product_id,
                    'product' => $item->product?->name,
                    'quantity' => $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'tax_rate' => (float) $item->tax_rate,
                    'unit_cost' => (float) $item->unit_cost,
                    'subtotal' => (float) $item->subtotal,
                ]),
            ]),
        ]);
    }
}
