<x-layouts.shop :title="$product->shop_name" :description="$product->description">
    <section class="mx-auto max-w-7xl px-4 pt-12 sm:px-6 lg:px-8">
        <nav class="flex flex-wrap items-center gap-1.5 text-[11px] font-medium tracking-[0.15em] text-ink/50 uppercase">
            <a href="{{ route('shop.home') }}" class="hover:text-ink">Inicio</a>
            <x-icon name="chevron-right" class="size-3" />
            @if ($product->category?->section)
                <a href="{{ route('shop.sections.show', $product->category->section) }}" class="hover:text-ink">{{ $product->category->section->label() }}</a>
                <x-icon name="chevron-right" class="size-3" />
            @endif
            @if ($product->category)
                <a href="{{ route('shop.categories.show', $product->category) }}" class="hover:text-ink">{{ $product->category->name }}</a>
            @else
                <a href="{{ route('shop.products.index') }}" class="hover:text-ink">Productos</a>
            @endif
            <x-icon name="chevron-right" class="size-3" />
            <span class="truncate tracking-normal text-ink normal-case">{{ $product->shop_name }}</span>
        </nav>

        @php
            $gallery = $product->gallery();
            $colors = $product->colors;
            // Cuántas se pueden comprar de cada color; arranca elegido el primero que tenga.
            $available = $colors->mapWithKeys(fn ($color) => [$color->id => $product->availableStock($color)]);
            $firstColor = $colors->first(fn ($color) => $available[$color->id] > 0) ?? $colors->first();
            $firstAvailable = $firstColor ? $available[$firstColor->id] : $product->stock;
        @endphp
        <div class="mt-8 grid gap-10 lg:grid-cols-2 lg:gap-20"
             x-data="productGallery(@js($gallery), @js($colors->map(fn ($color) => ['id' => $color->id, 'name' => $color->name, 'available' => $available[$color->id]])->values()), {{ $product->stock }})">
            {{-- Foto: vertical como en el diseño, y fija mientras se lee la ficha --}}
            <div class="min-w-0 self-start lg:sticky lg:top-28">
            <div class="relative aspect-[4/5] overflow-hidden rounded-[2rem] bg-white shadow-lg shadow-ink/5 sm:rounded-[3rem]">
                @if ($gallery)
                    <img src="{{ $gallery[0]['url'] }}" alt="{{ $gallery[0]['alt'] }}" :src="photo.url" :alt="photo.alt" class="size-full object-cover">
                @else
                    <span class="grid size-full place-items-center bg-sand-light">
                        <img src="{{ asset('images/logo-selah.png') }}" alt="" class="w-56 opacity-20">
                    </span>
                @endif

                @if ($product->is_on_sale)
                    <span class="absolute top-6 left-6 rounded-full bg-sand px-4 py-1.5 text-[11px] font-bold tracking-[0.15em] text-ink uppercase">Oferta</span>
                @endif

                <button type="button" x-data="favoriteButton({{ $product->id }})" @click="toggle()"
                        class="absolute top-5 right-5 grid size-11 cursor-pointer place-items-center rounded-full bg-white/90 shadow-sm transition hover:scale-110"
                        :title="active ? 'Quitar de favoritos' : 'Agregar a favoritos'">
                    <x-icon name="heart" class="size-5" ::class="active ? 'fill-rose-500 text-rose-500' : 'text-ink'" />
                </button>
            </div>

            {{-- Miniaturas: las del color elegido y las generales --}}
            @if (count($gallery) > 1)
                <div class="mt-4 flex flex-wrap gap-3">
                    <template x-for="(item, index) in photos" :key="item.url">
                        <button type="button" @click="current = index" :aria-label="`Ver foto ${index + 1}`" :aria-current="index === current"
                                class="aspect-[4/5] w-16 cursor-pointer overflow-hidden rounded-xl bg-white transition sm:w-20"
                                :class="index === current ? 'ring-2 ring-ink' : 'opacity-70 ring-1 ring-ink/10 hover:opacity-100'">
                            <img :src="item.url" alt="" class="size-full object-cover">
                        </button>
                    </template>
                </div>
            @endif
            </div>

            {{-- Datos --}}
            <div class="lg:py-4">
                @if ($product->category)
                    <p class="shop-eyebrow">{{ $product->category->name }}</p>
                @endif

                {{-- Título en dos estilos: la primera mitad en itálica y el resto en negrita ("Sartén antiadherente *24 cm*") --}}
                @php
                    $words = explode(' ', $product->shop_name);
                    $boldWords = array_splice($words, (int) ceil(count($words) / 2));
                    // Una sola palabra: va en negrita.
                    if ($boldWords === []) {
                        [$words, $boldWords] = [[], $words];
                    }
                @endphp
                <h1 class="mt-3 font-display text-4xl leading-[1.1] text-balance sm:text-5xl"><span class="italic">{{ implode(' ', $words) }}</span> <b>{{ implode(' ', $boldWords) }}</b></h1>
                @if ($product->sku)
                    <p class="mt-3 text-xs font-semibold tracking-[0.12em] text-ink/40 uppercase">SKU: {{ $product->sku }}</p>
                @endif

                <div class="mt-8 flex items-baseline gap-4">
                    <span class="text-4xl font-bold tracking-tight">{{ shop_price($product->final_price) }}</span>
                    @if ($product->is_on_sale)
                        <span class="text-base text-ink/40 line-through">{{ shop_price($product->compare_price) }}</span>
                    @endif
                </div>

                @if ($product->stock > 0)
                    <p class="mt-3 inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold"
                       :class="available > 0 ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-800'">
                        <span class="size-1.5 rounded-full" :class="available > 0 ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                        <span x-text="available > {{ $product->min_stock }} ? 'Disponible' : (available > 0 ? '¡Últimas unidades!' : `${colorName}: agotado por ahora`)">{{ $firstAvailable <= $product->min_stock ? '¡Últimas unidades!' : 'Disponible' }}</span>
                    </p>
                @else
                    <p class="mt-3 inline-flex items-center gap-2 rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-800">
                        <span class="size-1.5 rounded-full bg-rose-500"></span>
                        Sin stock por ahora
                    </p>
                @endif

                {{-- Colores: el botón cambia las fotos y es el color que se agrega al carrito --}}
                @if ($colors->isNotEmpty())
                    <div class="mt-8">
                        <p class="text-xs font-semibold tracking-[0.12em] text-ink/50 uppercase">Color: <b class="text-ink" x-text="colorName">{{ $firstColor->name }}</b></p>
                        <div class="mt-3 flex flex-wrap gap-3">
                            @foreach ($colors as $color)
                                <button type="button" @click="pick({{ $color->id }})" :aria-pressed="color === {{ $color->id }}"
                                        class="flex cursor-pointer items-center gap-2.5 rounded-full bg-white py-2 pr-4 pl-2 text-sm font-medium transition"
                                        :class="color === {{ $color->id }} ? 'ring-2 ring-ink' : 'ring-1 ring-ink/15 hover:ring-ink/40'">
                                    <span class="size-7 rounded-full ring-1 ring-ink/15 ring-inset" style="background-color: {{ $color->hex }}"></span>
                                    @if ($available[$color->id] > 0 || $product->stock <= 0)
                                        {{ $color->name }}
                                    @else
                                        <span class="text-ink/50"><s>{{ $color->name }}</s> <span class="text-xs">Agotado</span></span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($product->description)
                    <p class="mt-8 leading-relaxed whitespace-pre-line text-ink/70">{{ $product->description }}</p>
                @endif

                {{-- Con stock: cantidad + carrito, o "Comprar ahora" (agrega y va al carrito). Agotado: solo consulta. --}}
                @if ($product->stock > 0)
                    <form method="POST" action="{{ route('shop.cart.store') }}" x-data="addToCart" @submit.prevent="submit" class="mt-10 space-y-4">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        @if ($colors->isNotEmpty())
                            <input type="hidden" name="color_id" value="{{ $firstColor->id }}" :value="color">
                        @endif
                        <div class="flex gap-3">
                            <div x-data="{ quantity: 1 }" x-init="$watch('color', () => quantity = Math.max(1, Math.min(quantity, available)))" class="flex shrink-0 items-center rounded-full bg-white ring-1 ring-ink/10">
                                <button type="button" @click="quantity = Math.max(1, quantity - 1)" class="grid size-11 cursor-pointer place-items-center rounded-full hover:bg-sand-light sm:size-13" title="Menos">
                                    <x-icon name="minus" class="size-3.5" />
                                </button>
                                <label for="quantity" class="sr-only">Cantidad</label>
                                <input id="quantity" type="number" name="quantity" min="1" max="{{ $firstAvailable }}" :max="Math.max(1, available)" x-model.number="quantity"
                                       class="w-7 [appearance:textfield] bg-transparent text-center font-bold tabular-nums focus:outline-none [&::-webkit-inner-spin-button]:appearance-none">
                                <button type="button" @click="quantity = Math.max(1, Math.min(available, quantity + 1))" class="grid size-11 cursor-pointer place-items-center rounded-full hover:bg-sand-light sm:size-13" title="Más">
                                    <x-icon name="plus" class="size-3.5" />
                                </button>
                            </div>
                            <button type="submit" :disabled="busy || available <= 0" class="shop-btn flex-1 cursor-pointer px-4 shadow-lg shadow-ink/15 disabled:cursor-not-allowed disabled:opacity-60"
                                    x-text="available > 0 ? 'Agregar al carrito' : 'Agotado'">Agregar al carrito</button>
                        </div>
                        <button type="submit" name="buy_now" value="1" data-go-to="{{ route('shop.cart.index') }}" :disabled="busy || available <= 0"
                                class="shop-btn-outline w-full cursor-pointer disabled:cursor-not-allowed border-2 border-ink hover:bg-ink hover:text-white disabled:opacity-60">Comprar ahora</button>
                    </form>
                @endif

                {{-- En el diseño acá se calcula el envío por código postal; hoy el costo se pasa por WhatsApp --}}
                @if ($whatsappUrl)
                    <div class="mt-8 flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-shell p-6 ring-1 ring-ink/5">
                        <div>
                            <p class="flex items-center gap-2 text-xs font-bold tracking-[0.08em] uppercase">
                                <x-icon :name="$product->stock > 0 ? 'truck' : 'chat'" class="size-4 text-sand" />
                                {{ $product->stock > 0 ? 'Envío' : '¿Lo querés?' }}
                            </p>
                            <p class="mt-1.5 text-xs text-ink/60">{{ $product->stock > 0 ? 'Decinos tu localidad y te pasamos el costo.' : 'Preguntanos cuándo vuelve a entrar.' }}</p>
                            @if ($product->stock > 0)
                                <a href="{{ route('shop.policies') }}" class="mt-1 inline-block text-xs underline underline-offset-4 hover:text-sand">Ver envíos y cambios</a>
                            @endif
                        </div>
                        <a href="{{ $whatsappUrl }}" data-inquiry-product="{{ $product->id }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-2 rounded-full bg-sand px-6 py-3 text-xs font-bold text-ink transition hover:bg-ink hover:text-white">
                            <x-icon name="chat" class="size-4" />
                            Consultar por WhatsApp
                        </a>
                    </div>
                @endif

                <ul class="mt-8 grid gap-4 sm:grid-cols-3">
                    @foreach ($settings->benefits as $index => $benefit)
                        <li class="flex items-center gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-sand shadow-sm">
                                <x-icon :name="\App\Models\StoreSetting::BENEFIT_ICONS[$index] ?? 'check'" class="size-5" />
                            </span>
                            <span class="text-[11px] leading-snug font-bold uppercase">{{ $benefit['title'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    {{-- Especificaciones (lo que ya está cargado en el ERP) + preguntas frecuentes --}}
    @php
        $specs = array_filter([
            'Categoría' => $product->category?->name,
            'Marca' => $product->brand?->name,
            'Se vende por' => \App\Models\Product::UNITS[$product->unit] ?? $product->unit,
            'Código' => $product->sku,
        ]);
    @endphp
    <section class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8">
        <div class="grid gap-14 rounded-[2.5rem] bg-shell px-6 py-14 sm:px-12 lg:grid-cols-2 lg:gap-20 lg:py-20">
            <div>
                <p class="shop-eyebrow">Detalles</p>
                <h2 class="mt-4 font-display text-3xl sm:text-4xl"><span class="italic">Especificaciones</span> <b>del producto.</b></h2>
                <dl class="mt-8 grid grid-cols-2 gap-x-6 gap-y-7">
                    @foreach ($specs as $label => $value)
                        <div class="border-b border-ink/10 pb-5">
                            <dt class="text-[11px] font-semibold tracking-[0.1em] text-ink/50 uppercase">{{ $label }}</dt>
                            <dd class="mt-1.5 text-sm font-bold break-words">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
            <div>
                <p class="shop-eyebrow">Resolvé tus dudas</p>
                <h2 class="mt-4 font-display text-3xl sm:text-4xl"><span class="italic">Preguntas</span> <b>frecuentes.</b></h2>
                <x-shop.faq-list :faqs="$faqs" class="mt-8" />
            </div>
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8">
            <h2 class="font-display text-4xl"><span class="italic">Completá el</span> <b>look.</b></h2>

            <div class="shop-grid mt-10">
                @foreach ($related as $item)
                    <x-shop.product-card :product="$item" />
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.shop>
