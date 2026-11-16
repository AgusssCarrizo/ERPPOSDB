{{--
    Tarjeta de producto de la tienda: foto, corazón de favoritos, OFERTA, nombre y precio.
    Con el mouse encima de la foto aparece "Agregar al carrito" (sin pasar por la ficha).
--}}
@props(['product'])

<article class="group">
    <div class="relative aspect-[4/5] overflow-hidden rounded-3xl bg-white">
        <a href="{{ route('shop.products.show', $product) }}" class="block size-full" tabindex="-1">
            @if ($product->image_url)
                <img src="{{ $product->image_url }}" alt="{{ $product->shop_name }}" loading="lazy"
                     class="size-full object-cover transition duration-500 group-hover:scale-105">
            @else
                <span class="grid size-full place-items-center bg-sand-light">
                    <img src="{{ asset('images/logo-decobazar.png') }}" alt="" class="size-14 opacity-20">
                </span>
            @endif
        </a>

        @if ($product->is_on_sale)
            <span class="pointer-events-none absolute top-4 left-4 rounded-full bg-sand px-3 py-1 text-[10px] font-semibold tracking-[0.15em] text-white uppercase">Oferta</span>
        @endif

        {{-- Favoritos: quedan guardados en este navegador --}}
        <button type="button" x-data="favoriteButton({{ $product->id }})" @click="toggle()"
                class="absolute top-4 right-4 grid size-9 cursor-pointer place-items-center rounded-full bg-white/90 shadow-sm transition hover:scale-110"
                :title="active ? 'Quitar de favoritos' : 'Agregar a favoritos'">
            <x-icon name="heart" class="size-4" ::class="active ? 'fill-rose-500 text-rose-500' : 'text-ink'" />
        </button>

        {{--
            Acción rápida. Solo con mouse: en el celular no existe el "hover" (Tailwind 4 lo aplica solo
            en pantallas con puntero), así que ahí queda invisible y sin poder tocarse; se agrega desde la ficha.
        --}}
        <form method="POST" action="{{ route('shop.cart.store') }}" x-data="addToCart" @submit.prevent="submit"
              class="pointer-events-none absolute inset-x-4 bottom-4 translate-y-2 opacity-0 transition group-hover:pointer-events-auto group-hover:translate-y-0 group-hover:opacity-100 focus-within:pointer-events-auto focus-within:translate-y-0 focus-within:opacity-100">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <button type="submit" :disabled="busy"
                    class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-full bg-white/95 py-2.5 text-[11px] font-semibold tracking-[0.12em] text-ink uppercase shadow-md transition hover:bg-ink hover:text-white disabled:opacity-60">
                <x-icon name="shopping-bag" class="size-4" />
                Agregar al carrito
            </button>
        </form>
    </div>

    <a href="{{ route('shop.products.show', $product) }}" class="mt-4 block text-center">
        <h3 class="line-clamp-2 text-sm text-ink/80 group-hover:text-ink">{{ $product->shop_name }}</h3>
        <p class="mt-1 flex items-baseline justify-center gap-2">
            <span class="font-semibold">{{ shop_price($product->final_price) }}</span>
            @if ($product->is_on_sale)
                <span class="text-xs text-ink/40 line-through">{{ shop_price($product->compare_price) }}</span>
            @endif
        </p>
        @if ($product->stock > 0 && $product->stock <= $product->min_stock)
            <p class="mt-1 text-xs text-sand">¡Últimas unidades!</p>
        @endif
    </a>
</article>
