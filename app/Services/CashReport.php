<?php

namespace App\Services;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\SalePaymentMethod;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\SupplierPayment;
use Illuminate\Support\Collection;

/**
 * Números de la Caja para un período: cuánto entró, cuánto salió y cuánto se ganó.
 * Suma las ventas del mostrador y los pedidos web cobrados (en la fecha del cobro).
 *
 * Son dos cuentas distintas:
 *  - Plata (byMethod): cobros menos gastos y pagos a proveedores que salieron de la caja.
 *  - Ganancia: ventas sin IVA menos el costo de lo vendido, menos los gastos. Los pagos a
 *    proveedores NO se restan acá, porque esa mercadería ya se descuenta como costo al venderla.
 */
class CashReport
{
    /** @var Collection<int, Expense> */
    public readonly Collection $expenses;

    /** @var Collection<int, SupplierPayment> */
    public readonly Collection $supplierPayments;

    /** @var Collection<int, Order> pedidos web cobrados en el período */
    public readonly Collection $webOrders;

    /** Ventas del mostrador (los pedidos web se cuentan aparte). */
    public readonly int $salesCount;

    public readonly float $sold;

    public readonly float $grossProfit;

    /** @var array<string, float> */
    private readonly array $collected;

    public function __construct(public readonly string $from, public readonly string $to)
    {
        $filters = ['from' => $from, 'to' => $to];
        $sales = Sale::query()->with('items')->filter($filters)->get();

        $this->salesCount = $sales->count();
        $this->webOrders = Order::query()
            ->with('items')
            ->whereDate('paid_on', '>=', $from)
            ->whereDate('paid_on', '<=', $to)
            ->latest('paid_on')
            ->latest('id')
            ->get();

        $this->sold = round((float) $sales->sum('total') + $this->webSold(), 2);
        $this->grossProfit = round((float) $sales->sum('profit') + (float) $this->webOrders->sum('profit'), 2);

        // Lo cobrado por medio de pago (el efectivo ya sin el vuelto).
        $collected = SalePayment::query()
            ->whereHas('sale', fn ($query) => $query->filter($filters))
            ->selectRaw('method, sum(amount) as total')
            ->groupBy('method')
            ->toBase()
            ->pluck('total', 'method')
            ->map(fn ($total) => (float) $total)
            ->all();

        foreach ($this->webOrders as $order) {
            $collected[$order->payment_method->value] = ($collected[$order->payment_method->value] ?? 0) + (float) $order->total;
        }

        $this->collected = $collected;

        $this->expenses = Expense::query()->between($from, $to)->latest('date')->latest('id')->get();

        $this->supplierPayments = SupplierPayment::query()
            ->with('supplier')
            ->where('from_register', true)
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->latest('date')
            ->latest('id')
            ->get();
    }

    /**
     * Lo vendido por la web (ya está incluido en $sold).
     */
    public function webSold(): float
    {
        return round((float) $this->webOrders->sum('total'), 2);
    }

    public function expensesTotal(): float
    {
        return round((float) $this->expenses->sum('amount'), 2);
    }

    public function netProfit(): float
    {
        return round($this->grossProfit - $this->expensesTotal(), 2);
    }

    /**
     * Entró / salió / diferencia por medio de pago. Los medios de cobro del mostrador están siempre;
     * los demás (transferencia, cheque...) aparecen si se usaron.
     *
     * @return list<array{label: string, in: float, out: float, balance: float}>
     */
    public function byMethod(): array
    {
        $labels = [];

        foreach (SalePaymentMethod::cases() as $method) {
            $labels[$method->value] = $method->label();
        }

        foreach (PaymentMethod::cases() as $method) {
            if (isset($this->collected[$method->value]) || $this->paidWith($method->value) > 0) {
                $labels[$method->value] ??= $method->label();
            }
        }

        $rows = [];

        foreach ($labels as $value => $label) {
            $in = round($this->collected[$value] ?? 0, 2);
            $out = $this->paidWith($value);
            $rows[] = ['label' => $label, 'in' => $in, 'out' => $out, 'balance' => round($in - $out, 2)];
        }

        return $rows;
    }

    /**
     * Gastos agrupados por tipo, de mayor a menor.
     *
     * @return Collection<int, array{label: string, total: float, share: float}>
     */
    public function byCategory(): Collection
    {
        $total = $this->expensesTotal();

        return $this->expenses
            ->groupBy(fn (Expense $expense) => $expense->category->value)
            ->map(fn (Collection $expenses, string $category) => [
                'label' => ExpenseCategory::from($category)->label(),
                'total' => round((float) $expenses->sum('amount'), 2),
                'share' => $total > 0 ? round((float) $expenses->sum('amount') / $total * 100, 1) : 0.0,
            ])
            ->sortByDesc('total')
            ->values();
    }

    /**
     * Lo que se pagó con un medio: gastos + pagos a proveedores desde la caja (siempre en efectivo).
     */
    private function paidWith(string $method): float
    {
        $expenses = $this->expenses->filter(fn (Expense $expense) => $expense->method->value === $method)->sum('amount');
        $suppliers = $this->supplierPayments->filter(fn (SupplierPayment $payment) => $payment->method->value === $method)->sum('amount');

        return round((float) $expenses + (float) $suppliers, 2);
    }
}
