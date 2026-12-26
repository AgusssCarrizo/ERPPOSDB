<x-layouts.app title="Encargos">
    <x-slot:breadcrumbs>
        <span>ERP</span> <span class="mx-1.5 text-zinc-300">/</span>
        <a href="{{ route('erp.customers.index') }}" class="hover:text-zinc-900">Clientes</a> <span class="mx-1.5 text-zinc-300">/</span>
        <span class="text-zinc-900">Encargos</span>
    </x-slot:breadcrumbs>

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Encargos</h1>
            <p class="mt-1 text-sm text-zinc-500">Lo que te pidieron y todavía no tenés. Cuando cargás la compra y alcanza el stock, el encargo pasa solo a "Ya hay stock".</p>
        </div>
        <a href="{{ route('erp.backorders.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Anotar encargo</a>
    </div>

    <div class="mt-6 flex flex-wrap gap-1 rounded-xl border border-zinc-200 bg-white p-3">
        @foreach (['waiting' => 'Pendientes', 'listos' => 'Ya hay stock', 'delivered' => 'Entregados', 'cancelled' => 'Cancelados'] as $value => $label)
            <a href="{{ route('erp.backorders.index', ['estado' => $value]) }}"
               @class([
                   'rounded-md px-3 py-2 text-sm font-medium transition',
                   'bg-indigo-50 text-indigo-700' => $tab === $value,
                   'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900' => $tab !== $value,
               ])>{{ $label }} <span class="opacity-60 tabular-nums">{{ $counts[$value] ?? 0 }}</span></a>
        @endforeach
    </div>

    <div class="mt-4 overflow-hidden rounded-xl border border-zinc-200 bg-white">
        @if ($backorders->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-full bg-zinc-100 text-zinc-400"><x-icon name="archive" class="size-6" /></span>
                <h3 class="mt-4 font-medium">No hay encargos para mostrar</h3>
            </div>
        @else
            <div class="relative overflow-x-auto">
                <table class="stack-table min-w-full divide-y divide-zinc-200 text-sm">
                    <thead class="bg-zinc-50 text-left text-xs font-medium tracking-wide text-zinc-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">Fecha</th>
                            <th class="px-4 py-3">Cliente</th>
                            <th class="px-4 py-3">Producto</th>
                            <th class="px-4 py-3 text-right">Cantidad</th>
                            <th class="px-4 py-3 text-right">Stock hoy</th>
                            <th class="px-4 py-3 text-right">Seña</th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach ($backorders as $backorder)
                            <tr class="hover:bg-zinc-50/70">
                                <td data-label="Fecha" class="px-4 py-3 whitespace-nowrap text-zinc-600 tabular-nums">{{ $backorder->created_at->format('d/m/Y') }}</td>
                                <td class="cell-title px-4 py-3">
                                    <a href="{{ route('erp.customers.show', $backorder->customer) }}" class="font-medium text-zinc-900 hover:text-indigo-600">{{ $backorder->customer->name }}</a>
                                    <span class="mt-1 block"><x-customer-origin :origin="$backorder->customer->origin" /></span>
                                </td>
                                <td data-label="Producto" class="cell-full px-4 py-3">
                                    {{ $backorder->product_name }}
                                    @unless ($backorder->product)
                                        <span class="block text-xs text-zinc-500">No está cargado en Productos</span>
                                    @endunless
                                    @if ($backorder->notes)
                                        <span class="block text-xs text-zinc-500">{{ $backorder->notes }}</span>
                                    @endif
                                </td>
                                <td data-label="Cantidad" class="px-4 py-3 text-right tabular-nums">{{ $backorder->quantity }}</td>
                                <td data-label="Stock hoy" class="px-4 py-3 text-right text-zinc-600 tabular-nums">{{ $backorder->product?->stock ?? '—' }}</td>
                                <td data-label="Seña" class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $backorder->deposit > 0 ? money($backorder->deposit) : '—' }}</td>
                                <td data-label="Estado" class="px-4 py-3">@include('erp.backorders._status')</td>
                                <td class="cell-full px-4 py-3 text-right">@include('erp.backorders._actions')</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($backorders->hasPages())
                <div class="border-t border-zinc-200 px-4 py-3">{{ $backorders->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
