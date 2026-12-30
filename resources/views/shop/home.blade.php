<x-layouts.shop>
    {{-- Portada --}}
    <section class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
        <div class="relative overflow-hidden rounded-[2rem] bg-sand-light">
            @if ($settings->hero_image_url)
                <img src="{{ $settings->hero_image_url }}" alt="" class="absolute inset-0 size-full object-cover">
                {{-- Velo claro (a la izquierda; en el celular, entero) para que el texto se lea sobre cualquier foto --}}
                <div class="absolute inset-0 bg-white/75 sm:bg-transparent sm:bg-linear-to-r sm:from-white/90 sm:via-white/60 sm:to-transparent"></div>
            @endif

            <div class="relative max-w-xl px-8 py-16 sm:px-14 sm:py-24">
                <h1 class="font-display text-5xl leading-[1.05] sm:text-6xl">
                    <span class="italic">{{ $settings->hero_title }}</span>
                    @if ($settings->hero_highlight)
                        <span class="block font-bold">{{ $settings->hero_highlight }}</span>
                    @endif
                </h1>
                @if ($settings->hero_text)
                    <p class="mt-6 max-w-sm text-sm leading-relaxed text-ink/70">{{ $settings->hero_text }}</p>
                @endif
                <a href="{{ route('shop.products.index') }}" class="shop-btn mt-8">
                    {{ $settings->hero_button_label }}
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>
        </div>
    </section>

    {{-- Accesos a Blanquería y Bazar --}}
    @if ($sections !== [])
        <section class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
            <div @class(['grid gap-4 sm:gap-6', 'sm:grid-cols-2' => count($sections) > 1])>
                @foreach ($sections as $section)
                    @php $sectionImage = $settings->sectionImageUrl($section); @endphp
                    <a href="{{ route('shop.sections.show', $section) }}" class="group relative flex h-56 items-end overflow-hidden rounded-[2rem] bg-ink text-white sm:h-80">
                        @if ($sectionImage)
                            <img src="{{ $sectionImage }}" alt="" class="absolute inset-0 size-full object-cover transition duration-700 group-hover:scale-105">
                            {{-- Velo oscuro abajo: el texto blanco se lee sobre cualquier foto --}}
                            <span class="absolute inset-0 bg-linear-to-t from-black/75 via-black/30 to-black/5"></span>
                        @endif
                        <span class="relative flex w-full items-end justify-between gap-4 p-6 sm:p-8">
                            <span>
                                <span class="block font-display text-3xl font-bold sm:text-4xl">{{ $section->label() }}</span>
                                <span class="mt-2 block max-w-xs text-sm leading-snug text-white/85">{{ $section->description() }}</span>
                            </span>
                            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-white text-ink transition group-hover:bg-sand">
                                <x-icon name="arrow-right" class="size-4" />
                            </span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Categorías: carrusel sin barra de scroll, con flechas cuando no entran todas, y "Ver todo" al final --}}
    @if ($categories->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4">
                <h2 class="font-display text-2xl">Explorá por <span class="italic">categoría</span></h2>
                <a href="{{ route('shop.products.index') }}" class="shop-link shrink-0">Ver todas</a>
            </div>

            <div x-data="carousel" class="relative mt-8">
                <ul x-ref="track" class="no-scrollbar flex snap-x gap-6 overflow-x-auto pb-2 sm:gap-10">
                    @foreach ($categories as $category)
                        <li class="shrink-0 snap-start first:ml-auto">
                            <a href="{{ route('shop.categories.show', $category) }}" class="group flex w-24 flex-col items-center text-center sm:w-28">
                                <span class="size-24 overflow-hidden rounded-full bg-white p-1 ring-1 ring-ink/10 transition group-hover:ring-2 group-hover:ring-sand sm:size-28">
                                    @if ($category->image_url)
                                        <img src="{{ $category->image_url }}" alt="" class="size-full rounded-full object-cover">
                                    @else
                                        <span class="block size-full rounded-full bg-sand-light"></span>
                                    @endif
                                </span>
                                <span class="mt-3 text-[11px] font-semibold tracking-[0.15em] uppercase transition group-hover:text-sand">{{ $category->name }}</span>
                            </a>
                        </li>
                    @endforeach

                    <li class="mr-auto shrink-0 snap-start">
                        <a href="{{ route('shop.products.index') }}" class="group flex w-24 flex-col items-center text-center sm:w-28">
                            <span class="grid size-24 place-items-center rounded-full bg-ink text-white transition group-hover:bg-black sm:size-28">
                                <x-icon name="squares" class="size-7" />
                            </span>
                            <span class="mt-3 text-[11px] font-semibold tracking-[0.15em] uppercase transition group-hover:text-sand">Ver todo</span>
                        </a>
                    </li>
                </ul>

                <button type="button" x-show="canPrev" x-transition.opacity @click="scroll(-1)" title="Anteriores"
                        class="absolute top-12 -left-2 grid size-10 -translate-y-1/2 cursor-pointer place-items-center rounded-full bg-white shadow-md transition hover:scale-105 sm:top-14 sm:-left-4">
                    <x-icon name="chevron-left" class="size-4" />
                </button>
                <button type="button" x-show="canNext" x-transition.opacity @click="scroll(1)" title="Más categorías"
                        class="absolute top-12 -right-2 grid size-10 -translate-y-1/2 cursor-pointer place-items-center rounded-full bg-white shadow-md transition hover:scale-105 sm:top-14 sm:-right-4">
                    <x-icon name="chevron-right" class="size-4" />
                </button>
            </div>
        </section>
    @endif

    {{-- Novedades: lo último publicado en la tienda. Se arma sola y, si no hay nada reciente, no aparece --}}
    @if ($newArrivals->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="shop-eyebrow">Recién llegados</p>
                    <h2 class="mt-3 font-display text-4xl italic">Novedades</h2>
                </div>
                <a href="{{ route('shop.new-arrivals') }}" class="shop-link shrink-0">Ver todas</a>
            </div>

            <div class="shop-grid mt-10">
                @foreach ($newArrivals as $product)
                    <x-shop.product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Lo más buscado: los productos marcados con ❤ en el ERP --}}
    @if ($featured->isNotEmpty())
        {{-- Franja más clara de lado a lado, como en el diseño --}}
        <section class="mt-16 bg-shell py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <p class="shop-eyebrow">Favoritos de la semana</p>
                        <h2 class="mt-3 font-display text-4xl">Lo más <span class="italic">buscado</span></h2>
                    </div>
                    <a href="{{ route('shop.products.index') }}" class="shop-link shrink-0">Ver todo</a>
                </div>

                <div class="shop-grid mt-10">
                    @foreach ($featured as $product)
                        <x-shop.product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Promoción (un producto o combo elegido en ERP → Tienda online) --}}
    @if ($promoProduct)
        <section class="mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8">
            <div class="grid grid-cols-[minmax(0,1fr)] items-center gap-12 rounded-[2.5rem] bg-sand-light px-8 py-14 sm:px-14 lg:grid-cols-2 lg:py-20">
                <div>
                    @if ($settings->promo_eyebrow)
                        <p class="shop-eyebrow">{{ $settings->promo_eyebrow }}</p>
                    @endif
                    <h2 class="mt-5 font-display text-4xl leading-[1.05] sm:text-6xl">
                        <span class="italic">{{ $settings->promo_title ?: $promoProduct->shop_name }}</span>
                        @if ($settings->promo_highlight)
                            <span class="block font-bold text-sand">{{ $settings->promo_highlight }}</span>
                        @endif
                    </h2>
                    @if ($settings->promo_text)
                        <p class="mt-6 max-w-sm text-sm leading-relaxed text-ink/70">{{ $settings->promo_text }}</p>
                    @endif

                    {{-- Qué se compra exactamente y a cuánto: el nombre del producto va pegado al precio --}}
                    <a href="{{ route('shop.products.show', $promoProduct) }}"
                       class="mt-8 flex max-w-md items-center gap-4 rounded-2xl bg-white/70 p-4 transition hover:bg-white">
                        <span class="min-w-0 flex-1">
                            <span class="block text-xs text-ink/50">{{ $promoProduct->is_on_sale ? 'Precio especial' : 'Precio' }} de</span>
                            <span class="block truncate font-medium">{{ $promoProduct->shop_name }}</span>
                        </span>
                        <span class="shrink-0 text-right">
                            @if ($promoProduct->is_on_sale)
                                <span class="block text-xs text-ink/40 line-through">{{ shop_price($promoProduct->compare_price) }}</span>
                            @endif
                            <span class="block text-2xl font-semibold text-sand sm:text-3xl">{{ shop_price($promoProduct->final_price) }}</span>
                        </span>
                    </a>

                    <a href="{{ route('shop.products.show', $promoProduct) }}" class="shop-btn mt-8">{{ $settings->promo_button_label }}</a>
                </div>

                <div class="mx-auto w-full max-w-md lg:mr-0">
                    <div class="aspect-square overflow-hidden rounded-[2rem] bg-white shadow-xl shadow-ink/10">
                        @if ($promoProduct->image_url)
                            <img src="{{ $promoProduct->image_url }}" alt="{{ $promoProduct->shop_name }}" class="size-full object-cover">
                        @else
                            <span class="grid size-full place-items-center">
                                <img src="{{ asset('images/logo-selah.png') }}" alt="" class="w-40 opacity-20">
                            </span>
                        @endif
                    </div>

                    {{-- El cartel va debajo de la foto (antes la tapaba en la esquina) --}}
                    @if ($settings->promo_badge_title)
                        <div class="mt-5 flex items-start gap-3 rounded-2xl bg-white p-4 shadow-sm">
                            <x-icon name="star" class="size-5 fill-amber-400 text-amber-400" />
                            <div>
                                <p class="text-[11px] font-semibold tracking-[0.15em] uppercase">{{ $settings->promo_badge_title }}</p>
                                @if ($settings->promo_badge_text)
                                    <p class="mt-1 text-xs leading-snug text-ink/60">{{ $settings->promo_badge_text }}</p>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- Beneficios --}}
    <section class="mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8">
        <div class="grid divide-y divide-ink/10 border-y border-ink/10 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
            @foreach ($settings->benefits as $index => $benefit)
                <div class="flex flex-col items-center px-6 py-10 text-center">
                    <span class="grid size-12 place-items-center rounded-xl bg-white text-sand shadow-sm">
                        <x-icon :name="\App\Models\StoreSetting::BENEFIT_ICONS[$index] ?? 'check'" />
                    </span>
                    <h3 class="mt-5 text-xs font-semibold tracking-[0.2em] uppercase">{{ $benefit['title'] }}</h3>
                    <p class="mt-2 max-w-xs text-xs text-ink/50">{{ $benefit['text'] }}</p>
                </div>
            @endforeach
        </div>
    </section>
</x-layouts.shop>
