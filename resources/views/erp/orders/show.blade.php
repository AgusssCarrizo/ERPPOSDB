@php
    use App\Enums\OrderStatus;

    // Mientras está pendiente se muestra si alcanza el stock de hoy para confirmarlo.
    $isPending = $order->status === OrderStatus::Pending;
    $missingStock = $isPending && $order->items->contains(fn ($item) => $item->product->stock < $item->quantity);
@endphp

<x-layouts.app :title="'Pedido '.$order->number">
    <x-slot:breadcrumbs>
        <span>Tienda online</span> <span class="mx-1.5 text-zinc-300">/</span>
        <a href="{{ route('erp.orders.index') }}" class="hover:text-zinc-900">Pedidos</a> <span class="mx-1.5 text-zinc-300">/</span>
        <span class="text-zinc-900">{{ $order->number }}</span>
    </x-slot:breadcrumbs>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('erp.orders.index') }}" class="icon-btn" title="Volver"><x-icon name="arrow-left" /></a>
            <div>
                <h1 class="flex flex-wrap items-center gap-x-3 gap-y-1 text-2xl font-semibold tracking-tight">
                    Pedido <span class="font-mono">{{ $order->number }}</span>
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $order->status->badgeClasses() }}">{{ $order->status->label() }}</span>
                </h1>
                <p class="text-sm text-zinc-500">
                    Hecho el {{ $order->created_at->format('d/m/Y H:i') }}
                    @if ($order->confirmed_at)
                        · confirmado el {{ $order->confirmed_at->format('d/m/Y H:i') }}
                    @endif
                </p>
            </div>
        </div>

        {{-- Acciones según el estado --}}
        <div class="flex flex-wrap gap-2">
            @if (in_array($order->status, [OrderStatus::Pending, OrderStatus::Confirmed], true) && ! $order->isPaid())
                <form method="POST" action="{{ route('erp.orders.status', $order) }}"
                      onsubmit="return confirm(@js($order->status->holdsStock() ? '¿Cancelar el pedido? El stock vuelve al inventario.' : '¿Cancelar el pedido?'))">
                    @csrf
                    <input type="hidden" name="status" value="{{ OrderStatus::Cancelled->value }}">
                    <button type="submit" class="btn-secondary cursor-pointer text-rose-700"><x-icon name="x-circle" class="size-4" /> Cancelar pedido</button>
                </form>
            @endif

            @if ($isPending)
                <form method="POST" action="{{ route('erp.orders.status', $order) }}"
                      onsubmit="return confirm('¿Confirmar el pedido? Se descuenta el stock de todos los productos.')">
                    @csrf
                    <input type="hidden" name="status" value="{{ OrderStatus::Confirmed->value }}">
                    <button type="submit" class="btn-primary cursor-pointer disabled:cursor-not-allowed disabled:opacity-50" @disabled($missingStock)><x-icon name="check" class="size-4" /> Confirmar y descontar stock</button>
                </form>
            @elseif ($order->status === OrderStatus::Confirmed)
                <form method="POST" action="{{ route('erp.orders.status', $order) }}">
                    @csrf
                    <input type="hidden" name="status" value="{{ OrderStatus::Delivered->value }}">
                    <button type="submit" class="btn-primary cursor-pointer"><x-icon name="truck" class="size-4" /> Marcar como entregado</button>
                </form>
            @endif
        </div>
    </div>

    @error('status')
        <div class="mb-6 flex items-center gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <x-icon name="warning" class="size-5 text-rose-600" />
            {{ $message }}
        </div>
    @enderror

    @if ($missingStock)
        <div class="mb-6 flex items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <x-icon name="warning" class="size-5 text-amber-600" />
            No alcanza el stock de algún producto (marcado en rojo). Cargá la compra o hablá con el cliente para cambiar el pedido.
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="card overflow-hidden lg:col-span-2">
            <header class="card-header"><h2 class="font-medium">Productos</h2></header>
            <div class="relative overflow-x-auto">
                <table class="stack-table min-w-full divide-y divide-zinc-200 text-sm">
                    <thead class="bg-zinc-50 text-left text-xs font-medium tracking-wide text-zinc-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">Producto</th>
                            <th class="px-4 py-3 text-right">Cantidad</th>
                            @if ($isPending)
                                <th class="px-4 py-3 text-right">Stock hoy</th>
                            @endif
                            <th class="px-4 py-3 text-right">Precio unit.</th>
                            <th class="px-4 py-3 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="cell-title px-4 py-3">
                                    <a href="{{ route('erp.products.show', $item->product) }}" class="hover:text-indigo-600">{{ $item->product_name }}</a>
                                    <span class="block font-mono text-xs text-zinc-500">{{ $item->product->sku }}</span>
                                </td>
                                <td data-label="Cantidad" class="px-4 py-3 text-right tabular-nums">{{ $item->quantity }}</td>
                                @if ($isPending)
                                    {{-- Con color, las de ese color --}}
                                    @php $available = $item->product->availableStock($item->color); @endphp
                                    <td data-label="Stock hoy" @class(['px-4 py-3 text-right tabular-nums', 'font-semibold text-rose-600' => $available < $item->quantity, 'text-zinc-500' => $available >= $item->quantity])>
                                        {{ $available }}
                                    </td>
                                @endif
                                <td data-label="Precio unit." class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ money($item->unit_price) }}</td>
                                <td data-label="Subtotal" class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ money($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-zinc-200">
                        <tr>
                            <td colspan="{{ $isPending ? 4 : 3 }}" class="px-4 py-3 text-right font-medium">Total</td>
                            <td class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums">{{ money($order->total) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <div class="space-y-6 self-start">
        {{-- Cobro: recién cuando está cobrado suma en la Caja --}}
        @if ($order->status->holdsStock())
            <section class="card">
                <header class="card-header"><h2 class="font-medium">Cobro</h2></header>
                @if ($order->isPaid())
                    <div class="p-5 text-sm">
                        <p class="font-medium">{{ money($order->total) }} · {{ $order->payment_method->label() }}</p>
                        <p class="mt-1 text-zinc-500">Cobrado el {{ $order->paid_on->format('d/m/Y') }}. Suma en la Caja de ese día.</p>
                        <form method="POST" action="{{ route('erp.orders.payment.destroy', $order) }}" class="mt-4"
                              onsubmit="return confirm('¿Quitar el cobro? El pedido deja de sumar en la Caja.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-secondary cursor-pointer">Quitar el cobro</button>
                        </form>
                    </div>
                @else
                    <form method="POST" action="{{ route('erp.orders.payment.store', $order) }}" class="space-y-4 p-5">
                        @csrf
                        <x-form.field label="¿Cómo te pagó?" for="payment_method" required>
                            <select id="payment_method" name="payment_method" class="form-input" required>
                                <option value="">— Elegí —</option>
                                @foreach (\App\Enums\OrderPaymentMethod::cases() as $method)
                                    <option value="{{ $method->value }}" @selected(old('payment_method') === $method->value)>{{ $method->label() }}</option>
                                @endforeach
                            </select>
                        </x-form.field>
                        <x-form.field label="Fecha" for="paid_on" required>
                            <input type="date" id="paid_on" name="paid_on" value="{{ old('paid_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" class="form-input" required>
                        </x-form.field>
                        <button type="submit" class="btn-primary w-full cursor-pointer"><x-icon name="banknotes" class="size-4" /> Registrar cobro de {{ money($order->total) }}</button>
                        <p class="text-xs text-zinc-500">Son solo los productos. Si el envío lo pagaste vos, cargalo como gasto en la Caja.</p>
                    </form>
                @endif
            </section>
        @endif

        <section class="card">
            <header class="card-header"><h2 class="font-medium">Cliente</h2></header>
            <dl class="space-y-3 p-5 text-sm">
                <div>
                    <dt class="text-zinc-500">Nombre</dt>
                    <dd class="font-medium">{{ $order->customer_name }}</dd>
                </div>
                <div>
                    <dt class="text-zinc-500">Teléfono</dt>
                    <dd class="font-medium">{{ $order->customer_phone }}</dd>
                </div>
                @if ($order->notes)
                    <div>
                        <dt class="text-zinc-500">Aclaraciones</dt>
                        <dd class="whitespace-pre-line">{{ $order->notes }}</dd>
                    </div>
                @endif
            </dl>
            @if ($order->customerWhatsappUrl())
                <div class="border-t border-zinc-200 p-5">
                    <a href="{{ $order->customerWhatsappUrl() }}" target="_blank" rel="noopener" class="btn-secondary w-full"><x-icon name="chat" class="size-4" /> Escribirle por WhatsApp</a>
                    <p class="mt-2 text-xs text-zinc-500">Por si no te llegó el mensaje del pedido: tenés su número para contactarlo.</p>
                </div>
            @endif
        </section>
        </div>
    </div>
</x-layouts.app>
