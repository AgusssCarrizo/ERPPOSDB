<x-layouts.app title="Arrepentimientos">
    <x-slot:breadcrumbs>
        <span>Tienda online</span> <span class="mx-1.5 text-zinc-300">/</span> <span class="text-zinc-900">Arrepentimientos</span>
    </x-slot:breadcrumbs>

    <h1 class="text-2xl font-semibold tracking-tight">Arrepentimientos</h1>
    <p class="mt-1 max-w-3xl text-sm text-zinc-500">
        Clientes que pidieron devolver una compra con el botón de arrepentimiento. Por ley tienen {{ \App\Models\Withdrawal::LEGAL_DAYS }} días corridos
        desde que recibieron el producto, y el costo de la devolución lo pagás vos. Ya recibieron su código.
    </p>

    <div class="mt-6 overflow-hidden rounded-xl border border-zinc-200 bg-white">
        @if ($withdrawals->isEmpty())
            <div class="px-6 py-16 text-center">
                <h3 class="font-medium">No hay solicitudes</h3>
                <p class="mt-1 text-sm text-zinc-500">Cuando un cliente use el botón, aparece acá.</p>
            </div>
        @else
            <div class="relative overflow-x-auto">
                <table class="stack-table min-w-full divide-y divide-zinc-200 text-sm">
                    <thead class="bg-zinc-50 text-left text-xs font-medium tracking-wide text-zinc-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">Código</th>
                            <th class="px-4 py-3">Fecha</th>
                            <th class="px-4 py-3">Cliente</th>
                            <th class="px-4 py-3">Pedido</th>
                            <th class="px-4 py-3">Comentario</th>
                            <th class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach ($withdrawals as $withdrawal)
                            @php $order = $withdrawal->order(); @endphp
                            <tr>
                                <td data-label="Código" class="px-4 py-3 font-mono font-medium whitespace-nowrap">{{ $withdrawal->code }}</td>
                                <td data-label="Fecha" class="px-4 py-3 whitespace-nowrap text-zinc-600 tabular-nums">{{ $withdrawal->created_at->format('d/m/Y H:i') }}</td>
                                <td class="cell-title px-4 py-3">
                                    {{ $withdrawal->customer_name }}
                                    <span class="block text-xs text-zinc-500">{{ $withdrawal->customer_contact }}</span>
                                </td>
                                <td data-label="Pedido" class="px-4 py-3 whitespace-nowrap">
                                    @if ($order)
                                        <a href="{{ route('erp.orders.show', $order) }}" class="font-mono hover:text-indigo-600">{{ $order->number }}</a>
                                    @else
                                        <span class="text-zinc-500">{{ $withdrawal->order_number ?? '—' }}</span>
                                    @endif
                                </td>
                                <td data-label="Comentario" class="cell-full max-w-xs px-4 py-3 whitespace-pre-line text-zinc-600">{{ $withdrawal->reason ?? '—' }}</td>
                                <td class="cell-full px-4 py-3 text-right whitespace-nowrap">
                                    @if ($withdrawal->resolved_at)
                                        <span class="text-xs text-zinc-500">Resuelto el {{ $withdrawal->resolved_at->format('d/m/Y') }}</span>
                                    @else
                                        <form method="POST" action="{{ route('erp.withdrawals.update', $withdrawal) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-secondary cursor-pointer"><x-icon name="check" class="size-4" /> Marcar resuelto</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($withdrawals->hasPages())
                <div class="border-t border-zinc-200 px-4 py-3">{{ $withdrawals->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
