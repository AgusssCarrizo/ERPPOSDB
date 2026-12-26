<x-layouts.app :title="$customer->name">
    <x-slot:breadcrumbs>
        <span>ERP</span> <span class="mx-1.5 text-zinc-300">/</span>
        <a href="{{ route('erp.customers.index') }}" class="hover:text-zinc-900">Clientes</a> <span class="mx-1.5 text-zinc-300">/</span>
        <span class="text-zinc-900">{{ $customer->name }}</span>
    </x-slot:breadcrumbs>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex min-w-0 items-center gap-3">
            <a href="{{ route('erp.customers.index') }}" class="icon-btn" title="Volver"><x-icon name="arrow-left" /></a>
            <div class="min-w-0">
                <h1 class="break-words sm:truncate text-2xl font-semibold tracking-tight">{{ $customer->name }}</h1>
                <x-customer-origin :origin="$customer->origin" class="mt-1" />
            </div>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('erp.customers.edit', $customer) }}" class="btn-secondary"><x-icon name="pencil" class="size-4" /> Editar</a>
            <a href="{{ route('erp.backorders.create', ['cliente' => $customer->id]) }}" class="btn-secondary"><x-icon name="archive" class="size-4" /> Anotar encargo</a>
            <a href="{{ route('pos.index', ['cliente' => $customer->id]) }}" class="btn-secondary"><x-icon name="calculator" class="size-4" /> Vender</a>
            <a href="{{ route('erp.customers.movements.create', $customer) }}" class="btn-primary"><x-icon name="banknotes" class="size-4" /> Registrar pago</a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-6">
            {{-- Saldo --}}
            <section class="card p-5">
                <h2 class="text-sm font-medium text-zinc-500">Saldo de la cuenta corriente</h2>
                <div class="mt-2 tabular-nums"><x-customer-balance :balance="$balance" size="lg" /></div>
                <a href="{{ route('erp.customers.movements.create', ['customer' => $customer, 'tipo' => 'charge']) }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-500">Cargar una deuda a mano</a>
            </section>

            {{-- Datos de contacto --}}
            <section class="card">
                <header class="card-header"><h2 class="font-medium">Contacto</h2></header>
                <dl class="divide-y divide-zinc-100 text-sm">
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-zinc-500">Instagram</dt>
                        <dd class="truncate text-right">
                            @if ($customer->instagram)
                                <a href="https://www.instagram.com/{{ $customer->instagram }}/" target="_blank" rel="noopener" class="hover:text-indigo-600">{{ '@'.$customer->instagram }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    @foreach (['phone' => 'Teléfono', 'document' => 'DNI o CUIT', 'email' => 'Email', 'address' => 'Dirección'] as $field => $label)
                        <div class="flex justify-between gap-4 px-5 py-3">
                            <dt class="text-zinc-500">{{ $label }}</dt>
                            <dd class="truncate text-right">{{ $customer->$field ?? '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
                @if ($customer->notes)
                    <p class="border-t border-zinc-100 px-5 py-3 text-sm whitespace-pre-line text-zinc-600">{{ $customer->notes }}</p>
                @endif
                @if ($url = whatsapp_url($customer->phone))
                    <div class="border-t border-zinc-100 p-5">
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="btn-secondary w-full"><x-icon name="chat" class="size-4" /> Escribirle por WhatsApp</a>
                    </div>
                @endif
            </section>

            @if ($canDelete)
                <form method="POST" action="{{ route('erp.customers.destroy', $customer) }}" onsubmit="return confirm('¿Eliminar este cliente?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-sm font-medium text-rose-600 hover:text-rose-700">Eliminar cliente</button>
                </form>
            @endif
        </div>

        <div class="min-w-0 space-y-6 lg:col-span-2">
            {{-- Encargos --}}
            @if ($backorders->isNotEmpty())
                <section class="card overflow-hidden">
                    <header class="card-header">
                        <h2 class="font-medium">Encargos</h2>
                    </header>
                    <ul class="divide-y divide-zinc-100 text-sm">
                        @foreach ($backorders as $backorder)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                                <div class="min-w-0">
                                    <p class="font-medium">{{ $backorder->quantity }} × {{ $backorder->product_name }}</p>
                                    <p class="text-xs text-zinc-500">
                                        {{ collect([$backorder->created_at->format('d/m/Y'), $backorder->deposit > 0 ? 'Seña '.money($backorder->deposit) : null, $backorder->notes])->filter()->implode(' · ') }}
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                                    @include('erp.backorders._status')
                                    @include('erp.backorders._actions')
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Cuenta corriente --}}
            <section class="card overflow-hidden">
                <header class="card-header">
                    <h2 class="font-medium">Cuenta corriente</h2>
                    <p class="text-sm text-zinc-500">Lo que quedó sin pagar suma deuda; los pagos la descuentan.</p>
                </header>

                @if ($entries->isEmpty())
                    <p class="px-5 py-10 text-center text-sm text-zinc-500">Todavía no hay movimientos en la cuenta de este cliente.</p>
                @else
                    <div class="relative overflow-x-auto">
                        <table class="stack-table min-w-full divide-y divide-zinc-200 text-sm">
                            <thead class="bg-zinc-50 text-left text-xs font-medium tracking-wide text-zinc-500 uppercase">
                                <tr>
                                    <th class="px-4 py-3">Fecha</th>
                                    <th class="px-4 py-3">Detalle</th>
                                    <th class="px-4 py-3 text-right">Debe</th>
                                    <th class="px-4 py-3 text-right">Pagó</th>
                                    <th class="px-4 py-3 text-right">Saldo</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100">
                                @foreach ($entries as $entry)
                                    <tr class="hover:bg-zinc-50/70">
                                        <td data-label="Fecha" class="px-4 py-3 whitespace-nowrap text-zinc-600 tabular-nums">{{ $entry['date']->format('d/m/Y') }}</td>
                                        <td class="cell-title px-4 py-3">
                                            @if ($entry['url'])
                                                <a href="{{ $entry['url'] }}" class="text-zinc-900 hover:text-indigo-600">{{ $entry['description'] }}</a>
                                            @else
                                                <span class="text-zinc-700">{{ $entry['description'] }}</span>
                                            @endif
                                        </td>
                                        <td data-label="Debe" class="px-4 py-3 text-right whitespace-nowrap text-rose-600 tabular-nums">{{ $entry['debit'] ? money($entry['debit']) : '' }}</td>
                                        <td data-label="Pagó" class="px-4 py-3 text-right whitespace-nowrap text-emerald-600 tabular-nums">{{ $entry['credit'] ? money($entry['credit']) : '' }}</td>
                                        <td data-label="Saldo" class="px-4 py-3 text-right font-medium whitespace-nowrap tabular-nums">
                                            {{ money(abs($entry['balance'])) }}
                                            @if ($entry['balance'] < 0)
                                                <span class="block text-xs font-normal text-emerald-600">a favor</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- Compras del cliente --}}
            <section class="card overflow-hidden">
                <header class="card-header">
                    <h2 class="font-medium">Compras</h2>
                    @if ($salesCount)
                        <p class="text-sm text-zinc-500">{{ $salesCount }} {{ $salesCount === 1 ? 'compra' : 'compras' }} por {{ money($salesTotal) }}{{ $salesCount > $sales->count() ? '. Se ven las últimas '.$sales->count().'.' : '' }}</p>
                    @endif
                </header>
                @if ($sales->isEmpty())
                    <p class="px-5 py-10 text-center text-sm text-zinc-500">Todavía no le registraste ventas. Elegilo como cliente al vender en el POS.</p>
                @else
                    <ul class="divide-y divide-zinc-100 text-sm">
                        @foreach ($sales as $sale)
                            <li class="flex items-center justify-between gap-4 px-5 py-3">
                                <span class="text-zinc-600">
                                    <a href="{{ route('pos.sales.show', $sale) }}" class="font-mono font-medium text-zinc-900 hover:text-indigo-600">{{ $sale->number }}</a>
                                    · <span class="tabular-nums">{{ $sale->created_at->format('d/m/Y') }}</span> · {{ (int) $sale->units }} {{ (int) $sale->units === 1 ? 'unidad' : 'unidades' }}
                                </span>
                                <span class="font-medium whitespace-nowrap tabular-nums">{{ money($sale->total) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-layouts.app>
