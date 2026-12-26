{{--
    Página del pedido recién hecho (se entra por su token). El último paso es del cliente:
    mandar el mensaje prearmado por WhatsApp. El pedido ya quedó guardado en el ERP.
--}}
<x-layouts.shop :title="'Pedido '.$order->number">
    <section class="mx-auto max-w-2xl px-4 pt-12 sm:px-6">
        <div class="rounded-[2rem] bg-white px-6 py-10 text-center sm:px-12">
            <span class="mx-auto grid size-14 place-items-center rounded-full bg-sand-light text-sand">
                <x-icon name="check" class="size-7" />
            </span>
            <p class="shop-eyebrow mt-6">Pedido {{ $order->number }}</p>
            <h1 class="mt-3 font-display text-4xl">¡Gracias, <span class="italic">{{ $order->customer_name }}</span>!</h1>
            <p class="mx-auto mt-4 max-w-md text-sm leading-relaxed text-ink/60">
                Falta un paso: mandanos el pedido por WhatsApp. Ya te dejamos el mensaje escrito;
                solo tenés que tocar enviar. Ahí coordinamos el pago y la entrega.
            </p>

            @if ($whatsappUrl)
                <a href="{{ $whatsappUrl }}" data-not-inquiry target="_blank" rel="noopener" class="shop-btn mt-8 w-full sm:w-auto">
                    <x-icon name="chat" class="size-4" />
                    Enviar pedido por WhatsApp
                </a>
            @endif
        </div>

        <div class="mt-6 rounded-[2rem] bg-white p-6 sm:p-8">
            <h2 class="text-[11px] font-semibold tracking-[0.25em] uppercase">Tu pedido</h2>
            <ul class="mt-4 divide-y divide-ink/10 text-sm">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-4 py-3">
                        <span><span class="tabular-nums">{{ $item->quantity }} ×</span> {{ $item->product_name }}</span>
                        <span class="shrink-0 font-medium tabular-nums">{{ shop_price($item->subtotal) }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-2 flex justify-between border-t border-ink/10 pt-4 text-base font-semibold">
                <span>Total</span>
                <span class="tabular-nums">{{ shop_price($order->total) }}</span>
            </p>
            @if ($order->notes)
                <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-sm text-ink/70">{{ $order->notes }}</p>
            @endif
        </div>

        <p class="mt-8 text-center">
            <a href="{{ route('shop.products.index') }}" class="shop-link">Seguir mirando</a>
        </p>
    </section>
</x-layouts.shop>
