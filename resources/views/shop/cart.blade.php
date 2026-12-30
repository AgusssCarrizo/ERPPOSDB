{{--
    Carrito: productos con cantidad, total y el formulario para mandar el pedido por WhatsApp.
    No se cobra nada acá: el pedido queda en el ERP como "Pendiente" y se coordina por chat.
--}}
<x-layouts.shop title="Carrito">
    <section class="mx-auto max-w-7xl px-4 pt-12 sm:px-6 lg:px-8">
        <nav class="flex items-center gap-1.5 text-[11px] font-medium tracking-[0.15em] text-ink/50 uppercase">
            <a href="{{ route('shop.home') }}" class="hover:text-ink">Inicio</a>
            <x-icon name="chevron-right" class="size-3" />
            <span class="text-ink">Carrito</span>
        </nav>

        <h1 class="mt-6 font-display text-4xl sm:text-5xl">Tu <span class="italic">carrito</span></h1>

        @if ($adjusted)
            <p class="mt-6 flex items-center gap-2 rounded-2xl bg-amber-50 px-5 py-3 text-sm text-amber-900">
                <x-icon name="warning" class="size-5 shrink-0" />
                Actualizamos tu carrito: algún producto se agotó o quedan menos unidades.
            </p>
        @endif

        @if ($lines->isEmpty())
            <div class="mt-10 rounded-[2rem] bg-white px-6 py-20 text-center">
                <x-icon name="shopping-bag" class="mx-auto size-10 text-sand" />
                <p class="mt-4 font-display text-2xl italic">Tu carrito está vacío</p>
                <p class="mt-2 text-sm text-ink/50">Mirá el catálogo y agregá lo que te guste.</p>
                <a href="{{ route('shop.products.index') }}" class="shop-btn mt-8">Ver productos</a>
            </div>
        @else
            <div class="mt-10 grid gap-10 lg:grid-cols-[minmax(0,1fr)_24rem]">
                {{-- Productos --}}
                <ul class="divide-y divide-ink/10 rounded-[2rem] bg-white px-5 sm:px-8">
                    @foreach ($lines as $line)
                        @php
                            $product = $line['product'];
                            $color = $line['color'];
                            $imageUrl = $color ? (collect($product->gallery())->firstWhere('color', $color->id)['url'] ?? $product->image_url) : $product->image_url;
                        @endphp
                        <li class="flex gap-4 py-6 sm:gap-6">
                            <a href="{{ route('shop.products.show', $product) }}" class="size-20 shrink-0 overflow-hidden rounded-2xl bg-sand-light sm:size-24">
                                @if ($imageUrl)
                                    <img src="{{ $imageUrl }}" alt="" class="size-full object-cover">
                                @else
                                    <span class="grid size-full place-items-center">
                                        <img src="{{ asset('images/logo-selah.png') }}" alt="" class="w-16 opacity-20">
                                    </span>
                                @endif
                            </a>

                            <div class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('shop.products.show', $product) }}" class="line-clamp-2 text-sm font-medium hover:text-sand">{{ $product->shop_name }}</a>
                                    @if ($color)
                                        <p class="mt-1 flex items-center gap-1.5 text-xs text-ink/70">
                                            <span class="size-3 rounded-full ring-1 ring-ink/20" style="background-color: {{ $color->hex }}"></span> {{ $color->name }}
                                        </p>
                                    @endif
                                    <p class="mt-1 text-xs text-ink/50">{{ shop_price($product->final_price) }} c/u</p>
                                </div>

                                <div class="flex items-center gap-3">
                                    {{-- Cambiar la cantidad guarda al salir del campo (o con Enter) --}}
                                    <form method="POST" action="{{ route('shop.cart.update', $product) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="color_id" value="{{ $color?->id }}">
                                        <label class="sr-only" for="quantity-{{ $product->id }}-{{ $color?->id }}">Cantidad</label>
                                        <input id="quantity-{{ $product->id }}-{{ $color?->id }}" type="number" name="quantity" min="0" max="{{ $product->availableStock($color) }}" value="{{ $line['quantity'] }}"
                                               onchange="this.form.submit()"
                                               class="w-20 rounded-full border border-ink/15 bg-white px-3 py-2 text-center text-sm tabular-nums focus:border-sand focus:outline-none">
                                    </form>

                                    <form method="POST" action="{{ route('shop.cart.destroy', $product) }}">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="color_id" value="{{ $color?->id }}">
                                        <button type="submit" class="grid size-9 cursor-pointer place-items-center rounded-full text-ink/40 transition hover:bg-sand-light hover:text-ink" title="Quitar">
                                            <x-icon name="trash" class="size-4" />
                                        </button>
                                    </form>

                                    <p class="w-24 text-right font-semibold tabular-nums">{{ shop_price($line['subtotal']) }}</p>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                {{-- Resumen + datos para el pedido --}}
                <aside class="self-start rounded-[2rem] bg-white p-6 sm:p-8 lg:sticky lg:top-28">
                    <div class="flex items-baseline justify-between">
                        <span class="text-sm text-ink/60">Total</span>
                        <span class="text-3xl font-semibold tabular-nums">{{ shop_price($total) }}</span>
                    </div>
                    <p class="mt-1 text-xs text-ink/50">El envío se coordina por WhatsApp.</p>

                    <form method="POST" action="{{ route('shop.orders.store') }}" class="mt-8 space-y-4">
                        @csrf
                        <div>
                            <label for="customer_name" class="text-xs font-medium">Tu nombre</label>
                            <input id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required maxlength="100" autocomplete="name"
                                   class="mt-1.5 w-full rounded-xl border border-ink/15 bg-cream/40 px-4 py-3 text-sm focus:border-sand focus:bg-white focus:outline-none">
                            @error('customer_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="customer_phone" class="text-xs font-medium">Teléfono / WhatsApp</label>
                            <input id="customer_phone" name="customer_phone" type="tel" value="{{ old('customer_phone') }}" required maxlength="40" autocomplete="tel" placeholder="Ej.: 3388 458046"
                                   class="mt-1.5 w-full rounded-xl border border-ink/15 bg-cream/40 px-4 py-3 text-sm placeholder:text-ink/30 focus:border-sand focus:bg-white focus:outline-none">
                            {{-- Sin 0 ni 15: así el número sirve tal cual para escribirle por WhatsApp desde el ERP --}}
                            <p class="mt-1 text-xs text-ink/40">Con código de área, sin 0 ni 15.</p>
                            @error('customer_phone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="notes" class="text-xs font-medium">Aclaraciones <span class="font-normal text-ink/40">(opcional)</span></label>
                            <textarea id="notes" name="notes" rows="2" maxlength="500" placeholder="Ej.: retiro en el local / envío a Gral. Pico / es para regalo"
                                      class="mt-1.5 w-full rounded-xl border border-ink/15 bg-cream/40 px-4 py-3 text-sm placeholder:text-ink/30 focus:border-sand focus:bg-white focus:outline-none">{{ old('notes') }}</textarea>
                            @error('notes') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit" class="shop-btn w-full cursor-pointer">
                            <x-icon name="chat" class="size-4" />
                            Comprar por WhatsApp
                        </button>
                        <p class="text-center text-xs leading-relaxed text-ink/50">
                            Te armamos el mensaje con el detalle para que nos lo mandes por WhatsApp.
                            Ahí coordinamos el pago y la entrega. Todavía no se cobra nada.
                        </p>
                    </form>
                </aside>
            </div>
        @endif
    </section>
</x-layouts.shop>
