<?php

namespace App\Services;

use App\Enums\CustomerMovementType;
use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\SalePaymentMethod;
use App\Models\CashTransfer;
use App\Models\CustomerMovement;
use App\Models\DebtPayment;
use App\Models\DistributionShare;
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
 *  - Plata (byMethod): cobros (del mostrador y de cuentas corrientes) menos gastos, pagos a proveedores
 *    que salieron de la caja, devoluciones a clientes, deudas devueltas y ganancias repartidas a los socios.
 *    El efectivo pasado a Mercado Pago sale de un medio y entra en el otro: el total no cambia.
 *  - Ganancia: ventas (precio final, el IVA no se resta) menos el costo de lo vendido, menos los gastos. Los pagos a
 *    proveedores NO se restan acá, porque esa mercadería ya se descuenta como costo al venderla.
 *    Devolver una deuda o repartir tampoco la baja: es lo que se hace con la ganancia.
 *    Lo que queda en cuenta corriente ya cuenta como ganancia al vender; cuando el cliente lo paga, solo entra la plata.
 */
class CashReport
{
    /** @var Collection<int, Expense> */
    public readonly Collection $expenses;

    /** @var Collection<int, SupplierPayment> */
    public readonly Collection $supplierPayments;

    /** @var Collection<int, Order> pedidos web cobrados en el período */
    public readonly Collection $webOrders;

    /** @var Collection<int, CustomerMovement> Pagos y devoluciones de clientes */
    public readonly Collection $customerMovements;

    /** @var Collection<int, DebtPayment> Devoluciones de deudas del negocio (sueltas o dentro de un reparto) */
    public readonly Collection $debtPayments;

    /** @var Collection<int, DistributionShare> Ganancia que se llevó cada socio */
    public readonly Collection $distributionShares;

    /** @var Collection<int, CashTransfer> Efectivo pasado a Mercado Pago */
    public readonly Collection $transfers;

    /** Ventas del mostrador (los pedidos web se cuentan aparte). */
    public readonly int $salesCount;

    public readonly float $sold;

    /** Parte de lo vendido que quedó en cuenta corriente */
    public readonly float $onAccount;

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
        $this->onAccount = round((float) $sales->sum('on_account'), 2);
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

        // Las deudas cargadas a mano no mueven plata, así que no van.
        $this->customerMovements = CustomerMovement::query()
            ->with('customer')
            ->whereIn('type', array_filter(CustomerMovementType::cases(), fn (CustomerMovementType $type) => $type->movesMoney()))
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->latest('date')
            ->latest('id')
            ->get();

        $this->debtPayments = DebtPayment::query()
            ->with('debt')
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->latest('date')
            ->latest('id')
            ->get();

        $this->distributionShares = DistributionShare::query()
            ->with(['partner', 'distribution'])
            ->whereHas('distribution', fn ($query) => $query->whereDate('date', '>=', $from)->whereDate('date', '<=', $to))
            ->get()
            ->sortByDesc(fn (DistributionShare $share) => [$share->distribution->date->timestamp, $share->distribution_id, -$share->id])
            ->values();

        $this->transfers = CashTransfer::query()->between($from, $to)->latest('date')->latest('id')->get();
    }

    /**
     * Lo vendido por la web (ya está incluido en $sold).
     */
    public function webSold(): float
    {
        return round((float) $this->webOrders->sum('total'), 2);
    }

    /**
     * Pagos a proveedores que se restan de la caja. Bajan la plata, no la ganancia.
     */
    public function purchasesPaid(): float
    {
        return round((float) $this->supplierPayments->sum('amount'), 2);
    }

    /**
     * Lo que entró menos lo que salió en el período, sumando todos los medios.
     */
    public function moneyLeft(): float
    {
        return round((float) collect($this->byMethod())->sum('balance'), 2);
    }

    public function transfersTotal(): float
    {
        return round((float) $this->transfers->sum('amount'), 2);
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
     * los demás (cheque, tarjeta...) aparecen si se usaron. Las transferencias van en el renglón de
     * Mercado Pago, porque salen y entran de esa misma cuenta.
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
            if ($this->paidWith($method->value) > 0 || $this->collectedWith($method->value) > 0) {
                $labels[$method->value] ??= $method->label();
            }
        }

        $mercadoPago = PaymentMethod::MercadoPago->value;
        $transfer = PaymentMethod::Transfer->value;
        $labels[$mercadoPago] = 'Mercado Pago y transferencias';
        unset($labels[$transfer]);

        $rows = [];

        foreach ($labels as $value => $label) {
            $methods = $value === $mercadoPago ? [$mercadoPago, $transfer] : [$value];
            $in = round(array_sum(array_map($this->collectedWith(...), $methods)), 2);
            $out = round(array_sum(array_map($this->paidWith(...), $methods)), 2);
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
     * Lo que entró por un medio: ventas del mostrador + pedidos web + pagos de cuentas corrientes de clientes
     * + el efectivo que se pasó, si es Mercado Pago.
     */
    private function collectedWith(string $method): float
    {
        $transferred = $method === PaymentMethod::MercadoPago->value ? $this->transfersTotal() : 0;

        return round(($this->collected[$method] ?? 0) + $this->customerMoney(CustomerMovementType::Payment, $method) + $transferred, 2);
    }

    private function customerMoney(CustomerMovementType $type, string $method): float
    {
        return (float) $this->customerMovements
            ->filter(fn (CustomerMovement $movement) => $movement->type === $type && $movement->method->value === $method)
            ->sum('amount');
    }

    /**
     * Lo que se pagó con un medio: gastos + pagos a proveedores que se restan de la caja + devoluciones a clientes
     * + deudas devueltas + ganancias repartidas + lo que se pasó a Mercado Pago, si es efectivo.
     */
    private function paidWith(string $method): float
    {
        $expenses = $this->expenses->filter(fn (Expense $expense) => $expense->method->value === $method)->sum('amount');
        $suppliers = $this->supplierPayments->filter(fn (SupplierPayment $payment) => $payment->method->value === $method)->sum('amount');

        $debts = $this->debtPayments->filter(fn (DebtPayment $payment) => $payment->method->value === $method)->sum('amount');
        $shares = $this->distributionShares->filter(fn (DistributionShare $share) => $share->distribution->method->value === $method)->sum('amount');
        $transferred = $method === PaymentMethod::Cash->value ? $this->transfersTotal() : 0;

        return round((float) $expenses + (float) $suppliers + (float) $debts + (float) $shares + $transferred + $this->customerMoney(CustomerMovementType::Refund, $method), 2);
    }
}
