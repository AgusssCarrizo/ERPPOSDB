<x-layouts.app title="Pedidos">
    <x-slot:breadcrumbs>
        <span>Tienda online</span> <span class="mx-1.5 text-zinc-300">/</span> <span class="text-zinc-900">Pedidos</span>
    </x-slot:breadcrumbs>

    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Pedidos</h1>
        <p class="mt-1 text-sm text-zinc-500">Lo que piden por la tienda. Llegan como pendientes; el stock se descuenta recién cuando confirmás el pedido.</p>
    </div>

    {{-- Pestañas por estado --}}
    <nav class="mt-6 flex flex-wrap gap-2">
        <a href="{{ route('erp.orders.index') }}"
           @class(['rounded-full px-3 py-1.5 text-sm font-medium transition', 'bg-zinc-900 text-white' => ! $status, 'bg-white text-zinc-600 ring-1 ring-zinc-200 hover:text-zinc-900' => $status])>
            Todos <span class="ml-1 opacity-60 tabular-nums">{{ $counts->sum() }}</span>
        </a>
        @foreach (\App\Enums\OrderStatus::cases() as $case)
            <a href="{{ route('erp.orders.index', ['estado' => $case->value]) }}"
               @class(['rounded-full px-3 py-1.5 text-sm font-medium transition', 'bg-zinc-900 text-white' => $status === $case, 'bg-white text-zinc-600 ring-1 ring-zinc-200 hover:text-zinc-900' => $status !== $case])>
                {{ $case->label() }} <span class="ml-1 opacity-60 tabular-nums">{{ $counts[$case->value] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    <div class="mt-4 overflow-hidden rounded-xl border border-zinc-200 bg-white">
        @if ($orders->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-full bg-zinc-100 text-zinc-400"><x-icon name="shopping-bag" class="size-6" /></span>
                <h3 class="mt-4 font-medium">No hay pedidos para mostrar</h3>
                <p class="mt-1 text-sm text-zinc-500">Cuando alguien compre desde la tienda, aparece acá.</p>
            </div>
        @else
            <div class="relative overflow-x-auto">
                <table class="stack-table min-w-full divide-y divide-zinc-200 text-sm">
                    <thead class="bg-zinc-50 text-left text-xs font-medium tracking-wide text-zinc-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">Pedido</th>
                            <th class="px-4 py-3">Fecha</th>
                            <th class="px-4 py-3">Cliente</th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3">Cobro</th>
                            <th class="px-4 py-3 text-right">Unidades</th>
                            <th class="px-4 py-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach ($orders as $order)
                            <tr class="hover:bg-zinc-50/70">
                                <td class="cell-title px-4 py-3 whitespace-nowrap">
                                    <a href="{{ route('erp.orders.show', $order) }}" class="font-mono font-medium text-zinc-900 hover:text-indigo-600">{{ $order->number }}</a>
                                </td>
                                <td data-label="Fecha" class="px-4 py-3 whitespace-nowrap text-zinc-600 tabular-nums">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                <td data-label="Cliente" class="px-4 py-3">
                                    {{ $order->customer_name }}
                                    <span class="block text-xs text-zinc-500">{{ $order->customer_phone }}</span>
                                </td>
                                <td data-label="Estado" class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span>
                                </td>
                                <td data-label="Cobro" class="px-4 py-3 whitespace-nowrap">
                                    @if ($order->isPaid())
                                        {{ $order->payment_method->label() }}
                                    @elseif ($order->status->holdsStock())
                                        <span class="font-medium text-amber-700">Sin cobrar</span>
                                    @else
                                        <span class="text-zinc-400">—</span>
                                    @endif
                                </td>
                                <td data-label="Unidades" class="px-4 py-3 text-right tabular-nums">{{ (int) $order->units }}</td>
                                <td data-label="Total" class="px-4 py-3 text-right font-medium whitespace-nowrap tabular-nums">{{ money($order->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($orders->hasPages())
                <div class="border-t border-zinc-200 px-4 py-3">{{ $orders->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
