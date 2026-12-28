<x-layouts.app title="Caja">
    <x-slot:breadcrumbs>
        <span>Punto de venta</span> <span class="mx-1.5 text-zinc-300">/</span> <span class="text-zinc-900">Caja</span>
    </x-slot:breadcrumbs>

    @php
        $netProfit = $report->netProfit();
        $moneyLeft = $report->moneyLeft();
        $operations = $report->salesCount + $report->webOrders->count();
        // money() pone el signo después del $; acá un negativo se lee mejor como "− $ 1.000,00".
        $signed = fn (float $amount) => ($amount < 0 ? '− ' : '').money(abs($amount));
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Caja</h1>
            <p class="mt-1 text-sm text-zinc-500">Lo que entró por el mostrador y la web, lo que gastaste y cuánto te quedó de ganancia.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('pos.transfers.create') }}" class="btn-secondary"><x-icon name="arrow-right" class="size-4" /> Pasar efectivo a Mercado Pago</a>
            <a href="{{ route('pos.expenses.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Agregar gasto</a>
        </div>
    </div>

    {{-- Período --}}
    <form method="GET" class="filter-bar mt-6 flex flex-wrap items-center gap-3 rounded-xl border border-zinc-200 bg-white p-3">
        <div class="flex flex-wrap gap-1">
            @foreach ($periods as $label => [$from, $to])
                @php $isActive = $report->from === $from && $report->to === $to; @endphp
                <a href="{{ route('pos.cash.index', ['from' => $from, 'to' => $to]) }}"
                   @class([
                       'rounded-md px-3 py-2 text-sm font-medium transition',
                       'bg-indigo-50 text-indigo-700' => $isActive,
                       'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900' => ! $isActive,
                   ])>{{ $label }}</a>
            @endforeach
        </div>
        <label class="flex items-center gap-2 text-sm text-zinc-500">
            Desde <input type="date" name="from" value="{{ $report->from }}" class="form-input w-auto" onchange="this.form.submit()">
        </label>
        <label class="flex items-center gap-2 text-sm text-zinc-500">
            Hasta <input type="date" name="to" value="{{ $report->to }}" class="form-input w-auto" onchange="this.form.submit()">
        </label>
    </form>

    {{-- Resumen --}}
    <div class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-3">
        <x-stat-card :label="'Vendido · '.$operations.' '.($operations === 1 ? 'venta' : 'ventas')" :value="money($report->sold)" icon="receipt" tone="indigo"
                     :href="route('pos.sales.index', ['from' => $report->from, 'to' => $report->to])" />
        <x-stat-card label="Ganancia de las ventas" :value="$signed($report->grossProfit)" icon="tag" />
        <x-stat-card label="Gastos" :value="money($report->expensesTotal())" icon="minus" tone="amber" />
        <x-stat-card label="Ganancia final" :value="$signed($netProfit)" icon="banknotes" :tone="$netProfit < 0 ? 'rose' : 'emerald'" />
        <x-stat-card label="Compras pagadas" :value="money($report->purchasesPaid())" icon="truck" tone="amber" />
        <x-stat-card label="Quedó en la caja" :value="$signed($moneyLeft)" icon="calculator" :tone="$moneyLeft < 0 ? 'rose' : 'emerald'" />
    </div>
    <p class="mt-2 text-xs text-zinc-500">
        @if ($report->webOrders->isNotEmpty())
            Vendido y ganancia incluyen {{ money($report->webSold()) }} de la tienda online ({{ $report->webOrders->count() }} {{ $report->webOrders->count() === 1 ? 'pedido cobrado' : 'pedidos cobrados' }}).
        @endif
        Ganancia de las ventas: lo vendido sin IVA menos el costo de los productos. Ganancia final: eso menos los gastos.
        Quedó en la caja: toda la plata que entró menos la que salió, incluidas las compras pagadas.
        @if ($report->onAccount > 0)
            De lo vendido, {{ money($report->onAccount) }} quedaron en cuenta corriente: cuentan como ganancia, pero esa plata todavía no entró.
        @endif
    </p>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Plata por medio de pago --}}
        <section class="card overflow-hidden lg:col-span-2">
            <header class="card-header">
                <h2 class="font-medium">Plata por medio de pago</h2>
                <p class="text-sm text-zinc-500">Movimientos de este período; no es el saldo de tus cuentas.</p>
            </header>
            <div class="relative overflow-x-auto">
                <table class="stack-table min-w-full divide-y divide-zinc-200 text-sm">
                    <thead class="bg-zinc-50 text-left text-xs font-medium tracking-wide text-zinc-500 uppercase">
                        <tr>
                            <th class="px-5 py-3">Medio</th>
                            <th class="px-5 py-3 text-right">Entró</th>
                            <th class="px-5 py-3 text-right">Salió</th>
                            <th class="px-5 py-3 text-right">Diferencia</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach ($report->byMethod() as $row)
                            <tr>
                                <td class="cell-title px-5 py-3 font-medium whitespace-nowrap">{{ $row['label'] }}</td>
                                <td data-label="Entró" class="px-5 py-3 text-right whitespace-nowrap tabular-nums">{{ $row['in'] > 0 ? money($row['in']) : '—' }}</td>
                                <td data-label="Salió" class="px-5 py-3 text-right whitespace-nowrap tabular-nums">{{ $row['out'] > 0 ? $signed(-$row['out']) : '—' }}</td>
                                <td data-label="Diferencia" @class(['px-5 py-3 text-right font-medium whitespace-nowrap tabular-nums', 'text-rose-600' => $row['balance'] < 0])>{{ $signed($row['balance']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Gastos por tipo --}}
        <section class="card">
            <header class="card-header"><h2 class="font-medium">En qué se gastó</h2></header>
            <div class="space-y-4 p-5">
                @forelse ($report->byCategory() as $category)
                    <div>
                        <div class="flex justify-between gap-3 text-sm">
                            <span class="text-zinc-600">{{ $category['label'] }}</span>
                            <span class="font-medium whitespace-nowrap tabular-nums">{{ money($category['total']) }}</span>
                        </div>
                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-zinc-100">
                            <div class="h-full rounded-full bg-amber-400" style="width: {{ $category['share'] }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-zinc-500">No hay gastos en este período.</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Detalle de gastos --}}
    <section class="card mt-6 overflow-hidden">
        <header class="card-header"><h2 class="font-medium">Gastos</h2></header>
        @if ($report->expenses->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="text-sm text-zinc-500">No cargaste gastos en este período.</p>
                <a href="{{ route('pos.expenses.create') }}" class="btn-secondary mt-4"><x-icon name="plus" class="size-4" /> Agregar gasto</a>
            </div>
        @else
            <div class="relative overflow-x-auto">
                <table class="stack-table min-w-full divide-y divide-zinc-200 text-sm">
                    <thead class="bg-zinc-50 text-left text-xs font-medium tracking-wide text-zinc-500 uppercase">
                        <tr>
                            <th class="px-5 py-3">Fecha</th>
                            <th class="px-5 py-3">Gasto</th>
                            <th class="px-5 py-3">Medio</th>
                            <th class="px-5 py-3 text-right">Importe</th>
                            <th class="px-5 py-3"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach ($report->expenses as $expense)
                            <tr class="hover:bg-zinc-50/70">
                                <td data-label="Fecha" class="px-5 py-3 whitespace-nowrap text-zinc-600 tabular-nums">{{ $expense->date->format('d/m/Y') }}</td>
                                <td class="cell-title px-5 py-3">
                                    <p class="font-medium">{{ $expense->description }}</p>
                                    <p class="text-xs text-zinc-500">{{ $expense->category->label() }}</p>
                                </td>
                                <td data-label="Medio" class="px-5 py-3 whitespace-nowrap text-zinc-600">{{ $expense->method->label() }}</td>
                                <td data-label="Importe" class="px-5 py-3 text-right font-medium whitespace-nowrap tabular-nums">{{ money($expense->amount) }}</td>
                                <td class="cell-full px-5 py-3">
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('pos.expenses.edit', $expense) }}" class="icon-btn" title="Editar"><x-icon name="pencil" class="size-4" /></a>
                                        <form method="POST" action="{{ route('pos.expenses.destroy', $expense) }}" onsubmit="return confirm('¿Eliminar este gasto?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="icon-btn hover:bg-rose-50 hover:text-rose-600" title="Eliminar"><x-icon name="trash" class="size-4" /></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Efectivo pasado a Mercado Pago --}}
    @if ($report->transfers->isNotEmpty())
        <section class="card mt-6 overflow-hidden">
            <header class="card-header">
                <h2 class="font-medium">Efectivo pasado a Mercado Pago</h2>
                <p class="text-sm text-zinc-500">Es la misma plata en otro lugar: no cambia lo vendido ni la ganancia.</p>
            </header>
            <ul class="divide-y divide-zinc-100 text-sm">
                @foreach ($report->transfers as $transfer)
                    <li class="flex items-center justify-between gap-4 px-5 py-3">
                        <span class="text-zinc-600">
                            <span class="tabular-nums">{{ $transfer->date->format('d/m/Y') }}</span>@if ($transfer->note) · {{ $transfer->note }}@endif
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="font-medium whitespace-nowrap tabular-nums">{{ money($transfer->amount) }}</span>
                            <form method="POST" action="{{ route('pos.transfers.destroy', $transfer) }}" onsubmit="return confirm('¿Eliminar este pase? La plata vuelve a figurar en efectivo.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="icon-btn hover:bg-rose-50 hover:text-rose-600" title="Eliminar"><x-icon name="trash" class="size-4" /></button>
                            </form>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Pedidos de la tienda online cobrados en el período --}}
    @if ($report->webOrders->isNotEmpty())
        <section class="card mt-6 overflow-hidden">
            <header class="card-header">
                <h2 class="font-medium">Pedidos web cobrados</h2>
                <p class="text-sm text-zinc-500">Cuentan el día que los cobraste. Se registran desde cada pedido.</p>
            </header>
            <ul class="divide-y divide-zinc-100 text-sm">
                @foreach ($report->webOrders as $order)
                    <li class="flex items-center justify-between gap-4 px-5 py-3">
                        <span class="text-zinc-600">
                            <span class="tabular-nums">{{ $order->paid_on->format('d/m/Y') }}</span> ·
                            <a href="{{ route('erp.orders.show', $order) }}" class="font-mono font-medium text-zinc-900 hover:text-indigo-600">{{ $order->number }}</a> ·
                            {{ $order->customer_name }} · {{ $order->payment_method->label() }}
                        </span>
                        <span class="font-medium whitespace-nowrap tabular-nums">{{ money($order->total) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Pagos y devoluciones de cuentas corrientes --}}
    @if ($report->customerMovements->isNotEmpty())
        <section class="card mt-6 overflow-hidden">
            <header class="card-header">
                <h2 class="font-medium">Cuentas corrientes de clientes</h2>
                <p class="text-sm text-zinc-500">Pagos de deudas y señas. Suman plata, pero no ganancia: esa se cuenta al vender.</p>
            </header>
            <ul class="divide-y divide-zinc-100 text-sm">
                @foreach ($report->customerMovements as $movement)
                    @php $isRefund = $movement->type === \App\Enums\CustomerMovementType::Refund; @endphp
                    <li class="flex items-center justify-between gap-4 px-5 py-3">
                        <span class="text-zinc-600">
                            <span class="tabular-nums">{{ $movement->date->format('d/m/Y') }}</span> ·
                            <a href="{{ route('erp.customers.show', $movement->customer) }}" class="font-medium text-zinc-900 hover:text-indigo-600">{{ $movement->customer->name }}</a>
                            · {{ $movement->type->label() }} · {{ $movement->method->label() }}
                        </span>
                        <span @class(['font-medium whitespace-nowrap tabular-nums', 'text-rose-600' => $isRefund])>{{ $signed($isRefund ? -$movement->amount : (float) $movement->amount) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Deudas del negocio devueltas y ganancias repartidas --}}
    @if ($report->debtPayments->isNotEmpty() || $report->distributionShares->isNotEmpty())
        <section class="card mt-6 overflow-hidden">
            <header class="card-header">
                <h2 class="font-medium"><a href="{{ route('erp.debts.index') }}" class="hover:text-indigo-600">Deudas y reparto</a></h2>
                <p class="text-sm text-zinc-500">Bajan la plata, pero no la ganancia: es lo que hicieron con ella.</p>
            </header>
            <ul class="divide-y divide-zinc-100 text-sm">
                @foreach ($report->debtPayments as $payment)
                    <li class="flex items-center justify-between gap-4 px-5 py-3">
                        <span class="text-zinc-600">
                            <span class="tabular-nums">{{ $payment->date->format('d/m/Y') }}</span> ·
                            <a href="{{ route('erp.debts.show', $payment->debt) }}" class="font-medium text-zinc-900 hover:text-indigo-600">{{ $payment->debt->name }}</a>
                            · Devolución de deuda · {{ $payment->method->label() }}
                        </span>
                        <span class="font-medium whitespace-nowrap tabular-nums">{{ money($payment->amount) }}</span>
                    </li>
                @endforeach
                @foreach ($report->distributionShares as $share)
                    <li class="flex items-center justify-between gap-4 px-5 py-3">
                        <span class="text-zinc-600">
                            <span class="tabular-nums">{{ $share->distribution->date->format('d/m/Y') }}</span> ·
                            <span class="font-medium text-zinc-900">{{ $share->partner->name }}</span>
                            · Ganancia repartida · {{ $share->distribution->method->label() }}
                        </span>
                        <span class="font-medium whitespace-nowrap tabular-nums">{{ money($share->amount) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Pagos a proveedores marcados como "Restar de la Caja" --}}
    @if ($report->supplierPayments->isNotEmpty())
        <section class="card mt-6 overflow-hidden">
            <header class="card-header">
                <h2 class="font-medium">Compras pagadas a proveedores</h2>
                <p class="text-sm text-zinc-500">Se restan de la caja, pero no la ganancia: la mercadería se descuenta como costo cuando la vendés.</p>
            </header>
            <ul class="divide-y divide-zinc-100 text-sm">
                @foreach ($report->supplierPayments as $payment)
                    <li class="flex items-center justify-between gap-4 px-5 py-3">
                        <span class="text-zinc-600">
                            <span class="tabular-nums">{{ $payment->date->format('d/m/Y') }}</span> ·
                            <a href="{{ route('erp.suppliers.show', $payment->supplier) }}" class="font-medium text-zinc-900 hover:text-indigo-600">{{ $payment->supplier->name }}</a>
                            · {{ $payment->method->label() }}
                        </span>
                        <span class="font-medium whitespace-nowrap tabular-nums">{{ money($payment->amount) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.app>
