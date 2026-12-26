@php
    $percentage = fn (float $value) => number_format($value, 1, ',', '.').'%';
    $previousOrders = $months[1]['orders'];
    // Crecer 10%, y por lo menos un pedido más que el mes anterior.
    $goal = $previousOrders > 0 ? max($previousOrders + 1, (int) ceil($previousOrders * 1.1)) : null;
@endphp

<x-layouts.app title="Visitas">
    <x-slot:breadcrumbs>
        <span>Tienda online</span> <span class="mx-1.5 text-zinc-300">/</span> <span class="text-zinc-900">Visitas</span>
    </x-slot:breadcrumbs>

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Visitas</h1>
            <p class="mt-1 text-sm text-zinc-500">Cuánta gente entra a la tienda, de dónde viene y cuántos terminan haciendo un pedido.</p>
        </div>
        <a href="{{ route('shop.home', ['no-contarme' => 1]) }}" target="_blank" class="btn-secondary" title="Abrí este link en cada celular o computadora que uses vos">
            <x-icon name="eye" class="size-4" /> No contar mis visitas
        </a>
    </div>

    <nav class="mt-6 flex flex-wrap gap-2">
        @foreach ($periods as $key => [$label])
            <a href="{{ route('erp.visits.index', ['periodo' => $key]) }}"
               @class(['rounded-full px-3 py-1.5 text-sm font-medium transition', 'bg-zinc-900 text-white' => $period === $key, 'bg-white text-zinc-600 ring-1 ring-zinc-200 hover:text-zinc-900' => $period !== $key])>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat-card label="Visitas" :value="number_format($report->visits(), 0, ',', '.')" icon="eye" tone="indigo" />
        <x-stat-card label="Consultas WhatsApp" :value="$report->inquiries().' · '.$percentage($report->rate($report->inquiries()))" icon="chat" tone="rose" />
        <x-stat-card label="Agregaron al carrito" :value="$report->carts().' · '.$percentage($report->rate($report->carts()))" icon="shopping-bag" tone="amber" />
        <x-stat-card label="Hicieron un pedido" :value="$report->orders().' · '.$percentage($report->rate($report->orders()))" icon="check" tone="emerald" />
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="card">
            <header class="card-header"><h2 class="font-medium">De dónde vienen</h2></header>
            <div class="space-y-4 p-5">
                @forelse ($report->bySource() as $source)
                    <div>
                        <div class="flex justify-between gap-3 text-sm">
                            <span class="text-zinc-600">{{ $source['label'] }}</span>
                            <span class="whitespace-nowrap tabular-nums">
                                <span class="font-medium">{{ $source['visits'] }}</span>
                                <span class="text-zinc-500">· {{ $source['inquiries'] }} {{ $source['inquiries'] === 1 ? 'consulta' : 'consultas' }} · {{ $source['orders'] }} {{ $source['orders'] === 1 ? 'pedido' : 'pedidos' }}</span>
                            </span>
                        </div>
                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-zinc-100">
                            <div class="h-full rounded-full bg-indigo-400" style="width: {{ $source['share'] }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-zinc-500">Todavía no hay visitas en este período.</p>
                @endforelse
            </div>
            <div class="border-t border-zinc-200 p-5 text-xs text-zinc-500">
                <p>Para saber de dónde vino cada uno, compartí la tienda con estos links:</p>
                <p class="mt-2">Instagram: <span class="font-mono break-all text-zinc-700 select-all">{{ route('shop.home', ['utm_source' => 'instagram']) }}</span></p>
                <p class="mt-1">WhatsApp: <span class="font-mono break-all text-zinc-700 select-all">{{ route('shop.home', ['utm_source' => 'whatsapp']) }}</span></p>
            </div>
        </section>

        <section class="card overflow-hidden">
            <header class="card-header"><h2 class="font-medium">Por qué producto consultaron</h2></header>
            <ol class="divide-y divide-zinc-100 text-sm">
                @forelse ($report->topInquiries() as $row)
                    <li class="flex items-center justify-between gap-4 px-5 py-3">
                        <a href="{{ route('erp.products.show', $row->product) }}" class="min-w-0 hover:text-indigo-600">{{ $row->product->shop_name }}</a>
                        <span class="font-medium tabular-nums">{{ $row->inquiries }}</span>
                    </li>
                @empty
                    <li class="px-5 py-5 text-zinc-500">Todavía nadie tocó "Consultar por WhatsApp" en un producto en este período.</li>
                @endforelse
            </ol>
        </section>

        <section class="card overflow-hidden lg:col-span-2">
            <header class="card-header"><h2 class="font-medium">Productos más mirados</h2></header>
            <ol class="divide-y divide-zinc-100 text-sm">
                @forelse ($report->topProducts() as $row)
                    <li class="flex items-center justify-between gap-4 px-5 py-3">
                        <span class="min-w-0">
                            <a href="{{ route('erp.products.show', $row->product) }}" class="hover:text-indigo-600">{{ $row->product->shop_name }}</a>
                            @unless ($row->product->image_path)
                                <span class="ml-1 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium whitespace-nowrap text-amber-800">sin foto</span>
                            @endunless
                        </span>
                        <span class="font-medium tabular-nums">{{ $row->views }}</span>
                    </li>
                @empty
                    <li class="px-5 py-5 text-zinc-500">Todavía nadie abrió un producto en este período.</li>
                @endforelse
            </ol>
        </section>
    </div>

    <section class="card mt-6 overflow-hidden">
        <header class="card-header">
            <h2 class="font-medium">Mes a mes</h2>
            <p class="text-sm text-zinc-500">
                Pedidos web confirmados y cuánto crecieron contra el mes anterior.
                @if ($goal)
                    Para crecer 10%, este mes hay que llegar a <b>{{ $goal }}</b>.
                @endif
            </p>
        </header>
        <div class="relative overflow-x-auto">
            <table class="stack-table min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-xs font-medium tracking-wide text-zinc-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Mes</th>
                        <th class="px-5 py-3 text-right">Visitas</th>
                        <th class="px-5 py-3 text-right">Pedidos</th>
                        <th class="px-5 py-3 text-right">Vendido</th>
                        <th class="px-5 py-3 text-right">Crecimiento</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach ($months as $month)
                        <tr>
                            <td class="cell-title px-5 py-3 font-medium whitespace-nowrap">{{ ucfirst($month['month']->locale('es')->translatedFormat('F Y')) }}</td>
                            <td data-label="Visitas" class="px-5 py-3 text-right tabular-nums">{{ number_format($month['visits'], 0, ',', '.') }}</td>
                            <td data-label="Pedidos" class="px-5 py-3 text-right tabular-nums">{{ $month['orders'] }}</td>
                            <td data-label="Vendido" class="px-5 py-3 text-right whitespace-nowrap tabular-nums">{{ money($month['sold']) }}</td>
                            {{-- El mes en curso no se compara: todavía no terminó --}}
                            <td data-label="Crecimiento" @class(['px-5 py-3 text-right whitespace-nowrap tabular-nums', 'text-rose-600' => ! $loop->first && $month['growth'] < 0, 'text-emerald-700' => ! $loop->first && $month['growth'] > 0])>
                                @if ($loop->first)
                                    <span class="text-zinc-500">En curso</span>
                                @elseif ($month['growth'] === null)
                                    —
                                @else
                                    {{ ($month['growth'] > 0 ? '+' : '').$percentage($month['growth']) }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
