<x-layouts.app title="Clientes">
    <x-slot:breadcrumbs>
        <span>ERP</span> <span class="mx-1.5 text-zinc-300">/</span> <span class="text-zinc-900">Clientes</span>
    </x-slot:breadcrumbs>

    @php
        $hasFilters = $search !== '' || $origin || $situation;
        // Link que cambia un filtro y conserva los demás.
        $filterUrl = fn (array $change) => route('erp.customers.index', array_filter([
            'q' => $search, 'origen' => $origin?->value, 'ver' => $situation, ...$change,
        ]));
        $pill = fn (bool $isActive) => 'rounded-md px-3 py-2 text-sm font-medium transition '
            .($isActive ? 'bg-indigo-50 text-indigo-700' : 'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900');
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Clientes</h1>
            <p class="mt-1 text-sm text-zinc-500">Quién te compra, cuánto te debe cada uno y qué está esperando.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('erp.backorders.create') }}" class="btn-secondary"><x-icon name="archive" class="size-4" /> Anotar encargo</a>
            <a href="{{ route('erp.customers.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Nuevo cliente</a>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
        <x-stat-card label="Clientes" :value="$countByOrigin->sum()" icon="users" tone="indigo" />
        <x-stat-card :label="'Te deben · '.$stats['debtors'].' '.($stats['debtors'] === 1 ? 'cliente' : 'clientes')" :value="money($stats['debt'])" icon="banknotes"
                     :tone="$stats['debt'] > 0 ? 'rose' : 'emerald'" :href="route('erp.customers.index', ['ver' => 'deuda'])" />
        <x-stat-card label="Encargos pendientes" :value="$stats['waiting']" icon="archive" tone="amber" :href="route('erp.backorders.index')" />
        <x-stat-card label="Encargos con stock" :value="$stats['ready']" icon="check" tone="emerald" :href="route('erp.backorders.index', ['estado' => 'listos'])" />
    </div>

    <div class="filter-bar mt-6 flex flex-wrap items-center gap-3 rounded-xl border border-zinc-200 bg-white p-3">
        <form method="GET" class="flex min-w-64 flex-1 gap-3">
            @if ($origin)
                <input type="hidden" name="origen" value="{{ $origin->value }}">
            @endif
            @if ($situation)
                <input type="hidden" name="ver" value="{{ $situation }}">
            @endif
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
                <input type="search" name="q" value="{{ $search }}" placeholder="Buscar por nombre, @instagram, teléfono o DNI…" class="form-input pl-9">
            </div>
            <button type="submit" class="btn-secondary">Buscar</button>
        </form>

        <div class="flex flex-wrap gap-1">
            <a href="{{ $filterUrl(['origen' => null]) }}" class="{{ $pill(! $origin) }}">Todos</a>
            @foreach ($origins as $option)
                <a href="{{ $filterUrl(['origen' => $option->value]) }}" class="{{ $pill($origin === $option) }}">{{ $option->label() }} <span class="opacity-60 tabular-nums">{{ $countByOrigin[$option->value] ?? 0 }}</span></a>
            @endforeach
        </div>
        <div class="flex flex-wrap gap-1 border-zinc-200 md:border-l md:pl-3">
            @foreach (['deuda' => 'Con deuda', 'encargos' => 'Con encargos'] as $value => $label)
                {{-- Tocar el filtro activo lo saca --}}
                <a href="{{ $filterUrl(['ver' => $situation === $value ? null : $value]) }}" class="{{ $pill($situation === $value) }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="mt-4 overflow-hidden rounded-xl border border-zinc-200 bg-white">
        @if ($customers->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-full bg-zinc-100 text-zinc-400"><x-icon name="users" class="size-6" /></span>
                <h3 class="mt-4 font-medium">{{ $hasFilters ? 'No hay clientes que coincidan' : 'Todavía no cargaste clientes' }}</h3>
                @if ($hasFilters)
                    <a href="{{ route('erp.customers.index') }}" class="btn-secondary mt-5">Ver todos</a>
                @else
                    <a href="{{ route('erp.customers.create') }}" class="btn-primary mt-5"><x-icon name="plus" class="size-4" /> Nuevo cliente</a>
                @endif
            </div>
        @else
            <div class="relative overflow-x-auto">
                <table class="stack-table min-w-full divide-y divide-zinc-200 text-sm">
                    <thead class="bg-zinc-50 text-left text-xs font-medium tracking-wide text-zinc-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">Cliente</th>
                            <th class="px-4 py-3">Origen</th>
                            <th class="px-4 py-3">Teléfono</th>
                            <th class="px-4 py-3">Encargos</th>
                            <th class="px-4 py-3">Última compra</th>
                            <th class="px-4 py-3 text-right">Saldo</th>
                            <th class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach ($customers as $customer)
                            <tr class="hover:bg-zinc-50/70">
                                <td class="cell-title px-4 py-3">
                                    <a href="{{ route('erp.customers.show', $customer) }}" class="font-medium text-zinc-900 hover:text-indigo-600">{{ $customer->name }}</a>
                                    @if ($customer->instagram)
                                        <span class="block text-xs text-zinc-500">{{ '@'.$customer->instagram }}</span>
                                    @endif
                                </td>
                                <td data-label="Origen" class="px-4 py-3"><x-customer-origin :origin="$customer->origin" /></td>
                                <td data-label="Teléfono" class="px-4 py-3 whitespace-nowrap text-zinc-600">{{ $customer->phone ?? '—' }}</td>
                                <td data-label="Encargos" class="px-4 py-3 whitespace-nowrap">
                                    @if ($customer->ready_count > 0)
                                        <span class="inline-flex rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-emerald-600/20 ring-inset">{{ $customer->ready_count }} con stock</span>
                                    @endif
                                    @if ($customer->waiting_count > $customer->ready_count)
                                        <span class="inline-flex rounded-md bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-amber-600/20 ring-inset">{{ $customer->waiting_count - $customer->ready_count }} esperando</span>
                                    @elseif (! $customer->waiting_count)
                                        <span class="text-zinc-400">—</span>
                                    @endif
                                </td>
                                <td data-label="Última compra" class="px-4 py-3 whitespace-nowrap text-zinc-600 tabular-nums">
                                    {{ $customer->last_sale_at ? \Illuminate\Support\Carbon::parse($customer->last_sale_at)->format('d/m/Y') : '—' }}
                                </td>
                                <td data-label="Saldo" class="px-4 py-3 text-right whitespace-nowrap tabular-nums"><x-customer-balance :balance="$customer->balance" /></td>
                                <td class="cell-full px-4 py-3">
                                    <div class="flex justify-end gap-1">
                                        @if ($url = whatsapp_url($customer->phone))
                                            <a href="{{ $url }}" target="_blank" rel="noopener" class="icon-btn" title="Escribirle por WhatsApp"><x-icon name="chat" class="size-4" /></a>
                                        @endif
                                        <a href="{{ route('erp.customers.movements.create', $customer) }}" class="icon-btn" title="Registrar pago"><x-icon name="banknotes" class="size-4" /></a>
                                        <a href="{{ route('erp.customers.show', $customer) }}" class="icon-btn" title="Ver ficha"><x-icon name="eye" class="size-4" /></a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($customers->hasPages())
                <div class="border-t border-zinc-200 px-4 py-3">{{ $customers->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
